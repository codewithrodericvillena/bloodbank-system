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
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();

            // A donor's bookings disappear with the donor...
            $table->foreignId('donor_id')->constrained('users')->cascadeOnDelete();
            // ...but a drive that has bookings can never be deleted, only cancelled.
            $table->foreignId('blood_drive_id')->constrained('blood_drives')->restrictOnDelete();

            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled', 'no_show'])->default('pending');
            $table->string('notes')->nullable();
            $table->timestamps();

            // 1 while the booking is active (pending/confirmed), NULL otherwise.
            // MySQL treats NULLs as different in a UNIQUE index, so a donor can have only ONE
            // active booking per drive, yet may book again after cancelling.
            $table->unsignedTinyInteger('active_key')->nullable()
                ->virtualAs("CASE WHEN status IN ('pending', 'confirmed') THEN 1 ELSE NULL END");
            $table->unique(['donor_id', 'blood_drive_id', 'active_key'], 'appointments_one_active_per_donor_drive');

            // Counting taken slots for a drive.
            $table->index(['blood_drive_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
