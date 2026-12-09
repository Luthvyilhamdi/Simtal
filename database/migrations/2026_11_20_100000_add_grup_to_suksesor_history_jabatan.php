<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::table('suksesor_history_jabatan', function (Blueprint $table) {
            $table->unsignedTinyInteger('grup')->nullable()->after('history_jabatan_id');
            $table->index(['suksesor_id', 'grup']);
        });
    }

    public function down(): void
    {
        Schema::table('suksesor_history_jabatan', function (Blueprint $table) {
            $table->dropIndex(['suksesor_id', 'grup']);
            $table->dropColumn('grup');
        });
    }
};
