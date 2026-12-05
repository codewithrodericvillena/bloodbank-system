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
        Schema::create('blood_drives', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->date('drive_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('location');
            $table->unsignedSmallInteger('slots_available')->default(50);
            $table->text('description')->nullable();
            $table->enum('status', ['upcoming', 'ongoing', 'completed', 'cancelled'])->default('upcoming');

            // Keep the drive if the admin who created it is ever removed.
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'drive_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blood_drives');
    }
};
