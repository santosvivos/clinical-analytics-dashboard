<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('triage_encounters', function (Blueprint $table) {
            $table->id();
            $table->string('encounter_id', 50)->unique();
            $table->integer('patient_age');
            $table->integer('triage_level')->comment('1=Resuscitation, 2=Emergent, 3=Urgent, 4=Less Urgent, 5=Non-Urgent');
            $table->dateTime('arrival_time');
            $table->dateTime('triage_time');
            $table->dateTime('roomed_time')->nullable();
            $table->dateTime('disposition_time')->nullable();
            $table->integer('wait_time_to_room_minutes')->nullable();
            $table->integer('total_length_of_stay_minutes')->nullable();
            $table->string('disposition', 50)->comment('Admitted, Discharged, Transfer, LWBS, Expired');
            $table->timestamps();

            // Indexes for faster dashboard filtering
            $table->index('arrival_time');
            $table->index('triage_level');
            $table->index('disposition');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('triage_encounters');
    }
};
