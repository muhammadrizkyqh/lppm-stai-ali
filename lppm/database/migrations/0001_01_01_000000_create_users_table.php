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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('nidn', 20)->unique()->nullable();
            $table->enum('jabatan_fungsional', ['asisten_ahli', 'lektor', 'lektor_kepala', 'guru_besar'])->nullable();
            $table->enum('bidang_keilmuan', ['pendidikan_islam', 'studi_islam', 'mpi', 'hukum_ekonomi_syariah', 'alquran_tafsir'])->nullable();
            $table->enum('status', ['aktif', 'non_aktif'])->default('aktif');
            $table->boolean('is_dosen_tetap')->default(false);
            $table->boolean('annual_research_completed')->default(false);
            $table->year('last_research_year')->nullable();
            $table->rememberToken();
            $table->timestamps();

            // Indexes dengan nama yang lebih pendek
            $table->index('jabatan_fungsional', 'users_jabatan_idx');
            $table->index('annual_research_completed', 'users_research_idx');
        });        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
