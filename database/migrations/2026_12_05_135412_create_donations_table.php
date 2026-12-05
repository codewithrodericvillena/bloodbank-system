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
        Schema::create('donations', function (Blueprint $table) {
            $table->id();

            // Medical history must survive: a donor with donations cannot be deleted.
            $table->foreignId('donor_id')->constrained('users')->restrictOnDelete();

            // Walk-in donations have no appointment; the unit may be recorded later.
            // If either record is ever deleted, the donation itself stays.
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('blood_unit_id')->nullable()->constrained('blood_units')->nullOnDelete();

            $table->date('donation_date');
            $table->unsignedSmallInteger('volume_ml')->default(450);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['donor_id', 'donation_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
