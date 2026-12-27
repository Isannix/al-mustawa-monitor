<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('informasi_sekolah', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['Libur Nasional', 'Libur Sekolah', 'Kegiatan Sekolah', 'Pengumuman', 'Info Ekskul'])->index();
            $table->string('judul', 150);
            $table->date('tanggal_mulai')->index();
            $table->date('tanggal_selesai')->nullable();
            $table->text('isi');
            $table->boolean('auto_publish')->default(true)->index();
            $table->date('publish_at')->nullable()->index();
            $table->date('expire_at')->nullable()->index();
            $table->boolean('manual_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('table_name', 60)->nullable();
            $table->unsignedBigInteger('record_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('informasi_sekolah');
    }
};
