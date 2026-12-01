@if ($type === 'in')
    <span class="move-type move-in">@include('icon', ['name' => 'plus']) Stock in</span>
@elseif ($type === 'out')
    <span class="move-type move-out">@include('icon', ['name' => 'arrow-right']) Stock out</span>
@else
    <span class="move-type move-adj">@include('icon', ['name' => 'edit']) Adjustment</span>
@endif
