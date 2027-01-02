{{-- Oyunun adının altındaki satır: platform ve anahtarın süresi --}}
{{ $account->platform_name ? __(':platform account.', ['platform' => $account->platform_name]).' ' : '' }}{{ $code->expiresAt() ? __('Your key is valid until :date.', ['date' => \App\Utils\Format::date($code->expiresAt())]) : __('Your key has no end date.') }}
