<?php

namespace Tests\Feature;

use App\Models\FrontModule;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Nama modul mengikuti bahasa aplikasi (header Accept-Language). */
class ModuleLocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function menu(string $lang): array
    {
        return collect($this->getJson('/api/menu', ['Accept-Language' => $lang])->assertOk()->json())
            ->keyBy('id')->all();
    }

    public function test_menu_utama_mengikuti_bahasa(): void
    {
        $this->actingAs(User::where('username', 'lumina')->firstOrFail(), 'sanctum');

        $id = $this->menu('id');
        $this->assertSame('Bayar & Top Up', $id['payment']['label']);
        $this->assertSame('BARU', $id['payment']['badge']);

        $en = $this->menu('en');
        $this->assertSame('Pay & Top Up', $en['payment']['label']);
        $this->assertSame('NEW', $en['payment']['badge']);
        // Sama di dua bahasa: tidak perlu nama English.
        $this->assertSame('Transfer', $en['transfer']['label']);

        // Nama English dikosongkan: aplikasi English memakai nama Indonesia.
        Module::where('code', 'payment')->update(['name_en' => null, 'badge_en' => '']);
        $en = $this->menu('en');
        $this->assertSame('Bayar & Top Up', $en['payment']['label']);
        $this->assertSame('BARU', $en['payment']['badge']);
    }

    public function test_modul_depan_mengikuti_bahasa(): void
    {
        $services = fn (string $lang): array => array_column(
            $this->getJson('/api/front-menu', ['Accept-Language' => $lang])->assertOk()->json('data.services'),
            'label',
            'id',
        );

        $this->assertSame('Pengajuan KPR {app}', $services('id')['kpr']);
        $this->assertSame('{app} Home Loan', $services('en')['kpr']);
        $this->assertSame('{app} Life', $services('en')['life']);

        FrontModule::where('code', 'kpr')->update(['name_en' => null]);
        $this->assertSame('Pengajuan KPR {app}', $services('en')['kpr']);
    }
}
