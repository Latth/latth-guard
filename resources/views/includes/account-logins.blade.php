{{-- Hesabın kod kutuları; oyun ikinci bir hesap istiyorsa sırayla iki adım --}}
@if($account->linkedLogin)
    <ol class="login-steps">
        @foreach($account->logins() as $id => $login)
            <li class="login-step">
                <div class="login-step-head">
                    <span aria-hidden="true" class="login-step-number display">{{ $loop->iteration }}</span>
                    <x-heading size="text-[clamp(22px,2.6vw,28px)]" :sub="$id === 'main'
                        ? __('Sign in here first and start the game.')
                        : ($login->username ? __('Use this account when the game shows its own sign-in window.') : __('If the game shows its own sign-in window, get the code here.'))">{{ $id === 'main' ? __('Sign in to :platform', ['platform' => $login->serviceName()]) : __('If the game asks for your :platform account', ['platform' => $login->serviceName()]) }}</x-heading>
                </div>
                @if($login->username || $login->password)
                    <x-login-details :login="$login" :text="! $look->isPlain()" />
                @endif
                @foreach($login->codeTypes() as $type)
                    <x-code-box :look="$look" :login="$id" :type="$type" :slot-model="$slot" :license-key="$code" :platform="$login->serviceName()" />
                @endforeach
            </li>
        @endforeach
    </ol>
@else
    <div class="code-boxes-list">
        @forelse($account->codeTypes() as $type)
            <x-code-box :look="$look" login="main" :type="$type" :slot-model="$slot" :license-key="$code" :platform="$account->serviceName()" />
        @empty
            <div class="card flex items-center gap-4">
                <x-icon name="check" size="30" class="text-mint" />
                <x-heading :sub="__('Sign in with the username and password.')">{{ __('This account needs no code') }}</x-heading>
            </div>
        @endforelse
    </div>
@endif
