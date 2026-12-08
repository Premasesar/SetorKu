<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Deposit;
use App\Models\PickupRequest;
use App\Models\User;
use App\Models\WasteType;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiBatch5SmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $petugas;
    private User $nasabahA;
    private Customer $customerA;
    private User $nasabahB;
    private Customer $customerB;
    private WasteType $wasteType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin.b5@setorku.test',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $this->petugas = User::create([
            'name' => 'Bambang Sugianto',
            'email' => 'petugas.b5@setorku.test',
            'phone' => '081234567890',
            'password' => 'password123',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->nasabahA = User::create([
            'name' => 'Siti Rahayu',
            'email' => 'siti.b5@setorku.test',
            'password' => 'password123',
            'role' => 'nasabah',
        ]);

        $this->customerA = $this->nasabahA->customer()->create([
            'name' => 'Siti Rahayu',
            'phone' => '081298765432',
            'address' => 'Jl. Kaliurang KM 5, Sleman',
            'latitude' => -7.7654321,
            'longitude' => 110.3789123,
        ]);
        $this->customerA->forceFill(['balance' => 30000.00])->save();

        $this->nasabahB = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi.b5@setorku.test',
            'password' => 'password123',
            'role' => 'nasabah',
        ]);

        $this->customerB = $this->nasabahB->customer()->create([
            'name' => 'Budi Santoso',
            'phone' => '081211112222',
            'address' => 'Jl. Malioboro No. 12, Yogyakarta',
            'latitude' => -7.7926000,
            'longitude' => 110.3658000,
        ]);
        $this->customerB->forceFill(['balance' => 15000.00])->save();

        $this->wasteType = WasteType::create([
            'name' => 'Plastik PET',
            'unit' => 'kg',
            'price_per_unit' => 4500.00,
        ]);
    }

    private function createPickup(array $attributes): PickupRequest
    {
        $pickup = new PickupRequest();
        $pickup->forceFill($attributes)->save();

        return $pickup->fresh();
    }

    public function test_nasabah_pickup_views_render_ui_nasabah_and_enforce_isolation(): void
    {
        // Guest dialihkan ke login
        $this->get(route('nasabah.penjemputan.index'))->assertRedirect(route('login'));

        // 1. Index saat kosong
        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.penjemputan.index'))
            ->assertOk()
            ->assertSee('sk-nasabah-header', false)
            ->assertSee('sk-hero', false)
            ->assertSee('Penjemputan Sampah')
            ->assertSee('Ajukan Penjemputan Baru')
            ->assertSee('Belum ada pengajuan penjemputan sampah.');

        // Buat 4 status penjemputan
        $pending = $this->createPickup([
            'customer_id' => $this->customerA->id,
            'requested_date' => now()->addDays(1)->toDateString(),
            'address' => 'Jl. Kaliurang KM 5, Sleman',
            'latitude' => -7.7654321,
            'longitude' => 110.3789123,
            'notes' => 'Kardus 4 kg',
            'status' => PickupRequest::STATUS_MENUNGGU,
        ]);

        $scheduled = $this->createPickup([
            'customer_id' => $this->customerA->id,
            'officer_id' => $this->petugas->id,
            'requested_date' => now()->addDays(2)->toDateString(),
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'address' => 'Jl. Kaliurang KM 5, Sleman',
            'latitude' => -7.7654321,
            'longitude' => 110.3789123,
            'status' => PickupRequest::STATUS_TERJADWAL,
        ]);

        $rejected = $this->createPickup([
            'customer_id' => $this->customerA->id,
            'requested_date' => now()->addDays(3)->toDateString(),
            'address' => 'Jl. Kaliurang KM 5, Sleman',
            'latitude' => -7.7654321,
            'longitude' => 110.3789123,
            'status' => PickupRequest::STATUS_DITOLAK,
            'rejection_reason' => 'Di luar jangkauan armada pada tanggal tersebut.',
        ]);

        $completed = $this->createPickup([
            'customer_id' => $this->customerA->id,
            'officer_id' => $this->petugas->id,
            'requested_date' => now()->toDateString(),
            'scheduled_date' => now()->toDateString(),
            'completed_at' => now(),
            'address' => 'Jl. Kaliurang KM 5, Sleman',
            'latitude' => -7.7654321,
            'longitude' => 110.3789123,
            'status' => PickupRequest::STATUS_SELESAI,
        ]);

        $deposit = Deposit::create([
            'customer_id' => $this->customerA->id,
            'waste_type_id' => $this->wasteType->id,
            'officer_id' => $this->petugas->id,
            'pickup_request_id' => $completed->id,
            'weight' => 4.000,
            'price_per_unit' => 4500.00,
            'total_value' => 18000.00,
        ]);

        // 2. Index terisi 4 status
        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.penjemputan.index'))
            ->assertOk()
            ->assertSee('sk-table', false)
            ->assertSee('sk-mobile-list', false)
            ->assertSee($pending->code)
            ->assertSee($scheduled->code)
            ->assertSee($rejected->code)
            ->assertSee($completed->code)
            ->assertSee('Menunggu')
            ->assertSee('Terjadwal')
            ->assertSee('Ditolak')
            ->assertSee('Selesai')
            ->assertSee('Detail');

        // 3. Create form
        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.penjemputan.create'))
            ->assertOk()
            ->assertSee('sk-nasabah-header', false)
            ->assertSee('sk-hero', false)
            ->assertSee('Ajukan Penjemputan Sampah')
            ->assertSee('id="pickup-map"', false)
            ->assertSee('name="requested_date"', false)
            ->assertSee('name="address"', false)
            ->assertSee('name="latitude"', false)
            ->assertSee('name="longitude"', false)
            ->assertSee('name="notes"', false)
            ->assertSee('Kirim Pengajuan')
            ->assertSee('Batal');

        // 4. Show ditolak & selesai
        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.penjemputan.show', $rejected))
            ->assertOk()
            ->assertSee('sk-nasabah-header', false)
            ->assertSee('id="detail-map"', false)
            ->assertSee('Alasan Penolakan:')
            ->assertSee('Di luar jangkauan armada pada tanggal tersebut.');

        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.penjemputan.show', $completed))
            ->assertOk()
            ->assertSee('Daftar Bukti Setoran Hasil Penjemputan')
            ->assertSee($deposit->code)
            ->assertSee('sk-mobile-list', false)
            ->assertSee(route('nasabah.riwayat.deposit', $deposit), false);

        // 5. Isolasi antar nasabah & peran lain
        $this->actingAs($this->nasabahB)->get(route('nasabah.penjemputan.show', $completed))->assertForbidden();
        $this->actingAs($this->admin)->get(route('nasabah.penjemputan.index'))->assertForbidden();
        $this->actingAs($this->petugas)->get(route('nasabah.penjemputan.index'))->assertForbidden();
    }

    public function test_nasabah_transactions_and_receipts_render_ui_nasabah_and_enforce_isolation(): void
    {
        // Guest dialihkan ke login
        $this->get(route('nasabah.riwayat.index'))->assertRedirect(route('login'));

        // 1. Riwayat kosong
        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.riwayat.index'))
            ->assertOk()
            ->assertSee('sk-nasabah-header', false)
            ->assertSee('sk-hero', false)
            ->assertSee('Riwayat Setoran &amp; Penarikan', false)
            ->assertSee('Belum ada riwayat transaksi.');

        $pickup = $this->createPickup([
            'customer_id' => $this->customerA->id,
            'officer_id' => $this->petugas->id,
            'requested_date' => now()->toDateString(),
            'scheduled_date' => now()->toDateString(),
            'completed_at' => now(),
            'address' => 'Jl. Kaliurang KM 5, Sleman',
            'latitude' => -7.7654321,
            'longitude' => 110.3789123,
            'status' => PickupRequest::STATUS_SELESAI,
        ]);

        $deposit = Deposit::create([
            'customer_id' => $this->customerA->id,
            'waste_type_id' => $this->wasteType->id,
            'officer_id' => $this->petugas->id,
            'pickup_request_id' => $pickup->id,
            'weight' => 5.000,
            'price_per_unit' => 4500.00,
            'total_value' => 22500.00,
        ]);

        $withdrawal = Withdrawal::create([
            'customer_id' => $this->customerA->id,
            'officer_id' => $this->petugas->id,
            'amount' => 10000.00,
        ]);

        // 2. Riwayat terisi & filter
        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.riwayat.index'))
            ->assertOk()
            ->assertSee('sk-table', false)
            ->assertSee('sk-mobile-list', false)
            ->assertSee('name="type"', false)
            ->assertSee('Semua Transaksi')
            ->assertSee('Setoran Saja')
            ->assertSee('Penarikan Saja')
            ->assertSee($deposit->code)
            ->assertSee($withdrawal->code)
            ->assertSee('Dari penjemputan ' . $pickup->code)
            ->assertSee('Bukti');

        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.riwayat.index', ['type' => 'setoran']))
            ->assertOk()
            ->assertSee('Reset')
            ->assertSee($deposit->code)
            ->assertDontSee($withdrawal->code);

        // 3. Bukti setoran
        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.riwayat.deposit', $deposit))
            ->assertOk()
            ->assertSee('sk-nasabah-header', false)
            ->assertSee('d-print-none', false)
            ->assertSee('Bukti Setoran Sampah — SetorKu')
            ->assertSee($deposit->code)
            ->assertSee('Dari penjemputan ' . $pickup->code)
            ->assertSee('Harga Satuan (Snapshot)')
            ->assertSee('window.print()', false)
            ->assertSee('Riwayat Transaksi');

        // 4. Bukti penarikan
        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.riwayat.withdrawal', $withdrawal))
            ->assertOk()
            ->assertSee('sk-nasabah-header', false)
            ->assertSee('d-print-none', false)
            ->assertSee('Bukti Penarikan Saldo — SetorKu')
            ->assertSee($withdrawal->code)
            ->assertSee('Nominal Penarikan')
            ->assertSee('window.print()', false)
            ->assertSee('Riwayat Transaksi');

        // 5. Isolasi antar nasabah & peran lain
        $this->actingAs($this->nasabahB)->get(route('nasabah.riwayat.deposit', $deposit))->assertForbidden();
        $this->actingAs($this->nasabahB)->get(route('nasabah.riwayat.withdrawal', $withdrawal))->assertForbidden();
        $this->actingAs($this->admin)->get(route('nasabah.riwayat.index'))->assertForbidden();
        $this->actingAs($this->petugas)->get(route('nasabah.riwayat.index'))->assertForbidden();
    }

    public function test_nasabah_profile_and_card_render_ui_nasabah_and_enforce_isolation(): void
    {
        // Guest dialihkan ke login
        $this->get(route('nasabah.profil.edit'))->assertRedirect(route('login'));

        // 1. Profil baca-saja
        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.profil.edit'))
            ->assertOk()
            ->assertSee('sk-nasabah-header', false)
            ->assertSee('sk-hero', false)
            ->assertSee('Informasi Akun')
            ->assertSee('Data Diri')
            ->assertSee('Ubah Profil')
            ->assertSee('data-map-picker-mode="view"', false)
            ->assertDontSee('name="latitude"', false);

        // 2. Ubah profil
        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.profil.ubah'))
            ->assertOk()
            ->assertSee('sk-nasabah-header', false)
            ->assertSee('sk-hero', false)
            ->assertSee('id="profile-edit-form"', false)
            ->assertSee('id="profile-submit-btn"', false)
            ->assertSee('data-map-picker-mode="edit"', false)
            ->assertSee('Ubah Titik')
            ->assertSee('Kembalikan Titik Semula')
            ->assertSee('Hapus Titik')
            ->assertSee('Simpan Perubahan')
            ->assertSee('Batal');

        // 3. Kartu QR nasabah (verifikasi ui-nasabah & tanpa saldo)
        $this->actingAs($this->nasabahA)
            ->get(route('nasabah.kartu.show'))
            ->assertOk()
            ->assertSee('sk-nasabah-header', false)
            ->assertSee('id="customer-qr-code"', false)
            ->assertSee('data-qr-payload="' . $this->customerA->code . '"', false)
            ->assertSee('Cetak Kartu')
            ->assertDontSee('30.000');

        // 4. Isolasi peran & antar nasabah
        $this->actingAs($this->nasabahB)->get(route('nasabah.kartu.show', $this->customerA))->assertForbidden();
        $this->actingAs($this->admin)->get(route('nasabah.profil.edit'))->assertForbidden();
        $this->actingAs($this->petugas)->get(route('nasabah.profil.ubah'))->assertForbidden();
    }
}
