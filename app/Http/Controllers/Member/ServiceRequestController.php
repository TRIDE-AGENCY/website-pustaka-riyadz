<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ManuscriptCategory;
use App\Models\Service;
use App\Models\ServiceNotification;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestActivity;
use App\Models\ServiceRequestDocument;
use App\Models\ServiceRequestStep;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceRequestController extends Controller
{
    private const MAX_DOCUMENTS_TOTAL_SIZE = 20 * 1024 * 1024;

    public function index(Request $request)
    {
        $requests = $request->user()->serviceRequests()
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest('last_activity_at')->latest()->paginate(10)->withQueryString();
        $requests->through(fn (ServiceRequest $serviceRequest) => $this->mapRequest($serviceRequest));

        return inertia('Member/ServiceRequest/Index', ['requests' => $requests, 'statuses' => ServiceRequest::STATUSES]);
    }

    public function create()
    {
        return inertia('Member/ServiceRequest/Create', [
            'services' => Service::with('packages:id,service_id,name,price,recommendation,features')->where('is_active', true)->whereNotNull('workflow_steps')->oldest()
                ->get(['id', 'name', 'short_description', 'starting_price', 'sections', 'image', 'workflow_steps'])
                ->filter(fn (Service $service) => ! empty($service->effectiveWorkflowSteps()))
                ->map(fn (Service $service) => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'short_description' => $service->short_description,
                    'starting_price' => $service->starting_price,
                    'sections' => $service->sections ?? [],
                    'image' => $service->image ? asset('storage/'.$service->image) : null,
                    'workflow_steps' => $service->effectiveWorkflowSteps(),
                    'packages' => $service->packages->map(fn ($package) => [
                        'id' => $package->id,
                        'name' => $package->name,
                        'price' => $package->price,
                        'recommendation' => $package->recommendation,
                        'features' => $package->features ?? [],
                        'badge_color' => $package->badge_color,
                    ])->values(),
                ])
                ->values(),
            'manuscript_categories' => ManuscriptCategory::oldest()->get(['id', 'title']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_id' => ['required', Rule::exists('services', 'id')->where('is_active', true)],
            'service_package_id' => ['nullable', 'integer'],
            'manuscript_category_id' => ['nullable', 'exists:manuscript_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'mimes:pdf,doc,docx,zip,rar'],
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            'external_url' => ['nullable', 'url', 'max:2048'],
        ]);
        $this->validateDocumentsTotalSize($request);

        $service = Service::findOrFail($validated['service_id']);
        $setting = Setting::first();
        if (! $setting || ! $setting->bank_name || ! $setting->bank_account_name || ! $setting->bank_account_number) {
            throw ValidationException::withMessages(['payment_proof' => 'Rekening pembayaran belum dikonfigurasi admin. Silakan hubungi admin.']);
        }
        $paymentProof = $validated['payment_proof'];
        $package = null;
        if ($service->packages()->exists()) {
            $validated['service_package_id'] = $request->validate([
                'service_package_id' => ['required', 'integer', Rule::exists('service_packages', 'id')->where('service_id', $service->id)],
            ])['service_package_id'];
            $package = $service->packages()->findOrFail($validated['service_package_id']);
        } elseif (! empty($validated['service_package_id'])) {
            throw ValidationException::withMessages(['service_package_id' => 'Layanan ini tidak memiliki pilihan paket.']);
        }
        $workflowSteps = $service->effectiveWorkflowSteps();
        if (empty($workflowSteps)) {
            throw ValidationException::withMessages(['service_id' => 'Workflow layanan ini belum dikonfigurasi.']);
        }
        $paymentProofPath = $paymentProof->store('service-requests/payment-proofs', 'public');

        $serviceRequest = DB::transaction(function () use ($request, $validated, $service, $package, $workflowSteps, $setting, $paymentProof, $paymentProofPath) {
            $serviceRequest = ServiceRequest::create([
                'user_id' => $request->user()->id,
                'service_id' => $service->id,
                'manuscript_category_id' => $validated['manuscript_category_id'] ?? null,
                'request_number' => ServiceRequest::nextRequestNumber(),
                'title' => $validated['title'],
                'slug' => ServiceRequest::uniqueSlug($validated['title']),
                'service_name' => $service->name,
                'service_package_id' => $package?->id,
                'package_name' => $package?->name,
                'package_price' => $package?->price,
                'payment_proof_path' => $paymentProofPath,
                'payment_proof_name' => $paymentProof->getClientOriginalName(),
                'payment_amount' => $package?->price,
                'payment_bank_name' => $setting->bank_name,
                'payment_account_name' => $setting->bank_account_name,
                'payment_account_number' => $setting->bank_account_number,
                'status' => 'pending',
                'progress' => 0,
                'current_stage' => $workflowSteps[0]['name'],
                'last_activity_at' => now(),
            ]);

            foreach ($workflowSteps as $position => $step) {
                $serviceRequest->steps()->create([
                    'name' => $step['name'],
                    'description' => $step['description'] ?? null,
                    'position' => $position + 1,
                    'status' => 'pending',
                ]);
            }

            $firstStep = $serviceRequest->steps()->firstOrFail();
            $activity = $serviceRequest->activities()->create([
                'service_request_step_id' => $firstStep->id,
                'user_id' => $request->user()->id,
                'type' => 'submission',
                'message' => 'Pengajuan layanan dibuat.',
                'new_status' => 'pending',
            ]);
            $this->storeInitialAttachments($request, $serviceRequest, $firstStep, $activity, $validated['external_url'] ?? null);

            return $serviceRequest;
        });

        return redirect()->route('member.service-requests.show', $serviceRequest)->with('success', 'Pengajuan layanan berhasil dibuat.');
    }

    public function show(Request $request, ServiceRequest $serviceRequest)
    {
        abort_unless($serviceRequest->user_id === $request->user()->id, 403);
        $serviceRequest->load(['steps.activities.user', 'steps.activities.documents']);

        return inertia('Member/ServiceRequest/Show', ['service_request' => $this->mapDetail($serviceRequest)]);
    }

    public function downloadPaymentProof(Request $request, ServiceRequest $serviceRequest)
    {
        abort_unless($serviceRequest->user_id === $request->user()->id, 403);
        abort_unless($serviceRequest->payment_proof_path && Storage::disk('public')->exists($serviceRequest->payment_proof_path), 404);

        return Storage::disk('public')->download($serviceRequest->payment_proof_path, $serviceRequest->payment_proof_name ?: 'bukti-pembayaran');
    }

    public function downloadDocument(Request $request, ServiceRequestDocument $document)
    {
        abort_unless($document->serviceRequest()->where('user_id', $request->user()->id)->exists(), 403);
        abort_unless($document->downloadable, 403);
        abort_unless($document->path && Storage::disk('public')->exists($document->path), 404);

        return Storage::disk('public')->download($document->path, $document->name);
    }

    public function previewDocument(Request $request, ServiceRequestDocument $document)
    {
        $this->authorizePreviewDocument($request, $document);

        return Storage::disk('public')->response($document->path, $document->name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ], 'inline');
    }

    private function authorizePreviewDocument(Request $request, ServiceRequestDocument $document): void
    {
        abort_unless($document->serviceRequest()->where('user_id', $request->user()->id)->exists(), 403);
        abort_unless(! $document->downloadable, 404);
        abort_unless(in_array(strtolower($document->extension ?: pathinfo($document->name, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true), 404);
        abort_unless($document->path && Storage::disk('public')->exists($document->path), 404);
    }

    public function respond(Request $request, ServiceRequest $serviceRequest)
    {
        abort_unless($serviceRequest->user_id === $request->user()->id, 403);
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:5000'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'mimes:pdf,doc,docx,zip,rar'],
            'external_url' => ['nullable', 'url', 'max:2048'],
        ]);
        $this->validateDocumentsTotalSize($request);

        if (empty($validated['message']) && ! $request->hasFile('documents') && empty($validated['external_url'])) {
            throw ValidationException::withMessages(['message' => 'Isi catatan, unggah dokumen, atau tambahkan link.']);
        }

        $serviceRequest->load('steps');
        $step = $serviceRequest->steps->firstWhere('name', $serviceRequest->current_stage);
        if (! in_array($step?->status, ['revision', 'rejected'], true)) {
            throw ValidationException::withMessages(['message' => 'Tanggapan hanya dapat dikirim pada tahap Revisi atau Ditolak.']);
        }

        DB::transaction(function () use ($request, $serviceRequest, $step, $validated) {
            $activity = $serviceRequest->activities()->create([
                'service_request_step_id' => $step->id,
                'user_id' => $request->user()->id,
                'type' => 'member_response',
                'message' => $validated['message'] ?? null,
                'previous_status' => $step->status,
                'new_status' => 'pending',
            ]);
            $this->storeResponseAttachments($request, $serviceRequest, $step, $activity, $validated);
            $step->update(['status' => 'pending']);
            $serviceRequest->update(['status' => 'pending', 'last_activity_at' => now()]);

            User::query()->where('role', 'super_admin')->each(function (User $admin) use ($serviceRequest) {
                ServiceNotification::create([
                    'user_id' => $admin->id,
                    'service_request_id' => $serviceRequest->id,
                    'type' => 'member_response',
                    'title' => 'Tanggapan baru dari member',
                    'message' => "Member mengirim ulang tahap {$serviceRequest->current_stage} untuk {$serviceRequest->title}.",
                ]);
            });
        });

        return back()->with('success', 'Tanggapan berhasil dikirim dan kembali menunggu review admin.');
    }

    public function confirmStage(Request $request, ServiceRequest $serviceRequest)
    {
        abort_unless($serviceRequest->user_id === $request->user()->id, 403);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'revision'])],
            'message' => ['nullable', 'string', 'max:5000', 'required_if:decision,revision'],
        ], [
            'message.required_if' => 'Catatan wajib diisi jika Anda belum menyetujui penyelesaian tahap.',
        ]);

        $serviceRequest->load('steps');
        $step = $serviceRequest->steps->firstWhere('name', $serviceRequest->current_stage);
        if (! $step?->completion_requested_at) {
            throw ValidationException::withMessages([
                'decision' => 'Tahap ini tidak sedang menunggu konfirmasi.',
            ]);
        }

        $approved = $validated['decision'] === 'approve';

        DB::transaction(function () use ($request, $serviceRequest, $step, $validated, $approved) {
            $serviceRequest->activities()->create([
                'service_request_step_id' => $step->id,
                'user_id' => $request->user()->id,
                'type' => $approved ? 'member_stage_approval' : 'member_stage_revision',
                'message' => $validated['message'] ?? ($approved ? 'Member menyetujui penyelesaian tahap.' : null),
                'previous_status' => 'awaiting_confirmation',
                'new_status' => $approved ? 'completed' : 'in_review',
            ]);

            if ($approved) {
                $step->update([
                    'status' => 'completed',
                    'completed_at' => now()->toDateString(),
                    'completion_requested_at' => null,
                ]);

                $completedSteps = $serviceRequest->steps()->where('status', 'completed')->count();
                $totalSteps = $serviceRequest->steps()->count();
                $progress = ServiceRequest::progressForCompletedSteps($completedSteps, $totalSteps);
                $nextStep = $serviceRequest->steps()
                    ->where('position', '>', $step->position)
                    ->orderBy('position')
                    ->first();

                $serviceRequest->update([
                    'status' => $nextStep ? 'pending' : 'completed',
                    'current_stage' => $nextStep?->name ?? $step->name,
                    'progress' => $progress,
                    'last_activity_at' => now(),
                    'completed_at' => $nextStep ? null : now(),
                ]);
            } else {
                $step->update([
                    'status' => 'in_review',
                    'completed_at' => null,
                    'completion_requested_at' => null,
                ]);
                $serviceRequest->update([
                    'status' => 'in_review',
                    'last_activity_at' => now(),
                    'completed_at' => null,
                ]);
            }

            User::query()->where('role', 'super_admin')->each(function (User $admin) use ($serviceRequest, $step, $approved, $validated) {
                ServiceNotification::create([
                    'user_id' => $admin->id,
                    'service_request_id' => $serviceRequest->id,
                    'type' => $approved ? 'member_stage_approval' : 'member_stage_revision',
                    'title' => $approved ? 'Tahap disetujui member' : 'Member meminta perbaikan tahap',
                    'message' => $approved
                        ? "Member menyetujui penyelesaian tahap {$step->name}."
                        : "Member belum menyetujui penyelesaian tahap {$step->name}. Catatan: {$validated['message']}",
                ]);
            });
        });

        return back()->with(
            'success',
            $approved ? 'Tahap berhasil dikonfirmasi.' : 'Permintaan perbaikan berhasil dikirim kepada admin.'
        );
    }

    public function documents(Request $request)
    {
        $documents = ServiceRequestDocument::with(['serviceRequest', 'step'])
            ->whereHas('serviceRequest', fn ($query) => $query->where('user_id', $request->user()->id))
            ->latest()->get()->map(fn (ServiceRequestDocument $document) => $this->mapDocument($document));

        return inertia('Member/Document/Index', ['documents' => $documents]);
    }

    public function notifications(Request $request)
    {
        $notifications = $request->user()->serviceNotifications()->with('serviceRequest')->latest()->paginate(15)->withQueryString();
        $notifications->through(fn (ServiceNotification $notification) => $this->mapNotification($notification));

        return inertia('Member/Notification/Index', ['notifications' => $notifications]);
    }

    public function markNotificationRead(Request $request, ServiceNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->update(['read_at' => now()]);

        return back();
    }

    public function openNotification(Request $request, ServiceNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        $notification->loadMissing('serviceRequest');

        if ($notification->serviceRequest) {
            return redirect()->route('member.service-requests.show', $notification->serviceRequest);
        }

        return redirect()->route('member.notifications.index');
    }

    private function storeInitialAttachments(Request $request, ServiceRequest $serviceRequest, ServiceRequestStep $step, ServiceRequestActivity $activity, ?string $externalUrl): void
    {
        foreach ($request->file('documents', []) as $file) {
            $this->createDocument($serviceRequest, $step, $activity, $request->user()->id, $file->getClientOriginalName(), $file);
        }
        if ($externalUrl) {
            $this->createDocument($serviceRequest, $step, $activity, $request->user()->id, 'Link dokumen', null, $externalUrl);
        }
    }

    private function validateDocumentsTotalSize(Request $request): void
    {
        $totalSize = collect($request->file('documents', []))->sum(fn ($file) => $file->getSize());

        if ($totalSize > self::MAX_DOCUMENTS_TOTAL_SIZE) {
            throw ValidationException::withMessages([
                'documents' => 'Total ukuran seluruh dokumen maksimal 20 MB.',
            ]);
        }
    }

    private function storeResponseAttachments(Request $request, ServiceRequest $serviceRequest, ServiceRequestStep $step, ServiceRequestActivity $activity, array $validated): void
    {
        foreach ($request->file('documents', []) as $file) {
            $this->createDocument($serviceRequest, $step, $activity, $request->user()->id, $file->getClientOriginalName(), $file);
        }
        if (! empty($validated['external_url'])) {
            $this->createDocument($serviceRequest, $step, $activity, $request->user()->id, 'Link dokumen', null, $validated['external_url']);
        }
    }

    private function createDocument(ServiceRequest $serviceRequest, ServiceRequestStep $step, ServiceRequestActivity $activity, int $userId, string $name, $file = null, ?string $externalUrl = null): void
    {
        $serviceRequest->documents()->create([
            'service_request_step_id' => $step->id,
            'service_request_activity_id' => $activity->id,
            'uploaded_by' => $userId,
            'name' => $name,
            'path' => $file?->store("service-requests/{$serviceRequest->slug}", 'public'),
            'external_url' => $externalUrl,
            'extension' => $file ? strtolower($file->getClientOriginalExtension()) : null,
            'size' => $file?->getSize(),
        ]);
    }

    private function mapRequest(ServiceRequest $serviceRequest): array
    {
        return [
            'slug' => $serviceRequest->slug,
            'request_number' => $serviceRequest->request_number,
            'title' => $serviceRequest->title,
            'service_name' => $serviceRequest->service_name,
            'package_name' => $serviceRequest->package_name,
            'package_price' => $serviceRequest->package_price,
            'current_stage' => $serviceRequest->current_stage,
            'progress' => $serviceRequest->progress,
            'status' => $serviceRequest->status,
            'status_label' => $serviceRequest->status_label,
            'status_badge' => $serviceRequest->status_badge,
            'created_at' => $serviceRequest->created_at->translatedFormat('j M Y'),
            'updated_at' => $serviceRequest->updated_at->translatedFormat('j M Y, H:i'),
        ];
    }

    private function mapDetail(ServiceRequest $serviceRequest): array
    {
        $currentStep = $serviceRequest->steps->firstWhere('name', $serviceRequest->current_stage);

        return [
            ...$this->mapRequest($serviceRequest),
            'can_respond' => in_array($serviceRequest->status, ['revision', 'rejected'], true),
            'can_confirm_stage' => (bool) $currentStep?->completion_requested_at,
            'payment_proof' => [
                'name' => $serviceRequest->payment_proof_name,
                'url' => $serviceRequest->payment_proof_path ? route('member.service-requests.payment-proof', $serviceRequest) : null,
                'amount' => $serviceRequest->payment_amount
                    ? (str_starts_with($serviceRequest->payment_amount, 'Rp') ? $serviceRequest->payment_amount : 'Rp '.$serviceRequest->payment_amount)
                    : null,
                'bank_name' => $serviceRequest->payment_bank_name,
                'account_name' => $serviceRequest->payment_account_name,
                'account_number' => $serviceRequest->payment_account_number,
            ],
            'steps' => $serviceRequest->steps->map(fn (ServiceRequestStep $step) => [
                'name' => $step->name,
                'description' => $step->description,
                'status' => $step->completion_requested_at ? 'awaiting_confirmation' : $step->status,
                'status_label' => $step->completion_requested_at ? 'Menunggu Konfirmasi Anda' : $step->status_label,
                'position' => $step->position,
                'estimated_completion_at' => $step->estimated_completion_at?->translatedFormat('d M Y'),
                'activities' => $step->activities->map(fn (ServiceRequestActivity $activity) => [
                    'id' => $activity->id,
                    'type' => $activity->type,
                    'message' => $activity->message,
                    'previous_status' => $activity->previous_status,
                    'new_status' => $activity->new_status,
                    'author' => $activity->user?->name ?? 'Sistem',
                    'is_admin' => $activity->user?->isAdmin() ?? false,
                    'created_at' => $activity->created_at->translatedFormat('j M Y, H:i'),
                    'documents' => $activity->documents->map(fn (ServiceRequestDocument $document) => $this->mapDocument($document)),
                ]),
            ]),
        ];
    }

    private function mapDocument(ServiceRequestDocument $document): array
    {
        return [
            'uuid' => $document->uuid,
            'service_request_slug' => $document->serviceRequest?->slug,
            'service_request_title' => $document->serviceRequest?->title,
            'step_name' => $document->step?->name,
            'name' => $document->name,
            'is_external' => filled($document->external_url),
            'downloadable' => (bool) $document->downloadable,
            'url' => $document->external_url ?: route($document->downloadable ? 'member.documents.download' : 'member.documents.preview', $document),
            'preview_url' => $document->external_url ? null : route('member.documents.preview', $document),
            'extension' => $document->extension,
            'size' => $document->size,
            'created_at' => $document->created_at->translatedFormat('j M Y, H:i'),
        ];
    }

    private function mapNotification(ServiceNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'title' => $notification->title,
            'message' => $notification->message,
            'read_at' => $notification->read_at?->toDateTimeString(),
            'created_at' => $notification->created_at->translatedFormat('j M Y, H:i'),
            'service_request_slug' => $notification->serviceRequest?->slug,
        ];
    }
}
