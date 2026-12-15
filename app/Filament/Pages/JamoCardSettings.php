<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\CurrentApp;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/**
 * Pengaturan kartu digital aplikasi JAMO (menu "JAMO Apps"): gambar kartu,
 * judul, warna teks, dan data nasabah yang ditulis di atas kartu. Datanya
 * sendiri (nama, No. KPJ, NIK, dst.) diambil dari nasabah dan kepesertaannya.
 *
 * @property-read Schema $form
 */
class JamoCardSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'JAMO Apps';

    protected static ?string $navigationLabel = 'Kartu Digital';

    protected static ?string $title = 'Pengaturan Kartu Digital JAMO';

    protected static ?string $slug = 'jamo/kartu';

    protected static ?int $navigationSort = 2;

    private const APP = 'jamo';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function boot(): void
    {
        CurrentApp::set(self::APP);
    }

    public function mount(): void
    {
        $card = Setting::card(self::APP);

        $this->form->fill([
            'card_bg_path' => Setting::logoPath('card_bg_path', self::APP),
            'card_icon_path' => Setting::logoPath('card_icon_path', self::APP),
            'card_title' => $card['title'],
            'card_text_color' => $card['text_color'],
            'card_fields' => $card['fields'],
            'card_show_qr' => $card['show_qr'],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Tampilan kartu')
                    ->description('Berlaku untuk semua kartu di halaman "Kartu Digital Anda" aplikasi JAMO.')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('card_bg_path')
                            ->label('Gambar kartu (opsional)')
                            ->image()
                            ->disk(Setting::DISK)
                            ->directory(Setting::LOGO_DIRECTORY)
                            ->visibility('private')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(Setting::CARD_MAX_KB)
                            ->helperText('Gambar latar kartu tanpa tulisan data nasabah, mendatar dengan perbandingan kartu ATM '
                                .'(mis. 1012 × 638 px). PNG/JPG/WEBP, maks. 2 MB. Kosongkan untuk memakai kartu bawaan.')
                            ->columnSpanFull(),
                        FileUpload::make('card_icon_path')
                            ->label('Ikon kartu di daftar pilihan (opsional)')
                            ->image()
                            ->disk(Setting::DISK)
                            ->directory(Setting::LOGO_DIRECTORY)
                            ->visibility('private')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(Setting::CARD_MAX_KB)
                            ->helperText('Gambar kecil di samping tiap kartu pada daftar "Pilih Kartu Kepesertaan Anda", mendatar '
                                .'(mis. 368 × 232 px). PNG/JPG/WEBP, maks. 2 MB. Kosongkan untuk memakai ikon bawaan.')
                            ->columnSpanFull(),
                        TextInput::make('card_title')
                            ->label('Judul di kartu (opsional)')
                            ->helperText('Mis. "KARTU PESERTA". Kosongkan bila judul sudah ada di gambar.')
                            ->maxLength(40),
                        ColorPicker::make('card_text_color')
                            ->label('Warna teks')
                            ->helperText('Untuk nomor kartu, No. KPJ, nama, dan tanggal. Judul kartu selalu kuning tebal.')
                            ->regex('/^#[0-9A-Fa-f]{6}$/')
                            ->required(),
                    ]),
                Section::make('Data nasabah di kartu')
                    ->description('Susunan kartu: nomor kartu 16 digit (dibuat acak dari No. KPJ, selalu tampil), No. KPJ, nama peserta, lalu tanggal terdaftar di bagian bawah.')
                    ->schema([
                        CheckboxList::make('card_fields')
                            ->label('Data yang ditampilkan')
                            ->options(Setting::CARD_FIELDS)
                            ->columns(2),
                        Toggle::make('card_show_qr')
                            ->label('Tampilkan QR di kartu')
                            ->helperText('QR dibuat dari No. KPJ (gambar contoh, bukan QR resmi).'),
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
        $old = [
            'card_bg_path' => Setting::get('card_bg_path', self::APP),
            'card_icon_path' => Setting::get('card_icon_path', self::APP),
        ];

        // Disimpan urut sesuai daftar, bukan urutan centang.
        $fields = array_intersect(array_keys(Setting::CARD_FIELDS), $data['card_fields'] ?? []);

        Setting::put([
            'card_bg_path' => ($data['card_bg_path'] ?? null) ?: null,
            'card_icon_path' => ($data['card_icon_path'] ?? null) ?: null,
            'card_title' => trim((string) ($data['card_title'] ?? '')),
            'card_text_color' => strtoupper($data['card_text_color']),
            'card_fields' => implode(',', $fields),
            'card_show_qr' => empty($data['card_show_qr']) ? '0' : '1',
        ], self::APP);

        // Gambar yang diganti atau dihapus: file lamanya ikut dibuang.
        foreach ($old as $key => $path) {
            if ($path && $path !== ($data[$key] ?? null)) {
                Storage::disk(Setting::DISK)->delete($path);
            }
        }

        Notification::make()->success()->title('Pengaturan kartu tersimpan')->send();
    }
}
