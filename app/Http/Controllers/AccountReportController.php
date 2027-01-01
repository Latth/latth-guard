<?php

namespace App\Http\Controllers;

use App\Models\AccountReport;
use Illuminate\Http\Request;

class AccountReportController extends Controller
{
    public function index(Request $request)
    {
        $store = $request->user();
        $byStatus = $store->reports()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = array_replace([1 => 0, 2 => 0, 3 => 0], $byStatus->all());

        $reports = $store->reports()
            ->with('account')
            ->when(in_array($request->query('status'), ['1', '2', '3'], true), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->query('search'), fn ($query, $search) => $query->where(fn ($query) => $query
                ->where('use_key', 'like', "%{$search}%")
                ->orWhere('contact', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Rapordan anahtar sayfasına bağlantı için
        $keyIds = $store->licenseKeys()->whereIn('use_key', $reports->pluck('use_key'))->pluck('id', 'use_key');

        return view('pages.store.reports', compact('reports', 'counts', 'keyIds'));
    }

    public function updateStatus(AccountReport $report, string $status)
    {
        // 1 yeni, 2 işlemde, 3 çözüldü
        abort_unless(in_array($status, ['1', '2', '3'], true), 404);

        $report->update(['status' => $status]);

        return back();
    }
}
