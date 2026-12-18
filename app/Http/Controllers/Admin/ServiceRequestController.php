<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceNotification;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestActivity;
use App\Models\ServiceRequestDocument;
use App\Models\ServiceRequestStep;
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
        $requests = ServiceRequest::with('user')
            ->when($request->query('q'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', '%'.$search.'%')
                        ->orWhere('request_number', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
                });
            })
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('stage'), fn ($query, $stage) => $query->where('current_stage', $stage))
            ->latest('last_activity_at')->latest()->paginate(12)->withQueryString();
        $requests->through(fn (ServiceRequest $serviceRequest) => $this->mapRequest($serviceRequest));

        return inertia('Admin/ServiceRequest/Index', [
            'requests' => $requests,
            'statuses' => ServiceRequest::STATUSES,
            'stages' => ServiceRequest::query()->distinct()->pluck('current_stage')->filter()->values(),
        ]);
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $serviceRequest->load(['user', 'steps.activities.user', 'steps.activities.documents']);

        return inertia('Admin/ServiceRequest/Show', [
            'service_request' => $this->mapDetail($serviceRequest),
            'statuses' => $serviceRequest->availableAdminStatuses(),
        ]);
    }

    public function downloadDocument(ServiceRequestDocument $document)
    {
        abort_unless($document->path && Storage::disk('public')->exists($document->path), 404);

        return Storage::disk('public')->download($document->path, $document->name);
    }

    public function downloadPaymentProof(ServiceRequest $serviceRequest)
    {
        abort_unless($serviceRequest->payment_proof_path && Storage::disk('public')->exists($serviceRequest->payment_proof_path), 404);

        return Storage::disk('public')->download($serviceRequest->payment_proof_path, $serviceRequest->payment_proof_name ?: 'bukti-pembayaran');
    }

    public function export(Request $request)
    {
        $fileName = 'laporan-pengajuan-layanan-'.now()->format('Ymd-His').'.csv';
        $requests = ServiceRequest::with('user')
            ->when($request->query('q'), fn ($query, $search) => $query->where('title', 'like', '%'.$search.'%')->orWhere('request_number', 'like', '%'.$search.'%'))
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('stage'), fn ($query, $stage) => $query->where('current_stage', $stage))
            ->latest('last_activity_at')->get();

        return response()->streamDownload(function () use ($requests) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Nomor', 'Judul', 'Layanan', 'Pengguna', 'Email', 'Tahap', 'Progress', 'Status', 'Update Terakhir']);
            foreach ($requests as $serviceRequest) {
                fputcsv($handle, [$serviceRequest->request_number, $serviceRequest->title, $serviceRequest->service_name, $serviceRequest->user?->name, $serviceRequest->user?->email, $serviceRequest->current_stage, $serviceRequest->progress.'%', $serviceRequest->status_label, $serviceRequest->updated_at->format('Y-m-d H:i:s')]);
            }
            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }

    public function update(Request $request, ServiceRequest $serviceRequest)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys($serviceRequest->availableAdminStatuses()))],
            'message' => ['nullable', 'string', 'max:5000'],
            'document_name' => ['nullable', 'string', 'max:255'],
            'document_access' => ['nullable', Rule::in(['download', 'preview'])],
            'estimated_completion_at' => ['nullable', 'date'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'mimes:pdf,doc,docx,zip,rar,jpg,jpeg,png,webp'],
            'external_url' => ['nullable', 'url', 'max:2048'],
        ]);
        if (($validated['document_access'] ?? 'download') === 'preview') {
            foreach ($request->file('documents', []) as $index => $file) {
                if (! in_array(strtolower($file->getClientOriginalExtension()), ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
                    throw ValidationException::withMessages([
                        "documents.{$index}" => 'Mode hanya preview mendukung PDF atau gambar (JPG, PNG, WEBP).',
                    ]);
                }
            }
        }
        $this->validateDocumentsTotalSize($request);

        $serviceRequest->load('steps');
        $step = $serviceRequest->steps->firstWhere('name', $serviceRequest->current_stage);
        if (! $step || $step->status === 'completed') {
            throw ValidationException::withMessages(['status' => 'Tahap aktif tidak valid atau sudah selesai.']);
        }
        if ($step->completion_requested_at) {
            throw ValidationException::withMessages(['status' => 'Tahap ini sedang menunggu konfirmasi member.']);
        }
        $estimatedCompletionAt = $validated['status'] === 'in_review'
            ? ($validated['estimated_completion_at'] ?? null)
            : null;
        $currentEstimate = $step->estimated_completion_at?->format('Y-m-d');
        if ($validated['status'] === $step->status && empty($validated['message']) && ! $request->hasFile('documents') && empty($validated['external_url']) && $estimatedCompletionAt === $currentEstimate) {
            throw ValidationException::withMessages(['message' => 'Ubah status atau tambahkan catatan, dokumen, maupun link.']);
        }

        DB::transaction(function () use ($request, $serviceRequest, $step, $validated, $estimatedCompletionAt) {
            $previousStatus = $step->status;
            $newStatus = $validated['status'];
            $isCompletionRequested = $newStatus === 'completed';
            $activity = $serviceRequest->activities()->create([
                'service_request_step_id' => $step->id,
                'user_id' => $request->user()->id,
                'type' => 'admin_update',
                'message' => $validated['message'] ?? null,
                'previous_status' => $previousStatus,
                'new_status' => $isCompletionRequested ? 'awaiting_confirmation' : $newStatus,
            ]);
            $this->storeAttachments($request, $serviceRequest, $step, $activity, $validated);

            $step->update([
                'status' => $isCompletionRequested ? 'in_review' : $newStatus,
                'started_at' => $step->started_at ?: now()->toDateString(),
                'completed_at' => null,
                'completion_requested_at' => $isCompletionRequested ? now() : null,
                'estimated_completion_at' => $estimatedCompletionAt,
            ]);

            $completedSteps = $serviceRequest->steps()->where('status', 'completed')->count();
            $totalSteps = $serviceRequest->steps()->count();
            $progress = ServiceRequest::progressForCompletedSteps($completedSteps, $totalSteps);
            $serviceRequest->update([
                'status' => $isCompletionRequested ? 'in_review' : $newStatus,
                'progress' => $progress,
                'last_activity_at' => now(),
                'completed_at' => null,
            ]);

            $message = $isCompletionRequested
                ? "Tahap {$step->name} diajukan selesai dan menunggu konfirmasi Anda."
                : "Tahap {$step->name} diperbarui menjadi ".ServiceRequest::STATUSES[$newStatus].'.';
            if (! empty($validated['message'])) {
                $message .= ' Catatan: '.$validated['message'];
            }
            ServiceNotification::create([
                'user_id' => $serviceRequest->user_id,
                'service_request_id' => $serviceRequest->id,
                'type' => 'service_update',
                'title' => $isCompletionRequested ? 'Konfirmasi penyelesaian tahap' : 'Pengajuan layanan diperbarui',
                'message' => $message,
            ]);
        });

        return back()->with('success', 'Tahap layanan berhasil diperbarui.');
    }

    private function storeAttachments(Request $request, ServiceRequest $serviceRequest, ServiceRequestStep $step, ServiceRequestActivity $activity, array $validated): void
    {
        foreach ($request->file('documents', []) as $file) {
            $serviceRequest->documents()->create([
                'service_request_step_id' => $step->id,
                'service_request_activity_id' => $activity->id,
                'uploaded_by' => $request->user()->id,
                'name' => $file->getClientOriginalName(),
                'path' => $file->store("service-requests/{$serviceRequest->slug}", 'public'),
                'extension' => strtolower($file->getClientOriginalExtension()),
                'size' => $file->getSize(),
                'downloadable' => ($validated['document_access'] ?? 'download') === 'download',
            ]);
        }
        if (! empty($validated['external_url'])) {
            $serviceRequest->documents()->create([
                'service_request_step_id' => $step->id,
                'service_request_activity_id' => $activity->id,
                'uploaded_by' => $request->user()->id,
                'name' => ($validated['document_name'] ?? null) ?: 'Link dokumen',
                'external_url' => $validated['external_url'],
            ]);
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

    private function mapRequest(ServiceRequest $serviceRequest): array
    {
        return [
            'slug' => $serviceRequest->slug,
            'request_number' => $serviceRequest->request_number,
            'title' => $serviceRequest->title,
            'service_name' => $serviceRequest->service_name,
            'current_stage' => $serviceRequest->current_stage,
            'progress' => $serviceRequest->progress,
            'status' => $serviceRequest->status,
            'status_label' => $serviceRequest->status_label,
            'status_badge' => $serviceRequest->status_badge,
            'user' => $serviceRequest->user ? ['name' => $serviceRequest->user->name, 'email' => $serviceRequest->user->email] : null,
            'created_at' => $serviceRequest->created_at->translatedFormat('d M Y'),
            'updated_at' => $serviceRequest->updated_at->translatedFormat('d M Y H:i'),
        ];
    }

    private function mapDetail(ServiceRequest $serviceRequest): array
    {
        $currentStep = $serviceRequest->steps->firstWhere('name', $serviceRequest->current_stage);

        return [
            ...$this->mapRequest($serviceRequest),
            'awaiting_member_confirmation' => (bool) $currentStep?->completion_requested_at,
            'payment_proof' => [
                'name' => $serviceRequest->payment_proof_name,
                'url' => $serviceRequest->payment_proof_path ? route('admin.service_requests.payment-proof', $serviceRequest) : null,
                'amount' => $serviceRequest->payment_amount
                    ? (str_starts_with($serviceRequest->payment_amount, 'Rp') ? $serviceRequest->payment_amount : 'Rp '.$serviceRequest->payment_amount)
                    : null,
                'bank_name' => $serviceRequest->payment_bank_name,
                'account_name' => $serviceRequest->payment_account_name,
                'account_number' => $serviceRequest->payment_account_number,
            ],
            'user' => [
                'name' => $serviceRequest->user->name,
                'email' => $serviceRequest->user->email,
                'phone' => $serviceRequest->user->phone,
                'address' => $serviceRequest->user->address,
                'city' => $serviceRequest->user->city,
                'province' => $serviceRequest->user->province,
            ],
            'steps' => $serviceRequest->steps->map(fn (ServiceRequestStep $step) => [
                'name' => $step->name,
                'description' => $step->description,
                'status' => $step->completion_requested_at ? 'awaiting_confirmation' : $step->status,
                'status_label' => $step->completion_requested_at ? 'Menunggu Konfirmasi Member' : $step->status_label,
                'position' => $step->position,
                'estimated_completion_at' => $step->estimated_completion_at?->format('Y-m-d'),
                'activities' => $step->activities->map(fn (ServiceRequestActivity $activity) => [
                    'id' => $activity->id,
                    'message' => $activity->message,
                    'previous_status' => $activity->previous_status,
                    'new_status' => $activity->new_status,
                    'author' => $activity->user?->name ?? 'Sistem',
                    'is_admin' => $activity->user?->isAdmin() ?? false,
                    'created_at' => $activity->created_at->translatedFormat('d M Y H:i'),
                    'documents' => $activity->documents->map(fn (ServiceRequestDocument $document) => [
                        'uuid' => $document->uuid,
                        'name' => $document->name,
                        'url' => $document->external_url ?: route('admin.service_requests.documents.download', $document),
                        'is_external' => filled($document->external_url),
                        'downloadable' => (bool) $document->downloadable,
                        'created_at' => $document->created_at->translatedFormat('d M Y H:i'),
                    ]),
                ]),
            ]),
        ];
    }
}
