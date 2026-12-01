<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rental extends Model
{
    protected $fillable = [
        'user_id', 'equipment_id', 'quantity', 'start_date', 'end_date', 'status',
        'daily_rate', 'total_price', 'notes', 'staff_note', 'picked_up_at', 'returned_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'picked_up_at' => 'datetime',
        'returned_at' => 'datetime',
        'daily_rate' => 'decimal:2',
        'total_price' => 'decimal:2',
    ];

    public const MAX_DAYS = 90;

    public const STATUSES = [
        'pending' => 'Awaiting approval',
        'approved' => 'Approved',
        'active' => 'On rent',
        'returned' => 'Returned',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    /** Rentals whose period intersects [$start, $end]. */
    public function scopeOverlapping($query, $start, $end)
    {
        return $query->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start);
    }

    public static function daysBetween($start, $end): int
    {
        return \Carbon\Carbon::parse($start)->startOfDay()->diffInDays(\Carbon\Carbon::parse($end)->startOfDay()) + 1;
    }

    public function getDaysAttribute(): int
    {
        return self::daysBetween($this->start_date, $this->end_date);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'active' && $this->end_date->lt(now()->startOfDay());
    }
}
