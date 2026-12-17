<?php

namespace App\Support;

class LedInstrumentCatalog
{
    public static function sections(): array
    {
        return [
            [
                'name' => 'I. Pendahuluan',
                'legacy_name' => 'BAB I: Pendahuluan',
                'description' => 'Dasar penyusunan, tim penyusun dan tanggung jawabnya, serta mekanisme kerja penyusunan LED.',
                'sort_order' => 1,
                'requirements' => [
                    [
                        'title' => 'A. Dasar Penyusunan',
                        'legacy_title' => 'I.A Dasar Penyusunan',
                        'description' => 'Jelaskan kebijakan penyusunan evaluasi diri dan keterkaitannya dengan rencana pengembangan UPPS.',
                    ],
                    [
                        'title' => 'B. Tim Penyusun dan Tanggung Jawabnya',
                        'legacy_title' => 'I.B Tim Penyusun & Tanggung Jawab',
                        'description' => 'Jelaskan penugasan formal, susunan tim, pembagian tugas, dan tanggung jawab penyusunan LED.',
                    ],
                    [
                        'title' => 'C. Mekanisme Kerja Penyusunan LED',
                        'legacy_title' => 'I.C Mekanisme Kerja Penyusunan',
                        'description' => 'Jelaskan tahapan pengumpulan, verifikasi dan validasi data, analisis, penetapan strategi, rencana pengembangan, serta program kerja dan anggaran.',
                    ],
                ],
            ],
            [
                'name' => 'II.A: Kondisi Eksternal',
                'legacy_name' => 'BAB II.A: Kondisi Eksternal',
                'description' => 'Analisis lingkungan makro dan mikro, didukung data yang relevan, untuk merumuskan peluang dan ancaman bagi UPPS dan program studi.',
                'sort_order' => 2,
                'requirements' => [
                    [
                        'title' => 'A.1 Lingkungan Makro',
                        'legacy_title' => 'II.A.1 Lingkungan Makro',
                        'description' => 'Analisis lingkungan makro yang relevan bagi perkembangan UPPS dan program studi.',
                    ],
                    [
                        'title' => 'A.2 Lingkungan Mikro dan Data Sekunder',
                        'legacy_title' => 'II.A.2 Lingkungan Mikro & Data Sekunder',
                        'description' => 'Analisis lingkungan mikro dengan dukungan data sekunder dan sumber yang dapat diverifikasi.',
                    ],
                    [
                        'title' => 'A.3 Peluang dan Ancaman',
                        'legacy_title' => 'II.A.3 Identifikasi Peluang & Ancaman',
                        'description' => 'Simpulkan peluang yang dapat dimanfaatkan dan ancaman yang perlu diantisipasi dalam pengembangan program studi.',
                    ],
                ],
            ],
            [
                'name' => 'II.B: Profil Unit Pengelola Program Studi',
                'legacy_name' => 'BAB II.B: Profil UPPS & PS',
                'description' => 'Profil ringkas UPPS dan program studi yang diakreditasi, mencakup delapan aspek sesuai panduan LED.',
                'sort_order' => 3,
                'requirements' => [
                    [
                        'title' => 'B.1 Sejarah Unit Pengelola Program Studi',
                        'legacy_title' => 'II.B.1 Sejarah UPPS & PS',
                        'description' => 'Ringkasan sejarah pendirian dan perkembangan UPPS serta program studi yang diakreditasi.',
                    ],
                    [
                        'title' => 'B.2 Visi, Misi, Tujuan, Strategi, dan Tata Nilai',
                        'legacy_title' => 'II.B.2 VMTS, Tata Nilai & Visi Keilmuan',
                        'description' => 'Jelaskan VMTS dan tata nilai UPPS/program studi, termasuk visi keilmuan yang menjadi ciri khas program studi.',
                    ],
                    [
                        'title' => 'B.3 Organisasi dan Tata Kerja',
                        'legacy_title' => 'II.B.3 Organisasi & Tata Kerja (SOTK)',
                        'description' => 'Jelaskan dokumen organisasi, tata kerja, struktur, tata kelola, tugas pokok, dan fungsi UPPS serta program studi.',
                    ],
                    [
                        'title' => 'B.4 Mahasiswa dan Lulusan',
                        'legacy_title' => 'II.B.4 Mahasiswa & Lulusan',
                        'description' => 'Ringkas jumlah dan kualitas mahasiswa, layanan, prestasi akademik/nonakademik, serta kondisi lulusan.',
                    ],
                    [
                        'title' => 'B.5 Dosen dan Tenaga Kependidikan',
                        'legacy_title' => 'II.B.5 Dosen (DTPR) & Tenaga Kependidikan',
                        'description' => 'Jelaskan jumlah, kualifikasi, kecukupan, kinerja, dan prestasi dosen serta tenaga kependidikan.',
                    ],
                    [
                        'title' => 'B.6 Keuangan, Sarana, dan Prasarana',
                        'legacy_title' => 'II.B.6 Keuangan, Sarana & Prasarana',
                        'description' => 'Jelaskan kecukupan, kelayakan, kualitas, dan aksesibilitas sumber daya keuangan, sarana, serta prasarana.',
                    ],
                    [
                        'title' => 'B.7 Sistem Penjaminan Mutu',
                        'legacy_title' => 'II.B.7 Sistem Penjaminan Mutu (SPMI)',
                        'description' => 'Jelaskan implementasi SPMI, perangkat, pelaporan, tindak lanjut, dan pengakuan mutu eksternal yang relevan.',
                    ],
                    [
                        'title' => 'B.8 Kinerja Unit Pengelola Program Studi dan Program Studi yang Diakreditasi',
                        'legacy_title' => 'II.B.8 Kinerja Unggulan UPPS & PS',
                        'description' => 'Jelaskan kinerja Unit Pengelola Program Studi dan program studi yang diakreditasi, termasuk capaian utama, analisis kekuatan, kelemahan, peluang, ancaman, serta kelayakan pengembangan.',
                    ],
                ],
            ],
            self::criterion(
                'C.1: Budaya Mutu',
                'Kriteria 1: Budaya Mutu',
                4,
                'Evaluasi tata kelola dan fungsi SPMI untuk membangun budaya mutu yang baik pada UPPS dan program studi.',
                [
                    '1.1 [PENETAPAN]' => [
                        'legacy_title' => '1.1 [PENETAPAN] Sistem Tata Kelola & Fungsi SPMI',
                        'points' => [
                            ['A', 'Kebijakan dan standar sistem tata kelola', 'Dokumen kebijakan, standar, indikator, dan SOP tata kelola pada ranah akademik, keuangan, SDM, serta bidang terkait.'],
                            ['B', 'Kebijakan dan standar fungsi SPMI', 'Dokumen kebijakan, standar, indikator, dan kecukupan SDM yang menjalankan fungsi SPMI.'],
                        ],
                    ],
                    '1.2 [PELAKSANAAN]' => [
                        'legacy_title' => '1.2 [PELAKSANAAN] Penerapan Tata Kelola & Kegiatan SPMI',
                        'points' => [
                            ['A', 'Pelaksanaan sistem tata kelola', 'Bukti pelaksanaan tata kelola dan SOP pada kegiatan akademik, keuangan, SDM, dan bidang terkait.'],
                            ['B', 'Pelaksanaan fungsi SPMI', 'Bukti kegiatan SPMI dan keterlibatan SDM yang kompeten pada tingkat UPPS atau perguruan tinggi.'],
                        ],
                    ],
                    '1.3 [EVALUASI]' => [
                        'legacy_title' => '1.3 [EVALUASI] Evaluasi Standar Tata Kelola & SPMI',
                        'points' => [
                            ['A', 'Evaluasi sistem tata kelola', 'Evaluasi berkala atas capaian standar dan indikator tata kelola, termasuk faktor pendukung, kendala, dan akar masalah.'],
                            ['B', 'Evaluasi fungsi SPMI', 'Evaluasi berkala atas pelaksanaan fungsi SPMI dan hasil survei kepuasan pemangku kepentingan terkait.'],
                        ],
                    ],
                    '1.4 [PENGENDALIAN]' => [
                        'legacy_title' => '1.4 [PENGENDALIAN] Tindak Lanjut & Akar Masalah Tata Kelola',
                        'points' => [
                            ['A', 'Tindak lanjut evaluasi tata kelola', 'Tindak lanjut atau rekomendasi atas hasil evaluasi sistem tata kelola dan akar masalah yang ditemukan.'],
                            ['B', 'Tindak lanjut evaluasi SPMI', 'Tindak lanjut atas hasil evaluasi fungsi SPMI dan kompetensi SDM pelaksananya.'],
                        ],
                    ],
                    '1.5 [PENINGKATAN]' => [
                        'legacy_title' => '1.5 [PENINGKATAN] Optimalisasi Budaya Mutu Berkelanjutan',
                        'points' => [
                            ['A', 'Peningkatan sistem tata kelola', 'Peningkatan atau optimalisasi standar dan indikator tata kelola berdasarkan hasil evaluasi.'],
                            ['B', 'Peningkatan fungsi SPMI', 'Peningkatan fungsi SPMI dan kompetensi SDM untuk menjaga budaya mutu berkelanjutan.'],
                        ],
                    ],
                ]
            ),
            self::criterion(
                'C.2: Relevansi Pendidikan',
                'Kriteria 2: Relevansi Pendidikan',
                5,
                'Evaluasi relevansi pendidikan pada sarana-prasarana, DTPR, pembiayaan, mahasiswa, OBE, fleksibilitas pembelajaran, dan kompetensi lulusan.',
                [
                    '2.1 [PENETAPAN]' => [
                        'legacy_title' => '2.1 [PENETAPAN] Kurikulum OBE, Sarpras Pendidikan & Standar PMB',
                        'points' => self::educationPoints(),
                    ],
                    '2.2 [PELAKSANAAN]' => [
                        'legacy_title' => '2.2 [PELAKSANAAN] Pelaksanaan OBE & Fleksibilitas Pembelajaran',
                        'points' => self::educationPoints(),
                    ],
                    '2.3 [EVALUASI]' => [
                        'legacy_title' => '2.3 [EVALUASI] Evaluasi Capaian Pembelajaran & Kepuasan Mahasiswa',
                        'points' => self::educationPoints(),
                    ],
                    '2.4 [PENGENDALIAN]' => [
                        'legacy_title' => '2.4 [PENGENDALIAN] Tindak Lanjut Perbaikan Pembelajaran',
                        'points' => self::educationPoints(),
                    ],
                    '2.5 [PENINGKATAN]' => [
                        'legacy_title' => '2.5 [PENINGKATAN] Optimalisasi Kurikulum & Pembelajaran',
                        'points' => self::educationPoints(),
                    ],
                ]
            ),
            self::criterion(
                'C.3: Relevansi Penelitian',
                'Kriteria 3: Relevansi Penelitian',
                6,
                'Evaluasi relevansi penelitian pada sarana, pembiayaan, peta jalan, keterlibatan mahasiswa, kerja sama, luaran, dan keberlanjutan.',
                [
                    '3.1 [PENETAPAN]' => [
                        'legacy_title' => '3.1 [PENETAPAN] Kebijakan Roadmap & Standar Penelitian',
                        'points' => self::researchPoints(),
                    ],
                    '3.2 [PELAKSANAAN]' => [
                        'legacy_title' => '3.2 [PELAKSANAAN] Pelaksanaan Riset & Kerjasama Penelitian',
                        'points' => self::researchPoints(),
                    ],
                    '3.3 [EVALUASI]' => [
                        'legacy_title' => '3.3 [EVALUASI] Evaluasi Capaian Penelitian & Survei Layanan',
                        'points' => self::researchPoints(),
                    ],
                    '3.4 [PENGENDALIAN]' => [
                        'legacy_title' => '3.4 [PENGENDALIAN] Tindak Lanjut Akar Masalah Penelitian',
                        'points' => self::researchPoints(),
                    ],
                    '3.5 [PENINGKATAN]' => [
                        'legacy_title' => '3.5 [PENINGKATAN] Keberlanjutan & Optimalisasi Mutu Riset',
                        'points' => self::researchPoints(),
                    ],
                ]
            ),
            self::criterion(
                'C.4: Relevansi Pengabdian kepada Masyarakat',
                'Kriteria 4: Relevansi Pengabdian kepada Masyarakat',
                7,
                'Evaluasi relevansi PkM pada sarana, pembiayaan, peta jalan, keterlibatan mahasiswa, kerja sama, luaran, dan keberlanjutan.',
                [
                    '4.1 [PENETAPAN]' => [
                        'legacy_title' => '4.1 [PENETAPAN] Kebijakan Roadmap & Standar PkM',
                        'points' => self::communityServicePoints(),
                    ],
                    '4.2 [PELAKSANAAN]' => [
                        'legacy_title' => '4.2 [PELAKSANAAN] Pelaksanaan PkM & Diseminasi Teknologi',
                        'points' => self::communityServicePoints(),
                    ],
                    '4.3 [EVALUASI]' => [
                        'legacy_title' => '4.3 [EVALUASI] Evaluasi Ketercapaian PkM & Kepuasan Mitra',
                        'points' => self::communityServicePoints(),
                    ],
                    '4.4 [PENGENDALIAN]' => [
                        'legacy_title' => '4.4 [PENGENDALIAN] Tindak Lanjut Evaluasi PkM',
                        'points' => self::communityServicePoints(),
                    ],
                    '4.5 [PENINGKATAN]' => [
                        'legacy_title' => '4.5 [PENINGKATAN] Keberlanjutan & Optimalisasi Program PkM',
                        'points' => self::communityServicePoints(),
                    ],
                ]
            ),
            self::criterion(
                'C.5: Akuntabilitas',
                'Kriteria 5: Akuntabilitas',
                8,
                'Evaluasi tata kelola yang otonom, transparan, dan akuntabel serta pemenuhan tugas, sarana-prasarana, dan SDM.',
                [
                    '5.1 [PENETAPAN]' => [
                        'legacy_title' => '5.1 [PENETAPAN] Standar Tata Kelola Otonom & Transparan',
                        'points' => self::accountabilityPoints(),
                    ],
                    '5.2 [PELAKSANAAN]' => [
                        'legacy_title' => '5.2 [PELAKSANAAN] Penerapan Tata Kelola & Sistem Informasi',
                        'points' => self::accountabilityPoints(),
                    ],
                    '5.3 [EVALUASI]' => [
                        'legacy_title' => '5.3 [EVALUASI] Evaluasi Efektivitas Tata Kelola & Audit Mutu',
                        'points' => self::accountabilityPoints(),
                    ],
                    '5.4 [PENGENDALIAN]' => [
                        'legacy_title' => '5.4 [PENGENDALIAN] Tindak Lanjut Temuan Tata Kelola',
                        'points' => self::accountabilityPoints(),
                    ],
                    '5.5 [PENINGKATAN]' => [
                        'legacy_title' => '5.5 [PENINGKATAN] Optimalisasi Tata Kelola Terintegrasi',
                        'points' => self::accountabilityPoints(),
                    ],
                ]
            ),
            self::criterion(
                'C.6: Diferensiasi Misi',
                'Kriteria 6: Diferensiasi Misi',
                9,
                'Evaluasi penetapan, pelaksanaan, evaluasi, pengendalian, dan peningkatan VMTS serta ciri khas keilmuan program studi.',
                [
                    '6.1 [PENETAPAN]' => [
                        'legacy_title' => '6.1 [PENETAPAN] VMTS & Ciri Khas Keilmuan Program Studi',
                        'points' => [['', 'VMTS dan ciri khas keilmuan', 'Jelaskan VMTS, rencana strategis, serta ciri khas keilmuan yang selaras dengan kebutuhan masyarakat dan DUDIKA.']],
                    ],
                    '6.2 [PELAKSANAAN]' => [
                        'legacy_title' => '6.2 [PELAKSANAAN] Implementasi Diferensiasi Misi Tridarma',
                        'points' => [['', 'Implementasi diferensiasi misi', 'Jelaskan pelaksanaan tridarma yang menggambarkan ciri khas keilmuan dan rekognisi/apresiasi pemangku kepentingan.']],
                    ],
                    '6.3 [EVALUASI]' => [
                        'legacy_title' => '6.3 [EVALUASI] Evaluasi Pemahaman & Ketercapaian VMTS',
                        'points' => [['', 'Evaluasi VMTS dan ciri khas keilmuan', 'Evaluasi pemahaman dan ketercapaian VMTS, faktor pendukung/penghambat, serta kepuasan pemangku kepentingan.']],
                    ],
                    '6.4 [PENGENDALIAN]' => [
                        'legacy_title' => '6.4 [PENGENDALIAN] Tindak Lanjut Kesesuaian Visi Keilmuan',
                        'points' => [['', 'Tindak lanjut evaluasi VMTS', 'Jelaskan tindak lanjut hasil evaluasi, termasuk akar masalah dan rekomendasi perbaikan.']],
                    ],
                    '6.5 [PENINGKATAN]' => [
                        'legacy_title' => '6.5 [PENINGKATAN] Penguatan Keunggulan Kompetitif Keilmuan',
                        'points' => [['', 'Peningkatan diferensiasi misi', 'Jelaskan peningkatan berkelanjutan VMTS dan keunggulan kompetitif keilmuan program studi.']],
                    ],
                ]
            ),
            [
                'name' => 'D. Suplemen Program Studi',
                'legacy_name' => 'Suplemen Program Studi: Sarjana Terapan',
                'description' => 'Lengkapi hanya materi suplemen yang sesuai bidang program studi: Sistem Informasi, Teknologi Informasi, Ilmu Komputer/Informatika, Sistem Komputer, Rekayasa Perangkat Lunak, atau Sains Data.',
                'sort_order' => 10,
                'requirements' => [
                    [
                        'title' => 'D.1 Mata Kuliah Inti/Khas Bidang Program Studi',
                        'legacy_title' => 'D.1 Mata Kuliah Inti / Khas Bidang Program Studi',
                        'description' => 'Jelaskan mata kuliah inti/khas sesuai bidang, disertai RPS dan bukti pemetaan kurikulum yang relevan.',
                    ],
                    [
                        'title' => 'D.2 Mata Kuliah Domain Spesifik dan Lingkungan Keilmuan',
                        'legacy_title' => 'D.2 Mata Kuliah Domain Spesifik & Lingkungan Keilmuan',
                        'description' => 'Jelaskan domain spesifik sesuai bidang program studi; cakupannya dapat berupa domain sistem informasi, teknologi informasi, pengembangan perangkat lunak, praktikum sistem komputer, atau siklus hidup sains data.',
                    ],
                    [
                        'title' => 'D.3 Matematika dan Ilmu Dasar yang Relevan',
                        'legacy_title' => 'D.3 Mata Kuliah Matematika & Ilmu Dasar Terkait',
                        'description' => 'Jelaskan mata kuliah matematika dan ilmu dasar yang relevan dengan bidang program studi, disertai RPS.',
                    ],
                    [
                        'title' => 'D.4 Proyek Utama (Capstone Project)',
                        'legacy_title' => 'D.4 Proyek Utama (Capstone Project)',
                        'description' => 'Jelaskan integrasi kompetensi dalam proyek utama yang relevan dengan bidang program studi, disertai panduan dan laporan proyek.',
                    ],
                ],
            ],
            [
                'name' => 'E. Penutup',
                'legacy_name' => 'BAB III: Penutup & Naskah Final',
                'description' => 'Simpulan akhir dari Laporan Evaluasi Diri.',
                'sort_order' => 11,
                'requirements' => [
                    [
                        'title' => 'E. Penutup',
                        'legacy_title' => 'III.1 Naskah Utuh LED',
                        'description' => 'Sampaikan simpulan akhir yang merangkum hasil evaluasi diri dan arah pengembangan program studi.',
                    ],
                ],
            ],
        ];
    }

