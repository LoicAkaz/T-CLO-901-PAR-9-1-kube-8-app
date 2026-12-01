{{-- Radio-pill group (no dropdown arrows). $name, $options [value => label], $value --}}
<div class="choice" role="radiogroup">
    @foreach ($options as $v => $label)
        <label>
            <input type="radio" name="{{ $name }}" value="{{ $v }}" @checked((string) old($name, $value) === (string) $v) @if ($loop->first) required @endif>
            <span>{{ $label }}</span>
        </label>
    @endforeach
</div>
