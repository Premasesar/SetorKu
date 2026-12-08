<?php

namespace Tests\Feature;

use App\Enums\PickupStatus;
use App\Http\Middleware\SetLocale;
use App\Models\PickupRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature Test Fitur 1 (Tema Gelap/Terang) & Fitur 2 (Lokalisasi ID/EN):
 * - Middleware SetLocale hanya menerima 'id' dan 'en' (default 'id', fallback aman).
 * - Route GET/POST /bahasa/{locale} menyimpan pilihan ke session & cookie.
 * - Label UI, status penjemputan, dan pesan validasi berganti mengikuti locale
 *   sementara nilai internal di database tetap tidak berubah.
 * - Kontrol tema (data-theme-toggle) & bahasa hadir di semua layout peran.
 */
class LocaleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role, string $email): User
    {
        $user = User::create([
            'name' => ucfirst($role) . ' Uji',
            'email' => $email,
            'password' => 'password123',
            'role' => $role,
            'is_active' => true,
        ]);

        if ($role === 'nasabah') {
            $user->customer()->create([
                'name' => $user->name,
                'phone' => '081234567890',
                'address' => 'Jl. Malioboro No. 1, Yogyakarta',
                'latitude' => -7.7928000,
                'longitude' => 110.3658000,
            ]);
        }

        return $user;
    }

    public function test_default_locale_is_indonesian_and_renders_theme_and_language_controls_on_login(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('css/theme-mode.css', false)
            ->assertSee('js/theme-mode.js', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee("localStorage.getItem('setorku-theme')", false)
            ->assertSee(route('locale.switch', 'id'), false)
            ->assertSee(route('locale.switch', 'en'), false)
            ->assertSee('Masuk');

        $this->assertSame('id', app()->getLocale());
    }

    public function test_switching_locale_via_get_and_post_persists_in_session_and_cookie(): void
    {
        // Ganti ke EN lewat GET
        $switchToEn = $this->from(route('login'))
            ->get(route('locale.switch', 'en'));

        $switchToEn->assertRedirect(route('login'))
            ->assertSessionHas(SetLocale::SESSION_KEY, 'en')
            ->assertCookie(SetLocale::COOKIE_NAME, 'en');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Sign In')
            ->assertSee('Sign in with Google');

        // Kembalikan ke ID lewat POST
        $switchToId = $this->from(route('login'))
            ->post(route('locale.switch', 'id'));

        $switchToId->assertRedirect(route('login'))
            ->assertSessionHas(SetLocale::SESSION_KEY, 'id')
            ->assertCookie(SetLocale::COOKIE_NAME, 'id');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('Masuk dengan Google');
    }

    public function test_cookie_fallback_restores_locale_when_session_is_empty(): void
    {
        $response = $this->withCookie(SetLocale::COOKIE_NAME, 'en')
            ->get(route('login'));

        $response->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Sign In');

        $this->assertSame('en', app()->getLocale());
    }

    public function test_invalid_locale_is_rejected_and_tampered_session_falls_back_to_id(): void
    {
        $this->get('/bahasa/fr')->assertNotFound();
        $this->post('/bahasa/jp')->assertNotFound();
        $this->assertNull(session(SetLocale::SESSION_KEY));

        // Session/cookie berisi nilai tak valid harus fallback aman ke 'id'
        $response = $this->withSession([SetLocale::SESSION_KEY => 'fr'])
            ->withCookie(SetLocale::COOKIE_NAME, 'de')
            ->get(route('login'));

        $response->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('Masuk');

        $this->assertSame('id', app()->getLocale());
    }

    public function test_locale_switches_validation_messages_and_pickup_status_labels_without_changing_db_value(): void
    {
        $nasabah = $this->createUserWithRole('nasabah', 'nasabah.locale@test.com');
        $pickup = $nasabah->customer->pickupRequests()->create([
            'requested_date' => now()->addDay()->toDateString(),
            'address' => 'Jl. Malioboro No. 5, Yogyakarta',
            'latitude' => -7.7928000,
            'longitude' => 110.3658000,
            'status' => PickupStatus::Menunggu->value,
        ]);

        // Nilai mentah di database selalu kode internal Bahasa Indonesia
        $this->assertDatabaseHas('pickup_requests', [
            'id' => $pickup->id,
            'status' => 'menunggu',
        ]);

        // Dalam locale EN: tampilan status menjadi "Pending", DB tetap "menunggu"
        $this->actingAs($nasabah)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('nasabah.penjemputan.index'))
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Pending')
            ->assertSee('Request New Pickup');

        $this->assertSame('menunggu', $pickup->fresh()->status);

        // Pesan validasi pengajuan penjemputan dalam EN
        $this->actingAs($nasabah)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->post(route('nasabah.penjemputan.store'), [
                'requested_date' => now()->subDay()->toDateString(),
                'address' => '',
                'latitude' => '50',
                'longitude' => '200',
            ])
            ->assertSessionHasErrors([
                'requested_date' => 'The pickup date cannot be in the past.',
                'address' => 'The pickup address field is required.',
                'latitude' => 'The latitude coordinate must be within Indonesia (-11 to 6).',
                'longitude' => 'The longitude coordinate must be within Indonesia (95 to 141).',
            ]);

        // Dalam locale ID: tampilan status kembali "Menunggu" dan validasi berbahasa Indonesia
        $this->actingAs($nasabah)
            ->withSession([SetLocale::SESSION_KEY => 'id'])
            ->get(route('nasabah.penjemputan.index'))
            ->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('Menunggu')
            ->assertSee('Ajukan Penjemputan Baru');

        $this->actingAs($nasabah)
            ->withSession([SetLocale::SESSION_KEY => 'id'])
            ->post(route('nasabah.penjemputan.store'), [
                'requested_date' => now()->subDay()->toDateString(),
                'address' => '',
                'latitude' => '50',
                'longitude' => '200',
            ])
            ->assertSessionHasErrors([
                'requested_date' => 'Tanggal penjemputan tidak boleh di masa lampau.',
                'address' => 'Kolom alamat penjemputan wajib diisi.',
                'latitude' => 'Koordinat latitude harus berada di wilayah Indonesia (-11 s.d. 6).',
                'longitude' => 'Koordinat longitude harus berada di wilayah Indonesia (95 s.d. 141).',
            ]);
    }

    public function test_theme_and_language_controls_render_across_admin_petugas_and_nasabah_dashboards(): void
    {
        $admin = $this->createUserWithRole('admin', 'admin.locale@test.com');
        $petugas = $this->createUserWithRole('petugas', 'petugas.locale@test.com');
        $nasabah = $this->createUserWithRole('nasabah', 'nasabah2.locale@test.com');

        // Admin dalam EN
        $this->actingAs($admin)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Admin Dashboard')
            ->assertSee('Open Monthly Report')
            ->assertSee('data-theme-toggle', false)
            ->assertSee(route('locale.switch', 'id'), false);

        // Petugas dalam EN
        $this->actingAs($petugas)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Officer Dashboard')
            ->assertSee('Record Deposit')
            ->assertSee('data-theme-toggle', false)
            ->assertSee(route('locale.switch', 'en'), false);

        // Nasabah dalam EN
        $this->actingAs($nasabah)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('nasabah.dashboard'))
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Customer Portal')
            ->assertSee('Current Savings Balance')
            ->assertSee('data-theme-toggle', false)
            ->assertSee(route('locale.switch', 'en'), false);
    }
}
