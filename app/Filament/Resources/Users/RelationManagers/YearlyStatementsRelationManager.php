<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Models\Membership;
use App\Models\YearlyStatement;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Tab "Laporan Tahunan" di detail nasabah: PDF laporan (RSJHT) yang diunggah
 * admin, satu per tahun untuk tiap No. KPJ. Nasabah melihatnya di aplikasi
 * JAMO (Jaminan Hari Tua → RSJHT).
 */
class YearlyStatementsRelationManager extends RelationManager
{
    protected static string $relationship = 'yearlyStatements';

    protected static ?string $title = 'Laporan Tahunan';

    protected static ?string $modelLabel = 'laporan tahunan';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedDocumentChartBar;

    public function isReadOnly(): bool
    {
        return false;
    }

    /** Kepesertaan nasabah yang sedang dibuka: [id => "No. KPJ — segmen"]. */
    private function membershipOptions(): array
    {
        return $this->getOwnerRecord()->memberships()->orderByDesc('is_active')->orderBy('id')->get()
            ->mapWithKeys(fn (Membership $m) => [
                $m->id => $m->number.' — '.$m->type.($m->is_active ? '' : ' (nonaktif)'),
            ])
            ->all();
    }

    public function form(Schema $schema): Schema
    {
        $options = $this->membershipOptions();

        return $schema
            ->columns(2)
            ->components([
                Select::make('membership_id')
                    ->label('No. KPJ')
                    ->options($options)
                    ->default(array_key_first($options))
                    ->helperText($options ? null : 'Nasabah ini belum punya kepesertaan. Tambahkan dulu di tab Kepesertaan.')
                    ->required()
                    ->live(),
                Select::make('year')
                    ->label('Tahun')
                    ->options(collect(range(now()->year, YearlyStatement::FIRST_YEAR))
                        ->mapWithKeys(fn (int $y) => [$y => (string) $y])->all())
                    ->default(now()->year - 1)
                    ->required()
                    ->unique(
                        table: YearlyStatement::class,
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get) => $rule
                            ->where('membership_id', $get('membership_id')),
                    )
                    ->validationMessages([
                        'unique' => 'No. KPJ ini sudah punya laporan untuk tahun tersebut. Pakai "Ganti file" pada data lama.',
                    ]),
                FileUpload::make('pdf')
                    ->label('File PDF')
                    ->disk(YearlyStatement::DISK)
                    ->directory(YearlyStatement::DIRECTORY)
                    ->visibility('private')
                    ->acceptedFileTypes(['application/pdf'])
                    ->maxSize(YearlyStatement::MAX_KB)
                    ->storeFileNamesIn('pdf_name')
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->helperText(fn (string $operation): string => $operation === 'edit'
                        ? 'Kosongkan bila file tidak diganti. Hanya PDF, maks. 10 MB.'
                        : 'Wajib dilampirkan. Hanya PDF, maks. 10 MB.')
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Simpan laporan dari data form (buat baru atau ubah). Saat ubah tanpa
     * lampiran baru, file lama dipakai; file lama yang diganti dihapus model.
     */
    private function persist(array $data, ?YearlyStatement $record = null): YearlyStatement
    {
        // Kepesertaan harus milik nasabah yang sedang dibuka.
        $membership = $this->getOwnerRecord()->memberships()->findOrFail($data['membership_id']);

        $attrs = ['membership_id' => $membership->id, 'year' => (int) $data['year']];
        if (filled($data['pdf'] ?? null)) {
            $attrs['file_path'] = $data['pdf'];
            $attrs['original_name'] = $data['pdf_name'] ?? basename($data['pdf']);
        }

        if ($record) {
            $record->update($attrs);

            return $record;
        }

        return YearlyStatement::create($attrs);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('year')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('membership'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('year'))
            ->columns([
                TextColumn::make('year')
                    ->label('Tahun')
                    ->weight('bold'),
                TextColumn::make('membership.number')
                    ->label('No. KPJ')
                    ->fontFamily('mono'),
                TextColumn::make('original_name')
                    ->label('File')
                    ->icon(Heroicon::OutlinedDocument)
                    ->limit(30),
                TextColumn::make('size')
                    ->label('Ukuran')
                    ->formatStateUsing(fn (int $state): string => $state >= 1048576
                        ? number_format($state / 1048576, 1, ',', '.').' MB'
                        : max(1, (int) round($state / 1024)).' KB')
                    ->alignEnd(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->since(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Unggah laporan')
                    ->using(fn (array $data): YearlyStatement => $this->persist($data)),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Lihat PDF')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (YearlyStatement $r): string => route('admin.yearly-statements.pdf', $r), shouldOpenInNewTab: true),
                EditAction::make()
                    ->label('Ganti file')
                    ->using(fn (YearlyStatement $record, array $data): YearlyStatement => $this->persist($data, $record)),
                DeleteAction::make(),
            ]);
    }
}
