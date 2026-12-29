<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCustomerProfileRequest;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\NewsArticle;
use App\Models\PickupRequest;
use App\Models\Withdrawal;
use App\Services\CustomerPortalService;
use App\Services\NewsFeedService;
use App\Services\WithdrawalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Portal Mandiri Nasabah — PBI-06 / FR-006.
 *
 * Seluruh data diambil berdasarkan akun nasabah yang sedang login.
 * Nasabah tidak pernah diizinkan mengakses atau mengubah data nasabah lain.
 */
class CustomerPortalController extends Controller
{
    public function __construct(
        private readonly CustomerPortalService $portalService,
        private readonly NewsFeedService $newsFeedService,
        private readonly WithdrawalService $withdrawalService,
    ) {
    }

    public function dashboard(Request $request)
    {
        abort_unless($request->user()?->isNasabah(), 403);

        $customer = $request->user()->customer;
        $recentTransactions = $customer !== null
            ? $this->portalService->recentTransactions($customer, 5)
            : collect();

        $totalDeposits = $customer !== null ? (float) $customer->deposits()->sum('total_value') : 0.0;
        $totalWithdrawals = $customer !== null
            ? (float) $customer->withdrawals()->where('status', Withdrawal::STATUS_BERHASIL)->sum('amount')
            : 0.0;
        $pendingWithdrawalsQuery = $customer?->withdrawals()->where('status', Withdrawal::STATUS_MENUNGGU);
        $pendingWithdrawalsCount = $pendingWithdrawalsQuery !== null ? (int) (clone $pendingWithdrawalsQuery)->count() : 0;
        $pendingWithdrawalsAmount = $pendingWithdrawalsQuery !== null ? (float) (clone $pendingWithdrawalsQuery)->sum('amount') : 0.0;
        $minOnlineWithdrawal = $this->withdrawalService->minOnlineAmount();
        $totalWeightKg = $customer !== null ? round((float) $customer->deposits()->sum('weight'), 3) : 0.0;
        $depositsCount = $customer !== null ? (int) $customer->deposits()->count() : 0;

        $activePickup = $customer?->pickupRequests()
            ->with('officer')
            ->whereIn('status', [PickupRequest::STATUS_MENUNGGU, PickupRequest::STATUS_TERJADWAL])
            ->latest('id')
            ->first();

        // PBI-19: Picu pembaruan berita otomatis langsung saat halaman dibuka/di-refresh & tampilkan 3 berita terbaru
        $this->newsFeedService->refreshIfStale();

        $latestNews = NewsArticle::query()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        return view('dashboard.nasabah', compact(
            'customer',
            'recentTransactions',
            'totalDeposits',
            'totalWithdrawals',
            'pendingWithdrawalsCount',
            'pendingWithdrawalsAmount',
            'minOnlineWithdrawal',
            'totalWeightKg',
            'depositsCount',
            'activePickup',
            'latestNews',
        ));
    }

    public function transactions(Request $request)
    {
        $customer = $this->requireOwnCustomer($request);

        $type = in_array($request->query('type'), ['all', 'setoran', 'penarikan'], true)
            ? (string) $request->query('type')
            : 'all';

        $transactions = $this->portalService->paginatedTransactions($customer, 10, $type);

        return view('portal.transactions', compact('customer', 'transactions', 'type'));
    }

    public function showDeposit(Request $request, Deposit $deposit)
    {
        $customer = $this->requireOwnCustomer($request);

        abort_unless((int) $deposit->customer_id === (int) $customer->id, 403);

        $deposit->load(['customer', 'wasteType', 'officer', 'pickupRequest']);

        return view('portal.show-deposit', compact('deposit'));
    }

    public function showWithdrawal(Request $request, Withdrawal $withdrawal)
    {
        $customer = $this->requireOwnCustomer($request);

        abort_unless((int) $withdrawal->customer_id === (int) $customer->id, 403);

        $withdrawal->load(['customer', 'officer', 'requester', 'processor']);

        return view('portal.show-withdrawal', compact('withdrawal'));
    }

    public function showProfile(Request $request)
    {
        $customer = $this->requireOwnCustomer($request);

        return view('portal.profile', compact('customer'));
    }

    public function editProfile(Request $request)
    {
        $customer = $this->requireOwnCustomer($request);

        return view('portal.profile-edit', compact('customer'));
    }

    public function updateProfile(UpdateCustomerProfileRequest $request)
    {
        $user = $request->user();
        $customer = $user->customer;
        $data = $request->validated();

        DB::transaction(function () use ($user, $customer, $data) {
            $customer->update([
                'name' => $data['name'],
                'address' => $data['address'],
                'phone' => $data['phone'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ]);

            $user->update([
                'name' => $data['name'],
            ]);
        });

        return redirect()
            ->route('nasabah.profil.edit')
            ->with('success', __('app.portal.flash_profile_updated'));
    }

    public function card(Request $request, ?Customer $customer = null)
    {
        $ownCustomer = $this->requireOwnCustomer($request);

        if ($customer !== null && (int) $customer->id !== (int) $ownCustomer->id) {
            abort(403, __('app.portal.err_card_forbidden'));
        }

        return view('customers.card', [
            'customer' => $ownCustomer,
            'pageTitle' => __('app.nav.my_card'),
            'backUrl' => route('nasabah.dashboard'),
        ]);
    }

    private function requireOwnCustomer(Request $request): Customer
    {
        abort_unless($request->user()?->isNasabah(), 403);

        $customer = $request->user()->customer;
        abort_if($customer === null, 404, __('app.portal.err_profile_unavailable'));

        return $customer;
    }
}
