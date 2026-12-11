<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traslados', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique();
            $table->foreignId('origen_id')
                ->constrained('locations')
                ->restrictOnDelete();
            $table->foreignId('destino_id')
                ->constrained('locations')
                ->restrictOnDelete();
            $table->foreignId('producto_id')
                ->constrained('productos')
                ->restrictOnDelete();
            $table->unsignedInteger('cantidad');
            $table->foreignId('usuario_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traslados');
    }
};
