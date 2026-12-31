<?php

namespace Database\Seeders;

use App\Models\AgendaPimpinan;
use App\Models\Announcement;
use App\Models\Bidang;
use App\Models\CkpPegawai;
use App\Models\IndikatorJPT;
use App\Models\JenisKegiatan;
use App\Models\KalenderDL;
use App\Models\Kegiatan;
use App\Models\Pegawai;
use App\Models\Penerimaan;
use App\Models\Pengiriman;
use App\Models\Penugasan;
use App\Models\RencanaJPT;
use App\Models\Role;
use App\Models\SubKegiatan;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pastikan master dasar sudah tersedia jika database baru
        if (Role::count() === 0) {
            $this->call(RoleSeeder::class);
        }
        if (Bidang::count() === 0) {
            $this->call(BidangSeeder::class);
        }
        if (RencanaJPT::count() === 0) {
            $this->call(RencanaJPTSeeder::class);
        }
        if (IndikatorJPT::count() === 0) {
            $this->call(IndikatorJPTSeeder::class);
        }
        if (JenisKegiatan::count() === 0) {
            $this->call(JenisKegiatanSeeder::class);
        }
        if (Pegawai::count() === 0) {
            $this->call([
                PegawaiSeeder::class,
                PegawaiRoleSeeder::class,
            ]);
        }
        if (Kegiatan::count() === 0) {
            $this->call([
                KegiatanSeeder::class,
                SubKegiatanSeeder::class,
                SidebarLinkSeeder::class,
            ]);
        }

        // 2. Pastikan role Pimpinan, Admin, Ketua Tim tersedia berdasarkan nama_role
        $pimpinanRole = Role::firstOrCreate(['nama_role' => 'Pimpinan']);
        $adminRole = Role::firstOrCreate(['nama_role' => 'Admin']);
        $ketuaRole = Role::firstOrCreate(['nama_role' => 'Ketua Tim']);

        // 3. Pastikan semua pegawai aktif punya status period aktif agar scopeActive() bekerja
        Pegawai::where('is_active', true)->get()->each(function (Pegawai $pegawai) {
            if (! $pegawai->statusPeriods()->where('status', 'Aktif')->exists()) {
                $pegawai->statusPeriods()->create([
                    'status' => 'Aktif',
                    'start_date' => now()->startOfYear()->toDateString(),
                    'end_date' => null,
                ]);
            }
        });

        // 4. Pastikan akun demo memiliki role yang benar berdasarkan nama_role
        $pimpinan = Pegawai::where('username', 'sukendrosuryowiguno')->first()
            ?? Pegawai::firstOrCreate(
                ['username' => 'demo_pimpinan'],
                [
                    'nama_pegawai' => 'Demo Pimpinan BPS',
                    'email' => 'demo.pimpinan@example.com',
                    'jabatan' => 'Kepala BPS Kabupaten',
                    'password' => Hash::make('password123'),
                    'active_role' => 'Pimpinan',
                    'is_active' => true,
                ]
            );
        $pimpinan->roles()->syncWithoutDetaching([$pimpinanRole->id, $adminRole->id]);

        $admin = Pegawai::where('username', 'ifonearma')->first()
            ?? Pegawai::firstOrCreate(
                ['username' => 'demo_admin'],
                [
                    'nama_pegawai' => 'Demo Admin Sistem',
                    'email' => 'demo.admin@example.com',
                    'jabatan' => 'Pranata Komputer / Admin',
                    'password' => Hash::make('password123'),
                    'active_role' => 'Admin',
                    'is_active' => true,
                ]
            );
        $admin->roles()->syncWithoutDetaching([$adminRole->id]);

        $ketua = Pegawai::whereHas('kegiatanYangDipimpin')->first()
            ?? Pegawai::where('username', 'achmadawaluddin')->first()
            ?? Pegawai::where('id_pegawai', '!=', $pimpinan->id_pegawai)->first()
            ?? $pimpinan;
        $ketua->roles()->syncWithoutDetaching([$ketuaRole->id]);

        $anggota = Pegawai::whereNotIn('id_pegawai', [$pimpinan->id_pegawai, $ketua->id_pegawai])->first()
            ?? $ketua;

        // 5. Pastikan ada penugasan, pengiriman, penerimaan, DL, dan CKP demo jika belum ada
        $subKegiatan = SubKegiatan::with('kegiatan')->first();
        $jenisBiasa = JenisKegiatan::where('butuh_dl_atau_translok', false)->first() ?? JenisKegiatan::first();
        $jenisDl = JenisKegiatan::where('butuh_dl_atau_translok', true)->first() ?? $jenisBiasa;

        if ($subKegiatan && $jenisBiasa && Penugasan::count() === 0) {
            $bulanIni = now()->format('Y-m');
            $awalBulan = now()->startOfMonth()->addDays(2)->toDateString();
            $tengahBulan = now()->startOfMonth()->addDays(8)->toDateString();

            $penugasanSelesai = Penugasan::create([
                'id_anggota' => $anggota->id_pegawai,
                'id_sub_kegiatan' => $subKegiatan->id_sub_kegiatan,
                'id_jenis_kegiatan' => $jenisBiasa->id,
                'target' => 10,
                'satuan_target' => 'Dokumen',
                'tanggal_mulai' => $awalBulan,
                'tanggal_selesai' => $tengahBulan,
                'status' => 'Diterima',
                'butuh_dl' => 0,
                'butuh_translok' => 0,
            ]);

            $pengiriman = Pengiriman::create([
                'id_penugasan' => $penugasanSelesai->id_penugasan,
                'tanggal_pengiriman' => $tengahBulan,
                'bulan_pengiriman' => $bulanIni,
                'tipe_pengiriman' => 'Pelunasan',
                'jumlah_dikirim' => 10,
                'media_pengiriman' => 'Link Google Drive',
                'bukti_dukung' => 'https://drive.google.com/example-demo',
                'rr_kirim' => 100,
                'rating_kirim' => 5,
                'catatan' => 'Contoh pengiriman hasil kerja pada mode demo.',
            ]);

            Penerimaan::create([
                'id_pengiriman' => $pengiriman->id_pengiriman,
                'id_penerima' => $ketua->id_pegawai,
                'tanggal_penerimaan' => $tengahBulan,
                'jumlah_diterima' => 10,
                'status' => 'Diterima',
                'catatan' => 'Sudah diperiksa dan sesuai target.',
                'rr_terima' => 100,
                'rating_terima' => 5,
            ]);

            CkpPegawai::create([
                'id_pegawai' => $anggota->id_pegawai,
                'ckpable_type' => Penugasan::class,
                'ckpable_id' => $penugasanSelesai->id_penugasan,
                'bulan_ckp' => $bulanIni,
                'tipe_ckp' => 'Anggota Tim',
                'uraian' => 'Melaksanakan ' . ($jenisBiasa->jenis_kegiatan ?? 'Pengolahan') . ' - ' . $subKegiatan->nama_sub_kegiatan,
                'jenis_ckp' => 'Utama',
                'satuan' => 'Dokumen',
                'target_kuantitas' => 10,
                'realisasi' => 10,
                'persentase_realisasi' => 100,
                'tingkat_kualitas' => 100,
                'keterangan' => 'Contoh CKP demo.',
            ]);

            if ($jenisDl) {
                $dlStart = now()->startOfMonth()->addDays(10);
                $dlEnd = $dlStart->copy()->addDays(1);

                $penugasanDl = Penugasan::create([
                    'id_anggota' => $anggota->id_pegawai,
                    'id_sub_kegiatan' => $subKegiatan->id_sub_kegiatan,
                    'id_jenis_kegiatan' => $jenisDl->id,
                    'target' => 5,
                    'satuan_target' => 'Responden',
                    'tanggal_mulai' => $dlStart->toDateString(),
                    'tanggal_selesai' => $dlEnd->toDateString(),
                    'status' => 'Belum Dikirim',
                    'butuh_dl' => 1,
                    'status_dl' => 'ACC',
                    'butuh_translok' => 0,
                    'catatan_pimpinan' => 'Disetujui untuk perjalanan dinas pengawasan lapangan.',
                ]);

                foreach ([$dlStart, $dlEnd] as $tgl) {
                    KalenderDL::firstOrCreate(
                        [
                            'id_pegawai' => $anggota->id_pegawai,
                            'tanggal_dl' => $tgl->toDateString(),
                        ],
                        [
                            'id_penugasan' => $penugasanDl->id_penugasan,
                            'keterangan' => 'Demo DL Lapangan',
                        ]
                    );
                }
            }
        }

        // 6. Pengumuman Demo
        if (Announcement::count() === 0) {
            Announcement::create([
                'title' => 'Selamat Datang di Demo PINDANG OI (Read-Only)',
                'content' => '<p>Ini adalah lingkungan <strong>Mode Demo (Amati &amp; Tiru)</strong>. Anda dapat menjelajahi dashboard, rencana kinerja, tagihan kerja, kalender DL, CKP, dan menu manajemen tanpa mengubah data.</p>',
                'start_date' => Carbon::today()->subDay(),
                'end_date' => Carbon::today()->addMonths(6),
                'is_active' => true,
            ]);
        }

        // 7. Agenda Pimpinan Demo
        $rk = RencanaJPT::with('indikatorjpts')->first();
        if ($rk && $rk->indikatorjpts->isNotEmpty() && AgendaPimpinan::count() === 0) {
            AgendaPimpinan::create([
                'nama_agenda' => 'Rapat Koordinasi Evaluasi Kinerja Bulanan',
                'tanggal_mulai' => now()->startOfMonth()->addDays(4)->toDateString(),
                'tanggal_selesai' => now()->startOfMonth()->addDays(4)->toDateString(),
                'rk_jpt' => $rk->id,
                'iki_jpt' => $rk->indikatorjpts->first()->id,
                'target' => 1,
                'satuan_target' => 'Laporan',
                'realisasi' => 1,
                'status' => 'Selesai',
                'butuh_dl' => false,
            ]);
        }
    }
}
