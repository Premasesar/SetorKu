<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\WithdrawalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature Test PBI-20: Penarikan Saldo Online (Transfer Manual oleh Admin).
 */
class OnlineWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    private function makeActors(float $balance = 100000.00): array
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin-pbi20@test.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $petugas = User::create([
            'name' => 'Petugas Test',
            'email' => 'petugas-pbi20@test.com',
            'password' => 'password',
            'role' => 'petugas',
        ]);

        $nasabahUser = User::create([
            'name' => 'Siti Nasabah',
            'email' => 'nasabah-pbi20@test.com',
            'password' => 'password',
            'role' => 'nasabah',
        ]);

        $customer = $nasabahUser->customer()->create([
            'name' => 'Siti Nasabah',
            'address' => 'Jl. Malioboro 10, Yogyakarta',
            'phone' => '081234567890',
        ]);
        $customer->forceFill([
            'balance' => $balance,
            'is_active' => true,
        ])->save();

        return [$admin, $petugas, $nasabahUser, $customer];
    }

    public function test_online_withdrawal_minimum_below_10000_is_rejected_and_10000_is_accepted_with_auto_holder(): void
    {
        [, , $nasabahUser, $customer] = $this->makeActors(50000.00);

        $failResp = $this->actingAs($nasabahUser)
            ->from(route('nasabah.penarikan.create'))
            ->post(route('nasabah.penarikan.store'), [
                'method' => Withdrawal::METHOD_BANK,
                'provider_name' => 'BCA',
                'account_number' => '7744991122',
                'amount' => 9999,
            ]);

        $failResp->assertRedirect(route('nasabah.penarikan.create'));
        $failResp->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('withdrawals', 0);
        $this->assertEquals(50000.00, (float) $customer->fresh()->balance);

        // Input account_holder dari browser (jika dimanipulasi) harus diabaikan; diisi otomatis dari nama nasabah
        $okResp = $this->actingAs($nasabahUser)
            ->post(route('nasabah.penarikan.store'), [
                'method' => Withdrawal::METHOD_EWALLET,
                'provider_name' => 'DANA',
                'account_number' => '081234567890',
                'account_holder' => 'Nama Palsu Dari Browser',
                'amount' => 10000,
            ]);

        $withdrawal = Withdrawal::firstOrFail();
        $okResp->assertRedirect(route('nasabah.riwayat.withdrawal', $withdrawal));

        $this->assertSame(Withdrawal::METHOD_EWALLET, $withdrawal->method);
        $this->assertSame(Withdrawal::STATUS_MENUNGGU, $withdrawal->status);
        $this->assertSame('DANA', $withdrawal->provider_name);
        $this->assertSame('Siti Nasabah', $withdrawal->account_holder);
        $this->assertEquals(10000.00, (float) $withdrawal->amount);
        $this->assertNull($withdrawal->officer_id);
        $this->assertSame($nasabahUser->id, $withdrawal->requested_by);
        $this->assertNull($withdrawal->processed_by);
        $this->assertNull($withdrawal->processed_at);
        $this->assertEquals(40000.00, (float) $customer->fresh()->balance);
    }

    public function test_provider_method_mismatch_and_invalid_account_or_phone_formats_are_rejected(): void
    {
        [, , $nasabahUser, $customer] = $this->makeActors(80000.00);

        // Bank dengan penyedia E-Wallet -> ditolak
        $this->actingAs($nasabahUser)
            ->from(route('nasabah.penarikan.create'))
            ->post(route('nasabah.penarikan.store'), [
                'method' => Withdrawal::METHOD_BANK,
                'provider_name' => 'DANA',
                'account_number' => '1234567890',
                'amount' => 10000,
            ])
            ->assertSessionHasErrors('provider_name');

        // E-Wallet dengan penyedia Bank -> ditolak
        $this->actingAs($nasabahUser)
            ->from(route('nasabah.penarikan.create'))
            ->post(route('nasabah.penarikan.store'), [
                'method' => Withdrawal::METHOD_EWALLET,
                'provider_name' => 'BCA',
                'account_number' => '081234567890',
                'amount' => 10000,
            ])
            ->assertSessionHasErrors('provider_name');

        // Penyedia di luar daftar config -> ditolak
        $this->actingAs($nasabahUser)
            ->from(route('nasabah.penarikan.create'))
            ->post(route('nasabah.penarikan.store'), [
                'method' => Withdrawal::METHOD_BANK,
                'provider_name' => 'Bank Lain',
                'account_number' => '1234567890',
                'amount' => 10000,
            ])
            ->assertSessionHasErrors('provider_name');

        // Nomor rekening mengandung strip / spasi / huruf -> ditolak
        foreach (['1234-5678-90', '1234 5678 90', '12345ABC90'] as $badBankNum) {
            $this->actingAs($nasabahUser)
                ->from(route('nasabah.penarikan.create'))
                ->post(route('nasabah.penarikan.store'), [
                    'method' => Withdrawal::METHOD_BANK,
                    'provider_name' => 'BRI',
                    'account_number' => $badBankNum,
                    'amount' => 10000,
                ])
                ->assertSessionHasErrors('account_number');
        }

        // Nomor HP e-wallet tidak diawali 08 atau mengandung non-angka -> ditolak
        foreach (['628123456789', '071234567890', '+62812345678', '0812-3456-789'] as $badPhone) {
            $this->actingAs($nasabahUser)
                ->from(route('nasabah.penarikan.create'))
                ->post(route('nasabah.penarikan.store'), [
                    'method' => Withdrawal::METHOD_EWALLET,
                    'provider_name' => 'GoPay',
                    'account_number' => $badPhone,
                    'amount' => 10000,
                ])
                ->assertSessionHasErrors('account_number');
        }

        $this->assertDatabaseCount('withdrawals', 0);
        $this->assertEquals(80000.00, (float) $customer->fresh()->balance);

        // Semua penyedia di config diterima saat cocok dengan metodenya
        $this->assertSame(['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI'], config('setorku.withdrawal.providers.bank'));
        $this->assertSame(['DANA', 'GoPay', 'OVO', 'ShopeePay'], config('setorku.withdrawal.providers.e_wallet'));
    }

    public function test_exceeding_balance_is_rejected_and_below_min_keeps_method_clickable_with_disabled_submit(): void
    {
        [, , $nasabahUser, $customer] = $this->makeActors(25000.00);

        $overResp = $this->actingAs($nasabahUser)
            ->from(route('nasabah.penarikan.create'))
            ->post(route('nasabah.penarikan.store'), [
                'method' => Withdrawal::METHOD_BANK,
                'provider_name' => 'BRI',
                'account_number' => '9876543210',
                'amount' => 25001,
            ]);

        $overResp->assertRedirect(route('nasabah.penarikan.create'));
        $overResp->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('withdrawals', 0);
        $this->assertEquals(25000.00, (float) $customer->fresh()->balance);

        // Saldo < Rp 10.000: form tanpa input Nama Pemilik, pilihan Bank & E-Wallet tetap aktif (tidak disabled), hanya tombol submit nonaktif + tampilkan kekurangan
        $customer->forceFill(['balance' => 6500.00])->save();

        $formResp = $this->actingAs($nasabahUser->fresh())->get(route('nasabah.penarikan.create'));
        $formResp->assertOk();
        $formResp->assertSee('Rp 3.500,00');
        $formResp->assertDontSee('name="account_holder"', false);
        $formResp->assertSee('<select id="provider_name"', false);

        $html = $formResp->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*value="bank"[^>]*>/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*value="e_wallet"[^>]*>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*value="bank"[^>]*disabled/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*value="e_wallet"[^>]*disabled/', $html);
        $this->assertMatchesRegularExpression('/<button type="submit"[\s\S]*?disabled/', $html);
    }

    public function test_admin_approve_and_reject_handle_balance_audit_recipient_reminder_and_final_state(): void
    {
        [$admin, , $nasabahUser, $customer] = $this->makeActors(80000.00);

        // Pengajuan 1: 30.000 -> akan disetujui
        $this->actingAs($nasabahUser)->post(route('nasabah.penarikan.store'), [
            'method' => Withdrawal::METHOD_BANK,
            'provider_name' => 'Mandiri',
            'account_number' => '1370012345678',
            'amount' => 30000,
        ]);
        $wApprove = Withdrawal::latest('id')->firstOrFail();

        // Pengajuan 2: 20.000 -> akan ditolak
        $this->actingAs($nasabahUser)->post(route('nasabah.penarikan.store'), [
            'method' => Withdrawal::METHOD_EWALLET,
            'provider_name' => 'GoPay',
            'account_number' => '081234567899',
            'amount' => 20000,
        ]);
        $wReject = Withdrawal::latest('id')->firstOrFail();

        // Detail admin wajib mengingatkan pencocokan nama penerima
        $this->actingAs($admin)->get(route('admin.penarikan.show', $wApprove))
            ->assertOk()
            ->assertSee('Siti Nasabah')
            ->assertSee('cocok dengan nama penerima');

        // Saldo terpotong langsung 30.000 + 20.000 = sisa 30.000
        $this->assertEquals(30000.00, (float) $customer->fresh()->balance);

        // Referensi transfer kosong / spasi ditolak
        $this->actingAs($admin)
            ->from(route('admin.penarikan.show', $wApprove))
            ->patch(route('admin.penarikan.approve', $wApprove), ['transfer_reference' => '   '])
            ->assertSessionHasErrors('transfer_reference');

        // Alasan penolakan kosong ditolak
        $this->actingAs($admin)
            ->from(route('admin.penarikan.show', $wReject))
            ->patch(route('admin.penarikan.reject', $wReject), ['rejection_reason' => '   '])
            ->assertSessionHasErrors('rejection_reason');

        // Admin menyetujui pengajuan 1
        $this->actingAs($admin)
            ->patch(route('admin.penarikan.approve', $wApprove), [
                'transfer_reference' => 'TRF-BCA-20261229-01',
            ])
            ->assertRedirect(route('admin.penarikan.show', $wApprove));

        $wApprove->refresh();
        $this->assertSame(Withdrawal::STATUS_BERHASIL, $wApprove->status);
        $this->assertSame('TRF-BCA-20261229-01', $wApprove->transfer_reference);
        $this->assertSame($admin->id, $wApprove->processed_by);
        $this->assertNotNull($wApprove->processed_at);
        $this->assertEquals(30000.00, (float) $customer->fresh()->balance);

        // Tidak bisa diproses dua kali
        $this->actingAs($admin)
            ->from(route('admin.penarikan.show', $wApprove))
            ->patch(route('admin.penarikan.reject', $wApprove), ['rejection_reason' => 'Coba ulang'])
            ->assertSessionHasErrors('status');
        $this->assertSame(Withdrawal::STATUS_BERHASIL, $wApprove->fresh()->status);
        $this->assertEquals(30000.00, (float) $customer->fresh()->balance);

        // Admin menolak pengajuan 2 -> saldo kembali tepat satu kali
        $this->actingAs($admin)
            ->patch(route('admin.penarikan.reject', $wReject), [
                'rejection_reason' => 'Nama pemilik rekening tidak cocok',
            ])
            ->assertRedirect(route('admin.penarikan.show', $wReject));

        $wReject->refresh();
        $this->assertSame(Withdrawal::STATUS_DITOLAK, $wReject->status);
        $this->assertSame('Nama pemilik rekening tidak cocok', $wReject->rejection_reason);
        $this->assertSame($admin->id, $wReject->processed_by);
        $this->assertNotNull($wReject->processed_at);
        $this->assertEquals(50000.00, (float) $customer->fresh()->balance);

        // Tidak bisa diproses ulang (saldo tidak kembali dua kali)
        $this->actingAs($admin)
            ->from(route('admin.penarikan.show', $wReject))
            ->patch(route('admin.penarikan.reject', $wReject), ['rejection_reason' => 'Tolak dua kali'])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->from(route('admin.penarikan.show', $wReject))
            ->patch(route('admin.penarikan.approve', $wReject), ['transfer_reference' => 'TRF-DUP'])
            ->assertSessionHasErrors('status');

        $this->assertEquals(50000.00, (float) $customer->fresh()->balance);
    }

    public function test_account_number_is_masked_everywhere_except_admin_detail(): void
    {
        [$admin, $petugas, $nasabahUser] = $this->makeActors(50000.00);

        $fullAccount = '774499112233';
        $maskedAccount = '********2233';

        $this->actingAs($nasabahUser)->post(route('nasabah.penarikan.store'), [
            'method' => Withdrawal::METHOD_BANK,
            'provider_name' => 'BNI',
            'account_number' => $fullAccount,
            'amount' => 15000,
        ]);

        $withdrawal = Withdrawal::firstOrFail();

        $this->actingAs($nasabahUser->fresh())->get(route('nasabah.penarikan.create'))
            ->assertOk()
            ->assertSee('Transfer Bank')
            ->assertSee($maskedAccount)
            ->assertDontSee($fullAccount);

        $this->actingAs($nasabahUser->fresh())->get(route('nasabah.riwayat.index'))
            ->assertOk()
            ->assertSee($maskedAccount)
            ->assertDontSee($fullAccount);

        $this->actingAs($nasabahUser->fresh())->get(route('nasabah.riwayat.withdrawal', $withdrawal))
            ->assertOk()
            ->assertSee($maskedAccount)
            ->assertDontSee($fullAccount);

        $this->actingAs($petugas)->get(route('petugas.penarikan.index'))
            ->assertOk()
            ->assertSee($maskedAccount)
            ->assertDontSee($fullAccount);

        $this->actingAs($petugas)->get(route('petugas.penarikan.show', $withdrawal))
            ->assertOk()
            ->assertSee($maskedAccount)
            ->assertDontSee($fullAccount);

        $this->actingAs($admin)->get(route('admin.penarikan.index', ['status' => Withdrawal::STATUS_MENUNGGU]))
            ->assertOk()
            ->assertSee($maskedAccount)
            ->assertDontSee($fullAccount);

        $this->actingAs($admin)->get(route('admin.penarikan.show', $withdrawal))
            ->assertOk()
            ->assertSee($fullAccount);
    }

    public function test_role_access_and_customer_isolation_are_enforced(): void
    {
        [$admin, $petugas, $nasabahA] = $this->makeActors(50000.00);

        $nasabahB = User::create([
            'name' => 'Budi Lain',
            'email' => 'nasabah-b-pbi20@test.com',
            'password' => 'password',
            'role' => 'nasabah',
        ]);
        $customerB = $nasabahB->customer()->create([
            'name' => 'Budi Lain',
            'address' => 'Jl. Solo 99',
        ]);
        $customerB->forceFill([
            'balance' => 50000.00,
            'is_active' => true,
        ])->save();

        $this->actingAs($nasabahA)->post(route('nasabah.penarikan.store'), [
            'method' => Withdrawal::METHOD_BANK,
            'provider_name' => 'BCA',
            'account_number' => '8888123456',
            'amount' => 10000,
        ]);
        $withdrawalA = Withdrawal::firstOrFail();

        auth()->logout();
        $this->app['auth']->forgetGuards();
        $this->get(route('nasabah.penarikan.create'))->assertRedirect(route('login'));
        $this->patch(route('admin.penarikan.approve', $withdrawalA), ['transfer_reference' => 'X'])
            ->assertRedirect(route('login'));

        $this->actingAs($petugas)->get(route('nasabah.penarikan.create'))->assertForbidden();
        $this->actingAs($admin)->get(route('nasabah.penarikan.create'))->assertForbidden();

        $this->actingAs($nasabahA)->patch(route('admin.penarikan.approve', $withdrawalA), ['transfer_reference' => 'X'])
            ->assertForbidden();
        $this->actingAs($nasabahA)->patch(route('admin.penarikan.reject', $withdrawalA), ['rejection_reason' => 'X'])
            ->assertForbidden();
        $this->actingAs($petugas)->patch(route('admin.penarikan.approve', $withdrawalA), ['transfer_reference' => 'X'])
            ->assertForbidden();
        $this->actingAs($petugas)->patch(route('admin.penarikan.reject', $withdrawalA), ['rejection_reason' => 'X'])
            ->assertForbidden();

        $this->actingAs($nasabahB)->get(route('nasabah.riwayat.withdrawal', $withdrawalA))
            ->assertForbidden();
    }

    public function test_deactivated_customer_cannot_submit_new_request_but_admin_can_process_existing_pending_requests(): void
    {
        [$admin, , $nasabahUser, $customer] = $this->makeActors(60000.00);

        $service = app(WithdrawalService::class);
        $w1 = $service->requestOnlineWithdrawal($customer->id, [
            'method' => Withdrawal::METHOD_BANK,
            'provider_name' => 'BSI',
            'account_number' => '1122334455',
            'amount' => 15000,
        ], $nasabahUser);

        $w2 = $service->requestOnlineWithdrawal($customer->id, [
            'method' => Withdrawal::METHOD_EWALLET,
            'provider_name' => 'OVO',
            'account_number' => '081234567890',
            'amount' => 12000,
        ], $nasabahUser);

        $this->assertEquals(33000.00, (float) $customer->fresh()->balance);

        $customer->forceFill(['is_active' => false])->save();

        $this->actingAs($nasabahUser->fresh())
            ->from(route('nasabah.penarikan.create'))
            ->post(route('nasabah.penarikan.store'), [
                'method' => Withdrawal::METHOD_BANK,
                'provider_name' => 'BCA',
                'account_number' => '1122334455',
                'amount' => 10000,
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        try {
            $service->requestOnlineWithdrawal($customer->id, [
                'method' => Withdrawal::METHOD_BANK,
                'provider_name' => 'BCA',
                'account_number' => '1122334455',
                'amount' => 10000,
            ], $nasabahUser->fresh());
            $this->fail('Nasabah nonaktif seharusnya ditolak oleh WithdrawalService.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('customer_id', $e->errors());
        }

        $this->actingAs($admin)->get(route('admin.penarikan.show', $w1))->assertOk();
        $this->actingAs($admin)
            ->patch(route('admin.penarikan.approve', $w1), ['transfer_reference' => 'TRF-NONAKTIF-OK'])
            ->assertRedirect(route('admin.penarikan.show', $w1));
        $this->assertSame(Withdrawal::STATUS_BERHASIL, $w1->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.penarikan.reject', $w2), ['rejection_reason' => 'Akun bermasalah'])
            ->assertRedirect(route('admin.penarikan.show', $w2));
        $this->assertSame(Withdrawal::STATUS_DITOLAK, $w2->fresh()->status);
        $this->assertEquals(45000.00, (float) $customer->fresh()->balance);
    }

    public function test_petugas_cash_withdrawal_continues_working_with_tunai_and_berhasil(): void
    {
        [, $petugas, , $customer] = $this->makeActors(20000.00);

        $resp = $this->actingAs($petugas)
            ->post(route('petugas.penarikan.store'), [
                'customer_id' => $customer->id,
                'amount' => 5000,
            ]);

        $withdrawal = Withdrawal::firstOrFail();
        $resp->assertRedirect(route('petugas.penarikan.show', $withdrawal));

        $this->assertSame(Withdrawal::METHOD_TUNAI, $withdrawal->method);
        $this->assertSame(Withdrawal::STATUS_BERHASIL, $withdrawal->status);
        $this->assertSame($petugas->id, $withdrawal->officer_id);
        $this->assertSame($petugas->id, $withdrawal->requested_by);
        $this->assertSame($petugas->id, $withdrawal->processed_by);
        $this->assertNotNull($withdrawal->processed_at);
        $this->assertEquals(15000.00, (float) $customer->fresh()->balance);
    }

    public function test_customer_dashboard_counts_only_berhasil_and_shows_rejection_reason_in_history(): void
    {
        [$admin, , $nasabahUser, $customer] = $this->makeActors(90000.00);

        $this->actingAs($nasabahUser)->post(route('nasabah.penarikan.store'), [
            'method' => Withdrawal::METHOD_BANK,
            'provider_name' => 'BCA',
            'account_number' => '5556667778',
            'amount' => 20000,
        ]);
        $wApproved = Withdrawal::latest('id')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.penarikan.approve', $wApproved), [
            'transfer_reference' => 'TRF-OK-01',
        ]);

        $this->actingAs($nasabahUser)->post(route('nasabah.penarikan.store'), [
            'method' => Withdrawal::METHOD_EWALLET,
            'provider_name' => 'ShopeePay',
            'account_number' => '081234561111',
            'amount' => 15000,
        ]);

        $this->actingAs($nasabahUser)->post(route('nasabah.penarikan.store'), [
            'method' => Withdrawal::METHOD_BANK,
            'provider_name' => 'BRI',
            'account_number' => '1112223334',
            'amount' => 10000,
        ]);
        $wRejected = Withdrawal::latest('id')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.penarikan.reject', $wRejected), [
            'rejection_reason' => 'Nomor rekening tidak sesuai pemilik',
        ]);

        $dash = $this->actingAs($nasabahUser->fresh())->get(route('nasabah.dashboard'));
        $dash->assertOk();
        $this->assertEquals(55000.00, (float) $customer->fresh()->balance);
        $this->assertEquals(20000.00, (float) $dash->viewData('totalWithdrawals'));
        $this->assertSame(1, $dash->viewData('pendingWithdrawalsCount'));
        $this->assertEquals(15000.00, (float) $dash->viewData('pendingWithdrawalsAmount'));

        $this->actingAs($nasabahUser->fresh())->get(route('nasabah.riwayat.index'))
            ->assertOk()
            ->assertSee('Nomor rekening tidak sesuai pemilik');

        $this->actingAs($nasabahUser->fresh())->get(route('nasabah.riwayat.withdrawal', $wRejected))
            ->assertOk()
            ->assertSee('Nomor rekening tidak sesuai pemilik');
    }
}
