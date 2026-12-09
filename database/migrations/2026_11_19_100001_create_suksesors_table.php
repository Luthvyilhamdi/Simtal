<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suksesors', function (Blueprint $table) {
            $table->id();

            $table->foreignId('suksesi_jabatan_id')
                ->constrained('suksesi_jabatans')
                ->cascadeOnDelete();
            $table->foreignId('karyawan_id')
                ->constrained('karyawans')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('periode');
            $table->enum('kesiapan', ['siap_sekarang', 'siap_1_2', 'siap_3_5'])
                ->default('siap_1_2');
            $table->unsignedTinyInteger('urutan')->default(1);

            $table->text('catatan')->nullable();

            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->unique(
                ['suksesi_jabatan_id', 'karyawan_id', 'periode'],
                'suksesor_jabatan_karyawan_periode_unik'
            );

            $table->index(['periode', 'suksesi_jabatan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suksesors');
    }
};
