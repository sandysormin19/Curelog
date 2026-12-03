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
            $table->boolean('is_admin')->default(false)->after('password');
        });

        Schema::create('drugs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('dosage', 50);
            $table->string('package', 100);
            $table->timestamps();

            $table->unique(['name', 'dosage', 'package']);
        });

        Schema::create('pharmacies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('address', 255);
            $table->string('city', 100)->index();
            $table->string('phone', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('drug_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drug_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('price');
            // Harga hanya tampil ke pengguna setelah divalidasi admin/apoteker.
            $table->dateTime('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['drug_id', 'pharmacy_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drug_prices');
        Schema::dropIfExists('pharmacies');
        Schema::dropIfExists('drugs');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
