<?php

use App\Models\Service;
use App\Models\ServiceNotification;
use App\Models\ServiceRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function createPublishingService(): Service
{
    return Service::create([
        'name' => 'Penerbitan Buku', 'slug' => 'penerbitan-buku',
        'short_description' => 'Layanan penerbitan buku.', 'image' => 'services/penerbitan-buku.webp',
        'is_active' => true, 'workflow_steps' => Service::PUBLISHING_WORKFLOW_STEPS,
    ]);
}

it('creates a slugged request and copies the workflow snapshot', function () {
    $member = User::factory()->create(['role' => 'member']);
    $service = createPublishingService();
    $this->actingAs($member)->post('/member/service-requests', ['service_id' => $service->id, 'title' => 'Belajar Laravel'])
        ->assertRedirect('/member/service-requests/belajar-laravel');

    $request = ServiceRequest::with('steps')->firstOrFail();
    expect($request->slug)->toBe('belajar-laravel')->and($request->status)->toBe('pending')->and($request->progress)->toBe(0)
        ->and($request->steps)->toHaveCount(7)
        ->and($request->steps->pluck('name')->all())->toBe(['Penerimaan Naskah', 'Layout', 'Sampul', 'Sertifikat', 'ISBN/QRCBN', 'LoA', 'Finalisasi']);
});

it('adds a numeric suffix when a title slug already exists', function () {
    $member = User::factory()->create(['role' => 'member']);
    $service = createPublishingService();
    foreach ([1, 2] as $attempt) {
        $this->actingAs($member)->post('/member/service-requests', ['service_id' => $service->id, 'title' => 'Judul Buku Sama'])->assertRedirect();
    }
    expect(ServiceRequest::orderBy('id')->pluck('slug')->all())->toBe(['judul-buku-sama', 'judul-buku-sama-2']);
});

it('stores initial files and links on the first step', function () {
    Storage::fake('public');
    $member = User::factory()->create(['role' => 'member']);
    $service = createPublishingService();
    $this->actingAs($member)->post('/member/service-requests', [
        'service_id' => $service->id, 'title' => 'Naskah Dengan Lampiran',
        'documents' => [UploadedFile::fake()->create('naskah.pdf', 200, 'application/pdf')],
        'external_url' => 'https://drive.google.com/example',
    ])->assertRedirect();

    $request = ServiceRequest::with(['steps', 'documents'])->firstOrFail();
    expect($request->documents)->toHaveCount(2)
        ->and($request->documents->pluck('name')->all())->toBe(['naskah.pdf', 'Link dokumen'])
        ->and($request->documents->pluck('service_request_step_id')->unique()->all())->toBe([$request->steps->first()->id]);
});

it('stores multiple initial documents', function () {
    Storage::fake('public');
    $member = User::factory()->create(['role' => 'member']);
    $service = createPublishingService();

    $this->actingAs($member)->post('/member/service-requests', [
        'service_id' => $service->id,
        'title' => 'Beberapa Lampiran',
        'documents' => [
            UploadedFile::fake()->create('naskah.pdf', 200, 'application/pdf'),
            UploadedFile::fake()->create('lampiran.pdf', 200, 'application/pdf'),
        ],
    ])->assertRedirect();

    expect(ServiceRequest::firstOrFail()->documents()->pluck('name')->all())
        ->toBe(['naskah.pdf', 'lampiran.pdf']);
});

it('rejects initial documents whose combined size is larger than 20 MB', function () {
    Storage::fake('public');
    $member = User::factory()->create(['role' => 'member']);
    $service = createPublishingService();

    $this->actingAs($member)->post('/member/service-requests', [
        'service_id' => $service->id,
        'title' => 'Total Lampiran Terlalu Besar',
        'documents' => [
            UploadedFile::fake()->create('bagian-satu.pdf', 11 * 1024, 'application/pdf'),
            UploadedFile::fake()->create('bagian-dua.pdf', 10 * 1024, 'application/pdf'),
        ],
    ])->assertSessionHasErrors('documents');

    expect(ServiceRequest::count())->toBe(0);
});

it('rejects stage documents whose combined size is larger than 20 MB for admin and member', function (string $actor) {
    Storage::fake('public');
    $member = User::factory()->create(['role' => 'member']);
    $admin = User::factory()->create(['role' => 'super_admin']);
    $service = createPublishingService();
    $this->actingAs($member)->post('/member/service-requests', [
        'service_id' => $service->id,
        'title' => "Total Lampiran Tahap {$actor}",
    ]);
    $serviceRequest = ServiceRequest::firstOrFail();
    $documents = [
        UploadedFile::fake()->create('bagian-satu.pdf', 11 * 1024, 'application/pdf'),
        UploadedFile::fake()->create('bagian-dua.pdf', 10 * 1024, 'application/pdf'),
    ];

    if ($actor === 'admin') {
        $response = $this->actingAs($admin)->put("/admin/service-requests/{$serviceRequest->slug}", [
            'status' => 'in_review',
            'documents' => $documents,
        ]);
    } else {
        $this->actingAs($admin)->put("/admin/service-requests/{$serviceRequest->slug}", [
            'status' => 'revision',
        ]);
        $response = $this->actingAs($member)->post("/member/service-requests/{$serviceRequest->slug}/response", [
            'documents' => $documents,
        ]);
    }

    $response->assertSessionHasErrors('documents');
    expect($serviceRequest->documents()->count())->toBe(0);
})->with(['admin', 'member']);

