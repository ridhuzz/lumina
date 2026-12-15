<?php

namespace App\Models;

use App\Support\CurrentApp;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Modul "Menu Utama" di beranda aplikasi: ikon, nama, dan ID modul.
 * Modul nonaktif tetap tampil, tetapi tidak bisa dibuka.
 */
#[Fillable(['app', 'code', 'name', 'name_en', 'icon', 'icon_path', 'badge', 'badge_en', 'sort_order', 'is_active'])]
class Module extends Model
{
    use Concerns\BelongsToApp;

    public const DISK = 'local';

    public const DIRECTORY = 'modules';

    /** Batas ukuran ikon unggahan, dalam KB. */
    public const MAX_KB = 512;

    /** Sisi ikon unggahan setelah diseragamkan, dalam piksel (persegi). */
    public const ICON_SIZE = 256;

    /** Ikon bawaan yang dikenal aplikasi (kunci => keterangan untuk admin). */
    public const ICONS = [
        'transfer' => 'Transfer (pesawat kertas)',
        'payment' => 'Bayar & Top Up (struk)',
        'invest' => 'Investasi (grafik naik)',
        'lifestyle' => 'Gaya Hidup (tas belanja)',
        'emoney' => 'e-Money (kartu)',
        'cardless' => 'Tarik Tunai (ATM)',
        'products' => 'Produk Bank (gedung bank)',
        'protection' => 'Proteksi (perisai)',
        'history' => 'Mutasi (riwayat)',
        'statement' => 'e-Statement (dokumen)',
        'ewallet' => 'e-Wallet (dompet)',
        'qris' => 'QRIS (pindai)',
        'more' => 'Lainnya (kotak-kotak)',
    ];

    /**
     * ID modul yang sudah punya halaman di aplikasi (ID => halaman).
     * Modul lain tetap tampil, tetapi belum bisa dibuka meski aktif.
     */
    public const APP_PAGES = [
        'transfer' => 'Transfer',
        'history' => 'Mutasi Rekening',
        'statement' => 'e-Statement',
        'qris' => 'QRIS',
    ];

    /** Ikon bawaan yang dikenal aplikasi JAMO (dipakai Modul Menu dan Modul Depan). */
    public const JAMO_ICONS = [
        'claim' => 'Klaim (uang keluar)',
        'history' => 'Riwayat (jam)',
        'statement' => 'Laporan (dokumen)',
        'card' => 'Kartu peserta (kartu identitas)',
        'pension' => 'Pensiun (lansia)',
        'accident' => 'Kecelakaan kerja (medis)',
        'life' => 'Kematian / santunan (hati)',
        'jobloss' => 'Kehilangan pekerjaan (tas kerja)',
        'payment' => 'Bayar iuran (struk)',
        'wallet' => 'Saldo (dompet)',
        'video' => 'Video (layar putar)',
        'fund' => 'Dana (tangan memberi)',
        'simulation' => 'Simulasi (kalkulator)',
        'profile' => 'Data peserta (orang)',
        'office' => 'Kantor cabang (lokasi)',
        'housing' => 'Perumahan (rumah)',
        'scholarship' => 'Beasiswa (topi wisuda)',
        'support' => 'Pengaduan (headset)',
        'promo' => 'Promo (kupon)',
        'partner' => 'Mitra (toko)',
        'register' => 'Pendaftaran (tambah orang)',
        'track' => 'Lacak (kaca pembesar)',
        'info' => 'Informasi (i)',
        'more' => 'Lainnya (kotak-kotak)',
    ];

    /** ID modul JAMO yang sudah punya halaman di aplikasi (ID => halaman). */
    public const JAMO_APP_PAGES = [
        'info' => 'Daftar Program',
        'klaim' => 'Klaim JHT',
        'riwayat' => 'Riwayat Saldo',
        'laporan' => 'Pelaporan / Laporan Saldo',
        'kartu' => 'Kartu Digital',
        'bantuan' => 'Bantuan / Kontak',
    ];

    /** Ikon bawaan untuk aplikasi yang sedang dikelola. */
    public static function icons(): array
    {
        return CurrentApp::is('jamo') ? self::JAMO_ICONS : self::ICONS;
    }

    /** Halaman aplikasi untuk aplikasi yang sedang dikelola. */
    public static function appPages(): array
    {
        return CurrentApp::is('jamo') ? self::JAMO_APP_PAGES : self::APP_PAGES;
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Buang file ikon lama saat diganti/dihapus, atau saat modul dihapus.
        static::updated(function (Module $m): void {
            $old = $m->getOriginal('icon_path');
            if ($m->wasChanged('icon_path') && $old) {
                Storage::disk(self::DISK)->delete($old);
            }
        });
        static::deleted(function (Module $m): void {
            if ($m->icon_path) {
                Storage::disk(self::DISK)->delete($m->icon_path);
            }
        });
    }

    /**
     * Simpan ikon unggahan dengan ukuran seragam: PNG persegi
     * ICON_SIZE × ICON_SIZE. Gambar dimuat utuh (tidak dipotong), di tengah,
     * sisanya transparan. Mengembalikan path di disk DISK.
     */
    public static function storeIcon(UploadedFile $file, string $directory = self::DIRECTORY): string
    {
        $png = self::normalizeIcon((string) $file->get());
        if ($png === null) {
            // GD tidak tersedia / format tak terbaca: simpan apa adanya.
            return $file->store($directory, self::DISK);
        }

        $path = $directory.'/'.Str::ulid().'.png';
        Storage::disk(self::DISK)->put($path, $png);

        return $path;
    }

    /** Ubah gambar menjadi PNG persegi ICON_SIZE; null bila tidak bisa diproses. */
    public static function normalizeIcon(string $bytes): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }
        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            return null;
        }
        imagepalettetotruecolor($src);
        $w = imagesx($src);
        $h = imagesy($src);
        $size = self::ICON_SIZE;

        $scale = min($size / $w, $size / $h);
        $dw = max(1, (int) round($w * $scale));
        $dh = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($size, $size);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled(
            $dst, $src,
            intdiv($size - $dw, 2), intdiv($size - $dh, 2), 0, 0,
            $dw, $dh, $w, $h,
        );

        ob_start();
        imagepng($dst);
        $png = (string) ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        return $png === '' ? null : $png;
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderBy('id');
    }

    public function hasAppPage(): bool
    {
        return array_key_exists($this->code, self::appPages());
    }

    /** Path ikon unggahan relatif terhadap base URL API; null = ikon bawaan. */
    public function iconUrlPath(): ?string
    {
        return $this->icon_path
            ? "modules/{$this->id}/icon?v=".$this->updated_at?->timestamp
            : null;
    }

    /**
     * Nilai kolom sesuai bahasa permintaan (header Accept-Language): versi
     * English bila diisi dan aplikasi berbahasa English, selain itu Indonesia.
     */
    public function localized(string $column): ?string
    {
        $en = $this->getAttribute($column.'_en');

        return app()->getLocale() === 'en' && filled($en) ? $en : $this->getAttribute($column);
    }

    /** Bentuk untuk aplikasi (GET /api/menu). */
    public function toMenuItem(): array
    {
        return [
            'id' => $this->code,
            'label' => $this->localized('name'),
            'icon' => $this->icon,
            'icon_url' => $this->iconUrlPath(),
            'badge' => $this->localized('badge'),
            'active' => $this->is_active,
            // Untuk aplikasi versi lama yang masih membaca dua kolom ini.
            'route' => '/'.$this->code,
            'enabled' => $this->is_active,
        ];
    }
}
