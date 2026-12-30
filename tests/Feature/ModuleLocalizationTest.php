<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\PickupRequest;
use App\Models\User;
use App\Models\WasteType;
use App\Models\Withdrawal;
use App\Services\DepositService;
use App\Services\PickupService;
use App\Services\WithdrawalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature Test lokalisasi ID / EN untuk seluruh modul (Batch A, B, C)
 * serta pemulihan foto hero halaman autentikasi.
 */
class ModuleLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $petugas;
    private User $nasabahUser;
    private Customer $customer;
    private WasteType $wasteType;
    private Deposit $deposit;
    private Withdrawal $withdrawal;
    private PickupRequest $pendingPickup;
    private PickupRequest $scheduledPickup1;
    private PickupRequest $scheduledPickup2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Lokalisasi',
            'email' => 'admin.i18n@setorku.test',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->petugas = User::create([
            'name' => 'Petugas Lokalisasi',
            'email' => 'petugas.i18n@setorku.test',
            'phone' => '081200001111',
            'password' => 'password123',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->nasabahUser = User::create([
            'name' => 'Nasabah Lokalisasi',
            'email' => 'nasabah.i18n@setorku.test',
            'password' => 'password123',
            'role' => 'nasabah',
            'is_active' => true,
        ]);

        $this->customer = $this->nasabahUser->customer()->create([
            'name' => 'Nasabah Lokalisasi',
            'phone' => '081200002222',
            'address' => 'Jl. Malioboro No. 10, Yogyakarta',
            'latitude' => -7.7928000,
            'longitude' => 110.3658000,
        ]);

        $this->wasteType = WasteType::create([
            'name' => 'Plastik PET',
            'unit' => 'kg',
            'price_per_unit' => 4000.00,
            'is_active' => true,
        ]);

        $this->deposit = app(DepositService::class)->recordDeposit(
            customerId: $this->customer->id,
            wasteTypeId: $this->wasteType->id,
            weight: 5.000,
            officer: $this->petugas,
        );

        $this->withdrawal = app(WithdrawalService::class)->recordWithdrawal(
            customerId: $this->customer->id,
            amount: 5000.00,
            officer: $this->petugas,
        );

        $pickupService = app(PickupService::class);
        $today = now()->toDateString();

        $this->pendingPickup = $pickupService->submitRequest($this->customer, [
            'requested_date' => $today,
            'address' => 'Jl. Malioboro No. 10, Yogyakarta',
            'latitude' => -7.7928000,
            'longitude' => 110.3658000,
            'notes' => 'Kardus 3 kg',
        ]);

        $p1 = $pickupService->submitRequest($this->customer, [
            'requested_date' => $today,
            'address' => 'Titik Jemput Satu',
            'latitude' => -7.7810000,
            'longitude' => 110.3690000,
        ]);
        $this->scheduledPickup1 = $pickupService->schedule($p1, $today, $this->petugas->id, $this->admin);

        $p2 = $pickupService->submitRequest($this->customer, [
            'requested_date' => $today,
            'address' => 'Titik Jemput Dua',
            'latitude' => -7.8050000,
            'longitude' => 110.3750000,
        ]);
        $this->scheduledPickup2 = $pickupService->schedule($p2, $today, $this->petugas->id, $this->admin);
    }

    public function test_batch_a_modules_switch_labels_and_validation_between_en_and_id(): void
    {
        // --- Deposits (Petugas) ---
        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('petugas.setoran.index'))
            ->assertOk()
            ->assertSee('Deposit History')
            ->assertSee('Record New Deposit')
            ->assertSee('Receipt');

        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'id'])
            ->get(route('petugas.setoran.index'))
            ->assertOk()
            ->assertSee('Riwayat Setoran')
            ->assertSee('Catat Setoran Baru')
            ->assertSee('Bukti');

        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('petugas.setoran.create'))
            ->assertOk()
            ->assertSee('Record Waste Deposit')
            ->assertSee('QR Card Scanner &amp; Quick Customer Lookup', false)
            ->assertSee('Save Deposit');

        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('petugas.setoran.show', $this->deposit))
            ->assertOk()
            ->assertSee('Waste Deposit Receipt — SetorKu')
            ->assertSee('Print Receipt');

        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->post(route('petugas.setoran.store'), [
                'customer_id' => $this->customer->id,
                'waste_type_id' => $this->wasteType->id,
                'weight' => '0',
            ])
            ->assertSessionHasErrors(['weight' => 'The waste weight field must be greater than 0.']);

        // --- Withdrawals (Petugas) ---
        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('petugas.penarikan.index'))
            ->assertOk()
            ->assertSee('Balance Withdrawal History')
            ->assertSee('Record New Withdrawal');

        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('petugas.penarikan.create'))
            ->assertOk()
            ->assertSee('Record Balance Withdrawal')
            ->assertSee('Save Withdrawal');

        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('petugas.penarikan.show', $this->withdrawal))
            ->assertOk()
            ->assertSee('Balance Withdrawal Receipt — SetorKu')
            ->assertSee('Customer Ending Balance');

        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->post(route('petugas.penarikan.store'), [
                'customer_id' => $this->customer->id,
                'amount' => '9999999',
            ])
            ->assertSessionHasErrors(['amount' => 'Customer balance is insufficient for this withdrawal.']);

        // --- Waste Types (Admin) ---
        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('admin.jenis-sampah.index'))
            ->assertOk()
            ->assertSee('Waste Types &amp; Prices', false)
            ->assertSee('Add Waste Type')
            ->assertSee('Price per Unit');

        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'id'])
            ->get(route('admin.jenis-sampah.index'))
            ->assertOk()
            ->assertSee('Jenis & Harga Sampah', false)
            ->assertSee('Tambah Jenis Sampah')
            ->assertSee('Harga per Satuan');

        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('admin.jenis-sampah.show', $this->wasteType))
            ->assertOk()
            ->assertSee('Waste Type Details');
    }

    public function test_batch_b_modules_switch_labels_and_validation_between_en_and_id(): void
    {
        // --- Portal Nasabah ---
        $this->actingAs($this->nasabahUser)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('nasabah.profil.edit'))
            ->assertOk()
            ->assertSee('My Profile')
            ->assertSee('Account Information')
            ->assertSee('Edit Profile');

        $this->actingAs($this->nasabahUser)
            ->withSession([SetLocale::SESSION_KEY => 'id'])
            ->get(route('nasabah.profil.edit'))
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee('Informasi Akun')
            ->assertSee('Ubah Profil');

        $this->actingAs($this->nasabahUser)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('nasabah.profil.ubah'))
            ->assertOk()
            ->assertSee('Edit My Profile')
            ->assertSee('Save Changes');

        $this->actingAs($this->nasabahUser)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('nasabah.riwayat.index'))
            ->assertOk()
            ->assertSee('Deposit &amp; Withdrawal History', false)
            ->assertSee('All Transactions')
            ->assertSee('Deposits Only');

        $this->actingAs($this->nasabahUser)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('nasabah.riwayat.deposit', $this->deposit))
            ->assertOk()
            ->assertSee('Waste Deposit Receipt — SetorKu');

        $this->actingAs($this->nasabahUser)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('nasabah.riwayat.withdrawal', $this->withdrawal))
            ->assertOk()
            ->assertSee('Balance Withdrawal Receipt — SetorKu');

        // --- Manage Officers (Admin) ---
        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('admin.petugas.index'))
            ->assertOk()
            ->assertSee('Manage Officers')
            ->assertSee('Add Officer')
            ->assertSee('Search name, email, phone number, or officer code...', false)
            ->assertSee('Showing 1–1 of 1 officers');

        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'id'])
            ->get(route('admin.petugas.index'))
            ->assertOk()
            ->assertSee('Kelola Petugas')
            ->assertSee('Tambah Petugas')
            ->assertSee('Menampilkan 1–1 dari 1 petugas');

        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('admin.petugas.show', $this->petugas))
            ->assertOk()
            ->assertSee('Officer Account Information')
            ->assertSee('Reset Officer Password');

        // --- Admin Pickups ---
        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('admin.penjemputan.index'))
            ->assertOk()
            ->assertSee('Manage Waste Pickups')
            ->assertSee('All Statuses')
            ->assertSee('Detail & Manage', false);

        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('admin.penjemputan.show', $this->pendingPickup))
            ->assertOk()
            ->assertSee('Schedule Pickup')
            ->assertSee('Reject Request');

        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->patch(route('admin.penjemputan.schedule', $this->pendingPickup), [
                'scheduled_date' => now()->subDay()->toDateString(),
                'officer_id' => $this->petugas->id,
            ])
            ->assertSessionHasErrors(['scheduled_date' => 'The scheduled pickup date cannot be before today.']);

        // --- Officer Pickups ---
        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('petugas.penjemputan.index'))
            ->assertOk()
            ->assertSee('Scheduled Pickup Tasks')
            ->assertSee('My Route Map Page')
            ->assertSee('Detail & Record Result', false);

        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('petugas.penjemputan.show', $this->scheduledPickup1))
            ->assertOk()
            ->assertSee('Customer & Location Information', false)
            ->assertSee('Save Deposits & Complete Pickup', false);

        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('petugas.rute.show'))
            ->assertOk()
            ->assertSee('My Pickup Route (Read-Only)');
    }

    public function test_batch_c_modules_switch_labels_and_chart_text_between_en_and_id(): void
    {
        $today = now()->toDateString();

        // Tambahkan 1 titik koordinat rusak agar alasan dikecualikan teruji di EN & ID
        $badPickup = app(PickupService::class)->submitRequest($this->customer, [
            'requested_date' => $today,
            'address' => 'Koordinat Rusak',
            'latitude' => -7.7900000,
            'longitude' => 110.3650000,
        ]);
        $badPickup = app(PickupService::class)->schedule($badPickup, $today, $this->petugas->id, $this->admin);
        PickupRequest::whereKey($badPickup->id)->update(['latitude' => 0, 'longitude' => 0]);

        // --- Routes (Admin) ---
        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('admin.rute.index', ['date' => $today, 'officer_id' => $this->petugas->id]))
            ->assertOk()
            ->assertSee('Pickup Route Optimization')
            ->assertSee('Methodology Note:')
            ->assertSee('Calculate route')
            ->assertSee('Points Excluded from Calculation')
            ->assertSee('Coordinates are exactly 0,0 (invalid).')
            ->assertSee('Initial Order (Request Time)')
            ->assertSee('Save route order');

        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'id'])
            ->get(route('admin.rute.index', ['date' => $today, 'officer_id' => $this->petugas->id]))
            ->assertOk()
            ->assertSee('Optimasi Rute Penjemputan')
            ->assertSee('Koordinat tepat 0,0 (tidak valid).')
            ->assertSee('Simpan urutan rute');

        // --- Monthly Reports (Admin) ---
        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('admin.laporan.index', ['month' => 10, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Monthly Summary Report')
            ->assertSee('October 2026')
            ->assertSee('1. Deposit Summary by Waste Type')
            ->assertSee('2. Balance Withdrawal Summary')
            ->assertSee('3. Pickup Summary by Status')
            ->assertSee('Total Requests');

        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'id'])
            ->get(route('admin.laporan.index', ['month' => 10, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Laporan Rekap Bulanan')
            ->assertSee('Oktober 2026')
            ->assertSee('Total Pengajuan');

        // --- Impact + Chart.js (Admin) ---
        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('admin.dampak.index'))
            ->assertOk()
            ->assertSee('Waste Management Impact')
            ->assertSee('Total Managed Waste (All-Time)')
            ->assertSee('Managed Waste Composition by Waste Type')
            ->assertSee('Managed Waste Weight (kg)')
            ->assertSee('Kilograms (kg)')
            ->assertDontSee('CO2')
            ->assertDontSee('CO₂');

        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'id'])
            ->get(route('admin.dampak.index'))
            ->assertOk()
            ->assertSee('Dampak Pengelolaan Sampah')
            ->assertSee('Berat Sampah Terkelola (kg)')
            ->assertSee('Kilogram (kg)');

        // --- Customer QR Card (Nasabah & Admin) ---
        $this->actingAs($this->nasabahUser)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('nasabah.kartu.show'))
            ->assertOk()
            ->assertSee('My Card')
            ->assertSee('Customer Membership Card')
            ->assertSee('Print Card');

        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('admin.nasabah.card', $this->customer))
            ->assertOk()
            ->assertSee('Print Customer Card')
            ->assertSee('Customer Membership Card');
    }

    public function test_guest_hero_restores_background_photo_variable_on_login_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('--sk-guest-photo:', false)
            ->assertSee('photo-1595278069441-2cf29f8005a4', false);
    }

    public function test_pbi20_online_withdrawal_switches_labels_and_validation_between_en_and_id(): void
    {
        $this->actingAs($this->nasabahUser)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('nasabah.penarikan.create'))
            ->assertOk()
            ->assertSee('Online Balance Withdrawal')
            ->assertSee('Withdrawal Request Form')
            ->assertSee('Submit Withdrawal Request');

        $this->actingAs($this->nasabahUser)
            ->withSession([SetLocale::SESSION_KEY => 'id'])
            ->get(route('nasabah.penarikan.create'))
            ->assertOk()
            ->assertSee('Tarik Saldo Online')
            ->assertSee('Formulir Pengajuan Tarik Saldo')
            ->assertSee('Ajukan Tarik Saldo');

        $this->actingAs($this->nasabahUser)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->from(route('nasabah.penarikan.create'))
            ->post(route('nasabah.penarikan.store'), [
                'method' => Withdrawal::METHOD_EWALLET,
                'provider_name' => 'DANA',
                'account_number' => '628123456789',
                'amount' => '10000',
            ])
            ->assertSessionHasErrors(['account_number' => 'E-wallet phone number must start with 08.']);

        $this->actingAs($this->petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Pending Withdrawals');

        $this->actingAs($this->admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('admin.penarikan.index'))
            ->assertOk()
            ->assertSee('All Statuses');
    }
}