    private static function criterion(
        string $name,
        string $legacyName,
        int $sortOrder,
        string $description,
        array $stages
    ): array {
        $requirements = [];

        foreach ($stages as $stage => $stageData) {
            foreach ($stageData['points'] as $index => [$letter, $title, $pointDescription]) {
                $suffix = $letter === '' ? '' : $letter.'. ';
                $requirements[] = [
                    'title' => $stage.' '.$suffix.$title,
                    'legacy_title' => $index === 0 ? $stageData['legacy_title'] : null,
                    'description' => $pointDescription,
                ];
            }
        }

        return [
            'name' => $name,
            'legacy_name' => $legacyName,
            'description' => $description,
            'sort_order' => $sortOrder,
            'requirements' => $requirements,
        ];
    }

    private static function educationPoints(): array
    {
        return [
            ['A', 'Sarana, DTPR, pembiayaan, dan penerimaan mahasiswa', 'Bahas sarana-prasarana, DTPR, pembiayaan pendidikan, penerimaan mahasiswa baru, afirmasi, dan kebutuhan khusus.'],
            ['B', 'Kurikulum OBE dan capaian pembelajaran', 'Bahas penerapan OBE, CPL, kompetensi lulusan, keterlibatan pemangku kepentingan, dan kesesuaian kurikulum.'],
            ['C', 'Fleksibilitas proses pembelajaran', 'Bahas micro-credential, RPL, pembelajaran lintas program, magang, CBL/PBL, dan praktik yang relevan.'],
            ['D', 'Prestasi mahasiswa dan kompetensi lulusan', 'Bahas prestasi mahasiswa, kompetensi lulusan, rekognisi, kesesuaian bidang kerja, dan sebaran kerja lulusan.'],
        ];
    }

