<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\RelationManagers\CardsRelationManager;
use App\Models\Card;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Kartu nasabah: tab "Kartu" di panel admin dan GET /api/cards. */
class CardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function customer(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function asAdmin(): void
    {
        $this->actingAs(User::where('is_admin', true)->firstOrFail());
    }

    private function tab(User $user): Testable
    {
        return Livewire::test(CardsRelationManager::class, [
            'ownerRecord' => $user,
            'pageClass' => ViewUser::class,
        ]);
    }

    public function test_daftar_kartu_butuh_login_dan_hanya_milik_sendiri(): void
    {
        $this->getJson('/api/cards')->assertUnauthorized();

        $this->actingAs($this->customer('lumina'), 'sanctum');
        $this->getJson('/api/cards')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'Debit Platinum')
            ->assertJsonPath('data.0.number', '5260512345678849')
            ->assertJsonPath('data.0.expiry', sprintf('08/%02d', (now()->year + 3) % 100))
            ->assertJsonPath('data.0.holder_name', 'ANDRA SAPUTRA')
            ->assertJsonPath('data.0.image_url', null);

        // Nasabah lain tidak melihat kartu itu.
        $this->actingAs($this->customer('bunga'), 'sanctum');
        $this->getJson('/api/cards')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_admin_tambah_kartu_dengan_gambar(): void
    {
        $this->asAdmin();
        $bunga = $this->customer('bunga');

        $this->tab($bunga)
            ->callAction(TestAction::make('create')->table(), data: [
                'type' => 'Kredit Gold',
                'holder_name' => 'bunga lestari',
                'number' => '4111222233334444',
                'exp_month' => 3,
                'exp_year' => now()->year + 2,
                'image_path' => UploadedFile::fake()->image('kartu.png', 856, 540),
            ])
            ->assertHasNoFormErrors();

        $card = $bunga->cards()->sole();
        $this->assertSame('BUNGA LESTARI', $card->holder_name); // selalu huruf besar
        $this->assertStringStartsWith(Card::DIRECTORY.'/', $card->image_path);

        // Aplikasi: data lewat login, gambar bisa diambil tanpa token.
        $this->actingAs($bunga, 'sanctum');
        $item = $this->getJson('/api/cards')->assertOk()->json('data.0');
        $this->assertSame(sprintf('03/%02d', (now()->year + 2) % 100), $item['expiry']);
        $this->assertStringStartsWith("cards/{$card->id}/image?v=", $item['image_url']);
        $this->app['auth']->forgetGuards();
        $this->get('/api/'.$item['image_url'])->assertOk();

        // Kartu dihapus: file gambarnya ikut terhapus.
        $this->asAdmin();
        $this->tab($bunga)->callAction(TestAction::make('delete')->table($card));
        $this->assertSame(0, $bunga->cards()->count());
        Storage::disk(Card::DISK)->assertMissing($card->image_path);
        $this->get("/api/cards/{$card->id}/image")->assertNotFound();
    }

    public function test_nomor_kartu_harus_16_digit_dan_unik(): void
    {
        $this->asAdmin();
        $data = [
            'type' => 'Debit GPN', 'holder_name' => 'BUNGA LESTARI',
            'exp_month' => 1, 'exp_year' => now()->year + 1,
        ];

        $this->tab($this->customer('bunga'))
            ->callAction(TestAction::make('create')->table(), data: [...$data, 'number' => '1234 5678'])
            ->assertHasFormErrors(['number']);

        // Nomor milik kartu Andra tidak bisa dipakai lagi.
        $this->tab($this->customer('bunga'))
            ->callAction(TestAction::make('create')->table(), data: [...$data, 'number' => '5260512345678849'])
            ->assertHasFormErrors(['number' => 'unique']);
    }
}
