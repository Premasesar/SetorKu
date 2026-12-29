<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Layanan transaksi penarikan saldo nasabah (tunai oleh petugas & online oleh nasabah) — PBI-05 / PBI-20.
 *
 * Seluruh validasi kecukupan saldo, pemotongan saldo, pengembalian saldo saat ditolak,
 * serta perubahan status final dilakukan atomik memakai DB::transaction + lockForUpdate.
 */
class WithdrawalService
{
    public function minOnlineAmount(): float
    {
        return (float) max(1, (int) config('setorku.withdrawal.min_online_amount', 10000));
    }

    /**
     * Daftar penyedia penarikan online per metode dari config.
     *
     * @return array<string, list<string>>
     */
    public function providersByMethod(): array
    {
        $configured = config('setorku.withdrawal.providers', []);

        return [
            Withdrawal::METHOD_BANK => array_values($configured[Withdrawal::METHOD_BANK] ?? ['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI']),
            Withdrawal::METHOD_EWALLET => array_values($configured[Withdrawal::METHOD_EWALLET] ?? ['DANA', 'GoPay', 'OVO', 'ShopeePay']),
        ];
    }

    /**
     * @return list<string>
     */
    public function providersForMethod(string $method): array
    {
        return $this->providersByMethod()[$method] ?? [];
    }

    /**
     * Penarikan tunai langsung oleh Petugas aktif di bank sampah (PBI-05).
     * Langsung berstatus 'berhasil'.
     */
    public function recordWithdrawal(int $customerId, float|string $amount, User $officer): Withdrawal
    {
        $isActiveOfficer = $officer->isActiveAccount() && ($officer->fresh()?->isActiveAccount() ?? false);
        abort_unless($officer->isPetugas() && $isActiveOfficer, 403);

        $amountNum = round((float) $amount, 2);
        if ($amountNum <= 0) {
            throw ValidationException::withMessages([
                'amount' => __('app.withdrawals.err_amount_positive'),
            ]);
        }

        return DB::transaction(function () use ($customerId, $amountNum, $officer) {
            $customer = Customer::whereKey($customerId)->lockForUpdate()->first();

            if ($customer === null || ! $customer->is_active) {
                throw ValidationException::withMessages([
                    'customer_id' => __('app.deposits.err_customer_inactive'),
                ]);
            }

            $currentBalance = round((float) $customer->balance, 2);

            if ($amountNum > $currentBalance) {
                throw ValidationException::withMessages([
                    'amount' => __('app.withdrawals.err_insufficient_balance'),
                ]);
            }

            $newBalance = round($currentBalance - $amountNum, 2);

            if ($newBalance < 0) {
                throw ValidationException::withMessages([
                    'amount' => __('app.withdrawals.err_negative_balance'),
                ]);
            }

            $now = now();

            $withdrawal = new Withdrawal([
                'customer_id' => $customer->id,
                'officer_id' => $officer->id,
                'method' => Withdrawal::METHOD_TUNAI,
                'amount' => $amountNum,
                'requested_by' => $officer->id,
            ]);
            $withdrawal->status = Withdrawal::STATUS_BERHASIL;
            $withdrawal->processed_by = $officer->id;
            $withdrawal->processed_at = $now;
            $withdrawal->save();

            $customer->balance = $newBalance;
            $customer->save();

            return $withdrawal;
        });
    }

