<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Advantage;
use App\Models\Blog;
use App\Models\Book;
use App\Models\Faq;
use App\Models\ManuscriptCategory;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\Testimonial;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $userCount = User::count();
        $blogCount = Blog::count();
        $bookCount = Book::count();
        $faqCount = Faq::count();
        $testimonialCount = Testimonial::count();
        $advantageCount = Advantage::count();
        $manuscriptCategoryCount = ManuscriptCategory::count();
        $serviceCount = Service::count();
        $canManageServiceRequests = $request->user()->isSuperAdmin();

        $publishedContentCount = Blog::where('status', 'published')->count()
            + Faq::where('status', 'published')->count();

        // $manuscriptDocumentCount = ManuscriptCategory::get()
        //     ->sum(fn ($category) => count($category->attached_documents ?? []));

        $contentDistribution = [
            'labels' => ['Pengguna', 'Blog', 'FAQ', 'Buku', 'Testimoni', 'Keunggulan', 'Layanan', 'Kategori Naskah'],
            'data' => [
                $userCount,
                $blogCount,
                $faqCount,
                $bookCount,
                $testimonialCount,
                $advantageCount,
                $serviceCount,
                $manuscriptCategoryCount,
            ],
        ];

        $statusOverview = [
            'labels' => ['Blog', 'FAQ'],
            'datasets' => [
                [
                    'label' => 'Terbit',
                    'data' => [
                        Blog::where('status', 'published')->count(),
                        Faq::where('status', 'published')->count(),
                    ],
                ],
                [
                    'label' => 'Arsip',
                    'data' => [
                        Blog::where('status', 'archived')->count(),
                        Faq::where('status', 'archived')->count(),
                    ],
                ],
            ],
        ];

        $monthlyActivity = $this->buildMonthlyActivity([
            User::class,
            Blog::class,
            Book::class,
            Faq::class,
            Testimonial::class,
            Advantage::class,
            Service::class,
            ManuscriptCategory::class,
        ]);

        return inertia('Admin/Dashboard/Index', [
            'dashboard' => [
                'cards' => $canManageServiceRequests ? $this->serviceRequestCards() : [],
                'charts' => [
                    'content_distribution' => $contentDistribution,
                    'status_overview' => $statusOverview,
                    'monthly_activity' => $monthlyActivity,
                ],
                'service_requests' => $canManageServiceRequests ? $this->latestServiceRequests() : [],
            ],
        ]);
    }

    private function serviceRequestCards(): array
    {
        $activeServiceRequestCount = ServiceRequest::where('status', '!=', 'completed')->count();
        $waitingReviewCount = ServiceRequest::where('status', 'pending')->count();
        $processingRequestCount = ServiceRequest::whereIn('status', ['in_review', 'revision', 'rejected'])->count();
        $completedThisMonthCount = ServiceRequest::where('status', 'completed')
            ->whereMonth('completed_at', now()->month)
            ->whereYear('completed_at', now()->year)
            ->count();

        return [
            // [
            //     'label' => 'Total Pengguna',
            //     'value' => $userCount,
            //     'icon' => 'ri-user-fill',
            //     'caption' => 'Pengguna terdaftar dalam sistem',
            // ],
            [
                'label' => 'Layanan Aktif',
                'value' => $activeServiceRequestCount,
                'icon' => 'ri-route-fill',
                'caption' => 'Pengajuan yang sedang berjalan',
            ],
            [
                'label' => 'Perlu Ditinjau',
                'value' => $waitingReviewCount,
                'icon' => 'ri-search-eye-fill',
                'caption' => 'Pengajuan baru atau dalam peninjauan',
            ],
            [
                'label' => 'Sedang Diproses',
                'value' => $processingRequestCount,
                'icon' => 'ri-loader-4-fill',
                'caption' => 'Layanan dalam proses produksi',
            ],
            [
                'label' => 'Selesai Bulan Ini',
                'value' => $completedThisMonthCount,
                'icon' => 'ri-checkbox-circle-fill',
                'caption' => 'Pengajuan yang telah selesai',
            ],
            // [
            //     'label' => 'Dokumen Naskah',
            //     'value' => $manuscriptDocumentCount,
            //     'icon' => 'ri-file-list-3-fill',
            //     'caption' => 'Dokumen terlampir pada kategori naskah',
            // ],
        ];
    }

    private function latestServiceRequests(): array
    {
        return ServiceRequest::with('user')
            ->latest('last_activity_at')
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (ServiceRequest $serviceRequest) => [
                'slug' => $serviceRequest->slug,
                'title' => $serviceRequest->title,
                'request_number' => $serviceRequest->request_number,
                'service_name' => $serviceRequest->service_name,
                'user' => $serviceRequest->user ? [
                    'name' => $serviceRequest->user->name,
                    'email' => $serviceRequest->user->email,
                ] : null,
                'current_stage' => $serviceRequest->current_stage,
                'progress' => $serviceRequest->progress,
                'status_label' => $serviceRequest->status_label,
                'status_badge' => $serviceRequest->status_badge,
                'updated_at' => $serviceRequest->updated_at->translatedFormat('d M Y H:i'),
            ])
            ->all();
    }

    private function buildMonthlyActivity(array $models): array
    {
        $start = now()->startOfMonth()->subMonths(11);
        $period = CarbonPeriod::create($start, '1 month', now()->startOfMonth());

        $labels = collect($period)
            ->map(fn (Carbon $date) => $date->translatedFormat('M Y'))
            ->values();

        $monthKeys = collect($period)
            ->map(fn (Carbon $date) => $date->format('Y-m'))
            ->values();

        $totalsByMonth = $monthKeys
            ->mapWithKeys(fn ($month) => [$month => 0]);

        foreach ($models as $model) {
            $model::query()
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month_key, COUNT(*) as total")
                ->where('created_at', '>=', $start)
                ->groupBy('month_key')
                ->pluck('total', 'month_key')
                ->each(function ($total, $monthKey) use (&$totalsByMonth) {
                    if (isset($totalsByMonth[$monthKey])) {
                        $totalsByMonth[$monthKey] += (int) $total;
                    }
                });
        }

        return [
            'labels' => $labels,
            'data' => $monthKeys->map(fn ($month) => $totalsByMonth[$month] ?? 0)->values(),
        ];
    }
}
