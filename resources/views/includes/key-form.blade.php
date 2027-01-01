{{-- Anahtar girme alanı; kart içinde kullanılır --}}
@php $keyError = session('invalid_code_error') ?? $errors->first('code'); @endphp

<form method="POST" action="{{ route('customer.check-code') }}" data-once>
    @csrf
    <label for="code" class="display mb-3.5 block {{ $stacked ?? false ? 'text-2xl' : 'text-[21px]' }}">{{ $stacked ?? false ? __('Enter your key') : __('Your key') }}</label>
    <div class="flex flex-col gap-3 {{ $stacked ?? false ? '' : 'sm:flex-row' }}">
        <input id="code" name="code" type="text" value="{{ old('code') }}" placeholder="XXXX-9C41F07A2BD85E6310" required maxlength="100" autocomplete="off" autocapitalize="characters" spellcheck="false"
            aria-describedby="code-hint" @if($keyError) aria-invalid="true" @endif class="key-input">
        <button type="submit" class="btn btn-primary min-h-[60px] px-7 text-[17px]">{{ __('Open the game') }}<x-icon name="arrow" /></button>
    </div>
    <p id="code-hint" class="mt-3.5 text-[15px] {{ $keyError ? 'font-[680] text-coral' : 'text-muted' }}" @if($keyError) role="alert" @endif>{{ $keyError ?: __('Paste the code exactly as your seller sent it.') }}</p>
</form>