    /**
     * Pengajuan penarikan saldo online (bank / e-wallet) oleh Nasabah aktif — PBI-20.
     * Saldo langsung dipotong saat pengajuan dan berstatus 'menunggu'.
     * Nama pemilik (account_holder) diisi otomatis dari nama nasabah di server.
     *
     * @param  array{method: string, provider_name: string, account_number: string, amount: float|string}  $data
     */
    public function requestOnlineWithdrawal(int $customerId, array $data, User $actor): Withdrawal
    {
        abort_unless($actor->isNasabah(), 403);

        $method = trim((string) ($data['method'] ?? ''));
        if (! in_array($method, Withdrawal::ONLINE_METHODS, true)) {
            throw ValidationException::withMessages([
                'method' => __('app.withdrawals.err_invalid_method'),
            ]);
        }

        $providerName = trim((string) ($data['provider_name'] ?? ''));
        $allowedProviders = $this->providersForMethod($method);
        if (! in_array($providerName, $allowedProviders, true)) {
            throw ValidationException::withMessages([
                'provider_name' => __('app.withdrawals.err_invalid_provider'),
            ]);
        }

        $accountNumber = trim((string) ($data['account_number'] ?? ''));
        if ($accountNumber === '' || ! preg_match('/^[0-9]+$/', $accountNumber)) {
            throw ValidationException::withMessages([
                'account_number' => __('app.withdrawals.err_account_digits_only'),
            ]);
        }

        if ($method === Withdrawal::METHOD_EWALLET) {
            if (! str_starts_with($accountNumber, '08')) {
                throw ValidationException::withMessages([
                    'account_number' => __('app.withdrawals.err_ewallet_prefix'),
                ]);
            }

            if (strlen($accountNumber) < 10 || strlen($accountNumber) > 15) {
                throw ValidationException::withMessages([
                    'account_number' => __('validation.between.string', [
                        'attribute' => __('validation.attributes.account_number_ewallet'),
                        'min' => 10,
                        'max' => 15,
                    ]),
                ]);
            }
        } elseif (strlen($accountNumber) < 8 || strlen($accountNumber) > 25) {
            throw ValidationException::withMessages([
                'account_number' => __('validation.between.string', [
                    'attribute' => __('validation.attributes.account_number_bank'),
                    'min' => 8,
                    'max' => 25,
                ]),
            ]);
        }

        $minAmount = $this->minOnlineAmount();
        $amountNum = round((float) ($data['amount'] ?? 0), 2);
        if ($amountNum <= 0) {
            throw ValidationException::withMessages([
                'amount' => __('app.withdrawals.err_amount_positive'),
            ]);
        }

        if ($amountNum < $minAmount) {
            throw ValidationException::withMessages([
                'amount' => __('app.withdrawals.err_min_online', [
                    'min' => format_rupiah($minAmount, 0),
                ]),
            ]);
        }

        return DB::transaction(function () use ($customerId, $actor, $method, $providerName, $accountNumber, $amountNum) {
            $customer = Customer::whereKey($customerId)->lockForUpdate()->first();

            if ($customer === null || ! $customer->is_active) {
                throw ValidationException::withMessages([
                    'customer_id' => __('app.deposits.err_customer_inactive'),
                ]);
            }

            abort_unless((int) $customer->user_id === (int) $actor->id, 403);

            $currentBalance = round((float) $customer->balance, 2);

            if ($amountNum > $currentBalance) {
                throw ValidationException::withMessages([
                    'amount' => __('app.withdrawals.err_insufficient_balance'),
                ]);
            }

            $newBalance = round($currentBalance - $amountNum, 2);
            if ($newBalance < 0) {
                throw ValidationException::withMessages([
                    'amount' => __('app.withdrawals.err_negative_balance'),
                ]);
            }

            $withdrawal = new Withdrawal([
                'customer_id' => $customer->id,
                'officer_id' => null,
                'method' => $method,
                'amount' => $amountNum,
                'provider_name' => $providerName,
                'account_number' => $accountNumber,
                'account_holder' => trim((string) $customer->name),
                'requested_by' => $actor->id,
            ]);
            $withdrawal->status = Withdrawal::STATUS_MENUNGGU;
            $withdrawal->processed_by = null;
            $withdrawal->processed_at = null;
            $withdrawal->transfer_reference = null;
            $withdrawal->rejection_reason = null;
            $withdrawal->save();

            $customer->balance = $newBalance;
            $customer->save();

            return $withdrawal;
        });
    }

    /**
     * Tandai penarikan online 'menunggu' menjadi 'berhasil' setelah transfer manual oleh Admin atau Petugas aktif.
     * Menggunakan lockForUpdate agar pengajuan tidak bisa diproses dua kali secara bersamaan.
     * Tetap dapat diproses meskipun nasabah telah dinonaktifkan setelah pengajuan dibuat.
     */
    public function approveOnlineWithdrawal(Withdrawal $withdrawal, string $transferReference, User $processor): Withdrawal
    {
        $isActiveProcessor = $processor->isActiveAccount() && ($processor->fresh()?->isActiveAccount() ?? false);
        abort_unless(($processor->isAdmin() || $processor->isPetugas()) && $isActiveProcessor, 403);

        $cleanReference = trim($transferReference);
        if ($cleanReference === '') {
            throw ValidationException::withMessages([
                'transfer_reference' => __('app.withdrawals.err_reference_required'),
            ]);
        }

        return DB::transaction(function () use ($withdrawal, $cleanReference, $processor) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isOnline() || ! $locked->isMenunggu()) {
                throw ValidationException::withMessages([
                    'status' => __('app.withdrawals.err_already_processed'),
                ]);
            }

            $locked->status = Withdrawal::STATUS_BERHASIL;
            $locked->transfer_reference = $cleanReference;
            $locked->rejection_reason = null;
            $locked->processed_by = $processor->id;
            $locked->processed_at = now();
            $locked->save();

            return $locked;
        });
    }

    /**
     * Tolak penarikan online 'menunggu' oleh Admin atau Petugas aktif dan kembalikan saldo nasabah tepat satu kali.
     * Menggunakan lockForUpdate agar penolakan/pengembalian saldo bersifat atomik dan hanya terjadi satu kali.
     * Tetap dapat diproses meskipun nasabah telah dinonaktifkan setelah pengajuan dibuat.
     */
    public function rejectOnlineWithdrawal(Withdrawal $withdrawal, string $reason, User $processor): Withdrawal
    {
        $isActiveProcessor = $processor->isActiveAccount() && ($processor->fresh()?->isActiveAccount() ?? false);
        abort_unless(($processor->isAdmin() || $processor->isPetugas()) && $isActiveProcessor, 403);

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => __('app.withdrawals.err_rejection_reason_required'),
            ]);
        }

        return DB::transaction(function () use ($withdrawal, $cleanReason, $processor) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isOnline() || ! $locked->isMenunggu()) {
                throw ValidationException::withMessages([
                    'status' => __('app.withdrawals.err_already_processed'),
                ]);
            }

            $customer = Customer::whereKey($locked->customer_id)->lockForUpdate()->firstOrFail();
            $customer->balance = round((float) $customer->balance + (float) $locked->amount, 2);
            $customer->save();

            $locked->status = Withdrawal::STATUS_DITOLAK;
            $locked->rejection_reason = $cleanReason;
            $locked->transfer_reference = null;
            $locked->processed_by = $processor->id;
            $locked->processed_at = now();
            $locked->save();

            return $locked;
        });
    }
}
