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
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('research_id')->constrained('researches')->onDelete('cascade');
            $table->foreignId('community_service_id')->nullable()->constrained('community_services')->onDelete('set null');
            $table->enum('type', ['jurnal', 'buku', 'hki', 'produk']);
            $table->string('title', 500);
            $table->string('journal_name')->nullable();
            $table->enum('sinta_rank', ['sinta_1', 'sinta_2', 'sinta_3', 'sinta_4', 'sinta_5', 'sinta_6'])->nullable();
            $table->string('isbn', 50)->nullable();
            $table->string('doi', 100)->nullable();
            $table->date('publication_date')->nullable();
            $table->enum('status', ['submitted', 'published', 'in_process'])->default('in_process');
            $table->decimal('support_amount', 15, 2)->default(0);
            $table->date('deadline_date');
            $table->boolean('is_overdue')->default(false);
            $table->timestamps();

            // Indexes
            $table->index(['status', 'type'], 'pub_status_type_idx');
            $table->index(['deadline_date', 'is_overdue'], 'pub_deadline_idx');
        });
    }    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('publications');
    }
};
