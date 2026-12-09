<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suksesor_history_jabatan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('suksesor_id')
                ->constrained('suksesors')
                ->cascadeOnDelete();

            $table->foreignId('history_jabatan_id')
                ->constrained('history_jabatans')
                ->cascadeOnDelete();
            $table->unique(['suksesor_id', 'history_jabatan_id'], 'suksesor_riwayat_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suksesor_history_jabatan');
    }
};
