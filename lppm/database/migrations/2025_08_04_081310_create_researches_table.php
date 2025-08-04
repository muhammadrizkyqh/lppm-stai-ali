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
        Schema::create('researches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['hibah_internal', 'mandiri']);
            $table->string('contract_number', 100)->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['active', 'completed', 'cancelled', 'overdue'])->default('active');
            $table->tinyInteger('progress_percentage')->default(0);
            $table->decimal('fund_disbursement_1', 15, 2)->default(0);
            $table->decimal('fund_disbursement_2', 15, 2)->default(0);
            $table->decimal('fund_disbursement_3', 15, 2)->default(0);
            $table->date('disbursement_1_date')->nullable();
            $table->date('disbursement_2_date')->nullable();
            $table->date('disbursement_3_date')->nullable();
            $table->date('output_deadline');
            $table->boolean('output_submitted')->default(false);
            $table->boolean('seminar_completed')->default(false);
            $table->timestamps();

            // Indexes
            $table->index(['status', 'type', 'output_deadline']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('researches');
    }
};
