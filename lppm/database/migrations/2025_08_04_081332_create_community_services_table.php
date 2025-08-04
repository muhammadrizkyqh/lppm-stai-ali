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
        Schema::create('community_services', function (Blueprint $table) {
            $table->id();
            $table->string('title', 500);
            $table->string('location');
            $table->string('target_audience');
            $table->integer('participant_count');
            $table->text('implementation_method');
            $table->text('expected_impact');
            $table->decimal('budget', 15, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['planned', 'ongoing', 'completed', 'cancelled'])->default('planned');
            $table->foreignId('ketua_id')->constrained('users')->onDelete('cascade');
            $table->year('submission_year');
            $table->timestamps();

            // Indexes
            $table->index(['status', 'submission_year', 'ketua_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('community_services');
    }
};
