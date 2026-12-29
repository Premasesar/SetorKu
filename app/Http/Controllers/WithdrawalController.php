<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApproveWithdrawalRequest;
use App\Http\Requests\RejectWithdrawalRequest;
use App\Http\Requests\StoreWithdrawalRequest;
use App\Models\Customer;
use App\Models\Withdrawal;
use App\Services\WithdrawalService;
use Illuminate\Http\Request;

/**
 * Transaksi Penarikan Saldo — PBI-05 / FR-005 / PBI-20.
 *
 * - Petugas aktif: catat penarikan tunai, lihat riwayat, lihat detail, & memproses pengajuan penarikan online.
 * - Admin: melihat riwayat, detail lengkap, & memproses pengajuan penarikan online.
 */
class WithdrawalController extends Controller
{
    public function __construct(private readonly WithdrawalService $withdrawalService)
    {
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $rawStatus = (string) $request->query('status', '');
        $status = in_array($rawStatus, Withdrawal::STATUSES, true) ? $rawStatus : '';

        $withdrawals = Withdrawal::with(['customer', 'officer', 'requester', 'processor'])
            ->when($status !== '', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                        if (preg_match('/^NSB-0*(\d+)$/i', $search, $m)) {
                            $cq->orWhere('id', (int) $m[1]);
                        }
                    })
                        ->orWhere('provider_name', 'like', "%{$search}%")
                        ->orWhere('transfer_reference', 'like', "%{$search}%");

                    if (preg_match('/^TRK-0*(\d+)$/i', $search, $m)) {
                        $q->orWhere('id', (int) $m[1]);
                    }
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $pendingOnlineCount = Withdrawal::where('status', Withdrawal::STATUS_MENUNGGU)->count();

        return view('withdrawals.index', compact('withdrawals', 'search', 'status', 'pendingOnlineCount'));
    }

    public function create(Request $request)
    {
        abort_unless($request->user()?->isPetugas(), 403);

        $customerSearch = trim((string) $request->query('q', ''));
        $selectedCustomerId = $request->integer('customer_id') ?: null;

        $customers = Customer::active()
            ->when($customerSearch !== '', function ($query) use ($customerSearch) {
                $query->where(function ($q) use ($customerSearch) {
                    $q->where('name', 'like', "%{$customerSearch}%");

                    if (preg_match('/^NSB-0*(\d+)$/i', $customerSearch, $m)) {
                        $q->orWhere('id', (int) $m[1]);
                    } elseif (ctype_digit($customerSearch)) {
                        $q->orWhere('id', (int) $customerSearch);
                    }
                });
            })
            ->orderBy('name')
            ->limit(100)
            ->get();

        if ($selectedCustomerId === null && $customerSearch !== '' && $customers->count() === 1) {
            $selectedCustomerId = $customers->first()->id;
        }

        return view('withdrawals.create', compact(
            'customers',
            'customerSearch',
            'selectedCustomerId',
        ));
    }

    public function store(StoreWithdrawalRequest $request)
    {
        $validated = $request->validated();

        $withdrawal = $this->withdrawalService->recordWithdrawal(
            customerId: (int) $validated['customer_id'],
            amount: $validated['amount'],
            officer: $request->user(),
        );

        return redirect()
            ->route('petugas.penarikan.show', $withdrawal)
            ->with('success', __('app.withdrawals.flash_recorded'));
    }

    public function show(Request $request, Withdrawal $withdrawal)
    {
        $user = $request->user();
        $current = $user?->fresh() ?? $user;

        abort_unless(
            $current !== null && ($current->isAdmin() || $current->isPetugas()) && $current->isActiveAccount(),
            403
        );

        $withdrawal->load(['customer', 'officer', 'requester', 'processor']);

        return view('withdrawals.show', compact('withdrawal'));
    }

    public function approve(ApproveWithdrawalRequest $request, Withdrawal $withdrawal)
    {
        $this->withdrawalService->approveOnlineWithdrawal(
            withdrawal: $withdrawal,
            transferReference: $request->validated()['transfer_reference'],
            processor: $request->user(),
        );

        $routePrefix = $request->user()->isPetugas() ? 'petugas.penarikan' : 'admin.penarikan';

        return redirect()
            ->route($routePrefix . '.show', $withdrawal)
            ->with('success', __('app.withdrawals.flash_approved'));
    }

    public function reject(RejectWithdrawalRequest $request, Withdrawal $withdrawal)
    {
        $this->withdrawalService->rejectOnlineWithdrawal(
            withdrawal: $withdrawal,
            reason: $request->validated()['rejection_reason'],
            processor: $request->user(),
        );

        $routePrefix = $request->user()->isPetugas() ? 'petugas.penarikan' : 'admin.penarikan';

        return redirect()
            ->route($routePrefix . '.show', $withdrawal)
            ->with('success', __('app.withdrawals.flash_rejected'));
    }
}
