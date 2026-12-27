<?php

namespace Database\Seeders;

use App\Models\AbsensiGuru;
use App\Models\AbsensiSiswa;
use App\Models\CatatanKegiatan;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\InformasiSekolah;
use App\Models\Jadwal;
use App\Models\KegiatanMaster;
use App\Models\Kelas;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $ta = TahunAjaran::create([
            'nama' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-20',
            'is_active' => true,
        ]);

        // 1. Admin utama
        $admin = User::create([
            'username' => 'admin',
            'password' => Hash::make('admin123'),
            'nama' => 'Admin Madrasah',
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        // 2. Master Kegiatan (Pembelajaran & Pembiasaan)
        $kegSeed = [
            ['Matematika', 'Pembelajaran'],
            ['Bahasa Indonesia', 'Pembelajaran'],
            ['IPAS', 'Pembelajaran'],
            ['Bahasa Arab', 'Pembelajaran'],
            ['Fiqih', 'Pembelajaran'],
            ['Akidah Akhlak', 'Pembelajaran'],
            ["Al-Qur'an Hadits", 'Pembelajaran'],
            ['SKI', 'Pembelajaran'],
            ['PJOK', 'Pembelajaran'],
            ['Seni Budaya', 'Pembelajaran'],
            ['Tematik Dasar', 'Pembelajaran'],
            ["Halaqah Iqra dan Al-Qur'an", 'Pembiasaan'],
            ["Muroja'ah", 'Pembiasaan'],
            ['Shalat Dhuha', 'Pembiasaan'],
            ['Tahfidz', 'Pembiasaan'],
            ['BTQ/Tahsin', 'Pembiasaan'],
            ['Dzikir Bersama', 'Pembiasaan'],
            ['Shalat Dzuhur', 'Pembiasaan'],
        ];
        $kegByName = [];
        foreach ($kegSeed as [$nama, $kat]) {
            $kegByName[$nama] = KegiatanMaster::create([
                'nama' => $nama,
                'kategori' => $kat,
                'is_active' => true,
            ]);
        }

        // 3. Kelas 1-6 (Arafah & Badar), 3 Arafah sebagai ID 1
        $kelasList = [];
        $kelasList[] = Kelas::create(['tingkat' => 3, 'nama_rombel' => 'Arafah', 'nama_kelas' => '3 Arafah']);
        for ($t = 1; $t <= 6; $t++) {
            foreach (['Arafah', 'Badar'] as $rombel) {
                if ($t === 3 && $rombel === 'Arafah') {
                    continue;
                }
                $kelasList[] = Kelas::create([
                    'tingkat' => $t,
                    'nama_rombel' => $rombel,
                    'nama_kelas' => "{$t} {$rombel}",
                ]);
            }
        }

        // 4. Guru (12 Wali Kelas + 1 Guru Mapel Non-Wali)
        $guruNames = [
            'Ust. Ahmad Fauzi, S.Pd',
            'Ustadzah Siti Aminah, S.Pd.I',
            'Ust. Rahmat Hidayat, S.Pd',
            'Ust. Hendra Wijaya, S.Or',
            'Ustadzah Nurul Huda, S.Pd',
            'Ust. Dimas Pratama, S.Pd',
            'Ustadzah Dewi Lestari, S.Pd',
            'Ust. Irfan Hakim, S.Ag',
            'Ustadzah Fitriani, S.Pd',
            'Ust. Lukman Hakim, S.Pd.I',
            'Ustadzah Rina Kartika, S.Pd',
            'Ust. Syahrul Ramadhan, S.Pd',
        ];
        $guruMapel = [
            ['Matematika', 'IPAS'],
            ['Bahasa Arab', 'Tahfidz'],
            ['Bahasa Indonesia', 'Seni Budaya'],
            ['PJOK', 'IPAS'],
            ["Al-Qur'an Hadits", 'Fiqih'],
            ['Matematika', 'PJOK'],
            ['Tematik Dasar', 'Bahasa Indonesia'],
            ['Akidah Akhlak', 'SKI'],
            ['Tematik Dasar', 'Matematika'],
            ['Bahasa Arab', "Al-Qur'an Hadits"],
            ['IPAS', 'Bahasa Indonesia'],
            ['Matematika', 'Fiqih'],
        ];

        $guruList = [];
        foreach ($kelasList as $idx => $kelas) {
            $num = $idx + 1;
            $u = User::create([
                'username' => $num === 1 ? 'guru' : "guru{$num}",
                'password' => Hash::make('guru123'),
                'nama' => $guruNames[$idx],
                'role' => 'guru',
                'is_active' => true,
                'must_change_password' => false,
            ]);
            $g = Guru::create([
                'user_id' => $u->id,
                'nip' => sprintf('G-%03d', $num),
                'nama' => $guruNames[$idx],
                'wali_kelas_id' => $kelas->id,
                'no_hp' => '0812' . str_pad((string) (1000000 + $num * 1111), 8, '0', STR_PAD_LEFT),
            ]);
            $mapelIds = array_map(fn ($m) => $kegByName[$m]->id, $guruMapel[$idx]);
            $g->mapel()->sync($mapelIds);
            $guruList[$num] = $g;
        }

        // Guru 13: Non-Wali Kelas (Mapel Lintas Kelas + Pembina Tahfidz)
        $u13 = User::create([
            'username' => 'guru13',
            'password' => Hash::make('guru123'),
            'nama' => 'Ust. Zaki Mubarak, S.Pd.I',
            'role' => 'guru',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $guru13 = Guru::create([
            'user_id' => $u13->id,
            'nip' => 'G-013',
            'nama' => 'Ust. Zaki Mubarak, S.Pd.I',
            'wali_kelas_id' => null,
            'no_hp' => '081299990013',
        ]);
        $guru13->mapel()->sync([$kegByName['BTQ/Tahsin']->id, $kegByName['Fiqih']->id]);
        $guruList[13] = $guru13;

        // 5. Ekstrakurikuler
        $eksSeed = [
            ['Pramuka Siaga & Penggalang', 'Jumat', '13:30:00', '15:00:00', 'Lapangan Utama', 1, 30, 'Pembentukan kemandirian, kedisiplinan, tali-temali, dan baris-berbaris wajib kelas 3-6.'],
            ['Tahfidz Lanjutan (Juz 30 & 29)', 'Selasa', '13:30:00', '15:00:00', 'Musholla Al-Mustawa', 2, 25, 'Program setoran hafalan intensif, perbaikan makhraj, dan persiapan lomba MHQ tingkat kecamatan.'],
            ['Futsal MI', 'Rabu', '14:00:00', '15:30:00', 'Lapangan Olahraga', 4, 20, 'Latihan teknik dasar menggiring bola, kerja sama tim, dan kebugaran jasmani putra.'],
            ['Kaligrafi Islam (Khat)', 'Kamis', '13:30:00', '15:00:00', 'Ruang Seni Lt. 2', 3, 18, 'Pembelajaran seni menulis huruf Arab (Naskhi & Tsuluts) dengan pena bambu dan media kanvas.'],
            ['Pencak Silat Tapak Suci', 'Sabtu', '08:00:00', '09:30:00', 'Aula Madrasah', 6, 24, 'Bela diri islami, ketangkasan fisik, sportivitas, dan persiapan kejuaraan pelajar.'],
            ['Hadroh & Marawis', 'Sabtu', '09:30:00', '11:00:00', 'Ruang Musik / Aula', 5, 20, 'Seni musik rebana dan shalawat untuk mengisi acara PHBI serta peringatan hari besar madrasah.'],
        ];
        $eksList = [];
        foreach ($eksSeed as $idx => [$nama, $hari, $mulai, $selesai, $lokasi, $pIdx, $kuota, $desk]) {
            $e = Ekstrakurikuler::create([
                'nama' => $nama,
                'hari' => $hari,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'lokasi' => $lokasi,
                'pembina_id' => $guruList[$pIdx]->id,
                'kuota' => $kuota,
                'deskripsi' => $desk,
                'is_active' => true,
            ]);
            $e->pembinaList()->syncWithoutDetaching([$guruList[$pIdx]->id]);
            $eksList[$idx + 1] = $e;
        }
        // Guru 13 juga merangkap pembina Tahfidz Lanjutan
        $guru13->ekskulDibina()->syncWithoutDetaching([$eksList[2]->id]);

        // 6. Siswa & Akun Wali Murid
        $nama3A = [
            ['Aisyah Putri Rahma', 'P', [1, 2]],
            ['Muhammad Faiz Al-Farizi', 'L', [1, 3]],
            ['Nabila Zahra Khairunnisa', 'P', [2, 4]],
            ['Raka Pratama Putra', 'L', [3, 5]],
            ['Siti Khadijah Azzahra', 'P', [1, 4]],
            ['Zidan Maulana Yusuf', 'L', [1, 3]],
            ['Hana Safira Maharani', 'P', [2, 6]],
            ['Bima Sakti Nugroho', 'L', [5]],
            ['Salma Aliyah Putri', 'P', [4, 6]],
            ['Farhan Ramadhan', 'L', [1, 5]],
        ];
        $pool = ['Alif', 'Nayra', 'Dzaki', 'Keisha', 'Rayyan', 'Aqila', 'Fathan', 'Syifa', 'Arkan', 'Mikhayla', 'Ghazi', 'Raisa'];
        $siswaList = [];
        $seq = 0;

        foreach ($kelasList as $ki => $kelas) {
            if ($ki === 0) {
                foreach ($nama3A as [$nama, $jk, $eIds]) {
                    $seq++;
                    $wUser = User::create([
                        'username' => $seq === 1 ? 'wali' : "wali{$seq}",
                        'password' => Hash::make('wali123'),
                        'nama' => "Wali {$nama}",
                        'role' => 'wali',
                        'is_active' => true,
                        'must_change_password' => false,
                    ]);
                    $s = Siswa::create([
                        'wali_user_id' => $wUser->id,
                        'nis' => '26' . (100 + $seq),
                        'nama' => $nama,
                        'jenis_kelamin' => $jk,
                        'kelas_id' => $kelas->id,
                        'is_active' => true,
                    ]);
                    $s->ekskul()->sync(array_map(fn ($id) => $eksList[$id]->id, $eIds));
                    $siswaList[$seq] = $s;
                }
            } else {
                for ($i = 0; $i < 3; $i++) {
                    $seq++;
                    $nama = $pool[($ki * 3 + $i) % count($pool)] . ' ' . str_replace(' ', '', $kelas->nama_kelas);
                    $wUser = User::create([
                        'username' => "wali{$seq}",
                        'password' => Hash::make('wali123'),
                        'nama' => "Wali {$nama}",
                        'role' => 'wali',
                        'is_active' => true,
                        'must_change_password' => false,
                    ]);
                    $s = Siswa::create([
                        'wali_user_id' => $wUser->id,
                        'nis' => '26' . (100 + $seq),
                        'nama' => $nama,
                        'jenis_kelamin' => $seq % 2 === 1 ? 'L' : 'P',
                        'kelas_id' => $kelas->id,
                        'is_active' => true,
                    ]);
                    $eKey = ($seq % count($eksList)) + 1;
                    $s->ekskul()->sync([$eksList[$eKey]->id]);
                    $siswaList[$seq] = $s;
                }
            }
        }

        // 7. Jadwal Unik per Kelas + Auto-Publish
        $mapelByTingkat = [
            1 => [['Tematik Dasar', 'Bahasa Arab'], ['Bahasa Indonesia', 'Seni Budaya'], ['Tematik Dasar', 'PJOK'], ["Al-Qur'an Hadits", 'Matematika'], ['Fiqih']],
            2 => [['Bahasa Indonesia', 'Tematik Dasar'], ['Matematika', 'Seni Budaya'], ['Bahasa Arab', 'PJOK'], ['Tematik Dasar', 'Akidah Akhlak'], ["Al-Qur'an Hadits"]],
            3 => [['Matematika', 'Bahasa Indonesia'], ['Bahasa Indonesia', 'IPAS'], ['IPAS', 'Matematika'], ['Bahasa Arab', 'Matematika'], ['Bahasa Arab']],
            4 => [['IPAS', 'Matematika'], ['Bahasa Arab', 'Fiqih'], ['Matematika', 'PJOK'], ['Bahasa Indonesia', 'SKI'], ['Akidah Akhlak']],
            5 => [['Matematika', 'SKI'], ['IPAS', 'Bahasa Indonesia'], ['Fiqih', 'Bahasa Arab'], ['Matematika', 'Seni Budaya'], ['PJOK']],
            6 => [['Matematika', 'IPAS'], ['Bahasa Indonesia', "Al-Qur'an Hadits"], ['IPAS', 'Matematika'], ['Bahasa Arab', 'Fiqih'], ['SKI']],
        ];
        $pembPagi = ["Halaqah Iqra dan Al-Qur'an", "Muroja'ah", 'Tahfidz', 'BTQ/Tahsin', "Muroja'ah"];
        $hariKerja = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

        foreach ($kelasList as $kelas) {
            $wali = Guru::where('wali_kelas_id', $kelas->id)->first() ?? $guruList[1];
            $isBadar = str_contains($kelas->nama_kelas, 'Badar');
            $mp = $mapelByTingkat[$kelas->tingkat];

            foreach ($hariKerja as $hi => $hari) {
                $pagi = $pembPagi[($hi + ($isBadar ? 1 : 0)) % count($pembPagi)];
                Jadwal::create([
                    'tahun_ajaran_id' => $ta->id,
                    'kelas_id' => $kelas->id,
                    'hari' => $hari,
                    'jam_mulai' => '07:00:00',
                    'jam_selesai' => '07:30:00',
                    'kategori' => 'Pembiasaan',
                    'kegiatan_id' => $kegByName[$pagi]->id,
                    'nama_kegiatan' => $pagi,
                    'guru_id' => $pagi === 'BTQ/Tahsin' ? $guru13->id : $wali->id,
                    'auto_publish' => true,
                    'publish_at' => '2026-11-01',
                    'expire_at' => '2026-12-31',
                    'manual_active' => true,
                ]);

                $m1 = $mp[$hi][0];
                $m2 = $mp[$hi][1] ?? null;
                if ($isBadar && $m2) {
                    [$m1, $m2] = [$m2, $m1];
                }

                Jadwal::create([
                    'tahun_ajaran_id' => $ta->id,
                    'kelas_id' => $kelas->id,
                    'hari' => $hari,
                    'jam_mulai' => '07:30:00',
                    'jam_selesai' => $hari === 'Jumat' ? '08:30:00' : '09:00:00',
                    'kategori' => 'Pembelajaran',
                    'kegiatan_id' => $kegByName[$m1]->id,
                    'nama_kegiatan' => $m1,
                    'guru_id' => $wali->id,
                    'auto_publish' => true,
                    'publish_at' => '2026-11-01',
                    'expire_at' => '2026-12-31',
                    'manual_active' => true,
                ]);

                if ($hari === 'Jumat') {
                    Jadwal::create([
                        'tahun_ajaran_id' => $ta->id,
                        'kelas_id' => $kelas->id,
                        'hari' => $hari,
                        'jam_mulai' => '08:30:00',
                        'jam_selesai' => '09:00:00',
                        'kategori' => 'Pembiasaan',
                        'kegiatan_id' => $kegByName['Dzikir Bersama']->id,
                        'nama_kegiatan' => 'Dzikir Bersama',
                        'guru_id' => $wali->id,
                        'auto_publish' => true,
                        'publish_at' => '2026-11-01',
                        'expire_at' => '2026-12-31',
                        'manual_active' => true,
                    ]);
                    Jadwal::create([
                        'tahun_ajaran_id' => $ta->id,
                        'kelas_id' => $kelas->id,
                        'hari' => $hari,
                        'jam_mulai' => '09:30:00',
                        'jam_selesai' => '10:00:00',
                        'kategori' => 'Pembiasaan',
                        'kegiatan_id' => $kegByName['Shalat Dhuha']->id,
                        'nama_kegiatan' => 'Shalat Dhuha',
                        'guru_id' => $wali->id,
                        'auto_publish' => true,
                        'publish_at' => '2026-11-01',
                        'expire_at' => '2026-12-31',
                        'manual_active' => true,
                    ]);
                } else {
                    Jadwal::create([
                        'tahun_ajaran_id' => $ta->id,
                        'kelas_id' => $kelas->id,
                        'hari' => $hari,
                        'jam_mulai' => '09:30:00',
                        'jam_selesai' => '10:00:00',
                        'kategori' => 'Pembiasaan',
                        'kegiatan_id' => $kegByName['Shalat Dhuha']->id,
                        'nama_kegiatan' => 'Shalat Dhuha',
                        'guru_id' => $wali->id,
                        'auto_publish' => true,
                        'publish_at' => '2026-11-01',
                        'expire_at' => '2026-12-31',
                        'manual_active' => true,
                    ]);
                    if ($m2) {
                        Jadwal::create([
                            'tahun_ajaran_id' => $ta->id,
                            'kelas_id' => $kelas->id,
                            'hari' => $hari,
                            'jam_mulai' => '10:00:00',
                            'jam_selesai' => '11:30:00',
                            'kategori' => 'Pembelajaran',
                            'kegiatan_id' => $kegByName[$m2]->id,
                            'nama_kegiatan' => $m2,
                            'guru_id' => $wali->id,
                            'auto_publish' => true,
                            'publish_at' => '2026-11-01',
                            'expire_at' => '2026-12-31',
                            'manual_active' => true,
                        ]);
                    }
                    Jadwal::create([
                        'tahun_ajaran_id' => $ta->id,
                        'kelas_id' => $kelas->id,
                        'hari' => $hari,
                        'jam_mulai' => '12:00:00',
                        'jam_selesai' => '12:30:00',
                        'kategori' => 'Pembiasaan',
                        'kegiatan_id' => $kegByName['Shalat Dzuhur']->id,
                        'nama_kegiatan' => 'Shalat Dzuhur',
                        'guru_id' => $wali->id,
                        'auto_publish' => true,
                        'publish_at' => '2026-11-01',
                        'expire_at' => '2026-12-31',
                        'manual_active' => true,
                    ]);
                }
            }
        }

        // Jadwal khusus (Terjadwal, Kadaluarsa, & Ekskul di 3 Arafah)
        $kelas3AId = $kelasList[0]->id;
        Jadwal::create([
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas3AId,
            'hari' => 'Senin',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '14:00:00',
            'kategori' => 'Pembelajaran',
            'nama_kegiatan' => 'Tryout Numerasi (Terjadwal)',
            'guru_id' => $guruList[1]->id,
            'auto_publish' => true,
            'publish_at' => '2027-01-10',
            'expire_at' => '2027-01-15',
            'manual_active' => true,
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas3AId,
            'hari' => 'Kamis',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '14:00:00',
            'kategori' => 'Pembiasaan',
            'nama_kegiatan' => 'Klinik Baca Iqra (Kadaluarsa)',
            'guru_id' => $guru13->id,
            'auto_publish' => true,
            'publish_at' => '2026-11-10',
            'expire_at' => '2026-12-02',
            'manual_active' => true,
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas3AId,
            'hari' => 'Jumat',
            'jam_mulai' => '13:30:00',
            'jam_selesai' => '15:00:00',
            'kategori' => 'Ekskul',
            'ekskul_id' => $eksList[1]->id,
            'nama_kegiatan' => $eksList[1]->nama,
            'guru_id' => $guruList[1]->id,
            'auto_publish' => true,
            'publish_at' => '2026-11-01',
            'expire_at' => '2026-12-31',
            'manual_active' => true,
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas3AId,
            'hari' => 'Selasa',
            'jam_mulai' => '13:30:00',
            'jam_selesai' => '15:00:00',
            'kategori' => 'Ekskul',
            'ekskul_id' => $eksList[2]->id,
            'nama_kegiatan' => $eksList[2]->nama,
            'guru_id' => $guruList[2]->id,
            'auto_publish' => true,
            'publish_at' => '2026-11-01',
            'expire_at' => '2026-12-31',
            'manual_active' => true,
        ]);

        // 8. Absensi 5 hari (Senin-Jumat minggu aktif)
        $days = ['2026-12-21', '2026-12-22', '2026-12-23', '2026-12-24', '2026-12-25'];
        $today = $days[4];
        foreach ($days as $di => $tgl) {
            if ($tgl === $today) {
                continue;
            }
            foreach ($siswaList as $sid => $s) {
                $st = ($sid === 4 && $di === 1) ? 'Alpa' : ((($sid * 7 + $di * 3) % 11 === 0) ? 'Sakit' : ((($sid + $di * 5) % 13 === 0) ? 'Izin' : 'Hadir'));
                $note = match ($st) {
                    'Sakit' => 'Demam dan istirahat di rumah (konfirmasi wali)',
                    'Izin' => 'Izin keperluan keluarga',
                    'Alpa' => 'Tanpa keterangan',
                    default => null,
                };
                AbsensiSiswa::create([
                    'siswa_id' => $s->id,
                    'kelas_id' => $s->kelas_id,
                    'tanggal' => $tgl,
                    'status' => $st,
                    'catatan' => $note,
                    'recorded_by' => $guruList[1]->user_id,
                ]);
            }
            foreach ($guruList as $gid => $g) {
                $isIzin = ($gid === 2 && $di === 1);
                AbsensiGuru::create([
                    'guru_id' => $g->id,
                    'tanggal' => $tgl,
                    'status' => $isIzin ? 'Izin' : 'Hadir',
                    'jam_masuk' => $isIzin ? null : sprintf('06:%02d:00', 40 + ($gid % 15)),
                    'keterangan' => $isIzin ? 'Rapat KKG Kecamatan' : null,
                    'updated_by' => $g->user_id,
                ]);
            }
        }

        // Absensi hari ini (sebagian guru & 1 siswa sakit)
        for ($gid = 2; $gid <= 10; $gid++) {
            AbsensiGuru::create([
                'guru_id' => $guruList[$gid]->id,
                'tanggal' => $today,
                'status' => 'Hadir',
                'jam_masuk' => sprintf('06:%02d:00', 40 + ($gid % 15)),
                'updated_by' => $guruList[$gid]->user_id,
            ]);
        }
        AbsensiSiswa::create([
            'siswa_id' => $siswaList[3]->id,
            'kelas_id' => $siswaList[3]->kelas_id,
            'tanggal' => $today,
            'status' => 'Sakit',
            'catatan' => 'Batuk pilek sejak pagi, orang tua sudah konfirmasi via sistem',
            'recorded_by' => $guruList[1]->user_id,
        ]);

        // 9. Pengajuan Izin Wali Murid
        PengajuanIzin::create([
            'siswa_id' => $siswaList[3]->id,
            'wali_user_id' => $siswaList[3]->wali_user_id,
            'tanggal' => $today,
            'jenis' => 'Sakit',
            'alasan' => 'Batuk pilek sejak pagi, istirahat di rumah.',
            'status' => 'Diterapkan',
            'applied_by' => $guruList[1]->user_id,
            'applied_at' => now(),
        ]);
        PengajuanIzin::create([
            'siswa_id' => $siswaList[5]->id,
            'wali_user_id' => $siswaList[5]->wali_user_id,
            'tanggal' => $today,
            'jenis' => 'Izin',
            'alasan' => 'Mengantar nenek kontrol ke rumah sakit.',
            'status' => 'Menunggu',
        ]);

        // 10. Catatan Kegiatan & Pembiasaan
        $catSeed = [
            [$siswaList[1], 'Shalat Dhuha', 'Pembiasaan', '09:30-10:00', 'Terlaksana', $days[2], null],
            [$siswaList[1], 'Tahfidz', 'Pembiasaan', '07:00-07:30', 'Terlaksana', $days[2], 'Setoran surat An-Naba lancar'],
            [$siswaList[1], 'BTQ/Tahsin', 'Pembiasaan', '07:00-07:30', 'Belum terlaksana', $days[3], 'Perlu pendampingan tajwid mad'],
            [$siswaList[3], "Muroja'ah", 'Pembiasaan', '07:00-07:30', 'Sakit', $today, 'Siswa sakit (batuk pilek), istirahat di rumah'],
            [$siswaList[1], 'Pramuka Siaga & Penggalang', 'Ekskul', '13:30-15:00', 'Terlaksana', $today, 'Aktif memimpin regu melati'],
        ];
        foreach ($catSeed as [$s, $keg, $kat, $jam, $st, $tgl, $ket]) {
            CatatanKegiatan::create([
                'siswa_id' => $s->id,
                'kelas_id' => $s->kelas_id,
                'tanggal' => $tgl,
                'nama_kegiatan' => $keg,
                'kategori' => $kat,
                'rentang_jam' => $jam,
                'status' => $st,
                'catatan' => $ket,
                'recorded_by' => $guruList[1]->user_id,
            ]);
        }

        // 11. Informasi Sekolah
        $infoSeed = [
            ['Kegiatan Sekolah', 'Penilaian Akhir Semester Ganjil', '2026-12-28', '2027-01-02', 'Siswa diharapkan hadir pukul 06.45 WIB. Jadwal ujian per kelas telah tersedia.', true, '2026-11-25', '2027-01-05'],
            ['Info Ekskul', 'Latihan Gabungan Pramuka dan Persiapan Kemah', '2026-12-27', null, 'Seluruh anggota Pramuka kelas 3-6 memakai seragam Pramuka lengkap. Pembina: Ust. Ahmad Fauzi.', true, '2026-11-28', '2026-12-30'],
            ['Pengumuman', 'Pembagian Rapor Semester Ganjil', '2027-01-08', null, 'Rapor diambil langsung oleh wali murid di ruang kelas masing-masing pukul 08.00-11.30 WIB.', true, '2026-12-01', '2027-01-10'],
            ['Libur Sekolah', 'Libur Semester Ganjil', '2027-01-11', '2027-01-17', 'Kegiatan belajar mengajar dimulai kembali pada Senin, 18 Januari 2027.', true, '2026-12-01', '2027-01-18'],
            ['Libur Nasional', 'Tahun Baru Masehi 2027', '2027-01-01', null, 'Libur nasional. Kegiatan belajar mengajar dan ekstrakurikuler diliburkan.', true, '2026-12-01', '2027-01-02'],
            ['Pengumuman', 'Pengingat Pembiasaan Pagi (Arsip November)', '2026-11-15', '2026-11-30', 'Evaluasi kedisiplinan bulan November telah selesai.', true, '2026-11-10', '2026-11-30'],
        ];
        foreach ($infoSeed as [$jenis, $judul, $mulai, $selesai, $isi, $auto, $pub, $exp]) {
            InformasiSekolah::create([
                'jenis' => $jenis,
                'judul' => $judul,
                'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $selesai,
                'isi' => $isi,
                'auto_publish' => $auto,
                'publish_at' => $pub,
                'expire_at' => $exp,
                'manual_active' => true,
                'created_by' => $admin->id,
            ]);
        }
    }
}
