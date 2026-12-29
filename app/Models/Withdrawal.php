<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Withdrawal (Penarikan Saldo Nasabah Tunai & Online) — PBI-05 / PBI-20.
 *
 * Kolom status, processed_by, processed_at, transfer_reference, dan rejection_reason
 * dikelola hanya melalui WithdrawalService di backend.
 */
class Withdrawal extends Model
{
    use HasFactory;

    public const METHOD_TUNAI = 'tunai';
    public const METHOD_BANK = 'bank';
    public const METHOD_EWALLET = 'e_wallet';

    public const METHODS = [
        self::METHOD_TUNAI,
        self::METHOD_BANK,
        self::METHOD_EWALLET,
    ];

    public const ONLINE_METHODS = [
        self::METHOD_BANK,
        self::METHOD_EWALLET,
    ];

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_BERHASIL = 'berhasil';
    public const STATUS_DITOLAK = 'ditolak';

    public const STATUSES = [
        self::STATUS_MENUNGGU,
        self::STATUS_BERHASIL,
        self::STATUS_DITOLAK,
    ];

    protected $fillable = [
        'customer_id',
        'officer_id',
        'method',
        'amount',
        'provider_name',
        'account_number',
        'account_holder',
        'requested_by',
    ];

    protected $attributes = [
        'method' => self::METHOD_TUNAI,
        'status' => self::STATUS_BERHASIL,
    ];

    protected static function booted(): void
    {
        static::creating(function (Withdrawal $withdrawal): void {
            if ($withdrawal->method === null || $withdrawal->method === '') {
                $withdrawal->method = self::METHOD_TUNAI;
            }
            if ($withdrawal->status === null || $withdrawal->status === '') {
                $withdrawal->status = self::STATUS_BERHASIL;
            }
            if ($withdrawal->method === self::METHOD_TUNAI && $withdrawal->officer_id !== null) {
                $withdrawal->requested_by ??= $withdrawal->officer_id;
                $withdrawal->processed_by ??= $withdrawal->officer_id;
            }
            if ($withdrawal->status === self::STATUS_BERHASIL && $withdrawal->processed_at === null) {
                $withdrawal->processed_at = $withdrawal->created_at ?? now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'officer_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function getCodeAttribute(): string
    {
        return sprintf('TRK-%04d', $this->id);
    }

    public function isTunai(): bool
    {
        return $this->method === self::METHOD_TUNAI;
    }

    public function isOnline(): bool
    {
        return in_array($this->method, self::ONLINE_METHODS, true);
    }

    public function isMenunggu(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    public function isBerhasil(): bool
    {
        return $this->status === self::STATUS_BERHASIL;
    }

    public function isDitolak(): bool
    {
        return $this->status === self::STATUS_DITOLAK;
    }

    public function statusLabel(): string
    {
        return __('app.withdrawals.statuses.' . $this->status);
    }

    public function methodLabel(): string
    {
        return __('app.withdrawals.methods.' . $this->method);
    }

    /**
     * Samarkan nomor rekening / nomor HP untuk tampilan daftar dan portal nasabah.
     * Contoh: "1234567890" -> "******7890", "08123" -> "*8123".
     */
    public function maskedAccountNumber(): string
    {
        return self::maskAccountNumber($this->account_number);
    }

    public static function maskAccountNumber(?string $number): string
    {
        $clean = trim((string) $number);
        if ($clean === '') {
            return '-';
        }

        $len = mb_strlen($clean);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        $visible = mb_substr($clean, -4);
        $maskLen = max(4, min($len - 4, 8));

        return str_repeat('*', $maskLen) . $visible;
    }
}
