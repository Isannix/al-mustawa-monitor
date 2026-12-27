<?php

namespace Tests\Feature;

use App\Models\AbsensiSiswa;
use App\Models\Guru;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_bb01_login_redirects_by_role_and_blocks_inactive_account(): void
    {
        $this->post('/login', ['username' => 'admin', 'password' => 'admin123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->post('/logout')->assertRedirect(route('login'));

        $inactive = User::where('username', 'wali2')->firstOrFail();
        $inactive->update(['is_active' => false]);

        $this->post('/login', ['username' => 'wali2', 'password' => 'wali123'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_bb02_login_rate_limiter_blocks_after_5_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'admin', 'password' => 'salah'])->assertStatus(302);
        }
        $this->post('/login', ['username' => 'admin', 'password' => 'salah'])->assertStatus(429);
    }

    public function test_bb03_wali_cannot_access_other_student_anti_idor(): void
    {
        $wali1 = User::where('username', 'wali')->firstOrFail();
        $otherSiswa = Siswa::where('wali_user_id', '!=', $wali1->id)->firstOrFail();

        $this->actingAs($wali1)
            ->get(route('wali.anak.show', $otherSiswa))
            ->assertStatus(403);

        // Role escalation check: wali cannot open admin dashboard
        $this->actingAs($wali1)
            ->get(route('admin.dashboard'))
            ->assertStatus(403);
    }

    public function test_bb04_assigning_new_wali_kelas_releases_previous_wali(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $kelas = \App\Models\Kelas::where('nama_kelas', '3 Arafah')->firstOrFail();
        $oldWali = Guru::where('wali_kelas_id', $kelas->id)->firstOrFail();
        $guruNonWali = Guru::whereNull('wali_kelas_id')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.guru.update', $guruNonWali), [
            'nama' => $guruNonWali->nama,
            'nip' => $guruNonWali->nip,
            'wali_kelas_id' => $kelas->id,
        ])->assertRedirect();

        $this->assertNull($oldWali->fresh()->wali_kelas_id);
        $this->assertSame($kelas->id, $guruNonWali->fresh()->wali_kelas_id);
    }

    public function test_bb09_wali_sends_izin_and_guru_applies_one_click(): void
    {
        $wali = User::where('username', 'wali')->firstOrFail();
        $anak = $wali->anakList()->firstOrFail();

        $this->actingAs($wali)->post(route('wali.pengajuan-izin.store'), [
            'siswa_id' => $anak->id,
            'tanggal' => '2026-12-27',
            'jenis' => 'Sakit',
            'alasan' => 'Demam tinggi sejak subuh',
        ])->assertRedirect();

        $izin = PengajuanIzin::where('siswa_id', $anak->id)->where('tanggal', '2026-12-27')->firstOrFail();
        $this->assertSame('Menunggu', $izin->status);

        $guru = User::where('username', 'guru')->firstOrFail();
        $this->actingAs($guru)->post(route('guru.pengajuan-izin.apply', $izin))->assertRedirect();

        $this->assertSame('Diterapkan', $izin->fresh()->status);
        $abs = AbsensiSiswa::where('siswa_id', $anak->id)->where('tanggal', '2026-12-27')->firstOrFail();
        $this->assertSame('Sakit', $abs->status);
        $this->assertStringContainsString('(Info Wali)', (string) $abs->catatan);
    }

    public function test_bb12_rekap_page_and_pdf_csv_exports_work(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $kelas = \App\Models\Kelas::where('nama_kelas', '3 Arafah')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.rekap.index', ['periode' => 'minggu', 'tab' => 'siswa', 'kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertSee('Rekap & Evaluasi');

        $this->actingAs($admin)
            ->get(route('admin.rekap.export', ['format' => 'pdf', 'periode' => 'minggu', 'tab' => 'siswa', 'kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('admin.rekap.export', ['format' => 'csv', 'periode' => 'minggu', 'tab' => 'siswa', 'kelas_id' => $kelas->id]))
            ->assertOk();
    }

    public function test_all_primary_role_pages_render_without_errors(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $guru = User::where('username', 'guru')->firstOrFail();
        $guru13 = User::where('username', 'guru13')->firstOrFail();
        $wali = User::where('username', 'wali')->firstOrFail();

        foreach (['admin.dashboard', 'admin.kelas-siswa.index', 'admin.guru.index', 'admin.ekskul.index', 'admin.akun.index', 'admin.jadwal.index', 'admin.informasi.index', 'admin.rekap.index'] as $r) {
            $this->actingAs($admin)->get(route($r))->assertOk();
        }
        foreach (['guru.dashboard', 'guru.absen-saya.index', 'guru.absensi-siswa.index', 'guru.kegiatan.index', 'guru.ekskul.index', 'guru.informasi.index', 'guru.rekap.index'] as $r) {
            $this->actingAs($guru)->get(route($r))->assertOk();
            $this->actingAs($guru13)->get(route($r))->assertOk();
        }
        foreach (['wali.monitoring', 'wali.informasi.index'] as $r) {
            $this->actingAs($wali)->get(route($r))->assertOk();
        }
    }

    public function test_audit_security_and_logic_regressions(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $guru = User::where('username', 'guru')->firstOrFail();
        $wali = User::where('username', 'wali')->firstOrFail();
        $anak = $wali->anakList()->firstOrFail();

        // 1. sim-date hanya boleh diakses Admin
        $this->actingAs($wali)->post(route('admin.sim-date.update'), ['sim_date' => '2027-01-12'])->assertStatus(403);
        $this->actingAs($guru)->post(route('admin.sim-date.update'), ['sim_date' => '2027-01-12'])->assertStatus(403);
        $this->actingAs($admin)->post(route('admin.sim-date.update'), ['sim_date' => '2026-12-27'])->assertRedirect();

        // 2. Pengajuan izin tidak boleh duplikat di tanggal sama & tidak boleh double-apply
        $this->actingAs($wali)->post(route('wali.pengajuan-izin.store'), [
            'siswa_id' => $anak->id, 'tanggal' => '2026-12-28', 'jenis' => 'Izin', 'alasan' => 'Acara keluarga',
        ])->assertRedirect();

        $this->actingAs($wali)->post(route('wali.pengajuan-izin.store'), [
            'siswa_id' => $anak->id, 'tanggal' => '2026-12-28', 'jenis' => 'Sakit', 'alasan' => 'Duplikat',
        ])->assertSessionHasErrors('tanggal');

        $izin = PengajuanIzin::where('siswa_id', $anak->id)->where('tanggal', '2026-12-28')->firstOrFail();
        $this->actingAs($guru)->post(route('guru.pengajuan-izin.reject', $izin))->assertRedirect();
        $this->assertSame('Ditolak', $izin->fresh()->status);

        // Replay apply setelah ditolak harus ditolak
        $this->actingAs($guru)->post(route('guru.pengajuan-izin.apply', $izin))->assertSessionHasErrors('izin');
    }
}
