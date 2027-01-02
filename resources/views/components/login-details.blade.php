{{-- Bir girişin kullanıcı adı ve şifresi. text: düğmeler ikon yerine yazılı --}}
@props(['login', 'text' => false])

<dl {{ $attributes->class('login-details') }} x-data="{ shown: false }">
    @if($login->username)
        <div class="login-row">
            <div class="min-w-0 flex-1">
                <dt class="text-sm text-muted">{{ str_contains($login->username, '@') ? __('Email') : __('Username') }}</dt>
                <dd class="login-value">{{ $login->username }}</dd>
            </div>
            @if($text)
                <x-copy-button :value="$login->username" class="btn-secondary" aria-label="{{ __('Copy the username') }}">{{ __('Copy') }}</x-copy-button>
            @else
                <x-copy-button :value="$login->username" :label="__('Copy the username')" />
            @endif
        </div>
    @endif
    @if($login->password)
        <div class="login-row">
            <div class="min-w-0 flex-1">
                <dt class="text-sm text-muted">{{ __('Password') }}</dt>
                <dd class="login-value"><span x-show="!shown">••••••••••</span><span x-show="shown" x-cloak>{{ $login->password }}</span></dd>
            </div>
            <button type="button" class="icon-btn" @click="shown = !shown" :aria-pressed="shown" aria-label="{{ __('Show the password') }}" title="{{ __('Show the password') }}"><x-icon name="eye" /></button>
            @if($text)
                <x-copy-button :value="$login->password" class="btn-secondary" aria-label="{{ __('Copy the password') }}">{{ __('Copy') }}</x-copy-button>
            @else
                <x-copy-button :value="$login->password" :label="__('Copy the password')" />
            @endif
        </div>
    @endif
</dl>
