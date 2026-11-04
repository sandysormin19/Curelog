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
        Schema::table('drugs', function (Blueprint $table) {
            // Hanya obat bebas yang boleh muncul pada saran keluhan.
            $table->boolean('is_otc')->default(false)->after('package');
            $table->unsignedTinyInteger('min_age')->nullable()->after('is_otc');
            $table->string('avoid_conditions', 500)->nullable()->after('min_age');
            $table->string('usage_note', 500)->nullable()->after('avoid_conditions');
        });

        Schema::create('symptoms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('keywords', 500);
            $table->string('level', 20);
            $table->string('specialty', 100)->nullable();
            $table->text('advice');
            $table->text('warning_signs')->nullable();
            // Keluhan hanya dipakai setelah divalidasi admin/apoteker.
            $table->dateTime('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('drug_symptom', function (Blueprint $table) {
            $table->foreignId('drug_id')->constrained()->cascadeOnDelete();
            $table->foreignId('symptom_id')->constrained()->cascadeOnDelete();

            $table->primary(['drug_id', 'symptom_id']);
        });

        Schema::create('health_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('type', 20);
            $table->string('specialty', 100)->index();
            $table->string('address', 255);
            $table->string('city', 100)->index();
            $table->string('phone', 30)->nullable();
            // Listing berbayar selalu diberi label "Sponsor" di halaman pengguna.
            $table->boolean('is_sponsored')->default(false);
            $table->dateTime('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('health_providers');
        Schema::dropIfExists('drug_symptom');
        Schema::dropIfExists('symptoms');

        Schema::table('drugs', function (Blueprint $table) {
            $table->dropColumn(['is_otc', 'min_age', 'avoid_conditions', 'usage_note']);
        });
    }
};
