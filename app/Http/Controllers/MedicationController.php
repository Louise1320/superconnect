<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMedicationRequest;
use App\Http\Requests\StoreStockInRequest;
use App\Http\Requests\UpdateMedicationRequest;
use App\Models\DiseaseCategory;
use App\Models\DispensingRecord;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Services\AuditLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MedicationController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Medicine::class);

        $search = trim((string) $request->query('search', ''));

        $medicines = Medicine::query()
            ->with(['batches', 'diseaseCategory'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhereHas('batches', fn ($bq) => $bq->where('batch_no', 'like', "%{$search}%"));
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $allMedicines = Medicine::query()->with('batches')->get();

        $topDispensed = DispensingRecord::query()
            ->selectRaw('medicine_id, SUM(quantity) as total_dispensed')
            ->groupBy('medicine_id')
            ->orderByDesc('total_dispensed')
            ->with('medicine')
            ->limit(5)
            ->get();

        $currentUser = $request->user();

        return view('medications.index', [
            'medications' => $medicines,
            'diseaseCategories' => DiseaseCategory::query()->orderBy('name')->get(),
            'search' => $search,
            'topDispensed' => $topDispensed,
            'stockSummary' => [
                'available' => $allMedicines->filter(fn (Medicine $m): bool => ! $m->isOutOfStock() && ! $m->isLowStock())->count(),
                'low_stock' => $allMedicines->filter(fn (Medicine $m): bool => $m->isLowStock())->count(),
                'out_of_stock' => $allMedicines->filter(fn (Medicine $m): bool => $m->isOutOfStock())->count(),
                'near_expiry' => $allMedicines->filter(fn (Medicine $m): bool => $m->isNearExpiry(90))->count(),
            ],
            'canManage' => $currentUser !== null
                && $currentUser->assignedStationEnum()?->value === 'pharmacy'
                && $currentUser->isOnDuty(),
        ]);
    }

    public function store(StoreMedicationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Medicine::class);

        $validated = $request->validated();

        $medicine = DB::transaction(function () use ($validated): Medicine {
            $med = Medicine::query()->create([
                'name' => $validated['name'],
                'unit' => $validated['unit'],
                'stock_threshold' => (int) $validated['stock_threshold'],
                'disease_category_id' => ! empty($validated['disease_category_id']) ? (int) $validated['disease_category_id'] : null,
            ]);

            MedicineBatch::query()->create([
                'medicine_id' => $med->id,
                'batch_no' => $validated['batch_no'],
                'quantity' => (int) $validated['quantity'],
                'expiry_date' => $validated['expiry_date'] ?? null,
            ]);

            return $med;
        });

        $this->auditLogService->log(
            user: $request->user(),
            action: 'create',
            record: $medicine,
            decision: 'allow',
            reason: "Added medicine {$medicine->name} with initial batch {$validated['batch_no']}.",
            changes: $validated,
            recordTypeOverride: 'Medicine',
        );

        return redirect()
            ->route('medications.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Medicine Added',
                'message' => "{$medicine->name} added to pharmacy inventory.",
            ]);
    }

    public function update(UpdateMedicationRequest $request, Medicine $medication): RedirectResponse
    {
        Gate::authorize('update', $medication);

        $validated = $request->validated();

        DB::transaction(function () use ($medication, $validated): void {
            $medication->update([
                'name' => $validated['name'],
                'unit' => $validated['unit'],
                'stock_threshold' => (int) $validated['stock_threshold'],
                'disease_category_id' => ! empty($validated['disease_category_id']) ? (int) $validated['disease_category_id'] : null,
            ]);

            MedicineBatch::query()->updateOrCreate(
                [
                    'medicine_id' => $medication->id,
                    'batch_no' => $validated['batch_no'],
                ],
                [
                    'quantity' => (int) $validated['quantity'],
                    'expiry_date' => $validated['expiry_date'] ?? null,
                ],
            );
        });

        $this->auditLogService->log(
            user: $request->user(),
            action: 'stock_adjust',
            record: $medication,
            decision: 'allow',
            reason: "Updated stock batch {$validated['batch_no']} for {$medication->name}.",
            changes: $validated,
            recordTypeOverride: 'Medicine',
        );

        return redirect()
            ->route('medications.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Inventory Updated',
                'message' => "{$medication->name} batch inventory updated.",
            ]);
    }

    public function stockInForm(): View
    {
        Gate::authorize('create', Medicine::class);

        $medicines = Medicine::query()
            ->with(['batches' => fn ($q) => $q->orderBy('expiry_date')])
            ->orderBy('name')
            ->get();

        return view('medications.stock-in', [
            'medicines' => $medicines,
        ]);
    }

    public function storeStockIn(StoreStockInRequest $request): RedirectResponse
    {
        Gate::authorize('create', Medicine::class);

        $validated = $request->validated();
        $medicine = Medicine::query()->findOrFail((int) $validated['medicine_id']);

        $batch = DB::transaction(function () use ($medicine, $validated): MedicineBatch {
            $existing = MedicineBatch::query()
                ->where('medicine_id', $medicine->id)
                ->where('batch_no', $validated['batch_no'])
                ->first();

            if ($existing instanceof MedicineBatch) {
                $existing->increment('quantity', (int) $validated['quantity']);
                if (! empty($validated['expiry_date'])) {
                    $existing->forceFill(['expiry_date' => $validated['expiry_date']])->save();
                }

                return $existing->fresh() ?? $existing;
            }

            return MedicineBatch::query()->create([
                'medicine_id' => $medicine->id,
                'batch_no' => $validated['batch_no'],
                'quantity' => (int) $validated['quantity'],
                'expiry_date' => $validated['expiry_date'] ?? null,
            ]);
        });

        $this->auditLogService->log(
            user: $request->user(),
            action: 'stock_in',
            record: $medicine,
            decision: 'allow',
            reason: "Stocked in {$validated['quantity']} {$medicine->unit} into batch {$batch->batch_no} for {$medicine->name}.",
            changes: [
                'batch_no' => $batch->batch_no,
                'added_quantity' => (int) $validated['quantity'],
                'new_batch_quantity' => $batch->quantity,
                'expiry_date' => $validated['expiry_date'] ?? null,
            ],
            recordTypeOverride: 'Medicine',
        );

        return redirect()
            ->route('medications.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Stock-In Recorded',
                'message' => "Added {$validated['quantity']} {$medicine->unit} of {$medicine->name} (Batch {$batch->batch_no}).",
            ]);
    }
}
