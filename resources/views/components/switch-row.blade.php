{{-- Form içindeki açma kapama satırı --}}
@props(['name', 'checked' => false, 'sub' => null])

<label class="flex items-center justify-between gap-5">
    <span>
        <strong class="block font-[650]">{{ $slot }}</strong>
        @if($sub)
            <span class="text-[15px] text-muted">{{ $sub }}</span>
        @endif
    </span>
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" role="switch" name="{{ $name }}" value="1" class="switch" @checked(old($name, $checked))>
</label>
