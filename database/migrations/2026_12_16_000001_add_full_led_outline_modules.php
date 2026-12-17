<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $criterionModules = [
            'Kriteria 1: Budaya Mutu' => 5,
            'Kriteria 2: Relevansi Pendidikan' => 6,
            'Kriteria 3: Relevansi Penelitian' => 7,
            'Kriteria 4: Relevansi Pengabdian kepada Masyarakat' => 8,
            'Kriteria 5: Akuntabilitas' => 9,
            'Kriteria 6: Diferensiasi Misi' => 10,
            'Suplemen Program Studi: Sarjana Terapan' => 11,
        ];

        foreach ($criterionModules as $name => $sortOrder) {
            DB::table('modules')
                ->where('name', $name)
                ->update(['sort_order' => $sortOrder, 'updated_at' => $now]);
        }

        $sections = [
            [
                'name' => 'Bagian 0: Identitas Pengusul & Tim',
                'description' => 'Identitas perguruan tinggi, program studi, tim penyusun, dan bagian awal LED.',
                'sort_order' => 1,
                'requirements' => [
                    ['0.1 SK Pendirian Perguruan Tinggi', 'Salinan surat keputusan pendirian perguruan tinggi.'],
                    ['0.2 SK Pembukaan Program Studi', 'Salinan surat keputusan pembukaan program studi yang diakreditasi.'],
                    ['0.3 SK Akreditasi Terakhir', 'Salinan keputusan akreditasi terakhir program studi.'],
                    ['0.4 Daftar Program Studi di UPPS', 'Daftar program studi yang berada di bawah pengelolaan UPPS.'],
                    ['0.5 Identitas Tim Penyusun LED', 'Susunan tim penyusun LED beserta identitas dan perannya.'],
                    ['0.6 Kata Pengantar', 'Naskah kata pengantar untuk Laporan Evaluasi Diri.'],
                    ['0.7 Ringkasan Eksekutif', 'Ringkasan eksekutif yang memuat konteks, hasil evaluasi, dan rencana pengembangan.'],
                    ['0.8 Daftar Isi', 'Daftar isi naskah LED yang sudah disusun.'],
                ],
            ],
            [
                'name' => 'BAB I: Pendahuluan',
                'description' => 'Dasar penyusunan, tim penyusun dan tanggung jawab, serta mekanisme kerja penyusunan LED.',
                'sort_order' => 2,
                'requirements' => [
                    ['I.A Dasar Penyusunan', 'Uraian dasar dan alasan penyusunan Laporan Evaluasi Diri.'],
                    ['I.B Tim Penyusun & Tanggung Jawab', 'Uraian susunan tim penyusun, pembagian tugas, dan tanggung jawab.'],
                    ['I.C Mekanisme Kerja Penyusunan', 'Uraian tahapan, sumber data, dan mekanisme kerja penyusunan LED.'],
                ],
            ],
            [
                'name' => 'BAB II.A: Kondisi Eksternal',
                'description' => 'Analisis lingkungan makro dan mikro, data sekunder, serta peluang dan ancaman.',
                'sort_order' => 3,
                'requirements' => [
                    ['II.A.1 Lingkungan Makro', 'Analisis lingkungan makro yang relevan dengan UPPS dan program studi.'],
                    ['II.A.2 Lingkungan Mikro & Data Sekunder', 'Analisis lingkungan mikro dengan dukungan data sekunder yang relevan.'],
                    ['II.A.3 Identifikasi Peluang & Ancaman', 'Rangkuman peluang dan ancaman eksternal beserta implikasinya bagi program studi.'],
                ],
            ],
            [
                'name' => 'BAB II.B: Profil UPPS & PS',
                'description' => 'Profil, tata kelola, sumber daya, kinerja unggulan, dan analisis kelayakan UPPS serta program studi.',
                'sort_order' => 4,
                'requirements' => [
                    ['II.B.1 Sejarah UPPS & PS', 'Sejarah pendirian dan perkembangan UPPS serta program studi.'],
                    ['II.B.2 VMTS, Tata Nilai & Visi Keilmuan', 'Visi, misi, tujuan, strategi, tata nilai, dan visi keilmuan program studi.'],
                    ['II.B.3 Organisasi & Tata Kerja (SOTK)', 'Struktur organisasi, tata kerja, dan hubungan koordinasi UPPS serta program studi.'],
                    ['II.B.4 Mahasiswa & Lulusan', 'Profil mahasiswa, layanan, prestasi, dan kondisi lulusan program studi.'],
                    ['II.B.5 Dosen (DTPR) & Tenaga Kependidikan', 'Profil dan kecukupan dosen tetap program studi serta tenaga kependidikan.'],
                    ['II.B.6 Keuangan, Sarana & Prasarana', 'Gambaran sumber daya keuangan, sarana, dan prasarana pendukung.'],
                    ['II.B.7 Sistem Penjaminan Mutu (SPMI)', 'Gambaran kebijakan, pelaksanaan, dan perangkat sistem penjaminan mutu internal.'],
                    ['II.B.8 Kinerja Unggulan UPPS & PS', 'Capaian dan kinerja unggulan UPPS serta program studi.'],
                    ['II.B.9 Analisis SWOT & Kelayakan', 'Analisis kekuatan, kelemahan, peluang, ancaman, dan kelayakan pengembangan program studi.'],
                ],
            ],
            [
                'name' => 'BAB III: Penutup & Naskah Final',
                'description' => 'Penutup dan naskah LED final yang merangkai bagian awal hingga Bab III.',
                'sort_order' => 12,
                'requirements' => [
                    ['III.1 Naskah Utuh LED', 'Naskah final yang memuat bagian awal, Bab I sampai Bab III, dan ringkasan eksekutif.'],
                ],
            ],
        ];

        foreach ($sections as $section) {
            $module = DB::table('modules')->where('name', $section['name'])->first();
            $moduleValues = [
                'description' => $section['description'],
                'sort_order' => $section['sort_order'],
                'updated_at' => $now,
            ];

            if ($module) {
                DB::table('modules')->where('id', $module->id)->update($moduleValues);
                $moduleId = $module->id;
            } else {
                $moduleId = DB::table('modules')->insertGetId([
                    'name' => $section['name'],
                    ...$moduleValues,
                    'created_at' => $now,
                ]);
            }

            foreach ($section['requirements'] as $index => [$title, $description]) {
                DB::table('requirements')->updateOrInsert(
                    ['module_id' => $moduleId, 'title' => $title],
                    [
                        'description' => $description,
                        'input_type' => 'document',
                        'table_code' => null,
                        'sort_order' => $index + 1,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        // Keep checklist rows so rolling back code cannot remove submitted LED documents.
    }
};
