<?php

namespace App\Http\Controllers;

use App\Models\ActionItem;
use App\Models\Communication;
use App\Models\Decision;
use App\Models\InternalNotification;
use App\Models\Partnership;
use App\Models\Policy;
use App\Models\Program;
use App\Models\Risk;
use App\Models\Stakeholder;
use App\Services\AnalyticsService;
use App\Services\NetworkAnalysisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        AnalyticsService $analyticsService,
        NetworkAnalysisService $networkService
    ): View {
        $user = $request->user()->load('role', 'stakeholder');
        $summary = $analyticsService->getDashboardSummary();
        $network = $networkService->analyze('active');

        $stats = [
            'stakeholders_verified' => Stakeholder::where('status', 'verified')->count(),
            'stakeholders_total' => Stakeholder::count(),
            'partnerships_active' => Partnership::where('status', Partnership::STATUS_ACTIVE)->count(),
            'partnerships_pending' => Partnership::whereIn('status', [
                Partnership::STATUS_SUBMITTED,
                Partnership::STATUS_UNDER_REVIEW,
                Partnership::STATUS_PENDING_APPROVALS,
            ])->count(),
            'programs_active' => Program::where('status', 'active')->count(),
            'policies_active' => Policy::where('status', 'active')->count(),
            'risks_open' => Risk::whereIn('status', ['open', 'mitigating'])->count(),
            'decisions_total' => Decision::count(),
        ];

        $pendingPartnerships = Partnership::with('proposer', 'parties')
            ->whereIn('status', [
                Partnership::STATUS_SUBMITTED,
                Partnership::STATUS_UNDER_REVIEW,
                Partnership::STATUS_PENDING_APPROVALS,
                Partnership::STATUS_REVISION_REQUESTED,
            ])
            ->latest()
            ->take(6)
            ->get();

        $myActionItems = ActionItem::with(['decision.program', 'owner'])
            ->when($user->stakeholder_id && $user->isOperationalPartner(), fn ($q) => $q->where('owner_id', $user->stakeholder_id))
            ->orderBy('due_at')
            ->take(5)
            ->get();

        $notifications = InternalNotification::where('user_id', $user->id)
            ->latest()
            ->take(6)
            ->get();

        $recentAnnouncements = Communication::with('user')
            ->orderByDesc('pinned')
            ->latest()
            ->take(4)
            ->get();

        $programs = Program::with(['partnership', 'lead', 'allocations.latestProgress'])->latest()->get();

        return view('dashboard.index', compact(
            'user',
            'summary',
            'network',
            'stats',
            'pendingPartnerships',
            'myActionItems',
            'notifications',
            'recentAnnouncements',
            'programs'
        ));
    }

    public function markNotificationRead(Request $request, InternalNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->update(['read_at' => now()]);

        return $notification->link ? redirect($notification->link) : back();
    }
}
