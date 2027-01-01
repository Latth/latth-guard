<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRequest;
use App\Models\Account;
use App\Models\KeySlot;
use App\Models\Platform;
use App\Services\MicrosoftMailService;
use App\Utils\MailServer;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $store = $request->user();

        $accounts = $store->accounts()
            ->where('editable', true)
            ->when($request->query('search'), fn ($query, $search) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('platform_name', 'like', "%{$search}%")))
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('pages.store.accounts', compact('accounts'));
    }

    public function create()
    {
        return view('pages.store.account-form', ['account' => new Account, 'platforms' => $this->platforms()]);
    }

    public function store(AccountRequest $request)
    {
        $account = $request->user()->accounts()->create($request->validated());

        if ($account->needsMicrosoft()) {
            return redirect()->to(route('store.accounts.edit', $account).'#mailbox')->with('success', __('Account added. One step is left: connect its mailbox below.'));
        }

        return redirect()->route('store.accounts')->with('success', __('Account added.'));
    }

    public function edit(Account $account, MailServer $mailServer, MicrosoftMailService $microsoft)
    {
        if (! $account->editable) {
            return redirect()->route('store.accounts')->with('error', __('You do not have permission to edit this account.'));
        }

        return view('pages.store.account-form', [
            'account' => $account,
            'platforms' => $this->platforms(),
            'connectsMicrosoft' => $microsoft->enabled() && $account->email && $mailServer->isMicrosoft($account->email),
            'keyCount' => KeySlot::where('account_id', $account->id)->count(),
        ]);
    }

    public function update(AccountRequest $request, Account $account)
    {
        if (! $account->editable) {
            return back()->with('error', __('You do not have permission to edit this account.'));
        }

        $account->update($request->validated());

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
        $accounts = $request->user()->accounts->makeVisible(['steam_password', 'password', 'rockstar_secret']);

        return response()->streamDownload(
            fn () => print ($accounts->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)),
            'accounts_'.date('Y-m-d_H-i').'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    private function platforms()
    {
        return Platform::where('active', true)->orderBy('name')->get();
    }
}
