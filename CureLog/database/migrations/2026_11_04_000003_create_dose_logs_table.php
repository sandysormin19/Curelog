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
        Schema::create('dose_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_id')->constrained()->cascadeOnDelete();
            $table->dateTime('scheduled_at');
            $table->string('status', 10);
            $table->dateTime('snoozed_until')->nullable();
            $table->dateTime('taken_at')->nullable();
            // Jumlah yang benar-benar dipotong dari stok, dipakai saat konfirmasi dibatalkan.
            $table->decimal('units_deducted', 6, 2)->default(0);
            $table->timestamps();

            // Satu dosis hanya punya satu catatan, sehingga stok tidak terpotong dua kali.
            $table->unique(['medication_id', 'scheduled_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dose_logs');
    }
};
