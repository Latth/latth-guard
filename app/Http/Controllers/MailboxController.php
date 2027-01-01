<?php

namespace App\Http\Controllers;

use App\Http\Requests\MailboxRequest;
use App\Models\Mailbox;
use App\Services\MicrosoftMailService;
use App\Utils\MailServer;
use Illuminate\Http\Request;

/** Kayıtlı posta kutuları; hesap eklerken buradan seçilir. */
class MailboxController extends Controller
{
    public function index(Request $request)
    {
        return view('pages.store.mailboxes', [
            'mailboxes' => $request->user()->mailboxes()->withCount(Mailbox::usage())->orderBy('email')->get(),
        ]);
    }

    public function store(MailboxRequest $request, MailServer $mailServer)
    {
        $mailbox = $request->user()->mailboxes()->create($request->validated());

        if ($mailServer->isMicrosoft($mailbox->email)) {
            return redirect()->to(route('store.mailboxes.edit', $mailbox).'#mailbox')->with('success', __('Mailbox saved. One step is left: connect it below.'));
        }

        return redirect()->route('store.mailboxes')->with('success', __('Mailbox saved.'));
    }

    public function edit(Mailbox $mailbox, MailServer $mailServer, MicrosoftMailService $microsoft)
    {
        return view('pages.store.mailbox-form', [
            'mailbox' => $mailbox->loadCount(Mailbox::usage()),
            'connectsMicrosoft' => $microsoft->enabled() && $mailServer->isMicrosoft($mailbox->email),
        ]);
    }

    public function update(MailboxRequest $request, Mailbox $mailbox)
    {
        $mailbox->update($request->validated());

        return back()->with('success', __('Mailbox saved.'));
    }

    public function destroy(Mailbox $mailbox)
    {
        $mailbox->delete();

        return redirect()->route('store.mailboxes')->with('success', __('Mailbox deleted.'));
    }
}
