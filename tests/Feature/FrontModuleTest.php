<?php

namespace Tests\Feature;

use App\Filament\Resources\FrontModules\Pages\ManageFrontModules;
use App\Models\FrontModule;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Modul halaman depan aplikasi (akses cepat & Layanan Lain). */
class FrontModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function asAdmin(): void
    {
        $this->actingAs(User::where('is_admin', true)->firstOrFail());
    }

    public function test_menu_depan_publik_dan_terbagi_per_bagian(): void
    {
        // Tanpa login: halaman depan tampil sebelum nasabah masuk.
        $this->getJson('/api/front-menu')->assertOk()
            ->assertJsonCount(4, 'data.quick')
            ->assertJsonCount(5, 'data.services')
            ->assertJsonPath('data.quick.0', [
                'id' => 'emoney', 'label' => 'e-Money', 'icon' => 'emoney', 'icon_url' => null,
            ])
            ->assertJsonPath('data.services.2.label', '{app} Life');

        // Modul nonaktif tidak dikirim.
        FrontModule::where('code', 'nfc')->update(['is_active' => false]);
        $quick = $this->getJson('/api/front-menu')->json('data.quick');
        $this->assertSame(['emoney', 'scan_qris', 'qris_transfer'], array_column($quick, 'id'));
    }

    public function test_admin_tambah_modul_dan_id_unik_per_bagian(): void
    {
        $this->asAdmin();

        Livewire::test(ManageFrontModules::class)
            ->callAction('create', data: [
                'section' => 'service', 'code' => 'zakat', 'name' => 'Zakat {app}', 'icon' => 'more', 'sort_order' => 0,
            ])
            ->assertHasNoFormErrors();
        // ID yang sama boleh dipakai di bagian lain...
        Livewire::test(ManageFrontModules::class)
            ->callAction('create', data: [
                'section' => 'service', 'code' => 'emoney', 'name' => 'e-Money', 'icon' => 'emoney',
            ])
            ->assertHasNoFormErrors();
        // ...tetapi tidak dua kali dalam satu bagian.
        Livewire::test(ManageFrontModules::class)
            ->callAction('create', data: [
                'section' => 'quick', 'code' => 'emoney', 'name' => 'X', 'icon' => 'emoney',
            ])
            ->assertHasFormErrors(['code' => 'unique']);

        $services = $this->getJson('/api/front-menu')->json('data.services');
        $this->assertSame('zakat', $services[0]['id']);
        $this->assertSame('emoney', end($services)['id']);
    }

    public function test_admin_unggah_ikon_modul_depan(): void
    {
        $this->asAdmin();
        $module = FrontModule::where('code', 'life')->firstOrFail();

        Livewire::test(ManageFrontModules::class)
            ->callTableAction('edit', $module, data: [
                'icon_path' => UploadedFile::fake()->image('ikon.png', 300, 120),
            ])
            ->assertHasNoTableActionErrors();
        $module->refresh();
        $this->assertStringStartsWith(FrontModule::DIRECTORY.'/', $module->icon_path);
        // Ukuran apa pun diseragamkan jadi PNG persegi.
        $info = getimagesizefromstring(Storage::disk(FrontModule::DISK)->get($module->icon_path));
        $this->assertSame([Module::ICON_SIZE, Module::ICON_SIZE, IMAGETYPE_PNG], array_slice($info, 0, 3));

        // Ikonnya bisa diambil tanpa login.
        $this->app['auth']->forgetGuards();
        $item = collect($this->getJson('/api/front-menu')->json('data.services'))->firstWhere('id', 'life');
        $this->assertStringStartsWith("front-modules/{$module->id}/icon?v=", $item['icon_url']);
        $this->get('/api/'.$item['icon_url'])->assertOk()->assertHeader('Content-Type', 'image/png');

        // Ikon dihapus: file ikut terhapus, aplikasi kembali ke ikon bawaan.
        $this->asAdmin();
        $old = $module->icon_path;
        Livewire::test(ManageFrontModules::class)
            ->callTableAction('edit', $module, data: ['icon_path' => null])
            ->assertHasNoTableActionErrors();
        $this->assertNull($module->refresh()->icon_path);
        Storage::disk(FrontModule::DISK)->assertMissing($old);
        $this->get("/api/front-modules/{$module->id}/icon")->assertNotFound();
    }
}
