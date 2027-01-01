{{-- Bir girişin kullanıcı adı ve şifresi; kopyalama ve gösterme düğmeleriyle --}}
@props(['login'])

<dl {{ $attributes->class('border-b border-line') }} x-data="{ shown: false }">
    @if($login->username)
        <div class="flex items-center gap-2.5 border-t border-line py-4">
            <div class="min-w-0 flex-1">
                <dt class="text-sm text-muted">{{ str_contains($login->username, '@') ? __('Email') : __('Username') }}</dt>
                <dd class="font-mono text-lg tracking-tight [overflow-wrap:anywhere]">{{ $login->username }}</dd>
            </div>
            <x-copy-button :value="$login->username" :label="__('Copy the username')" />
        </div>
    @endif
    @if($login->password)
        <div class="flex items-center gap-2.5 border-t border-line py-4">
            <div class="min-w-0 flex-1">
                <dt class="text-sm text-muted">{{ __('Password') }}</dt>
                <dd class="font-mono text-lg tracking-tight [overflow-wrap:anywhere]"><span x-show="!shown">••••••••••</span><span x-show="shown" x-cloak>{{ $login->password }}</span></dd>
            </div>
            <button type="button" class="icon-btn" @click="shown = !shown" :aria-pressed="shown" aria-label="{{ __('Show the password') }}" title="{{ __('Show the password') }}"><x-icon name="eye" /></button>
            <x-copy-button :value="$login->password" :label="__('Copy the password')" />
        </div>
    @endif
</dl>
