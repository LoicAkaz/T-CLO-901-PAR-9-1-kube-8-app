@if ($item->status === 'retired')
    <span class="badge b-grey">Retired</span>
@elseif ($item->quantity === 0)
    <span class="badge b-out">Out of stock</span>
@elseif ($item->is_low_stock)
    <span class="badge b-low">Low stock</span>
@elseif ($item->status === 'maintenance')
    <span class="badge b-low">In maintenance</span>
@else
    <span class="badge b-ok">In stock</span>
@endif
