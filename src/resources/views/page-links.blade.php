@if ($paginator->hasPages())
    <nav class="page-links" aria-label="Pagination">
        @foreach ($paginator->onEachSide(1)->linkCollection() as $link)
            @if ($link['url'] === null)
                <span class="gap">{!! $link['label'] !!}</span>
            @elseif ($link['active'])
                <span class="current" aria-current="page">{!! $link['label'] !!}</span>
            @else
                <a href="{{ $link['url'] }}">{!! $link['label'] !!}</a>
            @endif
        @endforeach
    </nav>
@endif
