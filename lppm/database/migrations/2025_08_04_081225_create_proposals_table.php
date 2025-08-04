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
        Schema::create('proposals', function (Blueprint $table) {
            $table->id();
            $table->string('title', 500);
            $table->enum('scheme', ['dasar', 'terapan', 'pengembangan', 'kolaboratif']);
            $table->text('background');
            $table->text('problem_formulation');
            $table->text('methodology');
            $table->decimal('budget', 15, 2);
            $table->json('timeline');
            $table->enum('status', ['draft', 'submitted', 'under_review', 'approved', 'rejected'])->default('draft');
            $table->year('submission_year');
            $table->boolean('registration_period_valid')->default(true);
            $table->foreignId('ketua_id')->constrained('users')->onDelete('cascade');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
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
        Schema::dropIfExists('proposals');
    }
};
