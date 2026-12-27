<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guru_mapel', function (Blueprint $table) {
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->foreignId('kegiatan_id')->constrained('kegiatan_master')->cascadeOnDelete();
            $table->primary(['guru_id', 'kegiatan_id']);
        });

        Schema::create('ekstrakurikuler', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->enum('hari', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'])->index();
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('lokasi', 100);
            $table->foreignId('pembina_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->unsignedSmallInteger('kuota')->default(25);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE ekstrakurikuler ADD CONSTRAINT chk_ekskul_jam CHECK (jam_selesai > jam_mulai)');
        DB::statement('ALTER TABLE ekstrakurikuler ADD CONSTRAINT chk_ekskul_kuota CHECK (kuota BETWEEN 1 AND 200)');

        Schema::create('guru_ekskul', function (Blueprint $table) {
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->foreignId('ekskul_id')->constrained('ekstrakurikuler')->cascadeOnDelete();
            $table->primary(['guru_id', 'ekskul_id']);
        });

        Schema::create('siswa_ekskul', function (Blueprint $table) {
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('ekskul_id')->constrained('ekstrakurikuler')->cascadeOnDelete();
            $table->date('joined_at')->default(DB::raw('(CURRENT_DATE)'));
            $table->primary(['siswa_id', 'ekskul_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa_ekskul');
        Schema::dropIfExists('guru_ekskul');
        Schema::dropIfExists('ekstrakurikuler');
        Schema::dropIfExists('guru_mapel');
    }
};
