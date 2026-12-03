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
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('partner_pharmacy_id')->nullable()->constrained('pharmacies')->nullOnDelete();
            $table->foreignId('partner_provider_id')->nullable()->constrained('health_providers')->nullOnDelete();
            $table->string('referral_code', 12)->nullable()->unique();
            $table->foreignId('referred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('email_dose_reminders')->default(true);
            $table->boolean('email_missed_alerts')->default(true);
            $table->boolean('email_stock_alerts')->default(true);
            $table->boolean('senior_mode')->default(false);
        });

        Schema::table('health_profiles', function (Blueprint $table) {
            $table->boolean('is_pregnant')->default(false);
            $table->boolean('is_breastfeeding')->default(false);
            $table->string('allergies', 500)->nullable();
        });

        Schema::table('pharmacies', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });

        Schema::table('health_providers', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->dateTime('sponsored_until')->nullable();
        });

        // Nama dan harga disalin saat memesan, agar riwayat tidak berubah saat katalog berubah.
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pharmacy_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('drug_price_id')->nullable()->constrained()->nullOnDelete();
            $table->string('drug_name', 200);
            $table->string('pharmacy_name', 100);
            $table->boolean('requires_prescription')->default(false);
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('total');
            $table->unsignedInteger('commission');
            $table->string('status', 20)->default('placed')->index();
            $table->timestamps();
        });

        Schema::create('listing_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('health_provider_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('amount');
            $table->dateTime('period_end');
            $table->timestamps();
        });

        Schema::create('user_activity_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('date', 10)->index();

            $table->unique(['user_id', 'date']);
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('from_admin')->default(false);
            $table->text('body');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('user_activity_days');
        Schema::dropIfExists('listing_payments');
        Schema::dropIfExists('orders');

        Schema::table('health_providers', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'sponsored_until']);
        });

        Schema::table('pharmacies', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });

        Schema::table('health_profiles', function (Blueprint $table) {
            $table->dropColumn(['is_pregnant', 'is_breastfeeding', 'allergies']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('partner_pharmacy_id');
            $table->dropConstrainedForeignId('partner_provider_id');
            $table->dropConstrainedForeignId('referred_by');
            $table->dropUnique(['referral_code']);
            $table->dropColumn([
                'referral_code',
                'email_dose_reminders',
                'email_missed_alerts',
                'email_stock_alerts',
                'senior_mode',
            ]);
        });
    }
};
