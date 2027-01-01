<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApiKeyRequest;
use App\Models\ApiKey;
use Illuminate\Http\Request;

class ApiKeyController extends Controller
{
    public function index(Request $request)
    {
        $apiKeys = $request->user()->apiKeys()->latest('id')->get();

        return view('pages.store.api-keys', compact('apiKeys'));
    }

    public function store(ApiKeyRequest $request)
    {
        [, $plainKey] = ApiKey::issue($request->user(), $request->validated('name'), $request->validated('allowed_domain'));

        // Anahtar yalnızca bu yönlendirmeden sonraki sayfada bir kez görünür
        return redirect()->route('store.api-keys')->with('new_api_key', [
            'name' => $request->validated('name'),
            'key' => $plainKey,
        ]);
    }

    public function toggle(ApiKey $apiKey)
    {
        $apiKey->update(['status' => ! $apiKey->status]);

        return back()->with('success', $apiKey->status ? __('API key enabled.') : __('API key disabled.'));
    }

    public function destroy(ApiKey $apiKey)
    {
        $apiKey->delete();

        return back()->with('success', __('API key deleted.'));
    }
}
