<?php

namespace Tests\Feature;

use App\Filament\Pages\JamoBrandSettings;
use App\Filament\Resources\Jamo\ManageJamoBanners;
use App\Filament\Resources\Jamo\ManageJamoModules;
use App\Filament\Resources\Modules\Pages\ManageModules;
use App\Models\Banner;
use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use App\Support\CurrentApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
}
