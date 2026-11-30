<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('entradas', 'hora')) {
            Schema::table('entradas', function (Blueprint $table) {
                $table->time('hora')->nullable()->after('fecha');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('entradas', 'hora')) {
            Schema::table('entradas', function (Blueprint $table) {
                $table->dropColumn('hora');
            });
        }
    }
};
