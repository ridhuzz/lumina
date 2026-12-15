<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kepesertaan nasabah (aplikasi JAMO, halaman "Kartu Digital Anda"):
     * jenis kepesertaan, nomor kartu peserta, perusahaan, dan status aktif.
     * Satu nasabah bisa punya beberapa; yang nonaktif tetap tampil.
     */
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('number', 20)->unique();
            $table->string('company', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Nasabah contoh yang sudah ada langsung punya kepesertaan contoh.
        $userId = DB::table('users')->where('username', 'lumina')->value('id');
        if ($userId) {
            $now = now();
            DB::table('memberships')->insert(array_map(fn (array $r): array => [
                'user_id' => $userId,
                'type' => 'Penerima Upah',
                'number' => $r[0],
                'company' => $r[1],
                'is_active' => $r[2],
                'created_at' => $now,
                'updated_at' => $now,
            ], \App\Models\Membership::SAMPLES));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
