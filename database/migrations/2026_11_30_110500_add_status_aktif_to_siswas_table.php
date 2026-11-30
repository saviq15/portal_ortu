<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('siswas', 'status_aktif')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->string('status_aktif')->default('aktif');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('siswas', 'status_aktif')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->dropColumn('status_aktif');
            });
        }
    }
};
