@props(['name', 'checked' => false])

<label class="flex min-h-11 items-center gap-2.5 text-[15px]">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) {{ $attributes }}>
    {{ $slot }}
</label>
