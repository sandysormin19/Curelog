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
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // Setiap pengingat dicatat lebih dulu, sehingga tidak terkirim dua kali.
        Schema::create('dose_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_id')->constrained()->cascadeOnDelete();
            $table->dateTime('scheduled_at');
            $table->string('kind', 20);
            $table->timestamp('created_at')->nullable();

            $table->unique(['medication_id', 'scheduled_at', 'kind']);
        });

        Schema::table('dose_logs', function (Blueprint $table) {
            $table->dateTime('caregiver_notified_at')->nullable()->after('confirmed_by');
        });

        Schema::table('medications', function (Blueprint $table) {
            $table->dateTime('low_stock_notified_at')->nullable()->after('notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medications', function (Blueprint $table) {
            $table->dropColumn('low_stock_notified_at');
        });

        Schema::table('dose_logs', function (Blueprint $table) {
            $table->dropColumn('caregiver_notified_at');
        });

        Schema::dropIfExists('dose_reminders');
        Schema::dropIfExists('notifications');
    }
};
