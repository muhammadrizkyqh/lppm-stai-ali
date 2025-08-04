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
        Schema::create('mandatory_research_tracking', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('academic_year', 9); // Format: 2024/2025
            $table->enum('research_type', ['hibah_internal', 'mandiri', 'none'])->default('none');
            $table->foreignId('research_id')->nullable()->constrained('researches')->onDelete('set null');
            $table->foreignId('community_service_id')->nullable()->constrained('community_services')->onDelete('set null');
            $table->enum('compliance_status', ['compliant', 'non_compliant', 'partial'])->default('non_compliant');
            $table->text('notes')->nullable();
            $table->boolean('reminder_sent')->default(false);
            $table->boolean('penalty_applied')->default(false);
            $table->timestamps();

            // Unique constraint
            $table->unique(['user_id', 'academic_year'], 'mrt_user_year_unique');

            // Indexes dengan nama pendek
            $table->index('compliance_status', 'mrt_status_idx');
            $table->index('academic_year', 'mrt_year_idx');
        });
    }    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mandatory_research_tracking');
    }
};
