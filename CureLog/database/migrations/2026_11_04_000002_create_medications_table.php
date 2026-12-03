<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('dosage', 50);
            $table->decimal('units_per_dose', 6, 2);
            $table->decimal('stock_quantity', 10, 2);
            $table->string('stock_unit', 20);
            $table->string('notes', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('medication_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_id')->constrained()->cascadeOnDelete();
            // Disimpan sebagai teks "HH:MM" agar urutannya sama di SQLite dan MySQL.
            $table->string('time', 5);
            $table->timestamps();

            $table->unique(['medication_id', 'time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medication_schedules');
        Schema::dropIfExists('medications');
    }
};
