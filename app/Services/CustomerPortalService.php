<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Withdrawal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Layanan Portal Nasabah — PBI-06 / PBI-20.
 *
 * Menyediakan kueri gabungan setoran & penarikan (tunai maupun online) yang
 * terisolasi ketat untuk satu nasabah (customer_id), terurut waktu terbaru, dan terpaginasi.
 */
class CustomerPortalService
{
    public function recentTransactions(Customer $customer, int $limit = 5): Collection
    {
        return $this->combinedTransactionsQuery($customer)
            ->limit($limit)
            ->get()
            ->map(fn (object $row) => $this->transformRow($row));
    }

    public function paginatedTransactions(Customer $customer, int $perPage = 10, string $type = 'all'): LengthAwarePaginator
    {
        return $this->combinedTransactionsQuery($customer, $type)
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (object $row) => $this->transformRow($row));
    }

    private function combinedTransactionsQuery(Customer $customer, string $type = 'all'): Builder
    {
        $deposits = DB::table('deposits')
            ->join('waste_types', 'deposits.waste_type_id', '=', 'waste_types.id')
            ->join('users as officers', 'deposits.officer_id', '=', 'officers.id')
            ->where('deposits.customer_id', $customer->id)
            ->selectRaw(
                "'setoran' as type, " .
                "deposits.id as record_id, " .
                "deposits.pickup_request_id as pickup_request_id, " .
                "deposits.total_value as amount, " .
                "deposits.weight as weight, " .
                "waste_types.name as waste_type_name, " .
                "waste_types.unit as waste_unit, " .
                "deposits.price_per_unit as price_per_unit, " .
                "'tunai' as withdrawal_method, " .
                "'berhasil' as withdrawal_status, " .
                "NULL as provider_name, " .
                "NULL as account_number, " .
                "NULL as transfer_reference, " .
                "NULL as rejection_reason, " .
                "officers.name as officer_name, " .
                "NULL as processor_name, " .
                "NULL as processor_role, " .
                "deposits.created_at as transacted_at"
            );

        $withdrawals = DB::table('withdrawals')
            ->leftJoin('users as officers', 'withdrawals.officer_id', '=', 'officers.id')
            ->leftJoin('users as processors', 'withdrawals.processed_by', '=', 'processors.id')
            ->where('withdrawals.customer_id', $customer->id)
            ->selectRaw(
                "'penarikan' as type, " .
                "withdrawals.id as record_id, " .
                "NULL as pickup_request_id, " .
                "withdrawals.amount as amount, " .
                "NULL as weight, " .
                "NULL as waste_type_name, " .
                "NULL as waste_unit, " .
                "NULL as price_per_unit, " .
                "withdrawals.method as withdrawal_method, " .
                "withdrawals.status as withdrawal_status, " .
                "withdrawals.provider_name as provider_name, " .
                "withdrawals.account_number as account_number, " .
                "withdrawals.transfer_reference as transfer_reference, " .
                "withdrawals.rejection_reason as rejection_reason, " .
                "officers.name as officer_name, " .
                "processors.name as processor_name, " .
                "processors.role as processor_role, " .
                "withdrawals.created_at as transacted_at"
            );

        $source = match ($type) {
            'setoran' => $deposits,
            'penarikan' => $withdrawals,
            default => $deposits->unionAll($withdrawals),
        };

        return DB::query()
            ->fromSub($source, 'combined_transactions')
            ->orderByDesc('transacted_at')
            ->orderByDesc('record_id');
    }

    private function transformRow(object $row): object
    {
        $id = (int) $row->record_id;
        $isDeposit = $row->type === 'setoran';
        $pickupId = $row->pickup_request_id !== null ? (int) $row->pickup_request_id : null;

        return (object) [
            'type' => $row->type,
            'record_id' => $id,
            'code' => sprintf('%s-%04d', $isDeposit ? 'STR' : 'TRK', $id),
            'pickup_request_id' => $pickupId,
            'pickup_code' => $pickupId !== null ? sprintf('JMP-%04d', $pickupId) : null,
            'amount' => (float) $row->amount,
            'weight' => $row->weight !== null ? (float) $row->weight : null,
            'waste_type_name' => $row->waste_type_name,
            'waste_unit' => $row->waste_unit,
            'price_per_unit' => $row->price_per_unit !== null ? (float) $row->price_per_unit : null,
            'withdrawal_method' => $row->withdrawal_method ?? Withdrawal::METHOD_TUNAI,
            'withdrawal_status' => $row->withdrawal_status ?? Withdrawal::STATUS_BERHASIL,
            'provider_name' => $row->provider_name,
            'masked_account_number' => $row->account_number !== null
                ? Withdrawal::maskAccountNumber((string) $row->account_number)
                : null,
            'transfer_reference' => $row->transfer_reference,
            'rejection_reason' => $row->rejection_reason,
            'officer_name' => $row->officer_name,
            'processor_name' => $row->processor_name,
            'processor_role' => $row->processor_role,
            'transacted_at' => $row->transacted_at ? Carbon::parse($row->transacted_at) : null,
        ];
    }
}
