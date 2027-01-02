{{-- Anahtar girme alanı. stacked: düğme alanın altında --}}
@php $keyError = session('invalid_code_error') ?? $errors->first('code'); @endphp

<form method="POST" action="{{ route('customer.check-code') }}" data-once>
    @csrf
    <label for="code" class="display mb-3.5 block {{ $stacked ?? false ? 'text-2xl' : 'text-[21px]' }}">{{ $stacked ?? false ? __('Enter your key') : __('Your key') }}</label>
    <div @class(['key-bar', 'is-stacked' => $stacked ?? false])>
        <input id="code" name="code" type="text" value="{{ old('code') }}" placeholder="XXXX-9C41F07A2BD85E6310" required maxlength="100" autocomplete="off" autocapitalize="characters" spellcheck="false"
            aria-describedby="code-hint" @if($keyError) aria-invalid="true" @endif class="key-input">
        <button type="submit" class="btn btn-primary key-button">{{ __('Open the game') }}<x-icon name="arrow" /></button>
    </div>
    <p id="code-hint" @class(['key-hint', 'is-error' => $keyError]) @if($keyError) role="alert" @endif>{{ $keyError ?: __('Paste the code exactly as your seller sent it.') }}</p>
</form>
