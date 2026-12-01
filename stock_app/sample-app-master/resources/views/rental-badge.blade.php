@php
    $class = [
        'pending' => 'b-low', 'approved' => 'b-info', 'active' => 'b-ok',
        'returned' => 'b-grey', 'rejected' => 'b-out', 'cancelled' => 'b-grey',
    ][$rental->status] ?? 'b-grey';
@endphp
<span class="badge {{ $class }}">{{ \App\Models\Rental::STATUSES[$rental->status] ?? $rental->status }}</span>
@if ($rental->is_overdue) <span class="badge b-out">Overdue</span> @endif
