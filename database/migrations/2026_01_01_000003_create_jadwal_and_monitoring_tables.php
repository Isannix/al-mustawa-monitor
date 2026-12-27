<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran');
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->enum('hari', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->enum('kategori', ['Pembelajaran', 'Pembiasaan', 'Ekskul'])->index();
            $table->foreignId('kegiatan_id')->nullable()->constrained('kegiatan_master')->nullOnDelete();
            $table->foreignId('ekskul_id')->nullable()->constrained('ekstrakurikuler')->cascadeOnDelete();
            $table->string('nama_kegiatan', 120);
            $table->foreignId('guru_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->boolean('auto_publish')->default(true)->index();
            $table->date('publish_at')->nullable()->index();
            $table->date('expire_at')->nullable()->index();
            $table->boolean('manual_active')->default(true);
            $table->timestamps();

            $table->index(['kelas_id', 'hari', 'jam_mulai']);
            $table->index(['guru_id', 'hari', 'jam_mulai']);
        });

        DB::statement('ALTER TABLE jadwal ADD CONSTRAINT chk_jadwal_jam CHECK (jam_selesai > jam_mulai)');

        Schema::create('absensi_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->date('tanggal')->index();
            $table->enum('status', ['Hadir', 'Izin', 'Sakit', 'Alpa'])->index();
            $table->text('catatan')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['siswa_id', 'tanggal']);
            $table->index(['kelas_id', 'tanggal']);
        });

        Schema::create('absensi_guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->date('tanggal')->index();
            $table->enum('status', ['Hadir', 'Izin', 'Sakit', 'Alpa']);
            $table->time('jam_masuk')->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_corrected_by_admin')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['guru_id', 'tanggal']);
        });

        Schema::create('catatan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('jadwal_id')->nullable()->constrained('jadwal')->nullOnDelete();
            $table->foreignId('ekskul_id')->nullable()->constrained('ekstrakurikuler')->nullOnDelete();
            $table->date('tanggal')->index();
            $table->string('nama_kegiatan', 120);
            $table->enum('kategori', ['Pembelajaran', 'Pembiasaan', 'Ekskul'])->index();
            $table->string('rentang_jam', 20);
            $table->enum('status', ['Terlaksana', 'Belum terlaksana', 'Sakit', 'Izin', 'Alpa'])->index();
            $table->text('catatan')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['siswa_id', 'tanggal', 'nama_kegiatan']);
            $table->index(['kelas_id', 'tanggal']);
        });

        Schema::create('pengajuan_izin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('wali_user_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal')->index();
            $table->enum('jenis', ['Sakit', 'Izin']);
            $table->text('alasan');
            $table->enum('status', ['Menunggu', 'Diterapkan', 'Ditolak'])->default('Menunggu')->index();
            $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['siswa_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_izin');
        Schema::dropIfExists('catatan_kegiatan');
        Schema::dropIfExists('absensi_guru');
        Schema::dropIfExists('absensi_siswa');
        Schema::dropIfExists('jadwal');
    }
};
