<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Models\Membership;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/**
 * Tab "Kepesertaan" di detail nasabah: No. KPJ, segmen, perusahaan, status,
 * program yang terdaftar, dan rincian halaman Cek Saldo. Tampil di aplikasi JAMO (Kartu Digital Anda),
 * termasuk yang nonaktif.
 */
class MembershipsRelationManager extends RelationManager
{
    protected static string $relationship = 'memberships';

    protected static ?string $title = 'Kepesertaan';

    protected static ?string $modelLabel = 'kepesertaan';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedIdentification;

    public function isReadOnly(): bool
    {
        return false; // tetap bisa dikelola dari halaman detail nasabah
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Kepesertaan')
                    ->columns(2)
                    ->schema([
                        TextInput::make('number')
                            ->label('No. KPJ')
                            ->helperText('Nomor kartu peserta: 8–20 digit angka, tanpa spasi.')
                            ->required()
                            ->regex('/^\d{8,20}$/')
                            ->validationMessages(['regex' => 'No. KPJ harus 8–20 digit angka.'])
                            ->unique(ignoreRecord: true),
                        TextInput::make('card_number')
                            ->label('Nomor kartu (opsional)')
                            ->helperText('16 digit untuk kartu digital. Kosongkan untuk dibuat otomatis dari No. KPJ.')
                            ->regex('/^\d{4} \d{4} \d{4} \d{4}$|^\d{16}$/')
                            ->validationMessages(['regex' => 'Nomor kartu harus 16 digit.'])
                            ->dehydrateStateUsing(function (?string $state): ?string {
                                $digits = preg_replace('/\D/', '', (string) $state);

                                return strlen($digits) === 16 ? trim(chunk_split($digits, 4, ' ')) : null;
                            }),
                        TextInput::make('type')
                            ->label('Segmen peserta')
                            ->helperText('Mis. Penerima Upah.')
                            ->datalist(Membership::TYPES)
                            ->default(Membership::TYPES[0])
                            ->required()
                            ->maxLength(40),
                        TextInput::make('company')
                            ->label('Perusahaan tempat bekerja (opsional)')
                            ->maxLength(100),
                        TextInput::make('employee_count')
                            ->label('Jumlah tenaga kerja (opsional)')
                            ->helperText('Jumlah pekerja di perusahaan itu.')
                            ->integer()
                            ->minValue(0),
                        DatePicker::make('joined_at')
                            ->label('Terdaftar sejak (opsional)')
                            ->helperText('Bisa ditampilkan di kartu digital.'),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->helperText('Kepesertaan nonaktif tetap tampil di aplikasi.')
                            ->default(true)
                            ->inline(false),
                        CheckboxList::make('programs')
                            ->label('Program yang terdaftar')
                            ->options(Membership::PROGRAMS)
                            ->columns(2),
                    ]),
                Section::make('Rincian Cek Saldo')
                    ->description('Tampil di halaman Cek Saldo aplikasi. Yang dikosongkan tampil sebagai "-".')
                    ->columns(2)
                    ->schema([
                        TextInput::make('jht_balance')
                            ->label('Saldo JHT')
                            ->helperText('Kosongkan untuk memakai saldo rekening nasabah.')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0),
                        TextInput::make('last_wage')
                            ->label('Upah terakhir')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0),
                        DatePicker::make('last_contribution_period')
                            ->label('Iuran terakhir')
                            ->helperText('Bulan iuran yang terakhir dibayar, mis. 01-11-2026.'),
                        DatePicker::make('last_contribution_at')
                            ->label('Pembayaran iuran terakhir'),
                        DatePicker::make('retirement_date')
                            ->label('Tanggal usia pensiun'),
                        TextInput::make('jp_months')
                            ->label('Masa iuran Jaminan Pensiun (bulan)')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(720),
                        TextInput::make('jkp_months')
                            ->label('Masa iuran JKP (bulan)')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(720),
                        DatePicker::make('jkp_started_at')
                            ->label('Awal kepesertaan JKP'),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                TextColumn::make('number')->label('No. KPJ')->fontFamily('mono')->copyable(),
                TextColumn::make('card_number')->label('Nomor kartu')->fontFamily('mono')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('type')->label('Segmen')->searchable(),
                TextColumn::make('company')->label('Perusahaan')->placeholder('—'),
                TextColumn::make('programs')->label('Program')->badge()->placeholder('—'),
                TextColumn::make('jht_balance')->label('Saldo JHT')->money('IDR', locale: 'id')->placeholder('—')->alignEnd(),
                ToggleColumn::make('is_active')->label('Aktif'),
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
