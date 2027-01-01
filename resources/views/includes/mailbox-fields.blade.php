{{-- Posta kutusunun e-postası ve şifresi; düzenlerken $mailbox, hesap formunun ikinci girişinde $prefix verilir. $required: e-postanın ne zaman zorunlu olduğu --}}
@php
    $mailbox ??= null;
    $prefix ??= '';
    $required ??= 'true';
@endphp

<x-field :label="__('Email')" :name="$prefix.'email'" type="email" :value="$mailbox?->email" maxlength="255" autocomplete="off" x-bind:required="{{ $required }}" :hint="config('guard.mailbox.microsoft_client_id') ? __('Gmail, Yahoo, iCloud, Yandex and your own domain work. Outlook and Hotmail are connected after you save.') : __('Gmail, Yahoo, iCloud, Yandex, Mail.ru, GMX, Zoho and your own domain work.')" />
<x-field :label="__('Email password')" :name="$prefix.'password'" type="password" :value="$mailbox?->password" maxlength="255" autocomplete="new-password" :hint="__('Most providers need an app password, not the normal one. Leave it empty for Outlook and Hotmail.')" />