    private static function researchPoints(): array
    {
        return [
            ['A', 'Sarana, pembiayaan, peta jalan, dan pengembangan DTPR', 'Bahas sarana-prasarana, pendanaan, peta jalan penelitian, pengembangan DTPR, dan teknologi tepat guna.'],
            ['B', 'Pelaksanaan peta jalan dan keterlibatan mahasiswa', 'Bahas konsistensi kegiatan dengan peta jalan serta keterlibatan mahasiswa sesuai visi perguruan tinggi dan kebutuhan pemangku kepentingan.'],
            ['C', 'Hibah, kerja sama, luaran, HKI, dan keberlanjutan', 'Bahas hibah dan kerja sama penelitian, publikasi/produk, perolehan HKI, serta keberlanjutan kegiatan.'],
        ];
    }

    private static function communityServicePoints(): array
    {
        return [
            ['A', 'Sarana, pembiayaan, peta jalan, dan kompetensi DTPR', 'Bahas sarana-prasarana, pendanaan, peta jalan PkM, pengembangan DTPR, dan teknologi tepat guna yang diadopsi masyarakat.'],
            ['B', 'Pelaksanaan peta jalan dan keterlibatan mahasiswa', 'Bahas konsistensi kegiatan dengan peta jalan serta keterlibatan mahasiswa sesuai visi perguruan tinggi, UPPS, dan kebutuhan masyarakat/DUDIKA.'],
            ['C', 'Luaran, diseminasi, kerja sama, HKI, dan keberlanjutan', 'Bahas luaran dan diseminasi PkM, kerja sama, perolehan HKI, serta keberlanjutan kegiatan.'],
        ];
    }

    private static function accountabilityPoints(): array
    {
        return [
            ['A', 'Tata kelola otonom, transparan, dan akuntabel', 'Bahas tata kelola yang otonom, transparan, akuntabel, serta dukungan kapasitas sarana-prasarana dan SDM.'],
            ['B', 'Audit pemenuhan tugas dan dukungan sumber daya', 'Bahas audit pemenuhan tugas pokok dan fungsi, kecukupan sarana-prasarana, serta kompetensi SDM.'],
        ];
    }
}
