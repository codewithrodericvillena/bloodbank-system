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
            $table->enum('role', ['donor', 'admin'])->default('donor');
            $table->string('contact_number', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['Male', 'Female', 'Prefer not to say'])->nullable();
            $table->enum('blood_type', ['O+','O-','A+','A-','B+','B-','AB+','AB-','Unknown'])->default('Unknown');
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->string('address')->nullable();
            $table->string('profile_photo')->nullable();
            $table->enum('status', ['active', 'deactivated'])->default('active');
            $table->date('last_donation_date')->nullable();

            // medication screening
            $table->boolean('recent_travel')->default(false);
            $table->string('travel_details')->nullable();
            $table->boolean('on_medication')->default(false);
            $table->string('medication_details')->nullable();
            $table->boolean('recent_tattoo_or_piercing')->default(false);
            $table->boolean('is_pregnant')->default(false);
            $table->string('chronic_conditions')->nullable();

            $table->index(['role', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'status']);

            $table->dropColumn([
                'role', 'contact_number', 'date_of_birth', 'gender', 'blood_type',
                'weight_kg', 'address', 'profile_photo', 'status', 'last_donation_date',
                'recent_travel', 'travel_details', 'on_medication', 'medication_details',
                'recent_tattoo_or_piercing', 'is_pregnant', 'chronic_conditions',
            ]);
        });
    }
};
