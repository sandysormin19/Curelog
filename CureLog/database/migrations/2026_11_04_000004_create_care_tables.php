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
        Schema::create('care_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caregiver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['caregiver_id', 'patient_id']);
        });

        Schema::create('care_invites', function (Blueprint $table) {
            $table->id();
            // Satu pasien hanya punya satu kode aktif; membuat kode baru menggantikan yang lama.
            $table->foreignId('patient_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('code', 8)->unique();
            $table->dateTime('expires_at');
            $table->timestamps();
        });

        Schema::table('dose_logs', function (Blueprint $table) {
            $table->foreignId('confirmed_by')->nullable()->after('taken_at')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dose_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('confirmed_by');
        });

        Schema::dropIfExists('care_invites');
        Schema::dropIfExists('care_links');
    }
};