it('stores multiple documents from admin and member stage updates', function () {
    Storage::fake('public');
    $member = User::factory()->create(['role' => 'member']);
    $admin = User::factory()->create(['role' => 'super_admin']);
    $service = createPublishingService();
    $this->actingAs($member)->post('/member/service-requests', [
        'service_id' => $service->id,
        'title' => 'Lampiran Tiap Tahap',
    ]);
    $serviceRequest = ServiceRequest::firstOrFail();

    $this->actingAs($admin)->put("/admin/service-requests/{$serviceRequest->slug}", [
        'status' => 'revision',
        'documents' => [
            UploadedFile::fake()->create('catatan-admin.pdf', 200, 'application/pdf'),
            UploadedFile::fake()->create('contoh-admin.docx', 200, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ],
    ])->assertRedirect();

    $this->actingAs($member)->post("/member/service-requests/{$serviceRequest->slug}/response", [
        'documents' => [
            UploadedFile::fake()->create('revisi-member.pdf', 200, 'application/pdf'),
            UploadedFile::fake()->create('sumber-member.zip', 200, 'application/zip'),
        ],
    ])->assertRedirect();

    expect($serviceRequest->documents()->orderBy('id')->pluck('name')->all())->toBe([
        'catatan-admin.pdf',
        'contoh-admin.docx',
        'revisi-member.pdf',
        'sumber-member.zip',
    ]);
});

it('advances a completed stage only after member confirmation', function () {
    $member = User::factory()->create(['role' => 'member']);
    $admin = User::factory()->create(['role' => 'super_admin']);
    $service = createPublishingService();
    $this->actingAs($member)->post('/member/service-requests', ['service_id' => $service->id, 'title' => 'Alur Berjenjang']);
    $request = ServiceRequest::firstOrFail();

    $this->actingAs($admin)->put("/admin/service-requests/{$request->slug}", ['status' => 'in_review'])->assertRedirect();
    $this->actingAs($admin)->put("/admin/service-requests/{$request->slug}", ['status' => 'completed', 'message' => 'Naskah diterima.'])->assertRedirect();

    $request->refresh();
    expect($request->current_stage)->toBe('Penerimaan Naskah')->and($request->status)->toBe('in_review')->and($request->progress)->toBe(0)
        ->and($request->steps()->first()->completion_requested_at)->not->toBeNull()
        ->and($request->steps()->first()->status)->toBe('in_review');

    $this->actingAs($member)->post("/member/service-requests/{$request->slug}/confirmation", [
        'decision' => 'approve',
    ])->assertRedirect();

    $request->refresh();
    expect($request->current_stage)->toBe('Layout')->and($request->status)->toBe('pending')->and($request->progress)->toBe(14)
        ->and($request->steps()->where('name', 'Penerimaan Naskah')->value('status'))->toBe('completed')
        ->and($request->notifications()->count())->toBe(3);
});

it('keeps the current stage active when member requests a correction', function () {
    $member = User::factory()->create(['role' => 'member']);
    $admin = User::factory()->create(['role' => 'super_admin']);
    $service = createPublishingService();
    $this->actingAs($member)->post('/member/service-requests', ['service_id' => $service->id, 'title' => 'Konfirmasi Ditolak']);
    $request = ServiceRequest::firstOrFail();

    $this->actingAs($admin)->put("/admin/service-requests/{$request->slug}", ['status' => 'completed'])->assertRedirect();
    $this->actingAs($member)->post("/member/service-requests/{$request->slug}/confirmation", [
        'decision' => 'revision',
    ])->assertSessionHasErrors([
        'message' => 'Catatan wajib diisi jika Anda belum menyetujui penyelesaian tahap.',
    ]);

    $this->actingAs($member)->post("/member/service-requests/{$request->slug}/confirmation", [
        'decision' => 'revision',
        'message' => 'Hasil tahap ini masih perlu diperbaiki.',
    ])->assertRedirect();

    $request->refresh();
    expect($request->current_stage)->toBe('Penerimaan Naskah')
        ->and($request->status)->toBe('in_review')
        ->and($request->progress)->toBe(0)
        ->and($request->steps()->first()->status)->toBe('in_review')
        ->and($request->steps()->first()->completion_requested_at)->toBeNull()
        ->and($request->activities()->latest('id')->first()->type)->toBe('member_stage_revision');
});

it('completes the request when member confirms its final stage', function () {
    $member = User::factory()->create(['role' => 'member']);
    $admin = User::factory()->create(['role' => 'super_admin']);
    $service = createPublishingService();
    $service->update(['workflow_steps' => [['name' => 'Finalisasi', 'description' => null]]]);
    $this->actingAs($member)->post('/member/service-requests', ['service_id' => $service->id, 'title' => 'Konfirmasi Final']);
    $request = ServiceRequest::firstOrFail();

    $this->actingAs($admin)->put("/admin/service-requests/{$request->slug}", ['status' => 'completed'])->assertRedirect();
    $this->actingAs($member)->post("/member/service-requests/{$request->slug}/confirmation", [
        'decision' => 'approve',
    ])->assertRedirect();

    $request->refresh();
    expect($request->status)->toBe('completed')
        ->and($request->progress)->toBe(100)
        ->and($request->completed_at)->not->toBeNull()
        ->and($request->steps()->first()->status)->toBe('completed');
});

it('returns revision and rejected stages to pending after a member response', function (string $requestedStatus) {
    $member = User::factory()->create(['role' => 'member']);
    $admin = User::factory()->create(['role' => 'super_admin']);
    $service = createPublishingService();
    $this->actingAs($member)->post('/member/service-requests', ['service_id' => $service->id, 'title' => "Respon {$requestedStatus}"]);
    $request = ServiceRequest::firstOrFail();

    $this->actingAs($admin)->put("/admin/service-requests/{$request->slug}", ['status' => 'in_review']);
    $this->actingAs($admin)->put("/admin/service-requests/{$request->slug}", ['status' => $requestedStatus, 'message' => 'Mohon diperbaiki.']);
    $this->actingAs($member)->post("/member/service-requests/{$request->slug}/response", ['message' => 'Sudah diperbaiki.'])->assertRedirect();

    $request->refresh();
    expect($request->status)->toBe('pending')->and($request->steps()->first()->status)->toBe('pending')
        ->and($request->activities()->latest('id')->first()->type)->toBe('member_response');
})->with(['revision', 'rejected']);

it('allows every admin review outcome directly from pending', function (string $status) {
    $member = User::factory()->create(['role' => 'member']);
    $admin = User::factory()->create(['role' => 'super_admin']);
    $service = createPublishingService();
    $this->actingAs($member)->post('/member/service-requests', ['service_id' => $service->id, 'title' => "Status {$status}"]);
    $request = ServiceRequest::firstOrFail();

    $this->actingAs($admin)->put("/admin/service-requests/{$request->slug}", ['status' => $status])->assertRedirect();

    $request->refresh();
    expect($request->status)->toBe($status === 'completed' ? 'in_review' : $status);
    if ($status === 'completed') {
        expect($request->steps()->first()->completion_requested_at)->not->toBeNull();
    }
})->with(['in_review', 'revision', 'rejected', 'completed']);

it('marks a notification as read before opening its request', function () {
    $member = User::factory()->create(['role' => 'member']);
    $service = createPublishingService();
    $this->actingAs($member)->post('/member/service-requests', ['service_id' => $service->id, 'title' => 'Notifikasi Otomatis']);
    $serviceRequest = ServiceRequest::firstOrFail();
    $notification = ServiceNotification::create([
        'user_id' => $member->id,
        'service_request_id' => $serviceRequest->id,
        'title' => 'Status diperbarui',
    ]);

    $this->actingAs($member)
        ->put("/member/notifications/{$notification->id}/open")
        ->assertRedirect("/member/service-requests/{$serviceRequest->slug}");

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('provides accurate member dashboard summaries and charts', function () {
    $member = User::factory()->create(['role' => 'member']);
    $service = createPublishingService();
    View::share('setting', Setting::create(['site_title' => 'Pustaka Riyadz']));

    foreach (['Menunggu', 'Diproses', 'Perlu Tindakan', 'Selesai'] as $title) {
        $this->actingAs($member)->post('/member/service-requests', [
            'service_id' => $service->id,
            'title' => $title,
        ]);
    }

    ServiceRequest::where('title', 'Diproses')->update(['status' => 'in_review']);
    ServiceRequest::where('title', 'Perlu Tindakan')->update(['status' => 'revision']);
    ServiceRequest::where('title', 'Selesai')->update(['status' => 'completed', 'progress' => 100]);

    $this->actingAs($member)->get('/member/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Member/Dashboard/Index')
            ->where('summary.total', 4)
            ->where('summary.active', 3)
            ->where('summary.pending', 1)
            ->where('summary.processing', 1)
            ->where('summary.needs_action', 1)
            ->where('summary.completed', 1)
            ->where('charts.status_distribution.data', [1, 1, 1, 1, 0])
            ->has('charts.active_progress.labels', 3));
});
