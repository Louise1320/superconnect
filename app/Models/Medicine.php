<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $unit
 * @property int $stock_threshold
 * @property int|null $disease_category_id
 */
#[Fillable(['name', 'unit', 'stock_threshold', 'disease_category_id'])]
class Medicine extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock_threshold' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<DiseaseCategory, $this>
     */
    public function diseaseCategory(): BelongsTo
    {
        return $this->belongsTo(DiseaseCategory::class);
    }

    /**
     * @return HasMany<MedicineBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }

    /**
     * @return HasMany<Prescription, $this>
     */
    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    /**
     * @return HasMany<DispensingRecord, $this>
     */
    public function dispensingRecords(): HasMany
    {
        return $this->hasMany(DispensingRecord::class);
    }

    public function totalStock(): int
    {
        if ($this->relationLoaded('batches')) {
            return (int) $this->batches->sum('quantity');
        }

        return (int) $this->batches()->sum('quantity');
    }

    public function nearestExpiryDate(): ?CarbonInterface
    {
        $batch = $this->relationLoaded('batches')
            ? $this->batches->where('quantity', '>', 0)->whereNotNull('expiry_date')->sortBy('expiry_date')->first()
            : $this->batches()->where('quantity', '>', 0)->whereNotNull('expiry_date')->orderBy('expiry_date')->first();

        return $batch?->expiry_date;
    }

    public function isOutOfStock(): bool
    {
        return $this->totalStock() <= 0;
    }

    public function isLowStock(): bool
    {
        $stock = $this->totalStock();

        return $stock > 0 && $stock < $this->stock_threshold;
    }

    public function isNearExpiry(int $days = 90): bool
    {
        $nearest = $this->nearestExpiryDate();

        return $nearest !== null && $nearest->lte(now()->addDays($days));
    }

    public function stockStatus(): string
    {
        if ($this->isOutOfStock()) {
            return 'out-of-stock';
        }

        if ($this->isLowStock()) {
            return 'low-stock';
        }

        return 'completed';
    }

    public function stockStatusLabel(): string
    {
        return match ($this->stockStatus()) {
            'out-of-stock' => 'Out-of-stock',
            'low-stock' => 'Low-stock',
            default => 'Available',
        };
    }

    public function inventoryStatus(): string
    {
        if ($this->isOutOfStock()) {
            return 'out-of-stock';
        }

        if ($this->isNearExpiry()) {
            return 'near-expiry';
        }

        if ($this->isLowStock()) {
            return 'low-stock';
        }

        return 'completed';
    }

    public function inventoryStatusLabel(): string
    {
        return match ($this->inventoryStatus()) {
            'out-of-stock' => 'Out-of-stock',
            'near-expiry' => 'Near-expiry',
            'low-stock' => 'Low-stock',
            default => 'Available',
        };
    }
}
