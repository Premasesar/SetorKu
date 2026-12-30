<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration PBI-20: Penarikan Saldo Online ke Rekening Bank / E-Wallet (Transfer Manual Admin).
 *
 * - Mengubah officer_id menjadi nullable agar penarikan online nasabah tersimpan tanpa petugas lapangan.
 * - Menambah kolom method, status, detail rekening/e-wallet, requested_by, processed_by,
 *   processed_at, transfer_reference, dan rejection_reason.
 * - Mengisi data penarikan lama sebagai metode 'tunai', status 'berhasil', serta
 *   requested_by = officer_id, processed_by = officer_id, processed_at = created_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            $table->unsignedBigInteger('officer_id')->nullable()->change();

            $table->string('method', 20)->default('tunai')->after('officer_id');
            $table->string('status', 20)->default('berhasil')->after('method');
            $table->string('provider_name', 100)->nullable()->after('amount');
            $table->string('account_number', 50)->nullable()->after('provider_name');
            $table->string('account_holder', 150)->nullable()->after('account_number');

            $table->foreignId('requested_by')->nullable()->after('account_holder')->constrained('users')->restrictOnDelete();
            $table->foreignId('processed_by')->nullable()->after('requested_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('processed_at')->nullable()->after('processed_by');

            $table->string('transfer_reference', 120)->nullable()->after('processed_at');
            $table->text('rejection_reason')->nullable()->after('transfer_reference');

            $table->index(['status', 'created_at'], 'withdrawals_status_created_idx');
            $table->index(['status', 'processed_at'], 'withdrawals_status_processed_idx');
            $table->index(['customer_id', 'status'], 'withdrawals_customer_status_idx');
        });

        // Isi jejak audit untuk seluruh data penarikan lama (tunai langsung berhasil)
        DB::table('withdrawals')->update([
            'method' => 'tunai',
            'status' => 'berhasil',
            'requested_by' => DB::raw('officer_id'),
            'processed_by' => DB::raw('officer_id'),
            'processed_at' => DB::raw('created_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            $table->dropIndex('withdrawals_status_created_idx');
            $table->dropIndex('withdrawals_status_processed_idx');
            $table->dropIndex('withdrawals_customer_status_idx');

            $table->dropForeign(['requested_by']);
            $table->dropForeign(['processed_by']);

            $table->dropColumn([
                'method',
                'status',
                'provider_name',
                'account_number',
                'account_holder',
                'requested_by',
                'processed_by',
                'processed_at',
                'transfer_reference',
                'rejection_reason',
            ]);
        });
    }
};
