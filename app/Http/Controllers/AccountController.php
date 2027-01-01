<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRequest;
use App\Models\Account;
use App\Models\KeySlot;
use App\Models\Platform;
use App\Utils\MailServer;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $store = $request->user();

        $accounts = $store->accounts()
            ->with('mailbox')
            ->where('editable', true)
            ->when($request->query('search'), fn ($query, $search) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('platform_name', 'like', "%{$search}%")
                ->orWhereRelation('mailbox', 'email', 'like', "%{$search}%")))
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('pages.store.accounts', compact('accounts'));
    }

    public function create(Request $request)
    {
        return view('pages.store.account-form', ['account' => new Account, 'platforms' => $this->platforms(), 'mailboxes' => $this->mailboxes($request)]);
    }

    public function store(AccountRequest $request, MailServer $mailServer)
    {
        $account = $request->user()->accounts()->create($request->accountData());

        if ($this->mustConnect($account, $mailServer)) {
            return redirect()->to(route('store.mailboxes.edit', $account->mailbox).'#mailbox')->with('success', __('Account added. One step is left: connect its mailbox below.'));
        }

        return redirect()->route('store.accounts')->with('success', __('Account added.'));
    }

    public function edit(Request $request, Account $account)
    {
        if (! $account->editable) {
            return redirect()->route('store.accounts')->with('error', __('You do not have permission to edit this account.'));
        }

        return view('pages.store.account-form', [
            'account' => $account,
            'platforms' => $this->platforms(),
            'mailboxes' => $this->mailboxes($request),
            'keyCount' => KeySlot::where('account_id', $account->id)->count(),
        ]);
    }

    public function update(AccountRequest $request, Account $account, MailServer $mailServer)
    {
        if (! $account->editable) {
            return back()->with('error', __('You do not have permission to edit this account.'));
        }

        $account->update($request->accountData());

        if ($account->wasChanged('mailbox_id') && $this->mustConnect($account, $mailServer)) {
            return redirect()->to(route('store.mailboxes.edit', $account->mailbox).'#mailbox')->with('success', __('Account saved. One step is left: connect its mailbox below.'));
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
        $accounts = $request->user()->accounts()->with('mailbox')->get()->map(fn (Account $account) => [
            ...$account->makeVisible(['steam_password', 'rockstar_secret'])->attributesToArray(),
            'email' => $account->mailbox?->email,
            'password' => $account->mailbox?->password,
        ]);

        return response()->streamDownload(
            fn () => print ($accounts->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)),
            'accounts_'.date('Y-m-d_H-i').'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    /** Kod, henüz bağlanmamış bir Microsoft kutusundan mı gelecek? */
    private function mustConnect(Account $account, MailServer $mailServer): bool
    {
        $mailbox = $account->mailbox;

        return $account->otp_type === 'email' && $mailbox && ! $mailbox->token && $mailServer->isMicrosoft($mailbox->email);
    }

    /** Formdaki seçenekler: id => e-posta */
    private function mailboxes(Request $request): array
    {
        return $request->user()->mailboxes()->orderBy('email')->pluck('email', 'id')->all();
    }

    private function platforms()
    {
        return Platform::where('active', true)->orderBy('name')->get();
    }
}
