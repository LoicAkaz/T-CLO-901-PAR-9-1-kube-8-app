<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Equipment extends Model
{
    protected $table = 'equipment';

    protected $fillable = [
        'name', 'sku', 'category', 'unit', 'quantity', 'min_quantity',
        'unit_cost', 'location', 'supplier', 'status', 'rentable', 'daily_rate', 'description',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'min_quantity' => 'integer',
        'unit_cost' => 'decimal:2',
        'daily_rate' => 'decimal:2',
        'rentable' => 'boolean',
    ];

    public const CATEGORIES = [
        'Heavy machinery',
        'Power tools',
        'Hand tools',
        'Scaffolding & formwork',
        'Lifting & handling',
        'Concrete & masonry',
        'Electrical',
        'Safety gear (PPE)',
        'Consumables',
        'Other',
    ];

    public const UNITS = ['unit', 'set', 'box', 'm', 'kg', 'bag'];

    public const STATUSES = [
        'available' => 'Available',
        'maintenance' => 'In maintenance',
        'retired' => 'Retired',
    ];

    public function movements()
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    public function rentals()
    {
        return $this->hasMany(Rental::class)->latest();
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<=', 'min_quantity')
            ->where('status', '!=', 'retired');
    }

    /** Items customers may rent: flagged rentable and in working order. */
    public function scopeRentable($query)
    {
        return $query->where('rentable', true)->where('status', 'available');
    }

    /** Icon name (see views/icon.blade.php) used on cards for this category. */
    public function getIconAttribute(): string
    {
        return [
            'Heavy machinery' => 'truck',
            'Power tools' => 'wrench',
            'Hand tools' => 'wrench',
            'Scaffolding & formwork' => 'scaffold',
            'Lifting & handling' => 'lift',
            'Concrete & masonry' => 'layers',
            'Electrical' => 'bolt',
            'Safety gear (PPE)' => 'shield',
        ][$this->category] ?? 'box';
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->status !== 'retired' && $this->quantity <= $this->min_quantity;
    }

    public function getStockValueAttribute(): float
    {
        return $this->quantity * (float) $this->unit_cost;
    }

    /**
     * Units that can still be promised for a period: what is in the depot minus what
     * is already reserved by approved (not yet collected) rentals overlapping it.
     * Units already out on rent have left the depot, so they are not in `quantity`.
     */
    public function availableBetween($start, $end, ?int $ignoreRentalId = null): int
    {
        $reserved = (int) Rental::where('equipment_id', $this->id)
            ->where('status', 'approved')
            ->when($ignoreRentalId, fn ($q) => $q->where('id', '!=', $ignoreRentalId))
            ->overlapping($start, $end)
            ->sum('quantity');

        return max(0, $this->quantity - $reserved);
    }

    /**
     * Apply a stock movement atomically and log it. Types: in, out, adjust.
     * Throws a ValidationException (field "quantity") when stock would go negative.
     */
    public function recordMovement(string $type, int $quantity, ?string $reference = null, ?string $note = null): StockMovement
    {
        return DB::transaction(function () use ($type, $quantity, $reference, $note) {
            // Lock the row so concurrent movements cannot corrupt the balance.
            $locked = static::lockForUpdate()->findOrFail($this->id);

            switch ($type) {
                case 'in':
                    $balance = $locked->quantity + $quantity;
                    break;
                case 'out':
                    if ($quantity > $locked->quantity) {
                        throw ValidationException::withMessages([
                            'quantity' => "Only {$locked->quantity} {$locked->unit}(s) in stock.",
                        ]);
                    }
                    $balance = $locked->quantity - $quantity;
                    break;
                default: // adjust: quantity is the counted stock
                    $balance = $quantity;
            }

            $locked->update(['quantity' => $balance]);
            $this->quantity = $balance;

            return StockMovement::create([
                'equipment_id' => $locked->id,
                'type' => $type,
                'quantity' => $quantity,
                'balance_after' => $balance,
                'reference' => $reference,
                'note' => $note,
            ]);
        });
    }
}
