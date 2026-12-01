<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'equipment_id', 'type', 'quantity', 'balance_after', 'reference', 'note',
    ];

    public const TYPES = [
        'in' => 'Stock in',
        'out' => 'Stock out',
        'adjust' => 'Inventory adjustment',
    ];

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }
}
