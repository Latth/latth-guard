<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSendCodeRequest;
use App\Http\Requests\VerifyOtpCodeRequest;
use App\Mail\OtpMail;
use App\Models\Store;
use App\Utils\StoreLoginCode;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class StoreLoginController extends Controller
{
    public function index()
    {
        return view('pages.store.index');
    }

    public function verifyCode()
    {
        // Kod yanlış girilirse "yeniden gönder" düğmesi kaybolmasın
        session()->keep(['email']);

        return view('pages.store.verify');
    }

    public function sendCode(StoreSendCodeRequest $request)
    {
        $email = $request->validated()['admin_email'];
        $store = Store::where('admin_email', $email)->first();

        // Tek posta kutusuna saatte en fazla 15 kod; farklı IP'lerden denense de geçerli
        $limitKey = 'store-login-mail:'.hash('sha256', mb_strtolower($email));
        $allowed = RateLimiter::hit($limitKey, 3600) <= 15;

        $code = StoreLoginCode::issue($allowed ? $store : null);

        if ($code !== null) {
            // Yanıttan sonra gönderilir: bekleme süresi veya gönderim hatası e-postanın kayıtlı olduğunu ele vermesin
            defer(fn () => rescue(fn () => Mail::to($store->admin_email)->send(new OtpMail($code, $store->store_name))));
        }

        // E-postanın kayıtlı olup olmadığı belli edilmez
        $response = redirect()->route('store.verify')->with('email', $email);

        // Uzunluk belliyse tarayıcı, arkada süren gönderimi beklemez (Apache mod_php)
        return $response->header('Content-Length', (string) strlen($response->getContent()));
    }

    public function verifyOtp(VerifyOtpCodeRequest $request)
    {
        $store = StoreLoginCode::redeem($request->validated()['otp_code']);

        if (! $store) {
            $request->session()->keep(['email']);

            return back()->withErrors(['otp_code' => __('Invalid or expired verification code.')]);
        }

        return $this->completeLogin($store);
    }

    /**
     * guard:login-link komutunun verdiği tek kullanımlık bağlantı. Yalnızca onay sayfasını açar:
     * mesajlaşma uygulamaları önizleme için adresi kendileri açar, bağlantı o sırada harcanmamalı.
     */
    public function loginLink(string $token)
    {
        $store = StoreLoginCode::findLinkToken($token);

        return $store
            ? view('pages.store.login-link', compact('store', 'token'))
            : $this->invalidLoginLink();
    }

    /** Onay sayfasındaki düğme: bağlantıyı harcar ve giriş yapar. */
    public function useLoginLink(string $token)
    {
        $store = StoreLoginCode::redeemLinkToken($token);

        return $store ? $this->completeLogin($store) : $this->invalidLoginLink();
    }

    private function invalidLoginLink()
    {
        return redirect()->route('store.login')->withErrors(['admin_email' => __('This login link has expired or was already used.')]);
    }

    private function completeLogin(Store $store)
    {
        if (! $store->canUsePanel()) {
            return redirect()->route('store.login')
                ->withErrors(['admin_email' => __('Access to this store has been turned off. Please contact the administrator.')]);
        }

        Auth::login($store);

        session()->regenerate();

        return redirect()->route('store.dashboard');
    }

    public function logout()
    {
        Auth::logout();

        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('store.login');
    }
}
