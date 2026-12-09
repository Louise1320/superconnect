<?php

namespace App\Services;

use App\Enums\RecordSensitivity;
use App\Enums\Station;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\AbacSetting;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\LabRequest;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AbacService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly AbacSettingsService $settingsService,
    ) {}

    /**
     * Evaluate ABAC rules across User, Record, Visit, and Environment attributes.
     *
     * @param  array{time?: Carbon, ip?: string, log?: bool, request?: Request, target_role?: string}  $environment
     */
    public function evaluate(
        User $user,
        string $action,
        ?object $record = null,
        array $environment = [],
    ): AbacDecision {
        $decision = $this->computeDecision($user, $action, $record, $environment);

        $shouldLog = $environment['log'] ?? true;
        if ($shouldLog) {
            $modelRecord = $record instanceof Model ? $record : null;

            $this->auditLogService->logDecision(
                user: $user,
                action: $action,
                decision: $decision,
                record: $modelRecord,
                recordTypeOverride: null,
                request: $environment['request'] ?? null,
            );
        }

        return $decision;
    }

    /**
     * Pure ABAC decision without side effects.
     *
     * @param  array{time?: Carbon, ip?: string, log?: bool, request?: Request, target_role?: string}  $environment
     */
    public function computeDecision(
        User $user,
        string $action,
        ?object $record = null,
        array $environment = [],
    ): AbacDecision {
        $settings = $this->settingsService->current();

        // 1. User attribute check: is_active must be true
        if (! $user->isAccountActive()) {
            return AbacDecision::deny('Account is inactive or deactivated; active account required.');
        }

        // 2. Environment attribute checks: IP/terminal and operating hours
        $clientIp = $environment['ip'] ?? (app()->runningInConsole() ? '127.0.0.1' : request()->ip());

        if ($settings->enforce_ip_restriction) {
            if ($user->allowed_ip !== null && $user->allowed_ip !== '' && $clientIp !== $user->allowed_ip) {
                return AbacDecision::deny("Terminal IP {$clientIp} is not authorized for this user.");
            }

            $allowedIps = $this->settingsService->allowedTerminalIps();
            if (count($allowedIps) > 0 && ! in_array($clientIp, $allowedIps, true)) {
                return AbacDecision::deny("Terminal IP {$clientIp} is outside authorized clinic terminals.");
            }
        }

        if ($settings->enforce_clinic_hours && ! $user->isAdmin()) {
            $now = $environment['time'] ?? now();
            if ($now->hour < $settings->allowed_start_hour || $now->hour >= $settings->allowed_end_hour) {
                return AbacDecision::deny(
                    "Access denied outside allowed clinic hours ({$settings->allowed_start_hour}:00–{$settings->allowed_end_hour}:00)."
                );
            }
        }

        // 3. System-level / Admin resource actions
        if (in_array($action, ['view_admin_analytics', 'view_audit_logs', 'manage_users', 'manage_abac_settings'], true)) {
            return $user->isAdmin()
                ? AbacDecision::allow('Administrator authorized for aggregated analytics and governance.')
                : AbacDecision::deny('Only system administrators may access governance and analytics.');
        }

        if ($action === 'view_descriptive_analytics') {
            if ($user->isAdmin()) {
                return AbacDecision::allow('Administrator authorized for descriptive analytics.');
            }

            if ($user->roleEnum() === UserRole::Doctor) {
                return $this->passesDutyCheck($user, $settings)
                    ? AbacDecision::allow('On-duty Doctor authorized for descriptive analytics.')
                    : AbacDecision::deny('Doctor must be on_duty to view descriptive analytics.');
            }

            return AbacDecision::deny('Descriptive analytics is restricted to Administrators and Doctors.');
        }

        // Role dashboard access check
        if ($action === 'access_role_dashboard') {
            $targetRole = $environment['target_role'] ?? null;

            return $targetRole !== null && $user->role === $targetRole
                ? AbacDecision::allow("User role '{$user->role}' authorized for its dashboard.")
                : AbacDecision::deny("Role '{$user->role}' cannot access '{$targetRole}' dashboard.");
        }

        // 4. Visit record rules (User + Record + Visit attributes)
        if ($record instanceof Visit) {
            return $this->evaluateVisit($user, $action, $record, $settings);
        }

        // 5. Patient record rules
        if ($record instanceof Patient) {
            return $this->evaluatePatient($user, $action, $record, $settings);
        }

        // 6. Consultation rules
        if ($record instanceof Consultation) {
            return $this->evaluateConsultation($user, $action, $record, $settings);
        }

        // 7. LabRequest rules
        if ($record instanceof LabRequest) {
            return $this->evaluateLabRequest($user, $action, $record, $settings);
        }

        // 8. Prescription rules
        if ($record instanceof Prescription) {
            return $this->evaluatePrescription($user, $action, $record, $settings);
        }

        // 9. Medicine inventory rules
        if ($record instanceof Medicine) {
            return $this->evaluateMedicine($user, $action, $settings);
        }

        // 10. AuditLog record rules
        if ($record instanceof AuditLog) {
            return $user->isAdmin()
                ? AbacDecision::allow('Administrator authorized to inspect audit logs.')
                : AbacDecision::deny('Only system administrators may inspect audit logs.');
        }

        // 11. Collection / station workspace checks
        return $this->evaluateCollectionAction($user, $action, $settings);
    }

    private function passesDutyCheck(User $user, AbacSetting $settings): bool
    {
        if (! $settings->enforce_duty_status) {
            return true;
        }

        return $user->isOnDuty();
    }

    private function evaluateVisit(User $user, string $action, Visit $visit, AbacSetting $settings): AbacDecision
    {
        // Admin sees aggregated data only, NOT clinical visit details by default
        if ($user->isAdmin() && $settings->deny_admin_clinical_details) {
            return AbacDecision::deny('Administrators view aggregated metrics only and cannot access clinical visit details.');
        }

        if (! $user->isAdmin() && ! $this->passesDutyCheck($user, $settings)) {
            return AbacDecision::deny('User duty_status is off_duty. Toggle On Duty to access visit records.');
        }

        // Continuity of care: Doctor at 'doctor' station (on duty) can view completed previous visits of the patient
        if ($action === 'view_continuity') {
            if (! $settings->allow_doctor_continuity_of_care) {
                return AbacDecision::deny('Doctor continuity-of-care history viewing is disabled in ABAC policy settings.');
            }

            if ($user->roleEnum() !== UserRole::Doctor) {
                return AbacDecision::deny('Only physicians may access historical visits for continuity of care.');
            }

            if ($visit->statusEnum() !== VisitStatus::Completed) {
                return AbacDecision::deny('Continuity-of-care view applies only to completed historical visits.');
            }

            $hasActiveDoctorVisit = Visit::query()
                ->where('patient_id', $visit->patient_id)
                ->where('current_station', Station::Doctor->value)
                ->where('status', '!=', VisitStatus::Completed->value)
                ->exists();

            return $hasActiveDoctorVisit
                ? AbacDecision::allow('Doctor authorized to view completed previous visit for continuity of care.')
                : AbacDecision::deny('Patient does not currently have an active visit at the doctor station.');
        }

        $userStation = $user->assignedStationEnum();
        if ($userStation === null) {
            if ($user->isAdmin() && ! $settings->deny_admin_clinical_details) {
                return AbacDecision::allow('Admin clinical view permitted by ABAC policy setting.');
            }

            return AbacDecision::deny('User has no assigned clinical station.');
        }

        $visitStation = $visit->currentStationEnum();
        $visitStatus = $visit->statusEnum();

        // Completed visits cannot be modified at any clinical station
        if ($visitStation === Station::Completed || $visitStatus === VisitStatus::Completed) {
            if ($action === 'print_slip' && $user->roleEnum() === UserRole::Registration) {
                return AbacDecision::allow('Registration may reprint completed visit slip summary.');
            }

            return AbacDecision::deny('Visit is already completed and locked from clinical station edits.');
        }

        // Core ABAC station lock: ONLY personnel at the visit's CURRENT station can view or update
        if ($userStation !== $visitStation) {
            return AbacDecision::deny(
                "Visit is currently at '{$visitStation->value}', which does not match your assigned station '{$userStation->value}'."
            );
        }

        if ($visit->sensitivityEnum() === RecordSensitivity::Restricted && ! in_array($user->roleEnum(), [
            UserRole::Registration,
            UserRole::Philhealth,
            UserRole::Nurse,
            UserRole::Doctor,
            UserRole::Laboratory,
            UserRole::Pharmacy,
        ], true)) {
            return AbacDecision::deny('Restricted sensitivity visit requires authorized station personnel.');
        }

        return AbacDecision::allow(
            "User station '{$userStation->value}' matches visit current_station '{$visitStation->value}'."
        );
    }

    private function evaluatePatient(User $user, string $action, Patient $patient, AbacSetting $settings): AbacDecision
    {
        if ($user->isAdmin() && $settings->deny_admin_clinical_details) {
            return AbacDecision::deny('Administrators do not access individual patient records by default.');
        }

        if (! $user->isAdmin() && ! $this->passesDutyCheck($user, $settings)) {
            return AbacDecision::deny('User must be on_duty to access patient records.');
        }

        if (in_array($action, ['create', 'update'], true)) {
            return $user->assignedStationEnum() === Station::Registration
                ? AbacDecision::allow('Registration personnel on duty may register or update patient demographics.')
                : AbacDecision::deny('Only on-duty Registration personnel may create or edit patient profiles.');
        }

        $userStation = $user->assignedStationEnum();
        if ($userStation === Station::Registration) {
            return AbacDecision::allow('On-duty Registration staff may view patient records.');
        }

        if ($userStation !== null) {
            $hasVisitAtStation = $patient->visits()
                ->where('current_station', $userStation->value)
                ->where('status', '!=', VisitStatus::Completed->value)
                ->exists();

            if ($hasVisitAtStation) {
                return AbacDecision::allow("Patient has an active visit at '{$userStation->value}'.");
            }
        }

        return AbacDecision::deny('Patient does not have an active visit at your assigned station.');
    }

    private function evaluateConsultation(User $user, string $action, Consultation $consultation, AbacSetting $settings): AbacDecision
    {
        if ($user->isAdmin() && $settings->deny_admin_clinical_details) {
            return AbacDecision::deny('Administrators cannot view diagnosis or treatment details by default.');
        }

        if (! $this->passesDutyCheck($user, $settings)) {
            return AbacDecision::deny('User must be on_duty to access consultation records.');
        }

        if ($user->roleEnum() !== UserRole::Doctor) {
            return AbacDecision::deny('Only physicians may access consultation diagnosis and treatment details.');
        }

        $visit = $consultation->visit;
        if (! $visit instanceof Visit) {
            return AbacDecision::deny('Consultation has no associated visit.');
        }

        if ($visit->currentStationEnum() === Station::Doctor && $visit->statusEnum() !== VisitStatus::Completed) {
            return AbacDecision::allow('Doctor authorized to view/update consultation at doctor station.');
        }

        if ($action === 'view' && $visit->statusEnum() === VisitStatus::Completed) {
            return $this->evaluateVisit($user, 'view_continuity', $visit, $settings);
        }

        return AbacDecision::deny("Consultation is locked while visit is at '{$visit->current_station}'.");
    }

    private function evaluateLabRequest(User $user, string $action, LabRequest $labRequest, AbacSetting $settings): AbacDecision
    {
        if ($user->isAdmin() && $settings->deny_admin_clinical_details) {
            return AbacDecision::deny('Administrators cannot access clinical laboratory requests or results.');
        }

        if (! $this->passesDutyCheck($user, $settings)) {
            return AbacDecision::deny('User must be on_duty to access laboratory requests.');
        }

        $visit = $labRequest->visit;
        if (! $visit instanceof Visit) {
            return AbacDecision::deny('Lab request has no associated visit.');
        }

        $userStation = $user->assignedStationEnum();
        $visitStation = $visit->currentStationEnum();

        if ($action === 'create') {
            return $userStation === Station::Doctor && $visitStation === Station::Doctor
                ? AbacDecision::allow('On-duty Doctor may request laboratory tests at doctor station.')
                : AbacDecision::deny('Only an on-duty Doctor at the doctor station may create lab requests.');
        }

        if (in_array($action, ['update', 'encode_result'], true)) {
            return $userStation === Station::Laboratory && $visitStation === Station::Laboratory
                ? AbacDecision::allow('On-duty Laboratory staff may encode results while visit is at laboratory station.')
                : AbacDecision::deny('Only on-duty Laboratory staff at the laboratory station may encode lab results.');
        }

        if ($userStation === $visitStation && in_array($userStation, [Station::Doctor, Station::Laboratory, Station::Pharmacy], true)) {
            return AbacDecision::allow("Authorized at active station '{$visitStation->value}'.");
        }

        return AbacDecision::deny("Lab request is only accessible at visit's current station ('{$visitStation->value}').");
    }

    private function evaluatePrescription(User $user, string $action, Prescription $prescription, AbacSetting $settings): AbacDecision
    {
        if ($user->isAdmin() && $settings->deny_admin_clinical_details) {
            return AbacDecision::deny('Administrators cannot access patient prescriptions.');
        }

        if (! $this->passesDutyCheck($user, $settings)) {
            return AbacDecision::deny('User must be on_duty to access prescriptions.');
        }

        $visit = $prescription->visit;
        if (! $visit instanceof Visit) {
            return AbacDecision::deny('Prescription has no associated visit.');
        }

        $userStation = $user->assignedStationEnum();
        $visitStation = $visit->currentStationEnum();

        if ($action === 'create') {
            return $userStation === Station::Doctor && $visitStation === Station::Doctor
                ? AbacDecision::allow('On-duty Doctor may write prescriptions while visit is at doctor station.')
                : AbacDecision::deny('Only an on-duty Doctor at the doctor station may prescribe.');
        }

        if (in_array($action, ['view', 'dispense', 'update'], true)) {
            if ($userStation === Station::Pharmacy && $visitStation === Station::Pharmacy && $visit->statusEnum() !== VisitStatus::Completed) {
                return AbacDecision::allow('On-duty Pharmacist authorized while visit current_station is pharmacy.');
            }

            if ($action === 'view' && $userStation === Station::Doctor && $visitStation === Station::Doctor) {
                return AbacDecision::allow('On-duty Doctor may review prescriptions at doctor station.');
            }

            return AbacDecision::deny(
                "Prescription access denied: user station '{$userStation?->value}', visit current_station '{$visitStation->value}'."
            );
        }

        return AbacDecision::deny('Action not permitted on prescription.');
    }

    private function evaluateMedicine(User $user, string $action, AbacSetting $settings): AbacDecision
    {
        if ($user->isAdmin() && $action === 'view') {
            return AbacDecision::allow('Administrator may view medication inventory counts.');
        }

        if (! $this->passesDutyCheck($user, $settings)) {
            return AbacDecision::deny('User must be on_duty to access pharmacy inventory.');
        }

        if (in_array($action, ['create', 'update', 'adjust_stock'], true)) {
            return $user->assignedStationEnum() === Station::Pharmacy
                ? AbacDecision::allow('On-duty Pharmacy staff may manage medicine inventory.')
                : AbacDecision::deny('Only on-duty Pharmacy staff may modify medicine stock.');
        }

        if (in_array($user->assignedStationEnum(), [Station::Pharmacy, Station::Doctor], true)) {
            return AbacDecision::allow('Clinical/Pharmacy staff may view medicine catalog.');
        }

        return AbacDecision::deny('Medicine inventory access is restricted to Pharmacy, Doctor, and Admin.');
    }

    private function evaluateCollectionAction(User $user, string $action, AbacSetting $settings): AbacDecision
    {
        if ($action === 'create_visit' || $action === 'create_patient') {
            if ($user->isAdmin()) {
                return AbacDecision::deny('Administrators cannot register clinical visits.');
            }

            if (! $this->passesDutyCheck($user, $settings)) {
                return AbacDecision::deny('Must be on_duty to register patients or visits.');
            }

            return $user->assignedStationEnum() === Station::Registration
                ? AbacDecision::allow('On-duty Registration staff authorized to create visits.')
                : AbacDecision::deny('Only Registration station staff may initiate a new visit.');
        }

        if ($action === 'view_station_queue') {
            if ($user->isAdmin()) {
                return AbacDecision::deny('Administrators view aggregated dashboard metrics rather than station clinical queues.');
            }

            if (! $this->passesDutyCheck($user, $settings)) {
                return AbacDecision::deny('Toggle On Duty to view and process your station queue.');
            }

            return $user->assignedStationEnum() !== null
                ? AbacDecision::allow('On-duty staff authorized for their assigned station queue.')
                : AbacDecision::deny('No assigned clinical station.');
        }

        return AbacDecision::deny("Action '{$action}' is not authorized.");
    }
}
