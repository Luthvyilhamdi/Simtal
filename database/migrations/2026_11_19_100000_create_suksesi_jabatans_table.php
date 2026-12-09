<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suksesi_jabatans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_jabatan')->unique();
            $table->string('job_grade', 20)->nullable();
            $table->string('band', 20)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->index(['aktif', 'band']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suksesi_jabatans');
    }
};
