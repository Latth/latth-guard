<?php

namespace App\Http\Controllers;

use App\Models\Mailbox;
use App\Services\MicrosoftMailService;
use App\Utils\MailServer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/** Posta kutusu sayfasındaki "Microsoft ile bağlan" adımı. */
class MicrosoftMailboxController extends Controller
{
    public function __construct(private MicrosoftMailService $microsoft) {}

    public function start(Request $request, Mailbox $mailbox, MailServer $mailServer): JsonResponse
    {
        abort_unless($this->microsoft->enabled() && $mailServer->isMicrosoft($mailbox->email), 422);

        try {
            $code = $this->microsoft->requestCode();
        } catch (Throwable $e) {
            report($e);

            return response()->json(['error' => __('Could not get a code from Microsoft. Try again in a minute. If it keeps failing, the owner of the site should check the GUARD_MICROSOFT_CLIENT_ID setting.')], 502);
        }

        // Cihaz kodu tarayıcıya verilmez; yalnızca bu oturum onaylanan kutuyu bağlayabilir
        $request->session()->put($this->sessionKey($mailbox), ['code' => Crypt::encryptString($code['device_code']), 'email' => $mailbox->email]);

        return response()->json(['code' => $code['user_code'], 'url' => $code['verification_uri'], 'interval' => $code['interval'], 'expires' => $code['expires_in']]);
    }

    public function check(Request $request, Mailbox $mailbox): JsonResponse
    {
        $pending = $request->session()->get($this->sessionKey($mailbox));

        // Bu arada e-posta değiştiyse onay eski adres içindir
        if (! $pending || $pending['email'] !== $mailbox->email) {
            return response()->json(['status' => 'expired']);
        }

        try {
            $status = $this->microsoft->connect($mailbox, Crypt::decryptString($pending['code']));
        } catch (Throwable $e) {
            report($e);
            $status = 'failed';
        }

        if ($status !== 'pending') {
            $request->session()->forget($this->sessionKey($mailbox));
        }

        return response()->json(['status' => $status, 'address' => $status === 'connected' ? $mailbox->address : null]);
    }

    private function sessionKey(Mailbox $mailbox): string
    {
        return 'microsoft_mailbox_'.$mailbox->id;
    }
}
