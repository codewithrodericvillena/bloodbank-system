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
        Schema::create('blood_units', function (Blueprint $table) {
            $table->id();

            // Every unit must trace back to a real donor. restrictOnDelete means
            // MySQL refuses to delete a donor who still has blood units on record.
            $table->foreignId('donor_id')->constrained('users')->restrictOnDelete();

            $table->enum('blood_type', ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-']);
            $table->unsignedSmallInteger('units_available')->default(1);
            $table->date('collection_date');
            $table->date('expiration_date');
            $table->enum('status', ['available', 'reserved', 'used', 'expired', 'discarded'])->default('available');
            $table->string('notes')->nullable();
            $table->timestamps();

            // Speed up stock counts and the expiry check.
            $table->index(['status', 'expiration_date']);
            $table->index(['blood_type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blood_units');
    }
};
