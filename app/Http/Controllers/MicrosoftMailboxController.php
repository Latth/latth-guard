<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\MicrosoftMailService;
use App\Utils\MailServer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/** Hesap formundaki "Microsoft ile bağlan" adımı. */
class MicrosoftMailboxController extends Controller
{
    public function __construct(private MicrosoftMailService $microsoft) {}

    public function start(Request $request, Account $account, MailServer $mailServer): JsonResponse
    {
        abort_unless($account->editable && $this->microsoft->enabled() && $mailServer->isMicrosoft((string) $account->email), 422);

        try {
            $code = $this->microsoft->requestCode();
        } catch (Throwable $e) {
            report($e);

            return response()->json(['error' => __('Could not get a code from Microsoft. Try again in a minute. If it keeps failing, the owner of the site should check the GUARD_MICROSOFT_CLIENT_ID setting.')], 502);
        }

        // Cihaz kodu tarayıcıya verilmez; yalnızca bu oturum onaylanan kutuyu bağlayabilir
        $request->session()->put($this->sessionKey($account), ['code' => Crypt::encryptString($code['device_code']), 'email' => $account->email]);

        return response()->json(['code' => $code['user_code'], 'url' => $code['verification_uri'], 'interval' => $code['interval'], 'expires' => $code['expires_in']]);
    }

    public function check(Request $request, Account $account): JsonResponse
    {
        $pending = $request->session()->get($this->sessionKey($account));

        // Bu arada e-posta değiştiyse onay eski adres içindir
        if (! $pending || $pending['email'] !== $account->email || ! $account->editable) {
            return response()->json(['status' => 'expired']);
        }

        try {
            $status = $this->microsoft->connect($account, Crypt::decryptString($pending['code']));
        } catch (Throwable $e) {
            report($e);
            $status = 'failed';
        }

        if ($status !== 'pending') {
            $request->session()->forget($this->sessionKey($account));
        }

        return response()->json(['status' => $status, 'address' => $status === 'connected' ? $account->mailbox_address : null]);
    }

    private function sessionKey(Account $account): string
    {
        return 'microsoft_mailbox_'.$account->id;
    }
}
