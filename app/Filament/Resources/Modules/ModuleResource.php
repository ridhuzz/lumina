<?php

namespace App\Filament\Resources\Modules;

use App\Filament\Resources\Modules\Pages\ManageModules;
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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Modul "Menu Utama" di beranda aplikasi. Urutan diatur dengan seret (reorder);
 * modul nonaktif tetap tampil di aplikasi tetapi tidak bisa dibuka.
 */
class ModuleResource extends Resource
{
    protected static ?string $model = Module::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $modelLabel = 'modul';

    protected static ?string $pluralModelLabel = 'modul';

    protected static ?string $navigationLabel = 'Modul Menu';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('code')
                    ->label('ID modul')
                    ->helperText('Huruf kecil, angka, - atau _. ID yang sudah punya halaman di aplikasi: '
                        .collect(Module::appPages())->map(fn ($page, $id) => "{$id} ({$page})")->join(', ')
                        .'. ID lain tampil tetapi belum bisa dibuka.')
                    ->required()
                    ->maxLength(40)
                    ->alphaDash()
                    // Unik per aplikasi: Lumina dan JAMO boleh punya ID yang sama.
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('app', CurrentApp::get()),
                    ),
                TextInput::make('name')
                    ->label('Nama modul')
                    ->helperText('Tampil di bawah ikon.')
                    ->required()
                    ->maxLength(40),
                TextInput::make('name_en')
                    ->label('Nama modul (English)')
                    ->helperText('Opsional. Dipakai saat aplikasi berbahasa English; kosong = nama di atas.')
                    ->maxLength(40),
                Select::make('icon')
                    ->label('Ikon bawaan')
                    ->helperText('Dipakai bila tidak ada ikon unggahan.')
                    ->options(Module::icons())
                    ->required()
                    ->native(false),
                FileUpload::make('icon_path')
                    ->label('Ikon unggahan (opsional)')
                    ->image()
                    ->disk(Module::DISK)
                    ->directory(Module::DIRECTORY)
                    ->visibility('private')
                    ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])
                    ->maxSize(Module::MAX_KB)
                    // Semua unggahan diseragamkan jadi PNG persegi yang sama besar.
                    ->saveUploadedFileUsing(
                        static fn (TemporaryUploadedFile $file): string => Module::storeIcon($file),
                    )
                    ->helperText('PNG/WEBP latar transparan, maks. 512 KB. Ukuran bebas: otomatis diseragamkan jadi '
                        .Module::ICON_SIZE.' × '.Module::ICON_SIZE.' px (gambar utuh, tidak dipotong). Kosongkan untuk memakai ikon bawaan.'),
                TextInput::make('badge')
                    ->label('Label kecil (opsional)')
                    ->helperText('Mis. BARU.')
                    ->maxLength(12),
                TextInput::make('badge_en')
                    ->label('Label kecil (English, opsional)')
                    ->helperText('Mis. NEW. Kosong = label di atas.')
                    ->maxLength(12),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->helperText('Angka kecil tampil lebih dulu (1 = kiri atas). Bisa juga diatur dengan seret di tabel.')
                    ->numeric()
                    ->minValue(0)
                    ->integer()
                    ->default(fn (): int => (int) Module::max('sort_order') + 1),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->helperText('Nonaktif = tetap tampil, tetapi tidak bisa dibuka.')
                    ->default(false),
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
                TextColumn::make('name')
                    ->label('Nama modul')
                    ->searchable()
                    ->description(fn (Module $r): ?string => $r->badge ? "Label: {$r->badge}" : null),
                TextColumn::make('code')
                    ->label('ID modul')
                    ->fontFamily('mono')
                    ->searchable(),
                ImageColumn::make('icon_preview')
                    ->label('Ikon')
                    ->state(fn (Module $r): ?string => $r->icon_path ? url('/api/'.$r->iconUrlPath()) : null)
                    ->imageSize(36)
                    ->placeholder('Bawaan'),
                TextColumn::make('icon')
                    ->label('Ikon bawaan')
                    ->formatStateUsing(fn (string $state): string => Module::icons()[$state] ?? $state)
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('app_page')
                    ->label('Halaman di app')
                    ->state(fn (Module $r): string => Module::appPages()[$r->code] ?? 'Belum ada')
                    ->badge()
                    ->color(fn (Module $r): string => $r->hasAppPage() ? 'success' : 'gray'),
                ToggleColumn::make('is_active')
                    ->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageModules::route('/'),
        ];
    }
}
