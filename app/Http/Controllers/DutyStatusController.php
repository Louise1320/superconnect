<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DutyStatusController extends Controller
{
    public function __invoke(Request $request, AuditLogService $auditLogService): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $user->isAccountActive()) {
            $auditLogService->log(
                user: $user,
                action: 'access_denied',
                record: $user,
                decision: 'deny',
                reason: 'Inactive account cannot toggle duty status.',
                request: $request,
                recordTypeOverride: 'User',
            );

            abort(403, 'Account is deactivated.');
        }

        $nextStatus = $user->isOnDuty() ? 'off_duty' : 'on_duty';

        $user->forceFill([
            'duty_status' => $nextStatus,
        ])->save();

        $statusLabel = $user->isOnDuty() ? 'On Duty' : 'Off Duty';

        $auditLogService->log(
            user: $user,
            action: 'duty_toggle',
            record: $user,
            decision: 'allow',
            reason: "Toggled duty_status to {$nextStatus}.",
            changes: ['duty_status' => $nextStatus],
            recordTypeOverride: 'User',
        );

        return back()->with('toast', [
            'type' => $user->isOnDuty() ? 'success' : 'info',
            'title' => 'Duty Status Updated',
            'message' => "You are now marked as {$statusLabel} at {$user->stationLabel()}.",
        ]);
    }
}
