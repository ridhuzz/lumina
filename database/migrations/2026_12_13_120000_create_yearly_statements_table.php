<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Laporan tahunan (RSJHT) berupa PDF unggahan admin: satu kepesertaan
     * (No. KPJ) punya banyak laporan, satu per tahun.
     */
    public function up(): void
    {
        Schema::create('yearly_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();

            $table->unique(['membership_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yearly_statements');
    }
};
