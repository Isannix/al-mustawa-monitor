<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahun_ajaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 20);
            $table->enum('semester', ['Ganjil', 'Genap'])->default('Ganjil');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();

            $table->unique(['nama', 'semester']);
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('tingkat')->index();
            $table->string('nama_rombel', 30);
            $table->string('nama_kelas', 40)->unique();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE kelas ADD CONSTRAINT chk_kelas_tingkat CHECK (tingkat BETWEEN 1 AND 6)');

        Schema::create('guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nip', 30)->unique();
            $table->string('nama', 120)->index();
            $table->foreignId('wali_kelas_id')->nullable()->unique()->constrained('kelas')->nullOnDelete();
            $table->string('no_hp', 20)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wali_user_id')->constrained('users')->restrictOnDelete();
            $table->string('nis', 30)->unique();
            $table->string('nama', 120)->index();
            $table->enum('jenis_kelamin', ['L', 'P'])->index();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('kegiatan_master', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->enum('kategori', ['Pembelajaran', 'Pembiasaan'])->index();
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kegiatan_master');
        Schema::dropIfExists('siswa');
        Schema::dropIfExists('guru');
        Schema::dropIfExists('kelas');
        Schema::dropIfExists('tahun_ajaran');
    }
};
