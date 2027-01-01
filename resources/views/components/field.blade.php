{{-- Etiketli form alanı. Eski değer ve hata kendiliğinden gösterilir; select için options verilir. --}}
@props(['label', 'name', 'value' => null, 'type' => 'text', 'hint' => null, 'mono' => false, 'rows' => null, 'options' => null])

@php
    $id = 'f-'.$name;
    $error = $errors->first($name);
    $value = $type === 'password' ? $value : old($name, $value);
    $described = $error || $hint ? $id.'-hint' : null;
    $attributes = $attributes
        ->class(['input', 'font-mono !text-sm' => $mono])
        ->merge(array_filter(['id' => $id, 'name' => $name, 'aria-describedby' => $described, 'aria-invalid' => $error ? 'true' : null]));
@endphp

<div class="flex min-w-0 flex-col gap-2">
    <label for="{{ $id }}" class="label">{{ $label }}</label>
    @if($options !== null)
        <select {{ $attributes }}>
            @foreach($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $key === (string) $value)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif($rows)
        <textarea {{ $attributes->merge(['rows' => $rows]) }}>{{ $value }}</textarea>
    @else
        <input type="{{ $type }}" value="{{ $value }}" {{ $attributes }}>
    @endif
    @if($described)
        <p id="{{ $described }}" class="hint {{ $error ? '!text-coral' : '' }}">{{ $error ?: $hint }}</p>
    @endif
</div>
