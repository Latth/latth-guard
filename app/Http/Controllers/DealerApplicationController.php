<?php

namespace App\Http\Controllers;

use App\Http\Requests\DealerApplicationRequest;
use App\Models\DealerApplication;
use App\Models\Store;
use Illuminate\Http\Request;

class DealerApplicationController extends Controller
{
    // Başvuru formu; ref= ile gelen referans kodu hazır doldurulur
    public function showForm(Request $request)
    {
        $refCode = $request->query('ref', '');

        return view('pages.customer.dealer-apply', compact('refCode'));
    }

    public function submit(DealerApplicationRequest $request)
    {
        $refCode = $request->validated('ref_code');
        $invitingStore = Store::firstWhere('ref_code', $refCode);

        // Referans kodu tek kullanımlık: aynı anda gelen başvurulardan yalnızca biri kodu boşaltabilir
        if (! $invitingStore || ! Store::whereKey($invitingStore->id)->where('ref_code', $refCode)->update(['ref_code' => null])) {
            return back()->withInput()->with('error', __('This invite code is not valid.'));
        }

        DealerApplication::create([
            ...$request->validated(),
            'invited_by_store_id' => $invitingStore->id,
            'status' => 'pending',
        ]);

        return back()->with('success', __('We received your application. You will hear from the store.'));
    }
}
