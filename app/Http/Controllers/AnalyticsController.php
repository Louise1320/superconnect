<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\DescriptiveAnalyticsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __invoke(
        Request $request,
        DescriptiveAnalyticsService $analyticsService,
        AuditLogService $auditLogService,
    ): View {
        $user = $request->user();

        if ($user !== null) {
            $auditLogService->log(
                user: $user,
                action: 'view_analytics',
                decision: 'allow',
                reason: 'Viewed descriptive analytics dashboard.',
                recordTypeOverride: 'analytics',
            );
        }

        return view('analytics.index', [
            'analytics' => $analyticsService->summary(),
        ]);
    }
}
