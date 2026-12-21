<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kepesertaan nasabah di program jaminan sosial (aplikasi JAMO). Dikelola
 * admin di tab "Kepesertaan" pada detail nasabah dan tampil di aplikasi
 * (Kartu Digital Anda dan Cek Saldo), baik yang aktif maupun nonaktif.
 */
#[Fillable([
    'user_id', 'type', 'number', 'card_number', 'company', 'employee_count', 'is_active', 'jht_balance', 'joined_at',
    'last_contribution_period',
    'last_wage', 'last_contribution_at', 'retirement_date',
    'jp_months', 'jkp_started_at', 'jkp_months', 'programs',
])]
class Membership extends Model
{
    /** Contoh jenis kepesertaan (saran isian; admin bebas mengetik jenis lain). */
    public const TYPES = [
        'Penerima Upah',
        'Bukan Penerima Upah',
        'Jasa Konstruksi',
        'Pekerja Migran Indonesia',
    ];

    /** Program yang bisa diikuti (kode => nama). */
    public const PROGRAMS = [
        'JKM' => 'Jaminan Kematian',
        'JKK' => 'Jaminan Kecelakaan Kerja',
        'JHT' => 'Jaminan Hari Tua',
        'JP' => 'Jaminan Pensiun',
        'JKP' => 'Jaminan Kehilangan Pekerjaan',
    ];

    /** Kepesertaan nasabah contoh: [nomor, perusahaan, aktif]. */
    public const SAMPLES = [
        ['24077891166', 'PT Sumber Rejeki', true],
        ['19069604759', 'PT Maju Bersama', false],
        ['09024503907', 'CV Karya Mandiri', false],
    ];

    /** Rincian kepesertaan contoh yang aktif. */
    public static function sampleDetails(): array
    {
        return [
            'last_wage' => '16000000.00',
            'last_contribution_at' => now()->startOfMonth()->addDay()->toDateString(),
            'retirement_date' => '2049-11-02',
            'jp_months' => 22,
            'jkp_started_at' => '2021-02-01',
            'jkp_months' => 21,
            'programs' => 'JKM,JKK,JHT,JP,JKP',
        ];
    }

    /** Saldo JHT dan tanggal terdaftar kepesertaan contoh yang aktif. */
    public const SAMPLE_BALANCE = ['jht_balance' => '48250000.00', 'joined_at' => '2021-02-01'];

    /** Jumlah tenaga kerja dan bulan iuran terakhir kepesertaan contoh yang aktif. */
    public static function sampleCompany(): array
    {
        return [
            'employee_count' => 29,
            'last_contribution_period' => now()->startOfMonth()->subMonth()->toDateString(),
        ];
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'employee_count' => 'integer',
            'last_contribution_period' => 'date',
            'jht_balance' => 'decimal:2',
            'joined_at' => 'date',
            'last_wage' => 'decimal:2',
            'last_contribution_at' => 'date',
            'retirement_date' => 'date',
            'jkp_started_at' => 'date',
            'jp_months' => 'integer',
            'jkp_months' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Laporan tahunan (RSJHT), satu PDF per tahun. */
    public function yearlyStatements(): HasMany
    {
        return $this->hasMany(YearlyStatement::class);
    }

    protected static function booted(): void
    {
        // Nomor kartu dibuat otomatis dari No. KPJ bila dikosongkan admin.
        static::saving(function (Membership $m): void {
            if (blank($m->card_number) && filled($m->number)) {
                $m->card_number = static::defaultCardNumber($m->number);
            }
        });

        // Dihapus satu per satu supaya file PDF-nya ikut terbuang.
        static::deleting(fn (Membership $m) => $m->yearlyStatements->each->delete());
    }

    /**
     * Nomor kartu 16 digit (dikelompokkan empat-empat) dari No. KPJ. Rumusnya
     * sama dengan aplikasi, jadi kartu lama tetap bernomor sama.
     */
    public static function defaultCardNumber(string $kpj): string
    {
        $h = 0x2545F491;
        foreach (str_split($kpj) as $c) {
            $h = ($h * 31 + ord($c)) & 0x7FFFFFFF;
        }
        $out = '';
        for ($i = 0; $i < 16; $i++) {
            $h = ($h * 1103515245 + 12345) & 0x7FFFFFFF;
            $d = ($h >> 16) % 10;
            $out .= ($i === 0 && $d === 0) ? '3' : (string) $d;
            if ($i % 4 === 3 && $i < 15) {
                $out .= ' ';
            }
        }

        return $out;
    }

    /**
     * Program yang diikuti sebagai daftar kode (["JKM", "JHT"]); di tabel
     * disimpan sebagai teks "JKM,JHT".
     */
    protected function programs(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): array => array_values(array_filter(array_map('trim', explode(',', (string) $value)))),
            set: fn ($value): ?string => implode(',', is_array($value)
                ? array_values(array_filter($value))
                : array_filter(array_map('trim', explode(',', (string) $value)))) ?: null,
        );
    }
}
