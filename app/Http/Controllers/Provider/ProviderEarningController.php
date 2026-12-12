<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Services\Provider\ProviderEarningsLedger;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProviderEarningController extends Controller
{
    /**
     * Display dynamic earnings statement strictly scoped to the authenticated provider.
     */
    public function index(Request $request, ProviderEarningsLedger $ledger): View
    {
        return view('provider.earnings.index', $ledger->statement(
            $request->user(),
            $request->only(['preset', 'from_date', 'to_date', 'search']),
        ));
    }
}
