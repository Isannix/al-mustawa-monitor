<?php

namespace Tests\Unit;

use App\Models\AbsensiSiswa;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\AutoPublishService;
use App\Services\EkskulService;
use App\Services\ScheduleConflictService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_publish_service_evaluates_all_branches(): void
    {
        $svc = new AutoPublishService();

        $manualOn = (object) ['auto_publish' => false, 'manual_active' => true, 'publish_at' => null, 'expire_at' => null];
        $this->assertTrue($svc->evaluate($manualOn, '2026-12-27')['visible']);
        $this->assertSame('manual_on', $svc->evaluate($manualOn, '2026-12-27')['code']);

        $manualOff = (object) ['auto_publish' => false, 'manual_active' => false, 'publish_at' => null, 'expire_at' => null];
        $this->assertFalse($svc->evaluate($manualOff, '2026-12-27')['visible']);

        $scheduled = (object) ['auto_publish' => true, 'manual_active' => true, 'publish_at' => '2027-01-10', 'expire_at' => '2027-01-20'];
        $this->assertSame('scheduled', $svc->evaluate($scheduled, '2026-12-27')['code']);
        $this->assertFalse($svc->evaluate($scheduled, '2026-12-27')['visible']);

        $expired = (object) ['auto_publish' => true, 'manual_active' => true, 'publish_at' => '2026-11-01', 'expire_at' => '2026-12-01'];
        $this->assertSame('expired', $svc->evaluate($expired, '2026-12-27')['code']);
        $this->assertFalse($svc->evaluate($expired, '2026-12-27')['visible']);

        $live = (object) ['auto_publish' => true, 'manual_active' => true, 'publish_at' => '2026-12-01', 'expire_at' => '2026-12-31'];
        $this->assertSame('live', $svc->evaluate($live, '2026-12-27')['code']);
        $this->assertTrue($svc->evaluate($live, '2026-12-27')['visible']);
    }

    public function test_schedule_conflict_service_detects_time_class_and_teacher_conflicts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $svc = new ScheduleConflictService();

        $kelas1 = Kelas::where('nama_kelas', '3 Arafah')->firstOrFail();
        $kelas2 = Kelas::where('id', '!=', $kelas1->id)->firstOrFail();
        $guru1 = Guru::where('wali_kelas_id', $kelas1->id)->firstOrFail();
        $guru2 = Guru::where('id', '!=', $guru1->id)->firstOrFail();

        $errTime = $svc->checkConflict([
            'kelas_id' => $kelas1->id, 'hari' => 'Senin', 'jam_mulai' => '09:00', 'jam_selesai' => '08:00',
            'guru_id' => $guru1->id, 'auto_publish' => true, 'publish_at' => '2026-12-01', 'expire_at' => '2026-12-31',
        ]);
        $this->assertNotNull($errTime);

        $errClass = $svc->checkConflict([
            'kelas_id' => $kelas1->id, 'hari' => 'Senin', 'jam_mulai' => '07:15', 'jam_selesai' => '07:45',
            'guru_id' => $guru2->id, 'auto_publish' => true, 'publish_at' => '2026-12-01', 'expire_at' => '2026-12-31',
        ]);
        $this->assertStringContainsString('Bentrok jam di kelas ini', (string) $errClass);

        $errTeacher = $svc->checkConflict([
            'kelas_id' => $kelas2->id, 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '08:30',
            'guru_id' => $guru1->id, 'auto_publish' => true, 'publish_at' => '2026-12-01', 'expire_at' => '2026-12-31',
        ]);
        $this->assertNotNull($errTeacher);

        $noConflict = $svc->checkConflict([
            'kelas_id' => $kelas1->id, 'hari' => 'Senin', 'jam_mulai' => '07:15', 'jam_selesai' => '07:45',
            'guru_id' => $guru1->id, 'auto_publish' => true, 'publish_at' => '2027-02-01', 'expire_at' => '2027-02-10',
        ]);
        $this->assertNull($noConflict);
    }

    public function test_attendance_service_validates_completeness(): void
    {
        $this->seed(DatabaseSeeder::class);
        $svc = new AttendanceService();
        $kelas1 = Kelas::where('nama_kelas', '3 Arafah')->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();
        $siswa = Siswa::where('kelas_id', $kelas1->id)->firstOrFail();

        $this->expectException(InvalidArgumentException::class);
        $svc->saveClassAttendance($kelas1->id, '2026-12-27', [
            $siswa->id => ['status' => 'Hadir'],
        ], $admin->id);
    }

    public function test_attendance_service_does_not_overwrite_other_class(): void
    {
        $this->seed(DatabaseSeeder::class);
        $svc = new AttendanceService();
        $kelas1 = Kelas::where('nama_kelas', '3 Arafah')->firstOrFail();
        $kelas2 = Kelas::where('id', '!=', $kelas1->id)->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();

        $entries1 = Siswa::where('kelas_id', $kelas1->id)->pluck('id')->mapWithKeys(fn ($id) => [$id => ['status' => 'Hadir']])->all();
        $entries2 = Siswa::where('kelas_id', $kelas2->id)->pluck('id')->mapWithKeys(fn ($id) => [$id => ['status' => 'Sakit', 'catatan' => 'Flu']])->all();

        $svc->saveClassAttendance($kelas1->id, '2026-12-27', $entries1, $admin->id);
        $svc->saveClassAttendance($kelas2->id, '2026-12-27', $entries2, $admin->id);

        $this->assertSame(count($entries1), AbsensiSiswa::where('kelas_id', $kelas1->id)->where('tanggal', '2026-12-27')->count());
        $this->assertSame(count($entries2), AbsensiSiswa::where('kelas_id', $kelas2->id)->where('tanggal', '2026-12-27')->count());
    }

    public function test_ekskul_service_delete_with_cleanup_removes_all_relations(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ekskul = Ekstrakurikuler::firstOrFail();
        $ekskulId = $ekskul->id;
        $ekskulNama = $ekskul->nama;

        (new EkskulService())->deleteWithCleanup($ekskul);

        $this->assertDatabaseMissing('ekstrakurikuler', ['id' => $ekskulId]);
        $this->assertDatabaseMissing('guru_ekskul', ['ekskul_id' => $ekskulId]);
        $this->assertDatabaseMissing('siswa_ekskul', ['ekskul_id' => $ekskulId]);
        $this->assertSame(0, Jadwal::where('kategori', 'Ekskul')->where('nama_kegiatan', $ekskulNama)->count());
    }
}
