<?php

namespace App\Filament\Resources\FrontModules;

use App\Filament\Resources\FrontModules\Pages\ManageFrontModules;
use App\Models\FrontModule;
use App\Models\Module;
use App\Support\CurrentApp;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Modul halaman depan aplikasi (sebelum login): baris akses cepat dan kartu
 * "Layanan Lain". Urutan diatur dengan seret; modul nonaktif tidak tampil.
 */
class FrontModuleResource extends Resource
{
    protected static ?string $model = FrontModule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?string $modelLabel = 'modul depan';

    protected static ?string $pluralModelLabel = 'modul depan';

    protected static ?string $navigationLabel = 'Modul Depan';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('section')
                    ->label('Bagian')
                    ->helperText('Letak modul di halaman depan aplikasi.')
                    ->options(FrontModule::SECTIONS)
                    ->required()
                    ->native(false),
                TextInput::make('code')
                    ->label('ID modul')
                    ->helperText('Huruf kecil, angka, - atau _. Harus unik dalam satu bagian.')
                    ->required()
                    ->maxLength(40)
                    ->alphaDash()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('section', $get('section'))->where('app', CurrentApp::get()),
                    ),
                TextInput::make('name')
                    ->label('Nama modul')
                    ->helperText('Tampil di bawah ikon. Tulis {app} untuk nama aplikasi, mis. "{app} Life".')
                    ->required()
                    ->maxLength(40),
                TextInput::make('name_en')
                    ->label('Nama modul (English)')
                    ->helperText('Opsional. Dipakai saat aplikasi berbahasa English; kosong = nama di atas. {app} juga berlaku.')
                    ->maxLength(40),
                Select::make('icon')
                    ->label('Ikon bawaan')
                    ->helperText('Dipakai bila tidak ada ikon unggahan.')
                    ->options(FrontModule::icons())
                    ->required()
                    ->native(false),
                FileUpload::make('icon_path')
                    ->label('Ikon / gambar unggahan (opsional)')
                    ->image()
                    ->disk(FrontModule::DISK)
                    ->directory(FrontModule::DIRECTORY)
                    ->visibility('private')
                    ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])
                    ->maxSize(Module::MAX_KB)
                    // Semua unggahan diseragamkan jadi PNG persegi yang sama besar.
                    ->saveUploadedFileUsing(
                        static fn (TemporaryUploadedFile $file): string => Module::storeIcon($file, FrontModule::DIRECTORY),
                    )
                    ->helperText('PNG/WEBP latar transparan, maks. 512 KB. Ukuran bebas: otomatis diseragamkan jadi '
                        .Module::ICON_SIZE.' × '.Module::ICON_SIZE.' px (gambar utuh, tidak dipotong). Kosongkan untuk memakai ikon bawaan.'),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->helperText('Angka kecil tampil lebih dulu dalam bagiannya. Bisa juga diatur dengan seret di tabel.')
                    ->numeric()
                    ->minValue(0)
                    ->integer()
                    ->default(fn (): int => (int) FrontModule::max('sort_order') + 1),
                Toggle::make('is_active')
                    ->label('Tampil')
                    ->helperText('Nonaktif = tidak tampil di aplikasi.')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->reorderRecordsTriggerAction(
                fn ($action, bool $isReordering) => $action
                    ->button()
                    ->label($isReordering ? 'Selesai atur urutan' : 'Atur urutan (seret)'),
            )
            ->columns([
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable()
                    ->alignCenter()
                    ->width('1%'),
                TextColumn::make('section')
                    ->label('Bagian')
                    ->formatStateUsing(fn (string $state): string => $state === 'quick' ? 'Akses cepat' : 'Layanan Lain')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'quick' ? 'info' : 'success'),
                TextColumn::make('name')
                    ->label('Nama modul')
                    ->searchable(),
                TextColumn::make('code')
                    ->label('ID modul')
                    ->fontFamily('mono')
                    ->searchable(),
                ImageColumn::make('icon_preview')
                    ->label('Ikon')
                    ->state(fn (FrontModule $r): ?string => $r->icon_path ? url('/api/'.$r->iconUrlPath()) : null)
                    ->imageSize(36)
                    ->placeholder('Bawaan'),
                TextColumn::make('icon')
                    ->label('Ikon bawaan')
                    ->formatStateUsing(fn (string $state): string => FrontModule::icons()[$state] ?? $state)
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_active')
                    ->label('Tampil'),
            ])
            ->filters([
                SelectFilter::make('section')
                    ->label('Bagian')
                    ->options(FrontModule::SECTIONS),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFrontModules::route('/'),
        ];
    }
}
