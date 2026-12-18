<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $requests = $user->serviceRequests()->latest('last_activity_at')->latest()->get();
        $activeRequests = $requests->where('status', '!=', 'completed')->values();
        $statusCounts = $requests->countBy('status');

        return inertia('Member/Dashboard/Index', [
            'summary' => [
                'total' => $requests->count(),
                'active' => $activeRequests->count(),
                'pending' => $statusCounts->get('pending', 0),
                'processing' => $statusCounts->get('in_review', 0),
                'needs_action' => $requests->whereIn('status', ['revision', 'rejected'])->count(),
                'completed' => $statusCounts->get('completed', 0),
            ],
            'charts' => [
                'status_distribution' => [
                    'keys' => array_keys(ServiceRequest::STATUSES),
                    'labels' => array_values(ServiceRequest::STATUSES),
                    'data' => collect(array_keys(ServiceRequest::STATUSES))
                        ->map(fn (string $status) => $statusCounts->get($status, 0))
                        ->values(),
                ],
                'active_progress' => [
                    'labels' => $activeRequests->take(3)->pluck('title')->values(),
                    'data' => $activeRequests->take(3)->pluck('progress')->values(),
                ],
            ],
            'active_requests' => $activeRequests->take(3)->map(fn (ServiceRequest $serviceRequest) => $this->mapRequest($serviceRequest)),
            'notifications' => $user->serviceNotifications()->with('serviceRequest')
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn ($notification) => [
                    'id' => $notification->id,
                    'title' => $notification->title,
                    'message' => $notification->message,
                    'read_at' => $notification->read_at?->toDateTimeString(),
                    'created_at' => $notification->created_at->translatedFormat('j M Y, H:i'),
                    'service_request_slug' => $notification->serviceRequest?->slug,
                ]),
        ]);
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
            'updated_at' => $serviceRequest->updated_at->translatedFormat('j M Y, H:i'),
        ];
    }
}
