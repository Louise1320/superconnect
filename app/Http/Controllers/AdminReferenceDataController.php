<?php

namespace App\Http\Controllers;

use App\Models\DiseaseCategory;
use App\Models\LabService;
use App\Models\Medicine;
use App\Services\AuditLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminReferenceDataController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        Gate::authorize('manage-users');

        return view('admin.reference-data.index', [
            'diseaseCategories' => DiseaseCategory::query()
                ->withCount(['medicines', 'consultations'])
                ->with('medicines')
                ->orderBy('name')
                ->get(),
            'labServices' => LabService::query()
                ->withCount('labRequests')
                ->orderBy('code')
                ->get(),
            'medicines' => Medicine::query()
                ->with(['diseaseCategory', 'batches'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeDiseaseCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:disease_categories,name'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:disease_categories,slug'],
        ]);

        $slug = ! empty($validated['slug']) ? Str::slug((string) $validated['slug']) : Str::slug((string) $validated['name']);
        $category = DiseaseCategory::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
        ]);

        $this->auditLogService->log(
            user: $request->user(),
            action: 'create',
            record: $category,
            decision: 'allow',
            reason: "Created disease category '{$category->name}'.",
            changes: ['name' => $category->name, 'slug' => $category->slug],
            recordTypeOverride: 'DiseaseCategory',
        );

        return redirect()
            ->route('admin.reference-data.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Disease Category Created',
                'message' => "{$category->name} added to reference data.",
            ]);
    }

    public function updateDiseaseCategory(Request $request, DiseaseCategory $diseaseCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('disease_categories', 'name')->ignore($diseaseCategory->id)],
            'slug' => ['nullable', 'string', 'max:100', Rule::unique('disease_categories', 'slug')->ignore($diseaseCategory->id)],
        ]);

        $slug = ! empty($validated['slug']) ? Str::slug((string) $validated['slug']) : Str::slug((string) $validated['name']);
        $diseaseCategory->update([
            'name' => $validated['name'],
            'slug' => $slug,
        ]);

        $this->auditLogService->log(
            user: $request->user(),
            action: 'update',
            record: $diseaseCategory,
            decision: 'allow',
            reason: "Updated disease category '{$diseaseCategory->name}'.",
            changes: ['name' => $diseaseCategory->name, 'slug' => $diseaseCategory->slug],
            recordTypeOverride: 'DiseaseCategory',
        );

        return redirect()
            ->route('admin.reference-data.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Disease Category Updated',
                'message' => "{$diseaseCategory->name} updated.",
            ]);
    }

    public function destroyDiseaseCategory(Request $request, DiseaseCategory $diseaseCategory): RedirectResponse
    {
        $name = $diseaseCategory->name;
        $this->auditLogService->log(
            user: $request->user(),
            action: 'delete',
            record: $diseaseCategory,
            decision: 'allow',
            reason: "Deleted disease category '{$name}'.",
            recordTypeOverride: 'DiseaseCategory',
        );

        $diseaseCategory->delete();

        return redirect()
            ->route('admin.reference-data.index')
            ->with('toast', [
                'type' => 'info',
                'title' => 'Disease Category Removed',
                'message' => "{$name} removed.",
            ]);
    }

    public function storeLabService(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:lab_services,code'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:80'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $service = LabService::query()->create([
            'code' => Str::upper((string) $validated['code']),
            'name' => $validated['name'],
            'category' => $validated['category'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $this->auditLogService->log(
            user: $request->user(),
            action: 'create',
            record: $service,
            decision: 'allow',
            reason: "Created lab service {$service->code} ({$service->name}).",
            changes: ['code' => $service->code, 'name' => $service->name],
            recordTypeOverride: 'LabService',
        );

        return redirect()
            ->route('admin.reference-data.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Lab Service Created',
                'message' => "{$service->code} — {$service->name} added.",
            ]);
    }

    public function updateLabService(Request $request, LabService $labService): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('lab_services', 'code')->ignore($labService->id)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:80'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $labService->update([
            'code' => Str::upper((string) $validated['code']),
            'name' => $validated['name'],
            'category' => $validated['category'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        $this->auditLogService->log(
            user: $request->user(),
            action: 'update',
            record: $labService,
            decision: 'allow',
            reason: "Updated lab service {$labService->code}.",
            changes: ['code' => $labService->code, 'is_active' => $labService->is_active],
            recordTypeOverride: 'LabService',
        );

        return redirect()
            ->route('admin.reference-data.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Lab Service Updated',
                'message' => "{$labService->code} — {$labService->name} updated.",
            ]);
    }

    public function destroyLabService(Request $request, LabService $labService): RedirectResponse
    {
        $label = "{$labService->code} — {$labService->name}";

        $this->auditLogService->log(
            user: $request->user(),
            action: 'delete',
            record: $labService,
            decision: 'allow',
            reason: "Deleted lab service {$label}.",
            recordTypeOverride: 'LabService',
        );

        $labService->delete();

        return redirect()
            ->route('admin.reference-data.index')
            ->with('toast', [
                'type' => 'info',
                'title' => 'Lab Service Removed',
                'message' => "{$label} removed.",
            ]);
    }

    public function storeMedicine(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:32'],
            'stock_threshold' => ['required', 'integer', 'min:0', 'max:10000'],
            'disease_category_id' => ['nullable', 'integer', 'exists:disease_categories,id'],
        ]);

        $medicine = Medicine::query()->create([
            'name' => $validated['name'],
            'unit' => $validated['unit'],
            'stock_threshold' => (int) $validated['stock_threshold'],
            'disease_category_id' => ! empty($validated['disease_category_id']) ? (int) $validated['disease_category_id'] : null,
        ]);

        $this->auditLogService->log(
            user: $request->user(),
            action: 'create',
            record: $medicine,
            decision: 'allow',
            reason: "Admin created medicine '{$medicine->name}' (threshold {$medicine->stock_threshold}).",
            changes: $validated,
            recordTypeOverride: 'Medicine',
        );

        return redirect()
            ->route('admin.reference-data.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Medicine Created',
                'message' => "{$medicine->name} added to reference catalog.",
            ]);
    }

    public function updateMedicine(Request $request, Medicine $medicine): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:32'],
            'stock_threshold' => ['required', 'integer', 'min:0', 'max:10000'],
            'disease_category_id' => ['nullable', 'integer', 'exists:disease_categories,id'],
        ]);

        $medicine->update([
            'name' => $validated['name'],
            'unit' => $validated['unit'],
            'stock_threshold' => (int) $validated['stock_threshold'],
            'disease_category_id' => ! empty($validated['disease_category_id']) ? (int) $validated['disease_category_id'] : null,
        ]);

        $this->auditLogService->log(
            user: $request->user(),
            action: 'update',
            record: $medicine,
            decision: 'allow',
            reason: "Admin updated medicine '{$medicine->name}' threshold/group.",
            changes: $validated,
            recordTypeOverride: 'Medicine',
        );

        return redirect()
            ->route('admin.reference-data.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Medicine Updated',
                'message' => "{$medicine->name} updated.",
            ]);
    }

    public function destroyMedicine(Request $request, Medicine $medicine): RedirectResponse
    {
        $name = $medicine->name;

        $this->auditLogService->log(
            user: $request->user(),
            action: 'delete',
            record: $medicine,
            decision: 'allow',
            reason: "Admin removed medicine '{$name}'.",
            recordTypeOverride: 'Medicine',
        );

        $medicine->delete();

        return redirect()
            ->route('admin.reference-data.index')
            ->with('toast', [
                'type' => 'info',
                'title' => 'Medicine Removed',
                'message' => "{$name} removed.",
            ]);
    }

    public function updateCategoryMapping(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'disease_category_id' => ['required', 'integer', 'exists:disease_categories,id'],
            'medicine_ids' => ['nullable', 'array'],
            'medicine_ids.*' => ['integer', 'exists:medicines,id'],
        ]);

        $category = DiseaseCategory::query()->findOrFail((int) $validated['disease_category_id']);
        $selectedIds = array_map('intval', $validated['medicine_ids'] ?? []);

        DB::transaction(function () use ($category, $selectedIds): void {
            Medicine::query()
                ->where('disease_category_id', $category->id)
                ->when(count($selectedIds) > 0, fn ($q) => $q->whereNotIn('id', $selectedIds))
                ->update(['disease_category_id' => null]);

            if (count($selectedIds) > 0) {
                Medicine::query()
                    ->whereIn('id', $selectedIds)
                    ->update(['disease_category_id' => $category->id]);
            }
        });

        $this->auditLogService->log(
            user: $request->user(),
            action: 'update',
            record: $category,
            decision: 'allow',
            reason: 'Mapped '.count($selectedIds)." medicine(s) to disease category '{$category->name}'.",
            changes: ['disease_category_id' => $category->id, 'medicine_ids' => $selectedIds],
            recordTypeOverride: 'DiseaseCategoryMapping',
        );

        return redirect()
            ->route('admin.reference-data.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Medicine Mapping Updated',
                'message' => "Updated medicine group mapping for {$category->name}.",
            ]);
    }
}
