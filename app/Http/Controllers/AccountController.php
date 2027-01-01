<?php

namespace App\Http\Controllers;

use App\Enums\LoginService;
use App\Http\Requests\AccountRequest;
use App\Models\Account;
use App\Models\KeySlot;
use App\Models\Mailbox;
use App\Models\Platform;
use App\Utils\MailServer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $store = $request->user();

        $accounts = $store->accounts()
            ->with(['mailbox', 'linkedLogin.mailbox'])
            ->where('editable', true)
            ->when($request->query('search'), fn ($query, $search) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('platform_name', 'like', "%{$search}%")
                ->orWhereRelation('mailbox', 'email', 'like', "%{$search}%")
                ->orWhereRelation('linkedLogin', 'username', 'like', "%{$search}%")
                ->orWhereRelation('linkedLogin', 'platform_name', 'like', "%{$search}%")
                ->orWhereRelation('linkedLogin.mailbox', 'email', 'like', "%{$search}%")))
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('pages.store.accounts', compact('accounts'));
    }

    public function create(Request $request)
    {
        return view('pages.store.account-form', $this->formData($request, new Account(['email_code' => true])));
    }

    public function store(AccountRequest $request, MailServer $mailServer)
    {
        $mailbox = $this->save($request, $request->user()->accounts()->make(), $mailServer);

        if ($mailbox) {
            return redirect()->to(route('store.mailboxes.edit', $mailbox).'#mailbox')->with('success', __('Account added. One step is left: connect its mailbox below.'));
        }

        return redirect()->route('store.accounts')->with('success', __('Account added.'));
    }

    public function edit(Request $request, Account $account)
    {
        if (! $account->editable) {
            return redirect()->route('store.accounts')->with('error', __('You do not have permission to edit this account.'));
        }

        return view('pages.store.account-form', [
            ...$this->formData($request, $account),
            'keyCount' => KeySlot::where('account_id', $account->id)->count(),
        ]);
    }

    public function update(AccountRequest $request, Account $account, MailServer $mailServer)
    {
        if (! $account->editable) {
            return back()->with('error', __('You do not have permission to edit this account.'));
        }

        $mailbox = $this->save($request, $account, $mailServer);

        if ($mailbox) {
            return redirect()->to(route('store.mailboxes.edit', $mailbox).'#mailbox')->with('success', __('Account saved. One step is left: connect its mailbox below.'));
        }

        return back()->with('success', __('Account saved.'));
    }

    public function destroy(Account $account)
    {
        $account->delete();

        return redirect()->route('store.accounts')->with('success', __('Account deleted.'));
    }

    /** Mağazanın kendi yedeği: şifreler dahil tüm hesapları. */
    public function export(Request $request)
    {
        $accounts = $request->user()->accounts()->with(['mailbox', 'linkedLogin.mailbox'])->get()->map(fn (Account $account) => [
            ...$account->makeVisible(['steam_password', 'totp_secret'])->attributesToArray(),
            'email' => $account->mailbox?->email,
            'password' => $account->mailbox?->password,
            'linked_login' => $account->linkedLogin ? [
                ...$account->linkedLogin->only(['platform_name', 'username', 'password', 'email_code', 'totp_code', 'totp_secret']),
                'mailbox_email' => $account->linkedLogin->mailbox?->email,
                'mailbox_password' => $account->linkedLogin->mailbox?->password,
            ] : null,
        ]);

        return response()->streamDownload(
            fn () => print ($accounts->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)),
            'accounts_'.date('Y-m-d_H-i').'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    /** Hesabı ikinci girişiyle birlikte kaydeder. Yeni seçilen bir Microsoft kutusu daha bağlanmamışsa onu döndürür. */
    private function save(AccountRequest $request, Account $account, MailServer $mailServer): ?Mailbox
    {
        return DB::transaction(function () use ($request, $account, $mailServer) {
            $account->fill($request->accountData())->save();
            $linked = $request->linkedData();
            $linked ? $account->setRelation('linkedLogin', $account->linkedLogin()->updateOrCreate([], $linked)) : $account->linkedLogin()->delete();

            return $account->logins()
                ->filter(fn ($login) => $login->email_code && ($login->wasRecentlyCreated || $login->wasChanged('mailbox_id')))
                ->map(fn ($login) => $login->mailbox()->first())
                ->first(fn (?Mailbox $mailbox) => $mailbox && ! $mailbox->token && $mailServer->isMicrosoft($mailbox->email));
        });
    }

    private function formData(Request $request, Account $account): array
    {
        $platforms = Platform::where('active', true)->orderBy('name')->pluck('name')
            ->push($account->platform_name, $account->linkedLogin?->platform_name)->filter()->unique()->values();

        return [
            'account' => $account,
            'platforms' => $platforms->combine($platforms)->all(),
            'services' => $platforms->mapWithKeys(fn (string $name) => [$name => LoginService::forPlatform($name)])->filter(),
            'mailboxes' => $request->user()->mailboxes()->orderBy('email')->pluck('email', 'id')->all(),
        ];
    }
}
