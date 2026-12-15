<?php

namespace App\Filament\Resources\Jamo\Members;

use App\Filament\Resources\Jamo\Members\Pages\CreateJamoMember;
use App\Filament\Resources\Jamo\Members\Pages\EditJamoMember;
use App\Filament\Resources\Jamo\Members\Pages\ListJamoMembers;
use App\Filament\Resources\Jamo\Members\Pages\ViewJamoMember;
use App\Filament\Resources\Users\RelationManagers\MembershipsRelationManager;
use App\Filament\Resources\Users\RelationManagers\YearlyStatementsRelationManager;
use App\Models\Account;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Peserta JAMO (jaminan tenaga kerja), terpisah dari nasabah bank: menu
 * "JAMO Apps > Peserta JAMO". Di halaman detailnya ada tab Kepesertaan
 * (No. KPJ, program, rincian Cek Saldo) dan Laporan Tahunan (PDF RSJHT).
 */
class JamoMemberResource extends Resource
{
    public const APP = 'jamo';

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'JAMO Apps';

    protected static ?string $modelLabel = 'peserta';

    protected static ?string $pluralModelLabel = 'peserta JAMO';

    protected static ?string $navigationLabel = 'Peserta JAMO';

    protected static ?string $slug = 'jamo/peserta';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 0;

    /** Hanya peserta JAMO: admin dan nasabah bank tidak ikut. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->customers()->ofApp(self::APP)->withCount([
            'memberships',
            'memberships as active_memberships_count' => fn (Builder $q) => $q->where('is_active', true),
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data peserta')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nama lengkap')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('email')
                        ->label('Email')
                        ->helperText('Dipakai untuk login di aplikasi JAMO.')
                        ->email()
                        ->required()
                        ->dehydrateStateUsing(fn (?string $state) => $state ? strtolower(trim($state)) : $state)
                        ->unique(ignoreRecord: true),
                    TextInput::make('id_number')
                        ->label('NIK / No. KTP / Paspor')
                        ->helperText('Tampil di halaman Profil dan di kartu digital.')
                        ->maxLength(20)
                        ->regex('/^[A-Za-z0-9]+$/')
                        ->validationMessages(['regex' => 'Hanya huruf dan angka, tanpa spasi.']),
                    TextInput::make('phone')
                        ->label('Nomor HP')
                        ->helperText('Tampil di halaman Profil aplikasi.')
                        ->tel()
                        ->maxLength(20),
                    TextInput::make('pin')
                        ->label('Kata sandi aplikasi (6 digit)')
                        ->password()
                        ->revealable()
                        ->rule('digits:6')
                        ->required(fn (string $operation): bool => $operation === 'create')
                        // Kosong saat edit = tidak diubah. Disimpan ter-hash oleh model.
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->helperText(fn (string $operation): ?string => $operation === 'edit'
                            ? 'Kosongkan bila tidak diubah.'
                            : null),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(fn (User $record): string => $record->name)
                ->description(fn (User $record): string => $record->email)
                ->icon(Heroicon::OutlinedUserCircle)
                ->columns(['default' => 2, 'lg' => 4])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('id_number')->label('NIK / No. KTP')->placeholder('—')->copyable(),
                    TextEntry::make('phone')->label('Nomor HP')->placeholder('—'),
                    TextEntry::make('active_memberships_count')
                        ->label('Kepesertaan aktif')
                        ->state(fn (User $record): string => $record->memberships()->where('is_active', true)->count()
                            .' dari '.$record->memberships()->count())
                        ->weight('bold')
                        ->color('primary'),
                    TextEntry::make('created_at')->label('Terdaftar')->dateTime('d M Y'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->description(fn (User $record): string => $record->email)
                    ->searchable(['name', 'email'])
                    ->sortable(),
                TextColumn::make('id_number')
                    ->label('NIK / No. KTP')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Nomor HP')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('memberships_count')
                    ->label('Kepesertaan')
                    ->formatStateUsing(fn (int $state, User $record): string => $record->active_memberships_count.' aktif dari '.$state)
                    ->alignCenter(),
                TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            MembershipsRelationManager::class,
            YearlyStatementsRelationManager::class,
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'id_number'];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJamoMembers::route('/'),
            'create' => CreateJamoMember::route('/create'),
            'view' => ViewJamoMember::route('/{record}'),
            'edit' => EditJamoMember::route('/{record}/edit'),
        ];
    }

    /**
     * Membuat peserta JAMO beserta rekening internalnya. Aplikasi mengambil
     * profil dan riwayat saldo lewat rekening ini; nomornya tidak ditampilkan.
     */
    public static function createMember(array $data): User
    {
        $local = preg_replace('/[^a-z0-9_.]/', '', strtolower(strstr($data['email'], '@', true) ?: '')) ?: 'peserta';
        $n = 1;
        do {
            $username = substr($local, 0, 40).'.jamo'.($n > 1 ? $n : '');
            $n++;
        } while (User::where('username', $username)->exists());

        $user = User::create([
            'app' => self::APP,
            'name' => $data['name'],
            'username' => $username, // tidak dipakai login; hanya harus unik
            'email' => $data['email'],
            'id_number' => $data['id_number'] ?? null,
            'phone' => $data['phone'] ?? null,
            'pin' => $data['pin'],
            'password' => Str::random(32),
            'is_admin' => false,
        ]);

        do {
            $number = '7700'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Account::where('number', $number)->exists());
        $user->account()->create(['number' => $number, 'type' => 'Jaminan Hari Tua', 'balance' => 0]);

        return $user;
    }
}
