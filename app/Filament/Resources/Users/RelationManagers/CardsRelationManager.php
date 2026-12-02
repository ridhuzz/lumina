<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Models\Card;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/**
 * Tab "Kartu" di detail nasabah: jenis kartu, gambar kartu, nomor, masa
 * berlaku, dan nama di kartu. Tampil di aplikasi (Informasi Rekening → Kartu).
 */
class CardsRelationManager extends RelationManager
{
    protected static string $relationship = 'cards';

    protected static ?string $title = 'Kartu';

    protected static ?string $modelLabel = 'kartu';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedCreditCard;

    public function isReadOnly(): bool
    {
        return false; // tetap bisa dikelola dari halaman detail nasabah
    }

    /** @return array<int, string> */
    private static function months(): array
    {
        $months = [];
        foreach (range(1, 12) as $m) {
            $months[$m] = sprintf('%02d', $m);
        }

        return $months;
    }

    /** @return array<int, int> Tahun lalu s.d. 10 tahun ke depan. */
    private static function years(): array
    {
        $years = range(now()->year - 1, now()->year + 10);

        return array_combine($years, $years);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('type')
                    ->label('Jenis kartu')
                    ->helperText('Tampil di aplikasi di bawah nomor kartu, mis. Debit Platinum.')
                    ->datalist(Card::TYPES)
                    ->required()
                    ->maxLength(60),
                TextInput::make('holder_name')
                    ->label('Nama di kartu')
                    ->default(fn (): string => Str::upper(Str::limit($this->getOwnerRecord()->name, 26, '')))
                    ->dehydrateStateUsing(fn (?string $state): string => Str::upper(trim((string) $state)))
                    ->required()
                    ->maxLength(26),
                TextInput::make('number')
                    ->label('Nomor kartu')
                    ->helperText('16 digit angka, tanpa spasi.')
                    ->required()
                    ->regex('/^\d{16}$/')
                    ->validationMessages(['regex' => 'Nomor kartu harus 16 digit angka.'])
                    ->unique(ignoreRecord: true)
                    ->columnSpanFull(),
                Select::make('exp_month')
                    ->label('Berlaku sampai (bulan)')
                    ->options(self::months())
                    ->default(now()->month)
                    ->required()
                    ->native(false),
                Select::make('exp_year')
                    ->label('Berlaku sampai (tahun)')
                    ->options(self::years())
                    ->default(now()->year + 5)
                    ->required()
                    ->native(false),
                FileUpload::make('image_path')
                    ->label('Gambar kartu (opsional)')
                    ->image()
                    ->disk(Card::DISK)
                    ->directory(Card::DIRECTORY)
                    ->visibility('private')
                    ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])
                    ->maxSize(Card::MAX_KB)
                    ->helperText('PNG/JPG/WEBP mendatar seukuran kartu (mis. 856 × 540 px), maks. 1 MB. '
                        .'Kosongkan untuk memakai gambar kartu bawaan aplikasi.')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('type')
            ->columns([
                ImageColumn::make('image_preview')
                    ->label('Gambar')
                    ->state(fn (Card $r): ?string => $r->image_path ? url('/api/'.$r->imageUrlPath()) : null)
                    ->imageHeight(36)
                    ->placeholder('Bawaan'),
                TextColumn::make('type')->label('Jenis kartu')->searchable(),
                TextColumn::make('number')
                    ->label('Nomor kartu')
                    ->formatStateUsing(fn (Card $r): string => $r->maskedNumber())
                    ->fontFamily('mono')
                    ->copyable()
                    ->copyableState(fn (Card $r): string => $r->number),
                TextColumn::make('expiry')
                    ->label('Berlaku s.d.')
                    ->state(fn (Card $r): string => $r->expiryLabel()),
                TextColumn::make('holder_name')->label('Nama di kartu'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
