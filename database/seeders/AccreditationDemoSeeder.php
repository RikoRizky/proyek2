<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Module;
use App\Models\Perti;
use App\Models\Prodi;
use App\Models\Requirement;
use App\Models\User;
use App\Support\LedInstrumentCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo: admin, perguruan tinggi, program studi, modul LAM INFOKOM 2.1 (Sarjana Terapan),
 * dan butir persyaratan (Dokumen LED PPEPP + Tabel LKPS).
 */
class AccreditationDemoSeeder extends Seeder
{
    public function run(): void
    {
        // ── Admin ─────────────────────────────────────────
        User::query()->updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name'              => 'Administrator',
                'password'          => Hash::make('Admin123'),
                'role'              => UserRole::Admin,
                'email_verified_at' => now(),
            ]
        );

        $officialAvatarFile = 'siladata-official-avatar.jpg';
        $sourceAvatarPath = public_path('images/' . $officialAvatarFile);
        $targetAvatarDir = public_path('uploads/profile_photos');
        $targetAvatarPath = $targetAvatarDir . '/' . $officialAvatarFile;

        if (is_file($sourceAvatarPath) && ! is_file($targetAvatarPath)) {
            if (! is_dir($targetAvatarDir)) {
                @mkdir($targetAvatarDir, 0755, true);
            }
            @copy($sourceAvatarPath, $targetAvatarPath);
        }

        User::query()->updateOrCreate(
            ['email' => 'siladata.official@gmail.com'],
            [
                'name'               => 'SILADATA Official',
                'password'           => Hash::make('12345678'),
                'role'               => UserRole::Admin,
                'profile_photo_path' => $officialAvatarFile,
                'email_verified_at'  => now(),
            ]
        );

        // ── Perguruan Tinggi ───────────────────────────────
        $pertiUser = User::query()->updateOrCreate(
            ['email' => 'ulbi@gmail.com'],
            [
                'name'              => 'Universitas Logistik & Bisnis Internasional',
                'password'          => Hash::make('Ulbi1234'),
                'role'              => UserRole::Perti,
                'email_verified_at' => now(),
            ]
        );

        $pertiProfile = Perti::query()->updateOrCreate(
            ['user_id' => $pertiUser->id],
            [
                'kode_pt' => '041104',
                'alamat'  => 'Bandung, Jawa Barat',
            ]
        );

        // ── Program Studi 1: Informatika ───────────────────
        $prodiUserA = User::query()->updateOrCreate(
            ['email' => 'informatika@gmail.com'],
            [
                'name'              => 'Program Studi Informatika',
                'password'          => Hash::make('Informatika123'),
                'role'              => UserRole::Prodi,
                'email_verified_at' => now(),
            ]
        );

        Prodi::query()->updateOrCreate(
            ['user_id' => $prodiUserA->id],
            [
                'perti_id'   => $pertiProfile->id,
                'kode_prodi' => 'IF001',
            ]
        );

        // ── Program Studi 2: Logistik ──────────────────────
        $prodiUserB = User::query()->updateOrCreate(
            ['email' => 'logistik@gmail.com'],
            [
                'name'              => 'Program Studi Logistik',
                'password'          => Hash::make('Logistik123'),
                'role'              => UserRole::Prodi,
                'email_verified_at' => now(),
            ]
        );

        Prodi::query()->updateOrCreate(
            ['user_id' => $prodiUserB->id],
            [
                'perti_id'   => $pertiProfile->id,
                'kode_prodi' => 'LG001',
            ]
        );

        // ── Akun Pengguna Kustom (Perti & Prodi) ──────────
        $customPertiUser = User::query()->updateOrCreate(
            ['email' => 'rikorizky20@gmail.com'],
            [
                'name'                => 'Universitas Teknologi Nusantara',
                'password'            => Hash::make('12345678'),
                'role'                => UserRole::Perti,
                'email_verified_at'   => now(),
                'active_package'      => 'Enterprise',
                'package_valid_until' => now()->addYear(),
            ]
        );

        $customPertiProfile = Perti::query()->updateOrCreate(
            ['user_id' => $customPertiUser->id],
            [
                'kode_pt' => '041199',
                'alamat'  => 'Bandung, Jawa Barat',
            ]
        );

        $customProdiUser = User::query()->updateOrCreate(
            ['email' => 'acilpersib33@gmail.com'],
            [
                'name'              => 'Program Studi Teknik Informatika',
                'password'          => Hash::make('12345678'),
                'role'              => UserRole::Prodi,
                'email_verified_at' => now(),
            ]
        );

        Prodi::query()->updateOrCreate(
            ['user_id' => $customProdiUser->id],
            [
                'perti_id'   => $customPertiProfile->id,
                'kode_prodi' => 'TI033',
            ]
        );

        $this->seedLamInfokom21();
    }

    private function seedLamInfokom21(): void
    {
        foreach (LedInstrumentCatalog::sections() as $section) {
            $module = Module::query()->updateOrCreate(
                ['name' => $section['name']],
                [
                    'description' => $section['description'],
                    'sort_order' => $section['sort_order'],
                ]
            );

            $requirements = [];
            foreach ($section['requirements'] as $index => $requirement) {
                $requirements[] = [
                    'title' => $requirement['title'],
                    'description' => $requirement['description'],
                    'sort_order' => $index + 1,
                    'input_type' => 'document',
                ];
            }

            $this->seedRequirements($module->id, $requirements);
        }

        // ── Kriteria 1: Budaya Mutu ────────────────────────────────
        $m1 = Module::query()->updateOrCreate(
            ['name' => 'C.1: Budaya Mutu'],
            [
                'sort_order' => 4,
                'description' => 'Sistem tata kelola, fungsi SPMI, SDM penjamin mutu, dan budaya mutu UPPS & PS.',
            ]
        );

        $this->seedRequirements($m1->id, [
            ['title' => 'Tabel 1.A.1: Pimpinan dan Tupoksi UPPS dan PS', 'description' => 'Struktur pimpinan, periode jabatan, kualifikasi pendidikan, jabatan fungsional, dan tupoksi.', 'sort_order' => 6, 'input_type' => 'table', 'table_code' => '1.A.1'],
            ['title' => 'Tabel 1.A.2: Sumber Pendanaan UPPS/PS', 'description' => 'Realisasi penerimaan dana dari mahasiswa, yayasan, dll. dalam jutaan rupiah (TS-2, TS-1, TS).', 'sort_order' => 7, 'input_type' => 'table', 'table_code' => '1.A.2'],
            ['title' => 'Tabel 1.A.3: Penggunaan Dana UPPS/PS', 'description' => 'Alokasi penggunaan dana untuk pendidikan, penelitian, dan PkM dalam jutaan rupiah (TS-2, TS-1, TS).', 'sort_order' => 8, 'input_type' => 'table', 'table_code' => '1.A.3'],
            ['title' => 'Tabel 1.A.4: Rata-rata Beban DTPR per Semester (EWMP)', 'description' => 'Beban SKS pengajaran, penelitian, PkM, dan manajemen bagi DTPR pada TS.', 'sort_order' => 9, 'input_type' => 'table', 'table_code' => '1.A.4'],
            ['title' => 'Tabel 1.A.5: Kualifikasi Tenaga Kependidikan', 'description' => 'Jumlah tenaga kependidikan (pustakawan, laboran, teknisi, administrasi) berdasarkan jenjang pendidikan.', 'sort_order' => 10, 'input_type' => 'table', 'table_code' => '1.A.5'],
            ['title' => 'Tabel 1.B: Unit SPMI dan SDM', 'description' => 'Dokumen SPMI, jumlah auditor internal bersertifikat/non-sertifikat, frekuensi audit, dan laporan audit.', 'sort_order' => 11, 'input_type' => 'table', 'table_code' => '1.B'],
        ]);
        $this->sortTablesAfterDocumentRequirements($m1->id);

        // ── Kriteria 2: Relevansi Pendidikan ───────────────────────
        $m2 = Module::query()->updateOrCreate(
            ['name' => 'C.2: Relevansi Pendidikan'],
            [
                'sort_order' => 5,
                'description' => 'Kurikulum OBE, isi pembelajaran, capaian pembelajaran (CPL), mahasiswa, dan pelacakan lulusan.',
            ]
        );

        $this->seedRequirements($m2->id, [
            ['title' => 'Tabel 2.A.1: Data Mahasiswa', 'description' => 'Daya tampung, pendaftar, mahasiswa baru, dan mahasiswa aktif reguler serta RPL (TS-3 s/d TS).', 'sort_order' => 6, 'input_type' => 'table', 'table_code' => '2.A.1'],
            ['title' => 'Tabel 2.A.2: Keragaman Asal Mahasiswa', 'description' => 'Asal daerah mahasiswa (kab/kota, provinsi, negara, afirmasi, disabilitas) pada TS-2 s/d TS.', 'sort_order' => 7, 'input_type' => 'table', 'table_code' => '2.A.2'],
            ['title' => 'Tabel 2.A.3: Kondisi Jumlah Mahasiswa', 'description' => 'Rekap mahasiswa baru, mahasiswa aktif, jumlah lulusan, dan status mengundurkan diri/DO.', 'sort_order' => 8, 'input_type' => 'table', 'table_code' => '2.A.3'],
            ['title' => 'Tabel 2.B.1: Tabel Isi Pembelajaran', 'description' => 'Daftar mata kuliah, bobot SKS, semester, dan pemenuhan terhadap Profil Lulusan (PL 1 s/d PL n).', 'sort_order' => 9, 'input_type' => 'matrix', 'table_code' => '2.B.1'],
            ['title' => 'Tabel 2.B.2: Pemetaan CPL dan Profil Lulusan', 'description' => 'Matriks relasi Capaian Pembelajaran Lulusan (CPL) terhadap Profil Lulusan (PL).', 'sort_order' => 10, 'input_type' => 'matrix', 'table_code' => '2.B.2'],
            ['title' => 'Tabel 2.B.3: Peta Pemenuhan CPL', 'description' => 'Pemetaan CPL, CPMK, dan persebaran mata kuliah per semester (Semester 1 s/d 8).', 'sort_order' => 11, 'input_type' => 'matrix', 'table_code' => '2.B.3'],
            ['title' => 'Tabel 2.B.4: Rata-rata Masa Tunggu Lulusan Pertama Bekerja', 'description' => 'Data lulusan yang terlacak dan rata-rata waktu tunggu mendapatkan pekerjaan pertama (bulan).', 'sort_order' => 12, 'input_type' => 'table', 'table_code' => '2.B.4'],
            ['title' => 'Tabel 2.B.5: Kesesuaian Bidang Kerja Lulusan', 'description' => 'Profesi lulusan pada bidang Infokom vs Non-Infokom, serta lingkup tempat kerja (nasional/multinasional/wirausaha).', 'sort_order' => 13, 'input_type' => 'table', 'table_code' => '2.B.5'],
            ['title' => 'Tabel 2.B.6: Kepuasan Pengguna Lulusan', 'description' => 'Tingkat kepuasan pengguna terhadap 7 aspek kemampuan lulusan (tim, keahlian, bahasa asing, etos, dll).', 'sort_order' => 14, 'input_type' => 'table', 'table_code' => '2.B.6'],
            ['title' => 'Tabel 2.C: Fleksibilitas Dalam Proses Pembelajaran', 'description' => 'Jumlah mahasiswa dalam pembelajaran micro-credential, RPL tipe A-2, magang, dan CBL/PBL.', 'sort_order' => 15, 'input_type' => 'table', 'table_code' => '2.C'],
            ['title' => 'Tabel 2.D: Rekognisi dan Apresiasi Kompetensi Lulusan', 'description' => 'Pengakuan/apresiasi kompetensi lulusan dari masyarakat, dunia usaha, dunia industri, dan dunia kerja.', 'sort_order' => 16, 'input_type' => 'table', 'table_code' => '2.D'],
        ]);
        $this->sortTablesAfterDocumentRequirements($m2->id);

        // ── Kriteria 3: Relevansi Penelitian ───────────────────────
        $m3 = Module::query()->updateOrCreate(
            ['name' => 'C.3: Relevansi Penelitian'],
            [
                'sort_order' => 6,
                'description' => 'Sarpras riset, roadmap penelitian, pendanaan/hibah, publikasi, perolehan HKI, dan keterlibatan mahasiswa.',
            ]
        );

        $this->seedRequirements($m3->id, [
            ['title' => 'Tabel 3.A.1: Sarana dan Prasarana Penelitian', 'description' => 'Laboratorium, daya tampung, luas ruang, status kepemilikan, lisensi perangkat, dan link bukti.', 'sort_order' => 6, 'input_type' => 'table', 'table_code' => '3.A.1'],
            ['title' => 'Tabel 3.A.2: Penelitian DTPR, Hibah dan Pembiayaan', 'description' => 'Judul riset, nama ketua DTPR, jumlah mahasiswa, jenis hibah, sumber (L/N/I), dan nominal pendanaan.', 'sort_order' => 7, 'input_type' => 'table', 'table_code' => '3.A.2'],
            ['title' => 'Tabel 3.A.3: Pengembangan DTPR di Bidang Penelitian', 'description' => 'Pengembangan kompetensi dosen di bidang riset (studi lanjut, pelatihan, sertifikasi riset).', 'sort_order' => 8, 'input_type' => 'table', 'table_code' => '3.A.3'],
            ['title' => 'Tabel 3.C.1: Kerjasama Penelitian', 'description' => 'Judul kerjasama riset, mitra kerjasama, tingkat (lokal/nasional/internasional), durasi, dan pendanaan.', 'sort_order' => 9, 'input_type' => 'table', 'table_code' => '3.C.1'],
            ['title' => 'Tabel 3.C.2: Publikasi Penelitian', 'description' => 'Publikasi artikel ilmiah dosen pada jurnal bereputasi, jurnal terakreditasi Sinta 1-4, dan prosiding.', 'sort_order' => 10, 'input_type' => 'table', 'table_code' => '3.C.2'],
            ['title' => 'Tabel 3.C.3: Perolehan HKI (Granted)', 'description' => 'Perolehan Hak Kekayaan Intelektual (Paten, Hak Cipta, Desain Industri) yang telah granted.', 'sort_order' => 11, 'input_type' => 'table', 'table_code' => '3.C.3'],
        ]);
        $this->sortTablesAfterDocumentRequirements($m3->id);

        // ── Kriteria 4: Relevansi PkM ──────────────────────────────
        $m4 = Module::query()->updateOrCreate(
            ['name' => 'C.4: Relevansi Pengabdian kepada Masyarakat'],
            [
                'sort_order' => 7,
                'description' => 'Sarpras PkM, roadmap pengabdian, penerapan teknologi tepat guna yang diadopsi masyarakat, dan HKI PkM.',
            ]
        );

        $this->seedRequirements($m4->id, [
            ['title' => 'Tabel 4.A.1: Sarana dan Prasarana PkM', 'description' => 'Laboratorium, bengkel kerja, status kepemilikan, lisensi, dan perangkat untuk kegiatan PkM.', 'sort_order' => 6, 'input_type' => 'table', 'table_code' => '4.A.1'],
            ['title' => 'Tabel 4.A.2: PkM DTPR, Hibah dan Pembiayaan PkM', 'description' => 'Judul PkM, ketua tim DTPR, mahasiswa yang terlibat, jenis hibah, sumber pendanaan (L/N/I), dan nominal.', 'sort_order' => 7, 'input_type' => 'table', 'table_code' => '4.A.2'],
            ['title' => 'Tabel 4.C.1: Kerjasama PkM', 'description' => 'Kerjasama pengabdian kepada masyarakat dengan institusi pemerintah, swasta, dan komunitas.', 'sort_order' => 8, 'input_type' => 'table', 'table_code' => '4.C.1'],
            ['title' => 'Tabel 4.C.2: Diseminasi Hasil PkM', 'description' => 'Diseminasi dan publikasi luaran PkM pada forum ilmiah atau media massa tingkat lokal, nasional, internasional.', 'sort_order' => 9, 'input_type' => 'table', 'table_code' => '4.C.2'],
            ['title' => 'Tabel 4.C.3: Perolehan HKI PkM', 'description' => 'Perolehan Hak Cipta / Paten yang dihasilkan dari kegiatan pengabdian kepada masyarakat.', 'sort_order' => 10, 'input_type' => 'table', 'table_code' => '4.C.3'],
        ]);
        $this->sortTablesAfterDocumentRequirements($m4->id);

        // ── Kriteria 5: Akuntabilitas ──────────────────────────────
        $m5 = Module::query()->updateOrCreate(
            ['name' => 'C.5: Akuntabilitas'],
            [
                'sort_order' => 8,
                'description' => 'Sistem tata kelola yang otonom, transparan, akuntabel, dan didukung sistem informasi terintegrasi.',
            ]
        );

        $this->seedRequirements($m5->id, [
            ['title' => 'Tabel 5.1: Sistem Tata Kelola', 'description' => 'Daftar sistem informasi (Pendidikan, Keuangan, SDM, Sarpras, SPMI), jenis akses, unit pengelola, link bukti.', 'sort_order' => 6, 'input_type' => 'table', 'table_code' => '5.1'],
            ['title' => 'Tabel 5.2: Sarana dan Prasarana Pendidikan', 'description' => 'Prasarana pembelajaran (ruang kelas, laboratorium, perpustakaan), daya tampung, luas, kepemilikan, lisensi.', 'sort_order' => 7, 'input_type' => 'table', 'table_code' => '5.2'],
        ]);
        $this->sortTablesAfterDocumentRequirements($m5->id);

        // ── Kriteria 6: Diferensiasi Misi ──────────────────────────
        $m6 = Module::query()->updateOrCreate(
            ['name' => 'C.6: Diferensiasi Misi'],
            [
                'sort_order' => 9,
                'description' => 'Kesesuaian VMTS (Visi, Misi, Tujuan, Strategi) dengan ciri khas keilmuan program studi dan kebutuhan DUDIKA.',
            ]
        );

        $this->seedRequirements($m6->id, [
            ['title' => 'Tabel 6: Kesesuaian Visi, Misi', 'description' => 'Tabel keselarasan antara Visi PT, Visi UPPS, Visi Keilmuan PS, Misi PT, dan Misi UPPS.', 'sort_order' => 6, 'input_type' => 'table', 'table_code' => '6'],
        ]);
        $this->sortTablesAfterDocumentRequirements($m6->id);
    }

    private function sortTablesAfterDocumentRequirements(int $moduleId): void
    {
        $sortOrder = Requirement::query()
            ->where('module_id', $moduleId)
            ->where('input_type', 'document')
            ->count() + 1;

        $tables = Requirement::query()
            ->where('module_id', $moduleId)
            ->whereIn('input_type', ['table', 'matrix'])
            ->orderBy('sort_order')
            ->get();

        foreach ($tables as $table) {
            $table->update(['sort_order' => $sortOrder++]);
        }
    }

    private function seedRequirements(int $moduleId, array $rows): void
    {
        foreach ($rows as $row) {
            Requirement::query()->updateOrCreate(
                [
                    'module_id' => $moduleId,
                    'title' => $row['title'],
                ],
                [
                    'description' => $row['description'] ?? null,
                    'input_type'  => $row['input_type'] ?? 'document',
                    'table_code'  => $row['table_code'] ?? null,
                    'sort_order'  => $row['sort_order'],
                ]
            );
        }
    }
}
