<?php

namespace App\Filament\Pages;

use App\Models\Payee;
use App\Models\Setting;
use App\Support\CurrentApp;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Identitas aplikasi: nama, nama perusahaan, dan logo.
 * Dipakai aplikasi mobile (GET /api/app-config), panel admin, dan e-statement PDF.
 *
 * @property-read Schema $form
 */
class BrandSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Identitas Aplikasi';

    protected static ?string $title = 'Identitas Aplikasi';

    protected static ?string $slug = 'identitas';

    protected static ?int $navigationSort = 3;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** Aplikasi yang dikelola halaman ini; menu "JAMO Apps" menggantinya. */
    protected static string $mobileApp = 'lumina';

    public function boot(): void
    {
        CurrentApp::set(static::$mobileApp);
    }

    public function mount(): void
    {
        $this->form->fill([
            'app_name' => Setting::appName(),
            'company_name' => Setting::get('company_name'),
            'logo_path' => Setting::logoPath(),
            'logo_white_path' => Setting::logoPath('logo_white_path'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Merek')
                    ->description('Tampil di aplikasi mobile (halaman login, beranda, judul), panel admin, dan e-statement. '
                        .'Aplikasi mengambil identitas ini dari server yang dituju, jadi tiap perusahaan cukup mengatur servernya sendiri.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('app_name')
                            ->label('Nama aplikasi')
                            ->helperText('Mis. "Lumina". Juga dipakai sebagai nama bank internal untuk transfer sesama.')
                            ->required()
                            ->maxLength(30),
                        TextInput::make('company_name')
                            ->label('Nama perusahaan (opsional)')
                            ->helperText('Mis. "PT Lumina Digital". Tampil di halaman Akun dan kaki e-statement.')
                            ->maxLength(80),
                        FileUpload::make('logo_path')
                            ->label('Logo berwarna (opsional)')
                            ->image()
                            ->disk(Setting::DISK)
                            ->directory(Setting::LOGO_DIRECTORY)
                            ->visibility('private')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(Setting::LOGO_MAX_KB)
                            ->helperText('Untuk latar terang: halaman depan, login, dan layar pembuka aplikasi. '
                                .'PNG/JPG/WEBP, maks. 1 MB, boleh persegi atau melebar (mis. 600 × 200 px). '
                                .'Kosongkan untuk memakai logo bawaan.'),
                        FileUpload::make('logo_white_path')
                            ->label('Logo putih (opsional)')
                            ->image()
                            ->disk(Setting::DISK)
                            ->directory(Setting::LOGO_DIRECTORY)
                            ->visibility('private')
                            ->acceptedFileTypes(['image/png', 'image/webp'])
                            ->maxSize(Setting::LOGO_MAX_KB)
                            ->helperText('Untuk latar biru: header aplikasi setelah login. PNG/WEBP latar transparan dengan logo berwarna putih, '
                                .'maks. 1 MB. Pratinjaunya tidak terlihat di latar putih, itu wajar. Kosongkan untuk memakai logo berwarna.'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan')->submit('save')->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $oldName = Setting::appName();
        $oldLogos = ['logo_path' => Setting::get('logo_path'), 'logo_white_path' => Setting::get('logo_white_path')];
        $newName = trim($data['app_name']);

        DB::transaction(function () use ($data, $oldName, $newName) {
            Setting::put([
                'app_name' => $newName,
                'company_name' => trim((string) ($data['company_name'] ?? '')) ?: null,
                'logo_path' => $data['logo_path'] ?: null,
                'logo_white_path' => ($data['logo_white_path'] ?? null) ?: null,
            ]);

            // Penerima "sesama bank" ikut berganti nama agar transfer internal tetap dikenali.
            if ($newName !== $oldName && CurrentApp::is(CurrentApp::DEFAULT)) {
                Payee::query()->where('bank', $oldName)->update(['bank' => $newName]);
            }
        });

        // Logo yang diganti atau dihapus: file lamanya ikut dibuang.
        foreach ($oldLogos as $key => $old) {
            if ($old && $old !== ($data[$key] ?? null)) {
                Storage::disk(Setting::DISK)->delete($old);
            }
        }

        Notification::make()->success()->title('Identitas aplikasi tersimpan')->send();
    }
}
