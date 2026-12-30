<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOnlineWithdrawalRequest;
use App\Models\Customer;
use App\Models\Withdrawal;
use App\Services\WithdrawalService;
use Illuminate\Http\Request;

/**
 * Pengajuan penarikan saldo online oleh Nasabah melalui portal — PBI-20.
 */
class CustomerWithdrawalController extends Controller
{
    public function __construct(private readonly WithdrawalService $withdrawalService)
    {
    }

    public function create(Request $request)
    {
        $customer = $this->requireOwnCustomer($request);
        $minOnlineAmount = $this->withdrawalService->minOnlineAmount();
        $providersByMethod = $this->withdrawalService->providersByMethod();
        $balance = round((float) $customer->balance, 2);
        $shortfall = max(0.0, round($minOnlineAmount - $balance, 2));
        $canWithdrawOnline = $customer->is_active && $balance >= $minOnlineAmount;

        $onlineWithdrawals = $customer->withdrawals()
            ->with('processor')
            ->whereIn('method', Withdrawal::ONLINE_METHODS)
            ->latest('id')
            ->paginate(8);

        return view('portal.withdrawals.create', compact(
            'customer',
            'minOnlineAmount',
            'providersByMethod',
            'balance',
            'shortfall',
            'canWithdrawOnline',
            'onlineWithdrawals',
        ));
    }

    public function store(StoreOnlineWithdrawalRequest $request)
    {
        $customer = $this->requireOwnCustomer($request);

        $withdrawal = $this->withdrawalService->requestOnlineWithdrawal(
            customerId: $customer->id,
            data: $request->validated(),
            actor: $request->user(),
        );

        return redirect()
            ->route('nasabah.riwayat.withdrawal', $withdrawal)
            ->with('success', __('app.withdrawals.flash_online_submitted'));
    }

    private function requireOwnCustomer(Request $request): Customer
    {
        abort_unless($request->user()?->isNasabah(), 403);

        $customer = $request->user()->customer;
        abort_if($customer === null, 404, __('app.portal.err_profile_unavailable'));

        return $customer;
    }
}
