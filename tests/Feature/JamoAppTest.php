<?php

namespace Tests\Feature;

use App\Filament\Pages\JamoBrandSettings;
use App\Filament\Pages\JamoCardSettings;
use App\Filament\Resources\Jamo\ManageJamoBanners;
use App\Filament\Resources\Jamo\ManageJamoModules;
use App\Filament\Resources\Modules\Pages\ManageModules;
use App\Filament\Resources\Jamo\Members\Pages\CreateJamoMember;
use App\Filament\Resources\Jamo\Members\Pages\ListJamoMembers;
use App\Filament\Resources\Jamo\Members\Pages\ViewJamoMember;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\RelationManagers\MembershipsRelationManager;
use App\Filament\Resources\Users\RelationManagers\YearlyStatementsRelationManager;
use App\Models\Banner;
use App\Models\Membership;
use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use App\Models\YearlyStatement;
use App\Support\CurrentApp;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Satu backend, dua aplikasi: konten JAMO terpisah dari Lumina (header X-App). */
class JamoAppTest extends TestCase
{
    use RefreshDatabase;

    private const JAMO = ['X-App' => 'jamo', 'Accept-Language' => 'id'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    public function test_identitas_mengikuti_header_aplikasi(): void
    {
        $this->getJson('/api/app-config')->assertJsonPath('data.name', 'Lumina');
        $this->getJson('/api/app-config', self::JAMO)->assertJsonPath('data.name', 'JAMO');
        // Nilai tak dikenal dianggap Lumina.
        $this->getJson('/api/app-config', ['X-App' => 'entah'])->assertJsonPath('data.name', 'Lumina');
    }

    public function test_menu_utama_dan_menu_depan_terpisah_per_aplikasi(): void
    {
        $user = User::where('is_admin', false)->firstOrFail();
        $token = $user->createToken('t')->plainTextToken;
        $auth = ['Authorization' => "Bearer {$token}", 'Accept-Language' => 'id'];

        $lumina = collect($this->getJson('/api/menu', $auth)->json())->pluck('id');
        $jamo = collect($this->getJson('/api/menu', $auth + ['X-App' => 'jamo'])->json())->pluck('id');

        $this->assertContains('transfer', $lumina);
        $this->assertNotContains('klaim', $lumina);
        $this->assertContains('klaim', $jamo);
        $this->assertNotContains('transfer', $jamo);

        $this->getJson('/api/front-menu', self::JAMO)
            ->assertJsonPath('data.quick.0.id', 'kartu')
            ->assertJsonPath('data.services.1.label', 'Promo {app}');
        $this->getJson('/api/front-menu', ['Accept-Language' => 'id'])
            ->assertJsonPath('data.quick.0.id', 'emoney');
    }

    public function test_admin_mengelola_modul_jamo_tanpa_menyentuh_lumina(): void
    {
        $this->actingAs($this->admin());
        $luminaCount = Module::anyApp()->where('app', 'lumina')->count();

        Livewire::test(ManageJamoModules::class)
            // Tabel berhalaman 10 baris: cukup periksa beberapa yang pertama.
            ->assertCanSeeTableRecords(Module::anyApp()->where('app', 'jamo')->orderBy('sort_order')->take(5)->get())
            ->assertCanNotSeeTableRecords(Module::anyApp()->where('app', 'lumina')->get())
            // "transfer" sudah dipakai Lumina, tetapi bebas untuk JAMO.
            ->callAction('create', [
                'code' => 'transfer',
                'name' => 'Pindah Saldo',
                'icon' => 'claim',
                'is_active' => true,
            ])
            ->assertHasNoActionErrors()
            // ID yang sama dua kali di JAMO ditolak.
            ->callAction('create', ['code' => 'klaim', 'name' => 'Klaim', 'icon' => 'claim'])
            ->assertHasActionErrors(['code']);

        $this->assertSame('jamo', Module::anyApp()->where('name', 'Pindah Saldo')->value('app'));
        $this->assertSame($luminaCount, Module::anyApp()->where('app', 'lumina')->count());

        Livewire::test(ManageModules::class)
            ->assertCanNotSeeTableRecords(Module::anyApp()->where('app', 'jamo')->get());
    }

    public function test_banner_jamo_terpisah_dan_gambarnya_bisa_dibuka_tanpa_header(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ManageJamoBanners::class)
            ->callAction('create', [
                'placement' => 'home',
                'title' => 'Promo Peserta',
                'image_path' => UploadedFile::fake()->image('b.png', 1200, 240),
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $banner = Banner::anyApp()->where('title', 'Promo Peserta')->firstOrFail();
        $this->assertSame('jamo', $banner->app);

        $this->getJson('/api/banners?placement=home', self::JAMO)
            ->assertJsonFragment(['title' => 'Promo Peserta']);
        $this->getJson('/api/banners?placement=home')
            ->assertJsonMissing(['title' => 'Promo Peserta']);
        // Image.network di aplikasi tidak mengirim X-App.
        $this->get("/api/banners/{$banner->id}/image")->assertOk();
    }

    public function test_popup_beranda_diatur_dari_banner_jamo(): void
    {
        $this->actingAs($this->admin());

        // Belum ada pop-up: aplikasi tidak menampilkan apa-apa.
        $this->getJson('/api/banners?placement=home_popup', self::JAMO)->assertOk()->assertJsonCount(0, 'data');

        Livewire::test(ManageJamoBanners::class)
            ->callAction('create', [
                'placement' => 'home_popup',
                'title' => 'Pemberitahuan Peserta',
                'image_path' => UploadedFile::fake()->image('p.png', 900, 1200),
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $this->getJson('/api/banners?placement=home_popup', self::JAMO)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Pemberitahuan Peserta');
        // Pop-up JAMO tidak muncul di Lumina maupun di posisi beranda biasa.
        $this->getJson('/api/banners?placement=home_popup')->assertJsonCount(0, 'data');
        $this->getJson('/api/banners?placement=home', self::JAMO)
            ->assertJsonMissing(['title' => 'Pemberitahuan Peserta']);

        // Dimatikan admin: pop-up hilang.
        Banner::anyApp()->where('title', 'Pemberitahuan Peserta')->update(['is_active' => false]);
        $this->getJson('/api/banners?placement=home_popup', self::JAMO)->assertJsonCount(0, 'data');
    }

    /** Peserta JAMO contoh (terpisah dari nasabah bank). */
    private function peserta(): User
    {
        return User::where('email', 'andra@jamo.test')->firstOrFail();
    }

    public function test_login_terpisah_antara_nasabah_bank_dan_peserta_jamo(): void
    {
        $login = fn (string $username, array $headers = []) => $this->postJson(
            '/api/auth/login', ['username' => $username, 'pin' => '123456'], $headers,
        );

        // Peserta JAMO masuk dengan emailnya (huruf besar/kecil bebas) lewat aplikasi JAMO saja.
        $login('ANDRA@JAMO.TEST', self::JAMO)->assertOk()->assertJsonPath('user.name', 'Andra Saputra');
        $login('andra@jamo.test')->assertUnauthorized();
        $this->postJson('/api/auth/login', ['username' => 'andra@jamo.test', 'pin' => '000000'], self::JAMO)
            ->assertUnauthorized();

        // Nasabah bank masuk lewat aplikasi bank saja, dengan user ID atau email.
        $login('lumina')->assertOk();
        $login('andra@lumina.test')->assertOk();
        $login('lumina', self::JAMO)->assertUnauthorized();
        $login('andra@lumina.test', self::JAMO)->assertUnauthorized();

        // Admin tetap tidak bisa masuk lewat aplikasi mana pun.
        $login($this->admin()->email)->assertUnauthorized();
        $login($this->admin()->email, self::JAMO)->assertUnauthorized();
    }

    public function test_menu_peserta_jamo_terpisah_dari_nasabah_bank(): void
    {
        $this->actingAs($this->admin());
        $bank = User::where('username', 'lumina')->firstOrFail();
        $peserta = $this->peserta();

        // Tiap daftar hanya berisi penggunanya sendiri.
        Livewire::test(ListJamoMembers::class)
            ->assertCanSeeTableRecords([$peserta])
            ->assertCanNotSeeTableRecords([$bank]);
        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$bank])
            ->assertCanNotSeeTableRecords([$peserta]);

        // Kepesertaan hanya milik peserta JAMO.
        $this->assertSame(0, $bank->memberships()->count());
        $this->assertSame(3, $peserta->memberships()->count());

        // Peserta baru dari menu JAMO: langsung bisa masuk aplikasi JAMO, bukan aplikasi bank.
        Livewire::test(CreateJamoMember::class)
            ->fillForm([
                'name' => 'Sari Wulandari', 'email' => 'Sari@Contoh.test',
                'id_number' => '3201014506950003', 'phone' => '081311112222', 'pin' => '246810',
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $sari = User::where('email', 'sari@contoh.test')->firstOrFail();
        $this->assertSame('jamo', $sari->app);
        $this->assertNotNull($sari->account);
        $this->postJson('/api/auth/login', ['username' => 'sari@contoh.test', 'pin' => '246810'], self::JAMO)->assertOk();
        $this->postJson('/api/auth/login', ['username' => 'sari@contoh.test', 'pin' => '246810'])->assertUnauthorized();
        $this->get(ViewJamoMember::getUrl(['record' => $sari]))->assertOk();
    }

    public function test_profil_menyertakan_no_ktp_dan_nomor_hp(): void
    {
        $user = $this->peserta();
        $auth = ['Authorization' => 'Bearer '.$user->createToken('t')->plainTextToken];

        $this->getJson('/api/accounts/me', $auth)
            ->assertOk()
            ->assertJsonPath('data.id_number', '3174051203900001')
            ->assertJsonPath('data.phone', '081234567890');

        // Belum diisi admin: aplikasi menerima null dan menampilkan "-".
        $user->update(['id_number' => null, 'phone' => null]);
        $this->getJson('/api/accounts/me', $auth)
            ->assertJsonPath('data.id_number', null)
            ->assertJsonPath('data.phone', null);
    }

    public function test_kepesertaan_tampil_semua_baik_aktif_maupun_nonaktif(): void
    {
        $this->getJson('/api/memberships')->assertUnauthorized();

        $user = $this->peserta();
        $this->actingAs($user, 'sanctum');
        $this->getJson('/api/memberships')->assertOk()
            ->assertJsonCount(3, 'data')
            // Yang aktif lebih dulu; yang nonaktif tetap ikut.
            ->assertJsonPath('data.0.number', '24077891166')
            ->assertJsonPath('data.0.type', 'Penerima Upah')
            ->assertJsonPath('data.0.is_active', true)
            ->assertJsonPath('data.0.last_wage', 16000000)
            ->assertJsonPath('data.0.jp_months', 22)
            ->assertJsonPath('data.0.retirement_date', '2049-11-02')
            ->assertJsonPath('data.0.programs', ['JKM', 'JKK', 'JHT', 'JP', 'JKP'])
            // Kepesertaan nonaktif: rinciannya kosong.
            ->assertJsonPath('data.1.last_wage', null)
            ->assertJsonPath('data.1.programs', [])
            ->assertJsonPath('data.1.is_active', false)
            ->assertJsonPath('data.2.is_active', false);

        // Admin menambah kepesertaan dari tab "Kepesertaan" nasabah.
        $this->actingAs($this->admin());
        $tab = fn () => Livewire::test(MembershipsRelationManager::class, [
            'ownerRecord' => $user, 'pageClass' => ViewJamoMember::class,
        ]);
        $tab()->callAction(TestAction::make('create')->table(), data: [
            'type' => 'Bukan Penerima Upah', 'number' => '30011223344', 'is_active' => true,
            'last_wage' => 5000000, 'jp_months' => 3, 'programs' => ['JHT', 'JKK'],
        ])->assertHasNoFormErrors();
        $tab()->callAction(TestAction::make('create')->table(), data: ['type' => 'Penerima Upah', 'number' => '12'])
            ->assertHasFormErrors(['number']);
        $this->assertSame(4, $user->memberships()->count());
        $added = $user->memberships()->where('number', '30011223344')->firstOrFail();
        $this->assertSame(['JHT', 'JKK'], $added->programs);
        $this->assertSame(3, $added->jp_months);

        // Nasabah lain tidak melihatnya.
        $this->actingAs(User::where('username', 'bunga')->firstOrFail(), 'sanctum');
        $this->getJson('/api/memberships')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_identitas_jamo_disimpan_terpisah(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(JamoBrandSettings::class)
            ->assertSchemaStateSet(['app_name' => 'JAMO'])
            ->fillForm(['app_name' => 'JAMO Mobile', 'company_name' => 'Badan Jaminan Pekerja'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('JAMO Mobile', Setting::appName('jamo'));
        $this->assertSame('Lumina', Setting::appName(CurrentApp::DEFAULT));
        $this->getJson('/api/app-config', self::JAMO)
            ->assertJsonPath('data.company', 'Badan Jaminan Pekerja');
    }

    public function test_saldo_jht_dan_tanggal_terdaftar_per_kepesertaan(): void
    {
        $user = $this->peserta();
        $this->actingAs($user, 'sanctum');
        $this->getJson('/api/memberships')->assertOk()
            ->assertJsonPath('data.0.jht_balance', 48250000)
            ->assertJsonPath('data.0.employee_count', 29)
            ->assertJsonPath('data.0.last_contribution_period', now()->startOfMonth()->subMonth()->toDateString())
            ->assertJsonPath('data.1.employee_count', null)
            ->assertJsonPath('data.0.joined_at', '2021-02-01')
            ->assertJsonPath('data.1.jht_balance', null);

        $this->actingAs($this->admin());
        $nonaktif = $user->memberships()->where('number', '19069604759')->firstOrFail();
        Livewire::test(MembershipsRelationManager::class, ['ownerRecord' => $user, 'pageClass' => ViewJamoMember::class])
            ->callAction(TestAction::make('edit')->table($nonaktif), data: ['jht_balance' => 1250000, 'joined_at' => '2015-06-01'])
            ->assertHasNoFormErrors();
        $this->assertSame('1250000.00', $nonaktif->refresh()->jht_balance);
        $this->assertSame('2015-06-01', $nonaktif->joined_at->toDateString());
    }

    public function test_nomor_kartu_disimpan_di_kepesertaan(): void
    {
        $user = $this->peserta();
        $this->actingAs($user, 'sanctum');
        // Kepesertaan lama otomatis bernomor sama dengan yang tampil di aplikasi.
        $this->getJson('/api/memberships')->assertOk()
            ->assertJsonPath('data.0.card_number', Membership::defaultCardNumber('24077891166'));

        // Admin mengisi nomor kartu sendiri; disimpan dikelompokkan empat-empat.
        $this->actingAs($this->admin());
        $aktif = $user->memberships()->where('number', '24077891166')->firstOrFail();
        $tab = fn () => Livewire::test(MembershipsRelationManager::class, [
            'ownerRecord' => $user, 'pageClass' => ViewJamoMember::class,
        ]);
        $tab()->callAction(TestAction::make('edit')->table($aktif), data: ['card_number' => '1234567812345678'])
            ->assertHasNoFormErrors();
        $this->assertSame('1234 5678 1234 5678', $aktif->refresh()->card_number);

        // Nomor kartu salah panjang ditolak.
        $tab()->callAction(TestAction::make('edit')->table($aktif), data: ['card_number' => '123'])
            ->assertHasFormErrors(['card_number']);

        // Dikosongkan kembali: dibuat ulang dari No. KPJ.
        $tab()->callAction(TestAction::make('edit')->table($aktif), data: ['card_number' => ''])
            ->assertHasNoFormErrors();
        $this->assertSame(Membership::defaultCardNumber('24077891166'), $aktif->refresh()->card_number);
    }

    public function test_laporan_tahunan_pdf_satu_per_tahun_untuk_tiap_no_kpj(): void
    {
        Storage::fake(YearlyStatement::DISK);
        $user = $this->peserta();
        $aktif = $user->memberships()->where('number', '24077891166')->firstOrFail();
        $lama = $user->memberships()->where('number', '19069604759')->firstOrFail();

        $this->getJson('/api/yearly-statements')->assertUnauthorized();

        // Admin mengunggah PDF dari tab "Laporan Tahunan" nasabah.
        $this->actingAs($this->admin());
        $tab = fn () => Livewire::test(YearlyStatementsRelationManager::class, [
            'ownerRecord' => $user, 'pageClass' => ViewJamoMember::class,
        ]);
        $pdf = fn (string $name) => UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n".str_repeat('x', 2048));
        foreach ([[$aktif, 2025], [$aktif, 2024], [$lama, 2024]] as [$m, $year]) {
            $tab()->callAction(TestAction::make('create')->table(), data: [
                'membership_id' => $m->id, 'year' => $year, 'pdf' => $pdf("rsjht-{$year}.pdf"),
            ])->assertHasNoFormErrors();
        }
        // Tahun yang sama untuk No. KPJ yang sama ditolak; tanpa file juga.
        $tab()->callAction(TestAction::make('create')->table(), data: [
            'membership_id' => $aktif->id, 'year' => 2025, 'pdf' => $pdf('lagi.pdf'),
        ])->assertHasFormErrors(['year']);
        $tab()->callAction(TestAction::make('create')->table(), data: ['membership_id' => $aktif->id, 'year' => 2023])
            ->assertHasFormErrors(['pdf']);
        $this->assertSame(3, $user->yearlyStatements()->count());

        $first = $aktif->yearlyStatements()->where('year', 2025)->firstOrFail();
        $this->assertSame('rsjht-2025.pdf', $first->original_name);
        $this->assertGreaterThan(0, $first->size);
        $this->get(route('admin.yearly-statements.pdf', $first))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Nasabah melihat semuanya (tahun terbaru dulu) atau per No. KPJ, dan bisa membuka PDF-nya.
        $this->actingAs($user, 'sanctum');
        $this->getJson('/api/yearly-statements')->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.year', 2025)
            ->assertJsonPath('data.0.number', '24077891166');
        $this->getJson('/api/yearly-statements?number=19069604759')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.year', 2024);
        $this->get("/api/yearly-statements/{$first->id}/file")->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Nasabah lain tidak melihat dan tidak bisa membukanya.
        $this->actingAs(User::where('username', 'bunga')->firstOrFail(), 'sanctum');
        $this->getJson('/api/yearly-statements')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/yearly-statements/{$first->id}/file")->assertNotFound();

        // Kepesertaan dihapus: laporan dan file PDF-nya ikut terhapus.
        $path = $first->file_path;
        Storage::disk(YearlyStatement::DISK)->assertExists($path);
        $aktif->delete();
        Storage::disk(YearlyStatement::DISK)->assertMissing($path);
        $this->assertSame(1, $user->yearlyStatements()->count());
    }

    public function test_pengaturan_kartu_digital_jamo(): void
    {
        Storage::fake(Setting::DISK);

        // Bawaan: kartu bawaan aplikasi, lima data, QR tampil.
        $this->getJson('/api/app-config', self::JAMO)->assertOk()
            ->assertJsonPath('data.card.background', null)
            ->assertJsonPath('data.card.icon', null)
            ->assertJsonPath('data.card.title', 'KARTU PESERTA')
            ->assertJsonPath('data.card.text_color', '#1A1A1A')
            ->assertJsonPath('data.card.fields', ['name', 'number', 'joined_at'])
            ->assertJsonPath('data.card.show_qr', true);
        $this->get('/api/app-config/card-background', self::JAMO)->assertNotFound();
        $this->get('/api/app-config/card-icon', self::JAMO)->assertNotFound();

        $this->actingAs($this->admin());
        Livewire::test(JamoCardSettings::class)
            ->assertSchemaStateSet(['card_title' => 'KARTU PESERTA', 'card_show_qr' => true])
            ->fillForm([
                'card_bg_path' => UploadedFile::fake()->image('kartu.png', 1012, 638),
                'card_icon_path' => UploadedFile::fake()->image('ikon.png', 368, 232),
                'card_title' => '',
                'card_text_color' => '#1a2b3c',
                'card_fields' => ['joined_at', 'name'],
                'card_show_qr' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $config = $this->getJson('/api/app-config', self::JAMO)->assertOk()
            ->assertJsonPath('data.card.title', '')
            ->assertJsonPath('data.card.text_color', '#1A2B3C')
            ->assertJsonPath('data.card.fields', ['name', 'joined_at'])
            ->assertJsonPath('data.card.show_qr', false);
        // Ikon di daftar pilihan kartu: gambar tersendiri, bukan gambar kartunya.
        $icon = $config->json('data.card.icon');
        $this->assertStringStartsWith('app-config/card-icon?v=', $icon);
        $this->assertStringEndsWith('&app=jamo', $icon);
        $this->get('/api/'.$icon)->assertOk();
        $background = $config->json('data.card.background');
        $this->assertStringStartsWith('app-config/card-background?v=', $background);
        // Image.network tidak mengirim X-App: alamat gambar menyebut aplikasinya sendiri.
        $this->assertStringEndsWith('&app=jamo', $background);
        $this->get('/api/'.$background)->assertOk();
        $this->get('/api/'.$background, self::JAMO)->assertOk();

        // Aplikasi Lumina tidak punya pengaturan kartu.
        $this->getJson('/api/app-config')->assertOk()->assertJsonMissingPath('data.card');
    }
}
