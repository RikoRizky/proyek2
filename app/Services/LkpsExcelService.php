<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LkpsExcelService
{
    /**
     * Centralized Schema Registry for official LAM INFOKOM Tables with multi-level merged headers.
     */
    public static function getTableSchema(string $tableCode): ?array
    {
        $schemas = [
            '1.A.1' => [
                'leaf_headers' => ['Unit Kerja', 'Nama Ketua', 'Periode Jabatan', 'Pendidikan Terakhir', 'Jabatan Fungsional', 'Tugas Pokok & Fungsi'],
                'has_total' => false,
                'note' => 'Data yang ditulis dalam tabel ini termasuk Unit Penjaminan Mutu.',
                'default_rows' => [
                    ['cells' => ['', '', '', '', '', '']],
                    ['cells' => ['', '', '', '', '', '']],
                    ['cells' => ['', '', '', '', '', '']],
                    ['cells' => ['', '', '', '', '', '']],
                    ['cells' => ['', '', '', '', '', '']],
                ],
            ],
            '1.A.2' => [
                'leaf_headers' => ['Sumber Pendanaan', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'has_total' => false,
                'total_label_col' => 0,
                'sum_cols' => [1, 2, 3],
                'note' => 'Data ditulis dalam jutaan rupiah.',
                'default_rows' => [
                    ['cells' => ['Mahasiswa (SPP)', '0', '0', '0', '']],
                    ['cells' => ['Yayasan', '0', '0', '0', '']],
                    ['cells' => ['PTN/PTS Lain', '0', '0', '0', '']],
                    ['cells' => ['Pemerintah (Pusat/Daerah)', '0', '0', '0', '']],
                    ['cells' => ['Industri/Masyarakat', '0', '0', '0', '']],
                    ['cells' => ['Lainnya', '0', '0', '0', '']],
                ],
            ],
            '1.A.3' => [
                'leaf_headers' => ['Penggunaan Dana', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'has_total' => false,
                'total_label_col' => 0,
                'sum_cols' => [1, 2, 3],
                'note' => 'Data ditulis dalam jutaan rupiah.',
                'default_rows' => [
                    ['cells' => ['Pendidikan', '0', '0', '0', '']],
                    ['cells' => ['Penelitian', '0', '0', '0', '']],
                    ['cells' => ['PKM', '0', '0', '0', '']],
                    ['cells' => ['Investasi Prasarana', '0', '0', '0', '']],
                    ['cells' => ['Investasi Sarana', '0', '0', '0', '']],
                    ['cells' => ['Investasi SDM', '0', '0', '0', '']],
                    ['cells' => ['Lainnya', '0', '0', '0', '']],
                ],
            ],
            '1.A.4' => [
                'header_rows' => [
                    [
                        ['label' => 'No.', 'rowspan' => 2, 'colIdx' => 0, 'width' => '50px'],
                        ['label' => 'Nama DTPR', 'rowspan' => 2, 'colIdx' => 1, 'width' => '220px'],
                        ['label' => 'SKS Pengajaran¹) Pada', 'colspan' => 3, 'colIdx' => 2],
                        ['label' => 'SKS Penelitian²)', 'rowspan' => 2, 'colIdx' => 5, 'width' => '130px'],
                        ['label' => 'SKS Pengabdian kepada Masyarakat²)', 'rowspan' => 2, 'colIdx' => 6, 'width' => '150px'],
                        ['label' => 'SKS Manajemen³)', 'colspan' => 2, 'colIdx' => 7],
                        ['label' => 'Total SKS', 'rowspan' => 2, 'colIdx' => 9, 'width' => '110px'],
                    ],
                    [
                        ['label' => 'PS Sendiri', 'colIdx' => 2, 'width' => '110px'],
                        ['label' => 'PS Lain, PT Sendiri', 'colIdx' => 3, 'width' => '140px'],
                        ['label' => 'PT Lain', 'colIdx' => 4, 'width' => '110px'],
                        ['label' => 'PT Sendiri', 'colIdx' => 7, 'width' => '110px'],
                        ['label' => 'PT Lain', 'colIdx' => 8, 'width' => '110px'],
                    ],
                ],
                'leaf_headers' => ['No', 'Nama DTPR', 'SKS Pengajaran (PS Sendiri)', 'SKS Pengajaran (PS Lain PT Sendiri)', 'SKS Pengajaran (PT Lain)', 'SKS Penelitian', 'SKS Pengabdian (PkM)', 'SKS Manajemen (PT Sendiri)', 'SKS Manajemen (PT Lain)', 'Total SKS'],
                'has_total' => true,
                'has_average' => true,
                'total_label_col' => 1,
                'sum_cols' => [2, 3, 4, 5, 6, 7, 8, 9],
                'note' => '1) SKS pengajaran sama dengan sks mata kuliah yang diajarkan. 2) SKS penelitian dan pengabdian kepada masyarakat dihitung sesuai dengan peraturan yang berlaku di PT. 3) SKS manajemen dihitung sesuai jabatan.',
                'merges_excel' => ['A2:A3', 'B2:B3', 'C2:E2', 'F2:F3', 'G2:G3', 'H2:I2', 'J2:J3'],
            ],
            '1.A.5' => [
                'header_rows' => [
                    [
                        ['label' => 'No.', 'rowspan' => 2, 'colIdx' => 0, 'width' => '50px'],
                        ['label' => 'Jenis Tenaga Kependidikan', 'rowspan' => 2, 'colIdx' => 1, 'width' => '220px'],
                        ['label' => 'Jumlah Tenaga Kependidikan dengan Pendidikan Terakhir', 'colspan' => 8, 'colIdx' => 2],
                        ['label' => 'Unit Kerja', 'rowspan' => 2, 'colIdx' => 10, 'width' => '200px'],
                    ],
                    [
                        ['label' => 'S3', 'colIdx' => 2, 'width' => '75px'],
                        ['label' => 'S2', 'colIdx' => 3, 'width' => '75px'],
                        ['label' => 'S1', 'colIdx' => 4, 'width' => '75px'],
                        ['label' => 'D4', 'colIdx' => 5, 'width' => '75px'],
                        ['label' => 'D3', 'colIdx' => 6, 'width' => '75px'],
                        ['label' => 'D2', 'colIdx' => 7, 'width' => '75px'],
                        ['label' => 'D1', 'colIdx' => 8, 'width' => '75px'],
                        ['label' => 'SMA/SMK/MA', 'colIdx' => 9, 'width' => '110px'],
                    ],
                ],
                'leaf_headers' => ['No', 'Jenis Tenaga Kependidikan', 'S3', 'S2', 'S1', 'D4', 'D3', 'D2', 'D1', 'SMA/SMK/MA', 'Unit Kerja'],
                'default_rows' => [
                    ['cells' => ['1.', 'Pustakawan *)', '0', '0', '0', '0', '0', '0', '0', '0', '']],
                    ['cells' => ['2.', 'Laboran/Teknisi', '0', '0', '0', '0', '0', '0', '0', '0', '']],
                    ['cells' => ['3.', 'Administrasi', '0', '0', '0', '0', '0', '0', '0', '0', '']],
                    ['cells' => ['4.', 'Lainnya', '0', '0', '0', '0', '0', '0', '0', '0', '']],
                ],
                'has_total' => true,
                'total_label_col' => 1,
                'sum_cols' => [2, 3, 4, 5, 6, 7, 8, 9],
                'note' => '*) Pustakawan adalah staf perpustakaan yang memiliki ijazah atau sertifikat kompetensi pada bidang ilmu perpustakaan.',
                'merges_excel' => ['A2:A3', 'B2:B3', 'C2:J2', 'K2:K3'],
            ],
            '1.B' => [
                'header_rows' => [
                    [
                        ['label' => 'Unit SPMI', 'rowspan' => 2, 'colIdx' => 0, 'width' => '120px'],
                        ['label' => 'Nama Unit SPMI', 'rowspan' => 2, 'colIdx' => 1, 'width' => '200px'],
                        ['label' => 'Dokumen SPMI', 'rowspan' => 2, 'colIdx' => 2, 'width' => '220px'],
                        ['label' => 'Jumlah Auditor Mutu Internal', 'colspan' => 2, 'colIdx' => 3],
                        ['label' => 'Frekuensi audit/monev per tahun', 'rowspan' => 2, 'colIdx' => 5, 'width' => '160px'],
                        ['label' => 'Bukti Certified Auditor', 'rowspan' => 2, 'colIdx' => 6, 'width' => '180px'],
                        ['label' => 'Laporan Audit', 'rowspan' => 2, 'colIdx' => 7, 'width' => '180px'],
                    ],
                    [
                        ['label' => 'Certified', 'colIdx' => 3, 'width' => '110px'],
                        ['label' => 'Non Certified', 'colIdx' => 4, 'width' => '130px'],
                    ],
                ],
                'leaf_headers' => ['Unit SPMI', 'Nama Unit SPMI', 'Dokumen SPMI', 'Auditor Certified', 'Auditor Non-Certified', 'Frekuensi Audit/Tahun', 'Bukti Certified', 'Laporan Audit'],
                'default_rows' => [
                    ['cells' => ['PT', '', '', '', '', '', '', '']],
                    ['cells' => ['UPPS', '', '', '', '', '', '', '']],
                ],
                'merges_excel' => ['A3:A4', 'B3:B4', 'C3:C4', 'D3:E3', 'F3:F4', 'G3:G4', 'H3:H4'],
            ],
            '2.A.1' => [
                'header_rows' => [
                    [
                        ['label' => 'TS', 'rowspan' => 3, 'colIdx' => 0, 'width' => '90px'],
                        ['label' => 'Daya Tampung', 'rowspan' => 3, 'colIdx' => 1, 'width' => '120px'],
                        ['label' => 'Jumlah Calon Mahasiswa', 'colspan' => 3, 'rowspan' => 1, 'colIdx' => 2],
                        ['label' => 'Jumlah Mahasiswa Baru', 'colspan' => 6, 'rowspan' => 1, 'colIdx' => 5],
                        ['label' => 'Jumlah Mahasiswa Aktif', 'colspan' => 6, 'rowspan' => 1, 'colIdx' => 11],
                    ],
                    [
                        ['label' => 'Pendaftar', 'rowspan' => 2, 'colIdx' => 2, 'width' => '110px'],
                        ['label' => 'Pendaftar Afirmasi', 'rowspan' => 2, 'colIdx' => 3, 'width' => '130px'],
                        ['label' => 'Pendaftar Kebutuhan Khusus', 'rowspan' => 2, 'colIdx' => 4, 'width' => '160px'],
                        ['label' => 'Reguler', 'colspan' => 3, 'rowspan' => 1, 'colIdx' => 5],
                        ['label' => 'RPL', 'colspan' => 3, 'rowspan' => 1, 'colIdx' => 8],
                        ['label' => 'Reguler', 'colspan' => 3, 'rowspan' => 1, 'colIdx' => 11],
                        ['label' => 'RPL', 'colspan' => 3, 'rowspan' => 1, 'colIdx' => 14],
                    ],
                    [
                        ['label' => 'Diterima', 'colIdx' => 5, 'width' => '110px'],
                        ['label' => 'Afirmasi', 'colIdx' => 6, 'width' => '110px'],
                        ['label' => 'Kebutuhan Khusus', 'colIdx' => 7, 'width' => '140px'],
                        ['label' => 'Diterima', 'colIdx' => 8, 'width' => '110px'],
                        ['label' => 'Afirmasi', 'colIdx' => 9, 'width' => '110px'],
                        ['label' => 'Kebutuhan Khusus', 'colIdx' => 10, 'width' => '140px'],
                        ['label' => 'Diterima', 'colIdx' => 11, 'width' => '110px'],
                        ['label' => 'Afirmasi', 'colIdx' => 12, 'width' => '110px'],
                        ['label' => 'Kebutuhan Khusus', 'colIdx' => 13, 'width' => '140px'],
                        ['label' => 'Diterima', 'colIdx' => 14, 'width' => '110px'],
                        ['label' => 'Afirmasi', 'colIdx' => 15, 'width' => '110px'],
                        ['label' => 'Kebutuhan Khusus', 'colIdx' => 16, 'width' => '140px'],
                    ],
                ],
                'leaf_headers' => [
                    'TS', 'Daya Tampung', 'Pendaftar', 'Pendaftar Afirmasi', 'Pendaftar Kebutuhan Khusus',
                    'Diterima', 'Afirmasi', 'Kebutuhan Khusus',
                    'Diterima', 'Afirmasi', 'Kebutuhan Khusus',
                    'Diterima', 'Afirmasi', 'Kebutuhan Khusus',
                    'Diterima', 'Afirmasi', 'Kebutuhan Khusus',
                ],
                'default_rows' => [
                    ['cells' => ['TS-3', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '']],
                    ['cells' => ['TS-2', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '']],
                    ['cells' => ['TS-1', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '']],
                    ['cells' => ['TS', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '']],
                ],
                'has_total' => true,
                'total_label_col' => 0,
                'sum_cols' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16],
                'note' => "1. Mahasiswa (baru/aktif) transfer adalah mahasiswa pindahan/alih jenjang dari PS dalam institusi sendiri atau institusi lain.\n2. RPL (Rekognisi Pembelajaran Lampau) yang dimaksud adalah RPL tipe A-1 berupa rekognisi dari pendidikan formal.",
            ],
            '2.B.5' => [
                'header_rows' => [
                    [
                        ['label' => 'Tahun Lulus', 'rowspan' => 2, 'colIdx' => 0, 'width' => '110px'],
                        ['label' => 'Jumlah Lulusan', 'rowspan' => 2, 'colIdx' => 1, 'width' => '120px'],
                        ['label' => 'Jumlah Lulusan yang Terlacak', 'rowspan' => 2, 'colIdx' => 2, 'width' => '160px'],
                        ['label' => 'Profesi Kerja Bidang Infokom', 'rowspan' => 2, 'colIdx' => 3, 'width' => '160px'],
                        ['label' => 'Profesi Kerja Bidang NON Infokom', 'rowspan' => 2, 'colIdx' => 4, 'width' => '170px'],
                        ['label' => 'Lingkup Tempat Kerja', 'colspan' => 3, 'colIdx' => 5],
                    ],
                    [
                        ['label' => 'Multinasional/Internasional', 'colIdx' => 5, 'width' => '180px'],
                        ['label' => 'Nasional', 'colIdx' => 6, 'width' => '120px'],
                        ['label' => 'Wirausaha', 'colIdx' => 7, 'width' => '120px'],
                    ],
                ],
                'leaf_headers' => ['Tahun Lulus', 'Jumlah Lulusan', 'Jumlah Terlacak', 'Profesi Infokom', 'Profesi Non-Infokom', 'Multinasional', 'Nasional', 'Wirausaha'],
                'default_rows' => [
                    ['cells' => ['TS-2', '', '', '', '', '', '', '']],
                    ['cells' => ['TS-1', '', '', '', '', '', '', '']],
                    ['cells' => ['TS', '', '', '', '', '', '', '']],
                ],
                'has_total' => true,
                'total_label_col' => 0,
                'sum_cols' => [1, 2, 3, 4, 5, 6, 7],
                'merges_excel' => ['A3:A4', 'B3:B4', 'C3:C4', 'D3:D4', 'E3:E4', 'F3:H3'],
            ],
            '2.B.6' => [
                'header_rows' => [
                    [
                        ['label' => 'No', 'rowspan' => 2, 'colIdx' => 0, 'width' => '50px'],
                        ['label' => 'Jenis Kemampuan', 'rowspan' => 2, 'colIdx' => 1, 'width' => '260px'],
                        ['label' => 'Tingkat Kepuasan Pengguna (%)', 'colspan' => 4, 'colIdx' => 2],
                        ['label' => 'Rencana Tindak Lanjut oleh UPPS/PS', 'rowspan' => 2, 'colIdx' => 6, 'width' => '260px'],
                    ],
                    [
                        ['label' => 'Sangat Baik', 'colIdx' => 2, 'width' => '110px'],
                        ['label' => 'Baik', 'colIdx' => 3, 'width' => '110px'],
                        ['label' => 'Cukup', 'colIdx' => 4, 'width' => '110px'],
                        ['label' => 'Kurang', 'colIdx' => 5, 'width' => '110px'],
                    ],
                ],
                'leaf_headers' => ['No', 'Jenis Kemampuan', 'Sangat Baik (%)', 'Baik (%)', 'Cukup (%)', 'Kurang (%)', 'Rencana Tindak Lanjut'],
                'default_rows' => [
                    ['cells' => ['1', 'Kerjasama Tim', '', '', '', '', '']],
                    ['cells' => ['2', 'Keahlian di Bidang Prodi', '', '', '', '', '']],
                    ['cells' => ['3', 'Kemampuan Berbahasa Asing (Inggris)', '', '', '', '', '']],
                    ['cells' => ['4', 'Kemampuan Berkomunikasi', '', '', '', '', '']],
                    ['cells' => ['5', 'Pengembangan Diri', '', '', '', '', '']],
                    ['cells' => ['6', 'Kepemimpinan', '', '', '', '', '']],
                    ['cells' => ['7', 'Etos Kerja', '', '', '', '', '']],
                ],
                'has_total' => true,
                'total_label_col' => 1,
                'sum_cols' => [2, 3, 4, 5],
                'merges_excel' => ['A2:A3', 'B2:B3', 'C2:F2', 'G2:G3'],
            ],
            '3.A.2' => [
                'header_rows' => [
                    [
                        ['label' => 'No', 'rowspan' => 2, 'colIdx' => 0, 'width' => '50px'],
                        ['label' => 'Nama DTPR (Ketua)', 'rowspan' => 2, 'colIdx' => 1, 'width' => '200px'],
                        ['label' => 'Judul Penelitian', 'rowspan' => 2, 'colIdx' => 2, 'width' => '260px'],
                        ['label' => 'Jumlah Mahasiswa yang Terlibat', 'rowspan' => 2, 'colIdx' => 3, 'width' => '150px'],
                        ['label' => 'Jenis Hibah Penelitian', 'rowspan' => 2, 'colIdx' => 4, 'width' => '160px'],
                        ['label' => 'Sumber', 'colspan' => 1, 'rowspan' => 1, 'colIdx' => 5, 'width' => '100px'],
                        ['label' => 'Durasi (tahun)', 'rowspan' => 2, 'colIdx' => 6, 'width' => '110px'],
                        ['label' => 'Pendanaan (Rp juta)', 'colspan' => 3, 'colIdx' => 7],
                        ['label' => 'Link Bukti', 'rowspan' => 2, 'colIdx' => 10, 'width' => '200px'],
                    ],
                    [
                        ['label' => 'L/N/I', 'colIdx' => 5, 'width' => '100px'],
                        ['label' => 'TS-2', 'colIdx' => 7, 'width' => '100px'],
                        ['label' => 'TS-1', 'colIdx' => 8, 'width' => '100px'],
                        ['label' => 'TS', 'colIdx' => 9, 'width' => '100px'],
                    ],
                ],
                'leaf_headers' => ['No', 'Nama DTPR (Ketua)', 'Judul Penelitian', 'Jumlah Mahasiswa yang Terlibat', 'Jenis Hibah Penelitian', 'Sumber (L/N/I)', 'Durasi (tahun)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'default_rows' => [
                    ['cells' => ['1', '', '', '', '', '', '', '', '', '', '']],
                    ['cells' => ['2', '', '', '', '', '', '', '', '', '', '']],
                    ['cells' => ['3', '', '', '', '', '', '', '', '', '', '']],
                    ['cells' => ['4', '', '', '', '', '', '', '', '', '', '']],
                ],
                'has_total' => true,
                'total_label' => 'Jumlah Dana',
                'total_label_col' => 6,
                'sum_cols' => [7, 8, 9],
                'note' => 'L: Lokal/Wilayah, N: Nasional, I : Internasional',
                'merges_excel' => ['A3:A4', 'B3:B4', 'C3:C4', 'D3:D4', 'E3:E4', 'G3:G4', 'H3:J3', 'K3:K4'],
            ],
            '4.A.2' => [
                'header_rows' => [
                    [
                        ['label' => 'No', 'rowspan' => 2, 'colIdx' => 0, 'width' => '50px'],
                        ['label' => 'Nama DTPR (Ketua PkM)', 'rowspan' => 2, 'colIdx' => 1, 'width' => '200px'],
                        ['label' => 'Judul PkM', 'rowspan' => 2, 'colIdx' => 2, 'width' => '260px'],
                        ['label' => 'Jumlah Mahasiswa yang Terlibat', 'rowspan' => 2, 'colIdx' => 3, 'width' => '150px'],
                        ['label' => 'Jenis Hibah PkM', 'rowspan' => 2, 'colIdx' => 4, 'width' => '160px'],
                        ['label' => 'Sumber Dana', 'colspan' => 1, 'rowspan' => 1, 'colIdx' => 5, 'width' => '100px'],
                        ['label' => 'Durasi (tahun)', 'rowspan' => 2, 'colIdx' => 6, 'width' => '110px'],
                        ['label' => 'Pendanaan (Rp Juta)', 'colspan' => 3, 'colIdx' => 7],
                        ['label' => 'Link Bukti', 'rowspan' => 2, 'colIdx' => 10, 'width' => '200px'],
                    ],
                    [
                        ['label' => 'L/N/I', 'colIdx' => 5, 'width' => '100px'],
                        ['label' => 'TS-2', 'colIdx' => 7, 'width' => '100px'],
                        ['label' => 'TS-1', 'colIdx' => 8, 'width' => '100px'],
                        ['label' => 'TS', 'colIdx' => 9, 'width' => '100px'],
                    ],
                ],
                'leaf_headers' => ['No', 'Nama DTPR (Ketua PkM)', 'Judul PkM', 'Jumlah Mahasiswa yang Terlibat', 'Jenis Hibah PkM', 'Sumber (L/N/I)', 'Durasi (tahun)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'default_rows' => [
                    ['cells' => ['1', '', '', '', '', '', '', '', '', '', '']],
                    ['cells' => ['2', '', '', '', '', '', '', '', '', '', '']],
                    ['cells' => ['3', '', '', '', '', '', '', '', '', '', '']],
                    ['cells' => ['4', '', '', '', '', '', '', '', '', '', '']],
                ],
                'has_total' => true,
                'total_label' => 'Jumlah Dana',
                'total_label_col' => 6,
                'sum_cols' => [7, 8, 9],
                'note' => 'L: Lokal/Wilayah, N: Nasional, I : Internasional',
                'merges_excel' => ['A3:A4', 'B3:B4', 'C3:C4', 'D3:D4', 'E3:E4', 'G3:G4', 'H3:J3', 'K3:K4'],
            ],
            '3.C.1' => [
                'header_rows' => [
                    [
                        ['label' => 'No', 'rowspan' => 2, 'colIdx' => 0, 'width' => '50px'],
                        ['label' => 'Judul Kerjasama', 'rowspan' => 2, 'colIdx' => 1, 'width' => '220px'],
                        ['label' => 'Mitra Kerja Sama', 'rowspan' => 2, 'colIdx' => 2, 'width' => '200px'],
                        ['label' => 'Sumber', 'colIdx' => 3, 'width' => '110px'],
                        ['label' => 'Durasi (Tahun)', 'rowspan' => 2, 'colIdx' => 4, 'width' => '110px'],
                        ['label' => 'Pendanaan (Rp Juta)', 'colspan' => 3, 'colIdx' => 5],
                        ['label' => 'Link Bukti', 'rowspan' => 2, 'colIdx' => 8, 'width' => '200px'],
                    ],
                    [
                        ['label' => 'L/N/I', 'colIdx' => 3, 'width' => '110px'],
                        ['label' => 'TS-2', 'colIdx' => 5, 'width' => '100px'],
                        ['label' => 'TS-1', 'colIdx' => 6, 'width' => '100px'],
                        ['label' => 'TS', 'colIdx' => 7, 'width' => '100px'],
                    ],
                ],
                'leaf_headers' => ['No', 'Judul Kerjasama', 'Mitra Kerja Sama', 'Sumber (L/N/I)', 'Durasi (Tahun)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'has_total' => true,
                'total_label' => 'Jumlah Dana',
                'total_label_col' => 4,
                'sum_cols' => [5, 6, 7],
                'note' => 'L: Lokal/Wilayah, N: Nasional, I : Internasional',
                'merges_excel' => ['A2:A3', 'B2:B3', 'C2:C3', 'E2:E3', 'F2:H2', 'I2:I3'],
            ],
            '4.C.1' => [
                'header_rows' => [
                    [
                        ['label' => 'No', 'rowspan' => 2, 'colIdx' => 0, 'width' => '50px'],
                        ['label' => 'Judul Kerjasama PkM', 'rowspan' => 2, 'colIdx' => 1, 'width' => '220px'],
                        ['label' => 'Mitra Kerja Sama', 'rowspan' => 2, 'colIdx' => 2, 'width' => '200px'],
                        ['label' => 'Sumber', 'colIdx' => 3, 'width' => '110px'],
                        ['label' => 'Durasi (Tahun)', 'rowspan' => 2, 'colIdx' => 4, 'width' => '110px'],
                        ['label' => 'Pendanaan (Rp Juta)', 'colspan' => 3, 'colIdx' => 5],
                        ['label' => 'Link Bukti', 'rowspan' => 2, 'colIdx' => 8, 'width' => '200px'],
                    ],
                    [
                        ['label' => 'L/N/I', 'colIdx' => 3, 'width' => '110px'],
                        ['label' => 'TS-2', 'colIdx' => 5, 'width' => '100px'],
                        ['label' => 'TS-1', 'colIdx' => 6, 'width' => '100px'],
                        ['label' => 'TS', 'colIdx' => 7, 'width' => '100px'],
                    ],
                ],
                'leaf_headers' => ['No', 'Judul Kerjasama PkM', 'Mitra Kerja Sama', 'Sumber (L/N/I)', 'Durasi (Tahun)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'has_total' => true,
                'total_label' => 'Jumlah Dana',
                'total_label_col' => 4,
                'sum_cols' => [5, 6, 7],
                'note' => 'L: Lokal/Wilayah, N: Nasional, I : Internasional',
                'merges_excel' => ['A2:A3', 'B2:B3', 'C2:C3', 'E2:E3', 'F2:H2', 'I2:I3'],
            ],
            '3.C.2' => [
                'header_rows' => [
                    [
                        ['label' => 'No', 'rowspan' => 2, 'colIdx' => 0, 'width' => '50px'],
                        ['label' => 'Nama DTPR', 'rowspan' => 2, 'colIdx' => 1, 'width' => '200px'],
                        ['label' => 'Judul Publikasi', 'rowspan' => 2, 'colIdx' => 2, 'width' => '260px'],
                        ['label' => 'Jenis Publikasi', 'rowspan' => 2, 'colIdx' => 3, 'width' => '150px'],
                        ['label' => 'Tahun Terbit (Beri tanda √)', 'colspan' => 3, 'colIdx' => 4],
                        ['label' => 'Link Bukti', 'rowspan' => 2, 'colIdx' => 7, 'width' => '200px'],
                    ],
                    [
                        ['label' => 'TS-2', 'colIdx' => 4, 'width' => '90px'],
                        ['label' => 'TS-1', 'colIdx' => 5, 'width' => '90px'],
                        ['label' => 'TS', 'colIdx' => 6, 'width' => '90px'],
                    ],
                ],
                'leaf_headers' => ['No', 'Nama DTPR', 'Judul Publikasi', 'Jenis Publikasi', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'has_total' => true,
                'total_label' => 'Jumlah Publikasi',
                'total_label_col' => 1,
                'sum_cols' => [4, 5, 6],
                'note' => '1. IB: Internasional Bereputasi, I: Internasional tidak Bereputasi. 2. S1: Jurnal Sinta 1, S2: Jurnal Sinta 2, S3: Jurnal Sinta 3, S4: Jurnal Sinta 4, T: Tidak Terakreditasi.',
                'merges_excel' => ['A2:A3', 'B2:B3', 'C2:C3', 'D2:D3', 'E2:G2', 'H2:H3'],
            ],
            '4.C.2' => [
                'leaf_headers' => ['No', 'Nama DTPR (Ketua)', 'Judul', 'Diseminasi Hasil PkM (L/N/I)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'has_total' => true,
                'total_label' => 'Jumlah Diseminasi Hasil PkM',
                'total_label_col' => 3,
                'sum_cols' => [4, 5, 6],
                'note' => 'L: Lokal/Wilayah, N: Nasional, I : Internasional',
            ],
            '3.C.3' => [
                'header_rows' => [
                    [
                        ['label' => 'No', 'rowspan' => 2, 'colIdx' => 0, 'width' => '50px'],
                        ['label' => 'Judul', 'rowspan' => 2, 'colIdx' => 1, 'width' => '240px'],
                        ['label' => 'Jenis HKI', 'rowspan' => 2, 'colIdx' => 2, 'width' => '150px'],
                        ['label' => 'Nama DTPR', 'rowspan' => 2, 'colIdx' => 3, 'width' => '200px'],
                        ['label' => 'Tahun Perolehan (Beri Tanda √)', 'colspan' => 3, 'colIdx' => 4],
                        ['label' => 'Link Bukti', 'rowspan' => 2, 'colIdx' => 7, 'width' => '200px'],
                    ],
                    [
                        ['label' => 'TS-2', 'colIdx' => 4, 'width' => '90px'],
                        ['label' => 'TS-1', 'colIdx' => 5, 'width' => '90px'],
                        ['label' => 'TS', 'colIdx' => 6, 'width' => '90px'],
                    ],
                ],
                'leaf_headers' => ['No', 'Judul', 'Jenis HKI', 'Nama DTPR', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'has_total' => true,
                'total_label' => 'Jumlah HKI',
                'total_label_col' => 1,
                'sum_cols' => [4, 5, 6],
                'merges_excel' => ['A2:A3', 'B2:B3', 'C2:C3', 'D2:D3', 'E2:G2', 'H2:H3'],
            ],
            '4.C.3' => [
                'header_rows' => [
                    [
                        ['label' => 'No', 'rowspan' => 2, 'colIdx' => 0, 'width' => '50px'],
                        ['label' => 'Judul PkM', 'rowspan' => 2, 'colIdx' => 1, 'width' => '240px'],
                        ['label' => 'Jenis HKI', 'rowspan' => 2, 'colIdx' => 2, 'width' => '150px'],
                        ['label' => 'Nama DTPR', 'rowspan' => 2, 'colIdx' => 3, 'width' => '200px'],
                        ['label' => 'Tahun Perolehan (Beri Tanda √)', 'colspan' => 3, 'colIdx' => 4],
                        ['label' => 'Link Bukti', 'rowspan' => 2, 'colIdx' => 7, 'width' => '200px'],
                    ],
                    [
                        ['label' => 'TS-2', 'colIdx' => 4, 'width' => '90px'],
                        ['label' => 'TS-1', 'colIdx' => 5, 'width' => '90px'],
                        ['label' => 'TS', 'colIdx' => 6, 'width' => '90px'],
                    ],
                ],
                'leaf_headers' => ['No', 'Judul PkM', 'Jenis HKI', 'Nama DTPR', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'has_total' => true,
                'total_label' => 'Jumlah HKI',
                'total_label_col' => 1,
                'sum_cols' => [4, 5, 6],
                'merges_excel' => ['A2:A3', 'B2:B3', 'C2:C3', 'D2:D3', 'E2:G2', 'H2:H3'],
            ],
            '2.A.2' => [
                'header_rows' => [
                    [
                        ['label' => 'Asal Mahasiswa', 'rowspan' => 2, 'colIdx' => 0, 'width' => '220px'],
                        ['label' => 'Jumlah Mahasiswa Baru', 'colspan' => 4, 'colIdx' => 1],
                    ],
                    [
                        ['label' => 'TS-2', 'colIdx' => 1, 'width' => '100px'],
                        ['label' => 'TS-1', 'colIdx' => 2, 'width' => '100px'],
                        ['label' => 'TS', 'colIdx' => 3, 'width' => '100px'],
                        ['label' => 'Link Bukti', 'colIdx' => 4, 'width' => '200px'],
                    ],
                ],
                'leaf_headers' => ['Asal Mahasiswa', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'has_total' => true,
                'total_label_col' => 0,
                'sum_cols' => [1, 2, 3],
                'default_rows' => [
                    ['cells' => ['Kota/Kab sama dengan PS', '0', '0', '0', '']],
                    ['cells' => ['Kota/Kabupaten Lain', '0', '0', '0', '']],
                    ['cells' => ['Provinsi Lain', '0', '0', '0', '']],
                    ['cells' => ['Negara Lain', '0', '0', '0', '']],
                    ['cells' => ['Afirmasi', '0', '0', '0', '']],
                    ['cells' => ['Berkebutuhan Khusus', '0', '0', '0', '']],
                ],
            ],
            '2.A.3' => [
                'leaf_headers' => ['Kategori Mahasiswa Asing', 'TS-2', 'TS-1', 'TS', 'Jumlah'],
                'has_total' => false,
                'total_label_col' => 0,
                'sum_cols' => [1, 2, 3, 4],
                'default_rows' => [
                    ['cells' => ['Mahasiswa Baru', '0', '0', '0', '0']],
                    ['cells' => ['Mahasiswa Aktif pada saat TS', '0', '0', '0', '0']],
                    ['cells' => ['Lulus pada saat TS', '0', '0', '0', '0']],
                    ['cells' => ['Mengundurkan Diri/DO pada saat TS', '0', '0', '0', '0']],
                ],
            ],
            '2.B.4' => [
                'leaf_headers' => ['Tahun Lulus', 'Jumlah Lulusan', 'Jumlah Terlacak', 'Rata-rata Waktu Tunggu (Bulan)'],
                'has_total' => true,
                'total_label_col' => 0,
                'sum_cols' => [1, 2, 3],
                'default_rows' => [
                    ['cells' => ['TS-2', '0', '0', '0']],
                    ['cells' => ['TS-1', '0', '0', '0']],
                    ['cells' => ['TS', '0', '0', '0']],
                ],
            ],
            '2.C' => [
                'leaf_headers' => ['Tahun Akademik', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'has_total' => true,
                'total_label_col' => 0,
                'sum_cols' => [1, 2, 3],
                'default_rows' => [
                    ['cells' => ['Jumlah Mahasiswa Aktif', '', '', '', '']],
                    ['cells' => ['Bentuk Pembelajaran', 'Jumlah mahasiswa untuk setiap bentuk pembelajaran', '', '', '']],
                    ['cells' => ['Micro-credensial', '', '', '', '']],
                    ['cells' => ['RPL tipe A-2', '', '', '', '']],
                    ['cells' => ['Pembelajaran di PS lain', '', '', '', '']],
                    ['cells' => ['Pembelajaran di PT lain', '', '', '', '']],
                    ['cells' => ['CBL/ PBL', '', '', '', '']],
                ],
                'default_row_merges' => [
                    ['colIdx' => 1, 'endCol' => 4, 'startRow' => 1, 'endRow' => 1, 'rowspan' => 1, 'colspan' => 4, 'value' => 'Jumlah mahasiswa untuk setiap bentuk pembelajaran'],
                ],
            ],
            '2.D' => [
                'header_rows' => [
                    [
                        ['label' => 'Sumber Rekognisi', 'rowspan' => 2, 'colIdx' => 0, 'width' => '180px'],
                        ['label' => 'Jenis Pengakuan Lulusan (Rekognisi)', 'rowspan' => 2, 'colIdx' => 1, 'width' => '240px'],
                        ['label' => 'Tahun Akademik', 'colspan' => 3, 'colIdx' => 2],
                        ['label' => 'Link Bukti', 'rowspan' => 2, 'colIdx' => 5, 'width' => '200px'],
                    ],
                    [
                        ['label' => 'TS-2', 'colIdx' => 2, 'width' => '90px'],
                        ['label' => 'TS-1', 'colIdx' => 3, 'width' => '90px'],
                        ['label' => 'TS', 'colIdx' => 4, 'width' => '90px'],
                    ],
                ],
                'leaf_headers' => ['Sumber Rekognisi', 'Jenis Pengakuan Lulusan (Rekognisi)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'has_total' => true,
                'has_percentage' => true,
                'total_label' => 'Jumlah Rekognisi',
                'pct_base_row' => 4,
                'total_label_col' => 0,
                'sum_cols' => [2, 3, 4],
                'default_rows' => [
                    ['cells' => ['Masyarakat', '', '', '', '', '']],
                    ['cells' => ['Dunia Usaha', '', '', '', '', '']],
                    ['cells' => ['Dunia Industri', '', '', '', '', '']],
                    ['cells' => ['Dunia Kerja', '', '', '', '', '']],
                    ['cells' => ['Jumlah Lulusan', '', '', '', '', '']],
                ],
            ],
            '3.A.1' => [
                'leaf_headers' => ['Nama Prasarana', 'Daya Tampung', 'Luas Ruang (m²)', 'Kepemilikan (M/W)', 'Lisensi (L/P/T)', 'Perangkat', 'Link Bukti'],
                'has_total' => false,
                'note' => '● Prasarana diisi nama laboratorium. ● Perangkat yang dimiliki diisi perangkat keras, perangkat lunak, bandwidth, device, tool dan lain-lain.',
                'default_rows' => [
                    ['cells' => ['', '', '', '', '', '', '']],
                    ['cells' => ['', '', '', '', '', '', '']],
                    ['cells' => ['', '', '', '', '', '', '']],
                ],
            ],
            '3.A.3' => [
                'header_rows' => [
                    [
                        ['label' => 'Tahun Akademik', 'colspan' => 2, 'colIdx' => 0, 'width' => '420px'],
                        ['label' => 'TS-2', 'colIdx' => 2, 'width' => '90px'],
                        ['label' => 'TS-1', 'colIdx' => 3, 'width' => '90px'],
                        ['label' => 'TS', 'colIdx' => 4, 'width' => '90px'],
                        ['label' => 'Link Bukti', 'rowspan' => 3, 'colIdx' => 5, 'width' => '200px'],
                    ],
                    [
                        ['label' => 'Jumlah Dosen DTPR', 'colspan' => 2, 'colIdx' => 0, 'width' => '420px'],
                        ['label' => '', 'colIdx' => 2, 'width' => '90px', 'is_dtpr_input' => true, 'dtpr_idx' => 0],
                        ['label' => '', 'colIdx' => 3, 'width' => '90px', 'is_dtpr_input' => true, 'dtpr_idx' => 1],
                        ['label' => '', 'colIdx' => 4, 'width' => '90px', 'is_dtpr_input' => true, 'dtpr_idx' => 2],
                    ],
                    [
                        ['label' => 'Jenis Pengembangan DTPR', 'colIdx' => 0, 'width' => '220px'],
                        ['label' => 'Nama DTPR', 'colIdx' => 1, 'width' => '200px'],
                        ['label' => 'Jumlah', 'colspan' => 3, 'colIdx' => 2, 'width' => '270px'],
                    ],
                ],
                'leaf_headers' => ['Jenis Pengembangan DTPR', 'Nama DTPR', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                'has_total' => false,
                'note' => 'Pengisian data tidak berulang, jika dosen dikirim tugas belajar di tahun TS-3, maka tidak lagi dihitung di TS-2.',
                'default_rows' => [
                    ['cells' => ['', '', '', '', '', '']],
                    ['cells' => ['', '', '', '', '', '']],
                    ['cells' => ['', '', '', '', '', '']],
                ],
            ],
            '4.A.1' => [
                'leaf_headers' => ['Nama Prasarana PkM', 'Daya Tampung', 'Luas Ruang (m²)', 'Kepemilikan (M/W)', 'Lisensi (L/P/T)', 'Perangkat', 'Link Bukti'],
                'has_total' => false,
                'note' => '● Prasarana diisi nama laboratorium, nama bengkel dan lain-lain.',
                'default_rows' => [
                    ['cells' => ['', '', '', '', '', '', '']],
                    ['cells' => ['', '', '', '', '', '', '']],
                ],
            ],
            '5.1' => [
                'leaf_headers' => ['No', 'Jenis Tata Kelola', 'Nama Sistem Informasi', 'Akses (Lokal/Internet)', 'Unit Pengelola', 'Link Bukti'],
                'has_total' => false,
                'default_rows' => [
                    ['cells' => ['1', 'Pendidikan', '', '', '', '']],
                    ['cells' => ['2', 'Keuangan', '', '', '', '']],
                    ['cells' => ['3', 'SDM', '', '', '', '']],
                    ['cells' => ['4', 'Sarana Prasarana', '', '', '', '']],
                    ['cells' => ['5', 'Sistem Penjaminan Mutu', '', '', '', '']],
                    ['cells' => ['6', 'Kerjasama', '', '', '', '']],
                    ['cells' => ['7', 'Kemahasiswaan', '', '', '', '']],
                ],
            ],
            '5.2' => [
                'leaf_headers' => ['Nama Prasarana', 'Daya Tampung', 'Luas Ruang (m²)', 'Milik sendiri (M)/Sewa (W)', 'Berlisensi (L)/Public Domain (P)/Tidak berlisensi (T)', 'Perangkat', 'Link Bukti'],
                'has_total' => false,
                'note' => '● Prasarana diisi prasarana untuk pembelajaran, misal: ruang kelas, nama laboratorium, ruang perpustakaan/ruang baca, dsb. ● Perangkat yang dimiliki diisi perangkat keras, perangkat lunak, bandwidth, device, tool dan bahan pustaka, dll.',
                'default_rows' => [
                    ['cells' => ['', '', '', '', '', '', '']],
                    ['cells' => ['', '', '', '', '', '', '']],
                ],
            ],
            '6' => [
                'leaf_headers' => ['Visi PT', 'Visi UPPS', 'Visi Keilmuan PS', 'Misi PT', 'Misi UPPS'],
                'has_total' => false,
                'default_rows' => [
                    ['cells' => ['', '', '', '', '']],
                ],
            ],
        ];

        return $schemas[$tableCode] ?? null;
    }

    /**
     * Parse uploaded Excel file for a specific sheet.
     */
    public function parseSheet(UploadedFile $file, string $tableCode, bool $includeStyles = true): array
    {
        $reader = IOFactory::createReaderForFile($file->getRealPath());
        $reader->setReadDataOnly(false); // Enable merge cells detection
        $spreadsheet = $reader->load($file->getRealPath());

        $sheet = $this->findMatchingSheet($spreadsheet, $tableCode, true);

        if (!$sheet) {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
            throw new \Exception("Sheet dengan nama/kode '{$tableCode}' tidak ditemukan di dalam file Excel.");
        }

        $result = $this->parseWorksheetByCode($sheet, $tableCode, $includeStyles);

        $spreadsheet->disconnectWorksheets();
        unset($sheet, $spreadsheet);

        return $result;
    }

    /**
     * Parse an entire multi-sheet LKPS workbook and match sheets to target table codes.
     *
     * @param  array<int, string>  $targetTableCodes
     */
    public function parseWorkbook(UploadedFile $file, array $targetTableCodes, bool $includeStyles = false): array
    {
        $reader = IOFactory::createReaderForFile($file->getRealPath());
        $reader->setReadDataOnly(false);
        $spreadsheet = $reader->load($file->getRealPath());

        $imported = [];
        $failed = [];
        $matchedSheetNames = [];

        foreach ($targetTableCodes as $tableCode) {
            $sheet = $this->findMatchingSheet($spreadsheet, $tableCode, false);
            if (!$sheet) {
                continue;
            }

            $sheetTitle = $sheet->getTitle();
            $matchedSheetNames[$sheetTitle] = true;

            try {
                $parsed = $this->parseWorksheetByCode($sheet, $tableCode, $includeStyles);
                $imported[$tableCode] = [
                    'table_code' => $tableCode,
                    'sheet_name' => $sheetTitle,
                    'parsed' => $parsed,
                ];
            } catch (\Throwable $e) {
                $failed[] = [
                    'table_code' => $tableCode,
                    'sheet_name' => $sheetTitle,
                    'error' => $e->getMessage(),
                ];
            }
        }

        $unmatchedSheets = [];
        foreach ($spreadsheet->getSheetNames() as $name) {
            if (!isset($matchedSheetNames[$name])) {
                $unmatchedSheets[] = $name;
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return [
            'imported' => $imported,
            'failed' => $failed,
            'unmatched_sheets' => $unmatchedSheets,
        ];
    }

    private function findMatchingSheet(Spreadsheet $spreadsheet, string $tableCode, bool $allowSingleSheetFallback = true): ?Worksheet
    {
        $sheet = $spreadsheet->getSheetByName($tableCode);
        if ($sheet) {
            return $sheet;
        }

        $trimmedTarget = trim($tableCode);
        $normalizedTarget = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $trimmedTarget));
        $isShortNumericCode = ctype_digit($trimmedTarget);

        foreach ($spreadsheet->getSheetNames() as $name) {
            $trimmedName = trim($name);
            $normalizedName = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $trimmedName));

            if (strcasecmp($trimmedName, $trimmedTarget) === 0) {
                return $spreadsheet->getSheetByName($name);
            }

            if ($isShortNumericCode) {
                if (
                    $normalizedName === $normalizedTarget
                    || preg_match('/^(?:tabel\s*)?' . preg_quote($trimmedTarget, '/') . '(?:\s|$|[^0-9a-z.])/i', $trimmedName)
                ) {
                    return $spreadsheet->getSheetByName($name);
                }
                continue;
            }

            if (
                str_starts_with(strtolower($trimmedName), strtolower($trimmedTarget))
                || ($normalizedTarget !== '' && str_contains($normalizedName, $normalizedTarget))
            ) {
                return $spreadsheet->getSheetByName($name);
            }
        }

        if ($allowSingleSheetFallback && $spreadsheet->getSheetCount() === 1) {
            $candidate = $spreadsheet->getSheet(0);
            $candidateName = trim($candidate->getTitle());
            $looksLikeDifferentCode = (bool) preg_match('/^\d+(\.[a-z0-9]+)+$/i', $candidateName);
            $nonEmptyRowCount = count(array_filter(
                $candidate->toArray(null, false, false, false),
                fn ($r) => count(array_filter($r, fn ($v) => $v !== null && trim((string) $v) !== '')) > 0
            ));

            if (!$looksLikeDifferentCode && $nonEmptyRowCount >= 2) {
                return $candidate;
            }
        }

        return null;
    }

    protected function parseWorksheetByCode(Worksheet $sheet, string $tableCode, bool $includeStyles = true): array
    {
        $allData = $sheet->toArray(null, true, true, true);

        $result = match ($tableCode) {
            '2.B.1' => $this->parseTable2B1($allData),
            '2.B.2' => $this->parseTable2B2($allData),
            '2.B.3' => $this->parseTable2B3($allData, $sheet),
            '1.A.1' => $this->parseTable1A1($allData),
            '1.A.4' => $this->parseTable1A4($allData, $sheet),
            '1.A.5' => $this->parseTable1A5($allData, $sheet),
            '1.B'   => $this->parseTable1B($allData, $sheet),
            '2.A.1' => $this->parseTable2A1($allData, $sheet),
            '2.B.5' => $this->parseTable2B5($allData, $sheet),
            '2.B.6' => $this->parseTable2B6($allData, $sheet),
            '3.A.1' => $this->parseTable3A1($allData),
            '3.A.2', '4.A.2' => $this->parseTable3A2($allData, $sheet, $tableCode),
            '3.A.3' => $this->parseTable3A3($allData, $sheet),
            '3.C.1', '4.C.1' => $this->parseTable3C1($allData, $sheet, $tableCode),
            '3.C.2', '4.C.2' => $this->parseTable3C2($allData, $sheet, $tableCode),
            '3.C.3', '4.C.3' => $this->parseTable3C3($allData, $sheet, $tableCode),
            '5.1'   => $this->parseTable51($allData),
            '5.2'   => $this->parseTable52($allData),
            '6'     => $this->parseTable6($allData),
            default => $this->parseGenericTable($allData, $tableCode, $sheet),
        };

        if (!$includeStyles && isset($result['summary_data']) && is_array($result['summary_data'])) {
            $result['summary_data']['header_styles'] = [];
            $result['summary_data']['cell_styles'] = [];
        }

        return $result;
    }

    /**
     * Tabel 2.B.1: Isi Pembelajaran (MK, SKS, Semester, PL 1..n)
     */
    private function parseTable2B1(array $data): array
    {
        // Auto-detect row containing PL labels (row 3 in standard 2-tier Excel, or row 4 in legacy template)
        $plHeaderRow = 4;
        for ($r = 2; $r <= min(5, count($data)); $r++) {
            $eVal = trim((string) ($data[$r]['E'] ?? ''));
            if ($eVal !== '' && (stripos($eVal, 'pl') !== false || (trim((string) ($data[$r]['A'] ?? '')) === '' && count(array_filter($data[$r] ?? [], fn ($v) => trim((string) $v) !== '')) >= 2))) {
                $plHeaderRow = $r;
                break;
            }
        }

        $plColumns = [];
        $colLetters = range('E', 'Z');
        foreach ($colLetters as $letter) {
            $val = trim((string)($data[$plHeaderRow][$letter] ?? ''));
            if ($val !== '' && $val !== '…' && $val !== '...') {
                $plColumns[$letter] = $val;
            }
        }
        if (empty($plColumns)) {
            $plColumns = ['E' => 'PL 1', 'F' => 'PL 2', 'G' => 'PL 3', 'H' => 'PL 4'];
        }

        $rows = [];
        $noteLines = [];
        $inNotes = false;
        for ($r = $plHeaderRow + 1; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $nonEmpty = array_filter($row, fn ($v) => $v !== null && trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            if ($inNotes) {
                $noteLines[] = trim(implode(' ', array_values(array_unique(array_map(fn ($v) => trim((string) $v), $nonEmpty)))));
                continue;
            }

            $kind = $this->detectRowKind($row);
            if ($kind === 'note_start') {
                $inNotes = true;
                $firstText = trim((string) ($row['A'] ?? ''));
                if ($firstText !== '') {
                    $noteLines[] = $firstText;
                }
                continue;
            }
            if ($kind === 'summary_total' || $kind === 'summary_avg') {
                continue;
            }

            $no = trim((string)($row['A'] ?? ''));
            $mk = trim((string)($row['B'] ?? ''));
            $sks = trim((string)($row['C'] ?? ''));
            $smt = trim((string)($row['D'] ?? ''));

            if ($mk === '' && $no === '' && $sks === '') {
                continue;
            }
            if ($no === '…' || $no === '...' || $no === 'n') {
                continue;
            }

            $plMap = [];
            foreach ($plColumns as $colKey => $plName) {
                $cellVal = trim((string)($row[$colKey] ?? ''));
                $plMap[$plName] = in_array(strtolower($cellVal), ['v', '1', 'x', 'ya', '√', 'true']) ? 1 : ($cellVal !== '' ? 1 : 0);
            }

            $rows[] = [
                'no' => $no ?: (count($rows) + 1),
                'mata_kuliah' => $mk,
                'sks' => is_numeric($sks) ? (int)$sks : $sks,
                'semester' => is_numeric($smt) ? (int)$smt : $smt,
                'profil_lulusan' => $plMap,
            ];
        }

        $summary = [
            'total_mk' => count($rows),
            'total_sks' => array_sum(array_map('floatval', array_column($rows, 'sks'))),
        ];
        if (!empty($noteLines)) {
            $summary['note'] = implode("\n", $noteLines);
        }

        return [
            'dynamic_headers' => array_values($plColumns),
            'table_rows' => $rows,
            'summary_data' => $summary,
        ];
    }

    /**
     * Tabel 2.B.2: Pemetaan CPL dan Profil Lulusan
     */
    private function parseTable2B2(array $data): array
    {
        // Auto-detect row containing PL headers (row 2 or row 3)
        $plHeaderRow = 3;
        for ($r = 1; $r <= min(4, count($data)); $r++) {
            $bVal = trim((string) ($data[$r]['B'] ?? ''));
            if ($bVal !== '' && stripos($bVal, 'pl') !== false) {
                $plHeaderRow = $r;
                break;
            }
        }

        $plColumns = [];
        $colLetters = range('B', 'Z');
        foreach ($colLetters as $letter) {
            $val = trim((string)($data[$plHeaderRow][$letter] ?? ''));
            if ($val !== '' && $val !== '…' && $val !== '...') {
                $plColumns[$letter] = $val;
            }
        }
        if (empty($plColumns)) {
            $plColumns = ['B' => 'PL 1', 'C' => 'PL 2', 'D' => 'PL 3', 'E' => 'PL 4'];
        }

        $rows = [];
        $noteLines = [];
        $inNotes = false;
        for ($r = $plHeaderRow + 1; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $nonEmpty = array_filter($row, fn ($v) => $v !== null && trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            if ($inNotes) {
                $noteLines[] = trim(implode(' ', array_values(array_unique(array_map(fn ($v) => trim((string) $v), $nonEmpty)))));
                continue;
            }

            $kind = $this->detectRowKind($row);
            if ($kind === 'note_start') {
                $inNotes = true;
                $firstText = trim((string) ($row['A'] ?? ''));
                if (preg_match('/^(?:keterangan|catatan)\s*:?\s*(.*)$/i', $firstText, $m)) {
                    if (trim($m[1]) !== '') {
                        $noteLines[] = trim($m[1]);
                    }
                } elseif ($firstText !== '') {
                    $noteLines[] = $firstText;
                }
                continue;
            }

            $cpl = trim((string)($row['A'] ?? ''));
            if ($cpl === '' || $cpl === '…' || $cpl === '...' || $cpl === 'CPL n') {
                continue;
            }

            $plMap = [];
            foreach ($plColumns as $colKey => $plName) {
                $cellVal = trim((string)($row[$colKey] ?? ''));
                $plMap[$plName] = in_array(strtolower($cellVal), ['v', '1', 'x', 'ya', '√', 'true']) ? 1 : ($cellVal !== '' ? 1 : 0);
            }

            $rows[] = [
                'cpl' => $cpl,
                'profil_lulusan' => $plMap,
            ];
        }

        $summary = ['total_cpl' => count($rows)];
        if (!empty($noteLines)) {
            $summary['note'] = implode("\n", $noteLines);
        }

        return [
            'dynamic_headers' => array_values($plColumns),
            'table_rows' => $rows,
            'summary_data' => $summary,
        ];
    }

    /**
     * Tabel 2.B.3: Peta Pemenuhan CPL (CPL, CPMK, Semester 1..8)
     */
    private function parseTable2B3(array $data, ?Worksheet $sheet = null): array
    {
        // Jika sheet Excel memiliki header tabel (CPL, CPMK, Semester 1..n), gunakan parser fleksibel
        // agar seluruh kolom, baris, warna sel, dan catatan Kode MK terbaca utuh tanpa [object Object].
        for ($r = 1; $r <= min(5, count($data)); $r++) {
            $a = strtolower(trim((string) ($data[$r]['A'] ?? '')));
            $b = strtolower(trim((string) ($data[$r]['B'] ?? '')));
            if ($a === 'cpl' && str_contains($b, 'cpmk')) {
                $flex = $this->parseWorksheetFlexibly($data, '2.B.3', $sheet);
                if (!empty($flex['dynamic_headers']) && !empty($flex['table_rows'])) {
                    return $flex;
                }
                break;
            }
        }

        $rows = [];
        $currentCpl = '';
        for ($r = 4; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $kind = $this->detectRowKind($row);
            if ($kind === 'note_start') {
                break;
            }
            $cpl = trim((string)($row['A'] ?? ''));
            $cpmk = trim((string)($row['B'] ?? ''));

            if ($cpl !== '') {
                $currentCpl = $cpl;
            }
            if ($currentCpl === '' && $cpmk === '') {
                continue;
            }
            if ($cpl === '…' || $cpl === '...') {
                continue;
            }

            $semCells = [];
            $semCols = ['C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
            foreach ($semCols as $letter) {
                $semCells[] = trim((string)($row[$letter] ?? ''));
            }

            $rows[] = [
                'cells' => array_merge([$currentCpl, $cpmk], $semCells),
            ];
        }

        return [
            'dynamic_headers' => ['CPL', 'CPMK', 'Semester 1', 'Semester 2', 'Semester 3', 'Semester 4', 'Semester 5', 'Semester 6', 'Semester 7', 'Semester 8'],
            'table_rows' => $rows,
            'summary_data' => [
                'total_rows' => count($rows),
            ],
        ];
    }

    /**
     * Tabel 1.A.1: Pimpinan dan Tupoksi
     */
    private function parseTable1A1(array $data): array
    {
        $schema = self::getTableSchema('1.A.1');
        $rows = [];
        for ($r = 4; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $unitKerja = trim((string)($row['A'] ?? ''));
            $namaKetua = trim((string)($row['B'] ?? ''));
            $c = trim((string)($row['C'] ?? ''));
            $d = trim((string)($row['D'] ?? ''));
            $e = trim((string)($row['E'] ?? ''));
            $f = trim((string)($row['F'] ?? ''));

            if ($unitKerja === '' && $namaKetua === '' && $c === '' && $d === '' && $e === '' && $f === '') {
                continue;
            }
            if (str_starts_with(strtolower($unitKerja), 'keterangan') || str_starts_with(strtolower($unitKerja), 'catatan')) {
                continue;
            }

            $rows[] = [
                'cells' => [
                    $unitKerja,
                    $namaKetua,
                    $c,
                    $d,
                    $e,
                    $f,
                ],
                'unit_kerja' => $unitKerja,
                'nama_ketua' => $namaKetua,
                'periode_jabatan' => $c,
                'pendidikan_terakhir' => $d,
                'jabatan_fungsional' => $e,
                'tupoksi' => $f,
            ];
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'] ?? ['Unit Kerja', 'Nama Ketua', 'Periode Jabatan', 'Pendidikan Terakhir', 'Jabatan Fungsional', 'Tugas Pokok & Fungsi'],
            'table_rows' => $rows,
            'summary_data' => [
                'total' => count($rows),
                'note' => $schema['note'] ?? 'Data yang ditulis dalam tabel ini termasuk Unit Penjaminan Mutu.',
                'has_total' => false,
            ],
        ];
    }

    /**
     * Tabel 1.A.4: EWMP Beban DTPR (Multi-level Merged Header)
     */
    private function parseTable1A4(array $data, ?Worksheet $sheet = null): array
    {
        $schema = self::getTableSchema('1.A.4');
        $rows = [];
        $hasTotal = (bool) ($schema['has_total'] ?? false);
        $hasAverage = (bool) ($schema['has_average'] ?? false);
        $noteLines = [];
        $inNotes = false;

        $startRow = 4;
        for ($r = 1; $r <= min(10, count($data)); $r++) {
            $rowText = strtolower(implode(' ', array_map(fn ($v) => trim((string) $v), $data[$r] ?? [])));
            if (str_contains($rowText, 'ps sendiri') || str_contains($rowText, 'pt sendiri')) {
                $startRow = $r + 1;
                break;
            }
        }

        for ($r = $startRow; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $no = trim((string) ($row['A'] ?? ''));
            $nama = trim((string) ($row['B'] ?? ''));

            if ($inNotes) {
                $line = trim(implode(' ', array_filter(array_map(fn ($v) => trim((string) $v), $row))));
                if ($line !== '') {
                    $noteLines[] = $line;
                }
                continue;
            }

            $kind = $this->detectRowKind($row);
            if ($kind === 'note_start') {
                $inNotes = true;
                continue;
            }
            if ($kind === 'summary_total') {
                $hasTotal = true;
                continue;
            }
            if ($kind === 'summary_avg') {
                $hasAverage = true;
                continue;
            }

            if ($nama === '' || str_contains(strtolower($nama), 'nama dtpr')) {
                continue;
            }

            $cells = [
                $no ?: (string)(count($rows) + 1),
                $nama,
                (string)($row['C'] ?? '0'),
                (string)($row['D'] ?? '0'),
                (string)($row['E'] ?? '0'),
                (string)($row['F'] ?? '0'),
                (string)($row['G'] ?? '0'),
                (string)($row['H'] ?? '0'),
                (string)($row['I'] ?? '0'),
                (string)($row['J'] ?? '0'),
            ];

            $rows[] = [
                'cells' => $cells,
                'no' => $no ?: (count($rows) + 1),
                'nama_dtpr' => $nama,
                'sks_ps_sendiri' => (float)($row['C'] ?? 0),
                'sks_ps_lain_pt_sendiri' => (float)($row['D'] ?? 0),
                'sks_pt_lain' => (float)($row['E'] ?? 0),
                'sks_penelitian' => (float)($row['F'] ?? 0),
                'sks_pkm' => (float)($row['G'] ?? 0),
                'sks_manajemen_pt_sendiri' => (float)($row['H'] ?? 0),
                'sks_manajemen_pt_lain' => (float)($row['I'] ?? 0),
                'total_sks' => (float)($row['J'] ?? 0),
            ];
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'],
            'table_rows' => $rows,
            'summary_data' => [
                'total_dosen' => count($rows),
                'rata_rata_sks' => count($rows) > 0 ? round(array_sum(array_column($rows, 'total_sks')) / count($rows), 2) : 0,
                'header_structure' => $schema['header_rows'],
                'has_total' => $hasTotal,
                'has_average' => $hasAverage,
                'total_label_col' => $schema['total_label_col'],
                'sum_cols' => $schema['sum_cols'],
                'note' => !empty($noteLines) ? implode("\n", $noteLines) : $schema['note'],
            ],
        ];
    }

    /**
     * Tabel 1.A.5: Kualifikasi Tenaga Kependidikan (Multi-level Merged Header)
     */
    private function parseTable1A5(array $data, ?Worksheet $sheet = null): array
    {
        $schema = self::getTableSchema('1.A.5');
        $rows = [];

        // Row 4..7: Categories (Pustakawan, Laboran, Administrasi, Lainnya)
        $standardTypes = ['Pustakawan *)', 'Laboran/Teknisi', 'Administrasi', 'Lainnya'];
        for ($r = 4; $r <= 7; $r++) {
            $row = $data[$r] ?? [];
            $typeName = trim((string)($row['B'] ?? ($standardTypes[$r - 4] ?? '')));
            $noStr = trim((string)($row['A'] ?? (($r - 3) . '.')));

            $cells = [
                $noStr,
                $typeName,
                trim((string)($row['C'] ?? '0')),
                trim((string)($row['D'] ?? '0')),
                trim((string)($row['E'] ?? '0')),
                trim((string)($row['F'] ?? '0')),
                trim((string)($row['G'] ?? '0')),
                trim((string)($row['H'] ?? '0')),
                trim((string)($row['I'] ?? '0')),
                trim((string)($row['J'] ?? '0')),
                trim((string)($row['K'] ?? '')),
            ];

            $rows[] = ['cells' => $cells];
        }

        $hasTotal = (bool) ($schema['has_total'] ?? false);
        $hasAverage = (bool) ($schema['has_average'] ?? false);

        // Check if there are additional rows before Total, Rata-rata, or Keterangan
        for ($r = 8; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $bVal = trim((string)($row['B'] ?? ''));
            $aVal = trim((string)($row['A'] ?? ''));
            $kind = $this->detectRowKind($row);

            if ($kind === 'note_start') {
                break;
            }
            if ($kind === 'summary_total') {
                $hasTotal = true;
                continue;
            }
            if ($kind === 'summary_avg') {
                $hasAverage = true;
                continue;
            }
            if ($bVal !== '' && !in_array($bVal, $standardTypes)) {
                $cells = [
                    $aVal ?: ((count($rows) + 1) . '.'),
                    $bVal,
                    trim((string)($row['C'] ?? '0')),
                    trim((string)($row['D'] ?? '0')),
                    trim((string)($row['E'] ?? '0')),
                    trim((string)($row['F'] ?? '0')),
                    trim((string)($row['G'] ?? '0')),
                    trim((string)($row['H'] ?? '0')),
                    trim((string)($row['I'] ?? '0')),
                    trim((string)($row['J'] ?? '0')),
                    trim((string)($row['K'] ?? '')),
                ];
                $rows[] = ['cells' => $cells];
            }
        }

        // Extract note
        $note = $schema['note'];
        for ($r = 8; $r <= count($data); $r++) {
            $val = trim((string)($data[$r]['A'] ?? ''));
            if (str_starts_with($val, '*)')) {
                $note = $val;
                break;
            }
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'],
            'table_rows' => $rows,
            'summary_data' => [
                'total_rows' => count($rows),
                'header_structure' => $schema['header_rows'],
                'has_total' => $hasTotal,
                'has_average' => $hasAverage,
                'total_label_col' => $schema['total_label_col'],
                'sum_cols' => $schema['sum_cols'],
                'note' => $note,
            ],
        ];
    }

    /**
     * Tabel 1.B: Unit SPMI dan SDM (Flexible + Multi-level Merged Header)
     */
    private function parseTable1B(array $data, ?Worksheet $sheet = null): array
    {
        $schema = self::getTableSchema('1.B');

        // Detect first header row in the uploaded Excel
        $headerRowIdx = 3;
        for ($r = 1; $r <= min(6, count($data)); $r++) {
            $nonEmpty = array_filter($data[$r] ?? [], fn ($v) => $v !== null && trim((string) $v) !== '');
            if (count($nonEmpty) >= 3) {
                $headerRowIdx = $r;
                break;
            }
        }

        $headerCells = array_filter($data[$headerRowIdx] ?? [], fn ($v) => $v !== null && trim((string) $v) !== '');
        $nextRowCells = $data[$headerRowIdx + 1] ?? [];
        $hasSubHeader = trim((string) ($nextRowCells['A'] ?? '')) === '' && count(array_filter($nextRowCells, fn ($v) => $v !== null && trim((string) $v) !== '')) >= 2;

        // If Excel has custom columns (e.g. 9 flat columns) different from the 8-col 2-tier schema, preserve Excel's layout
        if (!$hasSubHeader && count($headerCells) !== count($schema['leaf_headers'])) {
            $generic = $this->parseGenericTable($data, '1.B', $sheet);
            $generic['summary_data']['header_structure'] = null;
            return $generic;
        }

        $dataStartRow = $hasSubHeader ? ($headerRowIdx + 2) : ($headerRowIdx + 1);
        $rows = [];

        for ($r = $dataStartRow; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $unit = trim((string)($row['A'] ?? ''));
            $nama = trim((string)($row['B'] ?? ''));

            if ($unit === '' && $nama === '') {
                continue;
            }
            if ($unit === '…' || $unit === '...') {
                continue;
            }

            $cells = [
                $unit,
                $nama,
                trim((string)($row['C'] ?? '')),
                trim((string)($row['D'] ?? '')),
                trim((string)($row['E'] ?? '')),
                trim((string)($row['F'] ?? '')),
                trim((string)($row['G'] ?? '')),
                trim((string)($row['H'] ?? '')),
            ];

            $rows[] = ['cells' => $cells];
        }

        if (empty($rows)) {
            $rows = $schema['default_rows'];
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'],
            'table_rows' => $rows,
            'summary_data' => [
                'total_rows' => count($rows),
                'header_structure' => $schema['header_rows'],
            ],
        ];
    }

    /**
     * Tabel 2.A.1: Data Mahasiswa (Fleksibel mengikuti struktur Excel yang diimport)
     */
    private function parseTable2A1(array $data, ?Worksheet $sheet = null): array
    {
        // Jika file Excel memiliki header sendiri (mis. 11 kolom Jalur Reguler, atau kolom kustom),
        // gunakan parser fleksibel agar seluruh header gabungan, baris data, Jumlah, dan Keterangan terbaca akurat.
        if ($sheet !== null) {
            $flex = $this->parseWorksheetFlexibly($data, '2.A.1', $sheet);
            if (!empty($flex['dynamic_headers']) && !empty($flex['table_rows'])) {
                return $flex;
            }
        }

        $schema = self::getTableSchema('2.A.1');
        $rows = [];
        $hasTotal = (bool) ($schema['has_total'] ?? false);
        $hasAverage = (bool) ($schema['has_average'] ?? false);
        $noteLines = [];
        $inNotes = false;

        for ($r = 5; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $nonEmpty = array_filter($row, fn ($v) => $v !== null && trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            if ($inNotes) {
                $noteLines[] = trim(implode(' ', array_map(fn ($v) => trim((string) $v), $nonEmpty)));
                continue;
            }

            $kind = $this->detectRowKind($row);
            if ($kind === 'note_start') {
                $inNotes = true;
                $firstText = trim((string) ($row['A'] ?? ''));
                if (preg_match('/^(?:keterangan|catatan)\s*:?\s*(.*)$/i', $firstText, $m)) {
                    if (trim($m[1]) !== '') {
                        $noteLines[] = trim($m[1]);
                    }
                } elseif ($firstText !== '') {
                    $noteLines[] = $firstText;
                }
                continue;
            }
            if ($kind === 'summary_total') {
                $hasTotal = true;
                continue;
            }
            if ($kind === 'summary_avg') {
                $hasAverage = true;
                continue;
            }

            $ts = trim((string)($row['A'] ?? ''));
            if ($ts === '') {
                continue;
            }

            $cells = [
                $ts,
                trim((string)($row['B'] ?? '')),
                trim((string)($row['C'] ?? '')),
                trim((string)($row['D'] ?? '')),
                trim((string)($row['E'] ?? '')),
                trim((string)($row['F'] ?? '')),
                trim((string)($row['I'] ?? '')),
                trim((string)($row['L'] ?? '')),
                trim((string)($row['O'] ?? '')),
            ];

            $rows[] = [
                'cells' => $cells,
                'ts' => $ts,
                'daya_tampung' => (int)($row['B'] ?? 0),
                'calon_pendaftar' => (int)($row['C'] ?? 0),
                'calon_afirmasi' => (int)($row['D'] ?? 0),
                'calon_disabilitas' => (int)($row['E'] ?? 0),
                'baru_reguler_diterima' => (int)($row['F'] ?? 0),
                'baru_rpl_diterima' => (int)($row['I'] ?? 0),
                'aktif_reguler_diterima' => (int)($row['L'] ?? 0),
                'aktif_rpl_diterima' => (int)($row['O'] ?? 0),
            ];
        }

        $summary = [
            'total_tahun' => count($rows),
            'header_structure' => $schema['header_rows'],
            'has_total' => $hasTotal,
            'has_average' => $hasAverage,
            'total_label_col' => $schema['total_label_col'],
            'sum_cols' => $schema['sum_cols'],
        ];
        if (!empty($noteLines)) {
            $summary['note'] = implode("\n", $noteLines);
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'],
            'table_rows' => $rows,
            'summary_data' => $summary,
        ];
    }

    /**
     * Tabel 2.B.5: Kesesuaian Bidang Kerja Lulusan
     */
    private function parseTable2B5(array $data, ?Worksheet $sheet = null): array
    {
        if ($sheet !== null && !empty($sheet->getMergeCells())) {
            $flex = $this->parseWorksheetFlexibly($data, '2.B.5', $sheet);
            if (!empty($flex['dynamic_headers']) && !empty($flex['table_rows'])) {
                return $flex;
            }
        }

        $schema = self::getTableSchema('2.B.5');
        $rows = [];
        $hasTotal = false;
        $hasAverage = false;

        for ($r = 5; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $kind = $this->detectRowKind($row);
            if ($kind === 'summary_total') {
                $hasTotal = true;
                continue;
            }
            if ($kind === 'summary_avg') {
                $hasAverage = true;
                continue;
            }
            $ts = trim((string)($row['A'] ?? ''));

            if ($ts === '') {
                continue;
            }

            $cells = [
                $ts,
                trim((string)($row['B'] ?? '0')),
                trim((string)($row['C'] ?? '0')),
                trim((string)($row['D'] ?? '0')),
                trim((string)($row['E'] ?? '0')),
                trim((string)($row['F'] ?? '0')),
                trim((string)($row['G'] ?? '0')),
                trim((string)($row['H'] ?? '0')),
            ];

            $rows[] = ['cells' => $cells];
        }

        if (empty($rows)) {
            $rows = $schema['default_rows'];
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'],
            'table_rows' => $rows,
            'summary_data' => [
                'total_rows' => count($rows),
                'header_structure' => $schema['header_rows'],
                'has_total' => $hasTotal || (bool) ($schema['has_total'] ?? false),
                'has_average' => $hasAverage,
                'total_label_col' => $schema['total_label_col'],
                'sum_cols' => $schema['sum_cols'],
            ],
        ];
    }

    /**
     * Tabel 2.B.6: Kepuasan Pengguna Lulusan
     */
    private function parseTable2B6(array $data, ?Worksheet $sheet = null): array
    {
        $schema = self::getTableSchema('2.B.6');
        $rows = [];

        for ($r = 4; $r <= 10; $r++) {
            $row = $data[$r] ?? [];
            $no = trim((string)($row['A'] ?? ($r - 3)));
            $jenis = trim((string)($row['B'] ?? ''));

            if ($jenis === '') {
                continue;
            }

            $cells = [
                $no,
                $jenis,
                trim((string)($row['C'] ?? '0')),
                trim((string)($row['D'] ?? '0')),
                trim((string)($row['E'] ?? '0')),
                trim((string)($row['F'] ?? '0')),
                trim((string)($row['G'] ?? '')),
            ];

            $rows[] = ['cells' => $cells];
        }

        if (empty($rows)) {
            $rows = $schema['default_rows'];
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'],
            'table_rows' => $rows,
            'summary_data' => [
                'total_rows' => count($rows),
                'header_structure' => $schema['header_rows'],
                'has_total' => $schema['has_total'],
                'total_label_col' => $schema['total_label_col'],
                'sum_cols' => $schema['sum_cols'],
            ],
        ];
    }

    /**
     * Tabel 3.A.1: Sarana Prasarana Penelitian (Lab)
     */
    private function parseTable3A1(array $data): array
    {
        $rows = [];
        $noteLines = [];
        $inNotes = false;
        for ($r = 3; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $nonEmpty = array_filter($row, fn ($v) => $v !== null && trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }
            if ($inNotes) {
                $noteLines[] = trim(implode(' ', array_values(array_unique(array_map(fn ($v) => trim((string) $v), $nonEmpty)))));
                continue;
            }
            $kind = $this->detectRowKind($row);
            if ($kind === 'note_start') {
                $inNotes = true;
                $firstText = trim((string) ($row['A'] ?? ''));
                if (preg_match('/^(?:keterangan|catatan)\s*:?\s*(.*)$/i', $firstText, $m)) {
                    if (trim($m[1]) !== '') {
                        $noteLines[] = trim($m[1]);
                    }
                } elseif ($firstText !== '') {
                    $noteLines[] = $firstText;
                }
                continue;
            }

            $prasarana = trim((string)($row['A'] ?? ''));
            if ($prasarana === '') {
                continue;
            }

            $cells = [
                $prasarana,
                trim((string)($row['B'] ?? '')),
                trim((string)($row['C'] ?? '')),
                trim((string)($row['D'] ?? '')),
                trim((string)($row['E'] ?? '')),
                trim((string)($row['F'] ?? '')),
                trim((string)($row['H'] ?? '')),
            ];

            $rows[] = [
                'cells' => $cells,
                'nama_prasarana' => $prasarana,
                'daya_tampung' => trim((string)($row['B'] ?? '')),
                'luas_ruang' => trim((string)($row['C'] ?? '')),
                'kepemilikan' => trim((string)($row['D'] ?? '')),
                'lisensi' => trim((string)($row['E'] ?? '')),
                'perangkat' => trim((string)($row['F'] ?? '')),
                'link_bukti' => trim((string)($row['H'] ?? '')),
            ];
        }

        $summary = ['total_sarpras' => count($rows)];
        if (!empty($noteLines)) {
            $summary['note'] = implode("\n", $noteLines);
        }

        return [
            'dynamic_headers' => ['Nama Prasarana', 'Daya Tampung', 'Luas Ruang (m²)', 'Kepemilikan (M/W)', 'Lisensi (L/P/T)', 'Perangkat', 'Link Bukti'],
            'table_rows' => $rows,
            'summary_data' => $summary,
        ];
    }

    /**
     * Tabel 3.A.2 & 4.A.2: Penelitian / PkM DTPR, Hibah dan Pembiayaan
     */
    private function parseTable3A2(array $data, ?Worksheet $sheet = null, string $tableCode = '3.A.2'): array
    {
        $schema = self::getTableSchema($tableCode) ?? self::getTableSchema('3.A.2');
        $rows = [];

        for ($r = 5; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $no = trim((string)($row['A'] ?? ''));
            $nama = trim((string)($row['B'] ?? ''));

            if ($nama === '' || str_contains(strtolower($no), 'jumlah')) {
                continue;
            }
            if ($no === '…' || $no === '...') {
                continue;
            }

            $cells = [
                $no ?: (string)(count($rows) + 1),
                $nama,
                trim((string)($row['C'] ?? '')),
                trim((string)($row['D'] ?? '0')),
                trim((string)($row['E'] ?? '')),
                trim((string)($row['F'] ?? '')),
                trim((string)($row['G'] ?? '1')),
                trim((string)($row['H'] ?? '0')),
                trim((string)($row['I'] ?? '0')),
                trim((string)($row['J'] ?? '0')),
                trim((string)($row['K'] ?? '')),
            ];

            $rows[] = ['cells' => $cells];
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'],
            'table_rows' => $rows,
            'summary_data' => [
                'total_rows' => count($rows),
                'header_structure' => $schema['header_rows'],
                'has_total' => $schema['has_total'],
                'total_label_col' => $schema['total_label_col'],
                'sum_cols' => $schema['sum_cols'],
            ],
        ];
    }

    /**
     * Tabel 3.A.3: Pengembangan DTPR di Bidang Penelitian
     */
    private function parseTable3A3(array $data, ?Worksheet $sheet = null): array
    {
        $schema = self::getTableSchema('3.A.3');
        $dtprCounts = ['', '', ''];
        $dataStartRow = 5;
        $noteLines = [];

        foreach ($data as $rIdx => $row) {
            $colA = trim((string) ($row['A'] ?? ''));
            $lowerA = strtolower($colA);
            if (str_contains($lowerA, 'jumlah dosen dtpr')) {
                $dtprCounts = [
                    trim((string) ($row['C'] ?? '')),
                    trim((string) ($row['D'] ?? '')),
                    trim((string) ($row['E'] ?? '')),
                ];
            }
            if (str_contains($lowerA, 'jenis pengembangan dtpr')) {
                $dataStartRow = ((int) $rIdx) + 1;
            }
        }

        $rows = [];
        for ($r = $dataStartRow; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $colA = trim((string) ($row['A'] ?? ''));
            $colB = trim((string) ($row['B'] ?? ''));
            $colC = trim((string) ($row['C'] ?? ''));
            $colD = trim((string) ($row['D'] ?? ''));
            $colE = trim((string) ($row['E'] ?? ''));
            $colF = trim((string) ($row['F'] ?? ''));

            if (str_starts_with(strtolower($colA), 'keterangan')) {
                $noteText = trim((string) preg_replace('/^keterangan\s*:?\s*/i', '', $colA));
                if ($noteText !== '') {
                    $noteLines[] = $noteText;
                }
                continue;
            }

            if ($colA === '' && $colB === '' && $colC === '' && $colD === '' && $colE === '' && $colF === '') {
                continue;
            }

            $rows[] = ['cells' => [$colA, $colB, $colC, $colD, $colE, $colF]];
        }

        if (empty($rows)) {
            $rows = $schema['default_rows'];
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'],
            'table_rows' => $rows,
            'summary_data' => [
                'total_rows' => count($rows),
                'header_structure' => $schema['header_rows'],
                'has_total' => false,
                'dtpr_counts' => $dtprCounts,
                'note' => !empty($noteLines) ? implode("\n", $noteLines) : ($schema['note'] ?? ''),
            ],
        ];
    }

    /**
     * Tabel 3.C.1 & 4.C.1: Kerjasama Penelitian / PkM
     */
    private function parseTable3C1(array $data, ?Worksheet $sheet = null, string $tableCode = '3.C.1'): array
    {
        $schema = self::getTableSchema($tableCode) ?? self::getTableSchema('3.C.1');
        $rows = [];

        for ($r = 4; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $no = trim((string)($row['A'] ?? ''));
            $judul = trim((string)($row['B'] ?? ''));

            if ($judul === '' || str_contains(strtolower($no), 'jumlah')) {
                continue;
            }

            $cells = [
                $no ?: (string)(count($rows) + 1),
                $judul,
                trim((string)($row['C'] ?? '')),
                trim((string)($row['D'] ?? '')),
                trim((string)($row['E'] ?? '1')),
                trim((string)($row['F'] ?? '0')),
                trim((string)($row['G'] ?? '0')),
                trim((string)($row['H'] ?? '0')),
                trim((string)($row['I'] ?? '')),
            ];

            $rows[] = ['cells' => $cells];
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'],
            'table_rows' => $rows,
            'summary_data' => [
                'total_rows' => count($rows),
                'header_structure' => $schema['header_rows'],
                'has_total' => $schema['has_total'],
                'total_label_col' => $schema['total_label_col'],
                'sum_cols' => $schema['sum_cols'],
            ],
        ];
    }

    /**
     * Tabel 3.C.2 & 4.C.2: Publikasi Penelitian / Diseminasi PkM
     */
    private function parseTable3C2(array $data, ?Worksheet $sheet = null, string $tableCode = '3.C.2'): array
    {
        $schema = self::getTableSchema($tableCode) ?? self::getTableSchema('3.C.2');
        $rows = [];
        $dataStartRow = !empty($schema['header_rows']) ? 4 : 3;

        foreach ($data as $rIdx => $row) {
            $colA = strtolower(trim((string) ($row['A'] ?? '')));
            $colB = strtolower(trim((string) ($row['B'] ?? '')));
            if (($colA === 'no' || $colA === 'no.') && str_contains($colB, 'nama')) {
                $nextRow = $data[((int) $rIdx) + 1] ?? [];
                $nextE = strtolower(trim((string) ($nextRow['E'] ?? '')));
                $dataStartRow = str_contains($nextE, 'ts-') ? ((int) $rIdx) + 2 : ((int) $rIdx) + 1;
                break;
            }
        }

        for ($r = $dataStartRow; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $no = trim((string)($row['A'] ?? ''));
            $nama = trim((string)($row['B'] ?? ''));
            $lowerNo = strtolower($no);

            if (str_contains($lowerNo, 'jumlah') || str_starts_with($lowerNo, 'l:') || str_starts_with($lowerNo, '1.') || str_starts_with($lowerNo, 'keterangan')) {
                continue;
            }
            if ($nama === '' || $no === '…' || $no === '...') {
                continue;
            }

            $cells = [
                $no ?: (string)(count($rows) + 1),
                $nama,
                trim((string)($row['C'] ?? '')),
                trim((string)($row['D'] ?? '')),
                trim((string)($row['E'] ?? '')),
                trim((string)($row['F'] ?? '')),
                trim((string)($row['G'] ?? '')),
                trim((string)($row['H'] ?? '')),
            ];

            $rows[] = ['cells' => $cells];
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'],
            'table_rows' => $rows,
            'summary_data' => [
                'total_rows' => count($rows),
                'header_structure' => $schema['header_rows'] ?? null,
                'has_total' => $schema['has_total'] ?? true,
                'total_label' => $schema['total_label'] ?? 'Jumlah',
                'total_label_col' => $schema['total_label_col'] ?? 1,
                'sum_cols' => $schema['sum_cols'] ?? [4, 5, 6],
                'note' => $schema['note'] ?? '',
            ],
        ];
    }

    /**
     * Tabel 3.C.3 & 4.C.3: Perolehan HKI
     */
    private function parseTable3C3(array $data, ?Worksheet $sheet = null, string $tableCode = '3.C.3'): array
    {
        $schema = self::getTableSchema($tableCode) ?? self::getTableSchema('3.C.3');
        $rows = [];

        for ($r = 4; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $no = trim((string)($row['A'] ?? ''));
            $judul = trim((string)($row['B'] ?? ''));

            if ($judul === '' || str_contains(strtolower($no), 'jumlah') || $no === '…') {
                continue;
            }

            $cells = [
                $no ?: (string)(count($rows) + 1),
                $judul,
                trim((string)($row['C'] ?? '')),
                trim((string)($row['D'] ?? '')),
                trim((string)($row['E'] ?? '')),
                trim((string)($row['F'] ?? '')),
                trim((string)($row['G'] ?? '')),
                trim((string)($row['H'] ?? '')),
            ];

            $rows[] = ['cells' => $cells];
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'],
            'table_rows' => $rows,
            'summary_data' => [
                'total_rows' => count($rows),
                'header_structure' => $schema['header_rows'],
            ],
        ];
    }

    /**
     * Tabel 5.1: Sistem Tata Kelola
     */
    private function parseTable51(array $data): array
    {
        $rows = [];
        for ($r = 4; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $jenis = trim((string)($row['B'] ?? ''));
            if ($jenis === '' || $jenis === '…' || $jenis === '...') {
                continue;
            }

            $cells = [
                trim((string)($row['A'] ?? (count($rows) + 1))),
                $jenis,
                trim((string)($row['C'] ?? '')),
                trim((string)($row['D'] ?? '')),
                trim((string)($row['E'] ?? '')),
                trim((string)($row['F'] ?? '')),
            ];

            $rows[] = [
                'cells' => $cells,
                'no' => trim((string)($row['A'] ?? (count($rows) + 1))),
                'jenis_tata_kelola' => $jenis,
                'nama_sistem' => trim((string)($row['C'] ?? '')),
                'akses' => trim((string)($row['D'] ?? '')),
                'unit_pengelola' => trim((string)($row['E'] ?? '')),
                'link_bukti' => trim((string)($row['F'] ?? '')),
            ];
        }

        return [
            'dynamic_headers' => ['No', 'Jenis Tata Kelola', 'Nama Sistem Informasi', 'Akses (Lokal/Internet)', 'Unit Kerja Pengelola', 'Link Bukti'],
            'table_rows' => $rows,
            'summary_data' => ['total' => count($rows)],
        ];
    }

    /**
     * Tabel 5.2: Sarpras Pendidikan
     */
    private function parseTable52(array $data): array
    {
        $schema = self::getTableSchema('5.2');
        $rows = [];
        $noteLines = [];
        $inNotes = false;
        $dataStartRow = 3;

        foreach ($data as $rIdx => $row) {
            $colA = strtolower(trim((string) ($row['A'] ?? '')));
            $colB = strtolower(trim((string) ($row['B'] ?? '')));
            if (str_contains($colA, 'nama prasarana') && str_contains($colB, 'daya tampung')) {
                $dataStartRow = ((int) $rIdx) + 1;
                break;
            }
        }

        for ($r = $dataStartRow; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $nonEmpty = array_filter($row, fn ($v) => $v !== null && trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }
            if ($inNotes) {
                $noteLines[] = trim(implode(' ', array_values(array_unique(array_map(fn ($v) => trim((string) $v), $nonEmpty)))));
                continue;
            }
            $kind = $this->detectRowKind($row);
            if ($kind === 'note_start') {
                $inNotes = true;
                $firstText = trim((string) ($row['A'] ?? ''));
                if (preg_match('/^(?:keterangan|catatan)\s*:?\s*(.*)$/i', $firstText, $m)) {
                    if (trim($m[1]) !== '') {
                        $noteLines[] = trim($m[1]);
                    }
                } elseif ($firstText !== '') {
                    $noteLines[] = $firstText;
                }
                continue;
            }

            $prasarana = trim((string)($row['A'] ?? ''));
            if ($prasarana === '' || $prasarana === '…' || $prasarana === '...') {
                continue;
            }
            if (str_contains(strtolower($prasarana), 'nama prasarana') && str_contains(strtolower((string)($row['B'] ?? '')), 'daya tampung')) {
                continue;
            }

            $linkBukti = trim((string)($row['H'] ?? '')) ?: trim((string)($row['G'] ?? ''));
            $cells = [
                $prasarana,
                trim((string)($row['B'] ?? '')),
                trim((string)($row['C'] ?? '')),
                trim((string)($row['D'] ?? '')),
                trim((string)($row['E'] ?? '')),
                trim((string)($row['F'] ?? '')),
                $linkBukti,
            ];

            $rows[] = [
                'cells' => $cells,
                'nama_prasarana' => $prasarana,
                'daya_tampung' => trim((string)($row['B'] ?? '')),
                'luas_ruang' => trim((string)($row['C'] ?? '')),
                'kepemilikan' => trim((string)($row['D'] ?? '')),
                'lisensi' => trim((string)($row['E'] ?? '')),
                'perangkat' => trim((string)($row['F'] ?? '')),
                'link_bukti' => $linkBukti,
            ];
        }

        return [
            'dynamic_headers' => $schema['leaf_headers'],
            'table_rows' => $rows,
            'summary_data' => [
                'total' => count($rows),
                'note' => !empty($noteLines) ? implode("\n", $noteLines) : ($schema['note'] ?? ''),
            ],
        ];
    }

    /**
     * Tabel 6: Kesesuaian Visi, Misi
     */
    private function parseTable6(array $data): array
    {
        $visiRow = 3;
        $misiRow = 5;
        $foundVisi = false;
        $foundMisi = false;

        foreach ($data as $rIdx => $row) {
            $colA = strtolower(trim((string) ($row['A'] ?? '')));
            $colB = strtolower(trim((string) ($row['B'] ?? '')));
            if (!$foundVisi && $colA === 'visi pt' && str_contains($colB, 'visi upps')) {
                $visiRow = ((int) $rIdx) + 1;
                $foundVisi = true;
            } elseif (!$foundMisi && $colA === 'misi pt' && str_contains($colB, 'misi upps')) {
                $misiRow = ((int) $rIdx) + 1;
                $foundMisi = true;
            }
        }

        $visiPt = trim((string) ($data[$visiRow]['A'] ?? ''));
        $visiUpps = trim((string) ($data[$visiRow]['B'] ?? ''));
        $visiPs = trim((string) ($data[$visiRow]['C'] ?? ''));
        $misiPt = trim((string) ($data[$misiRow]['A'] ?? ''));
        $misiUpps = trim((string) ($data[$misiRow]['B'] ?? ''));
        $misiPs = trim((string) ($data[$misiRow]['C'] ?? ''));

        $headers = ['Visi PT', 'Visi UPPS', 'Visi Keilmuan PS', 'Misi PT', 'Misi UPPS'];
        $cells = [$visiPt, $visiUpps, $visiPs, $misiPt, $misiUpps];
        if ($misiPs !== '') {
            $headers[] = 'Misi PS';
            $cells[] = $misiPs;
        }

        return [
            'dynamic_headers' => $headers,
            'table_rows' => [
                [
                    'cells' => $cells,
                    'visi_pt' => $visiPt,
                    'visi_upps' => $visiUpps,
                    'visi_keilmuan_ps' => $visiPs,
                    'misi_pt' => $misiPt,
                    'misi_upps' => $misiUpps,
                    'misi_ps' => $misiPs,
                ]
            ],
            'summary_data' => [],
        ];
    }

    /**
     * Parser fleksibel universal yang membaca struktur header gabungan (multi-baris),
     * baris data apa adanya (tanpa memaksa 0 pada sel kosong), baris Total/Rata-rata,
     * serta blok Keterangan/Catatan kaki langsung dari file Excel yang diunggah.
     */
    private function parseWorksheetFlexibly(array $data, string $tableCode, ?Worksheet $sheet = null): array
    {
        $schema = self::getTableSchema($tableCode);
        $totalRowsInData = count($data);
        if ($totalRowsInData === 0) {
            return [
                'dynamic_headers' => $schema['leaf_headers'] ?? [],
                'table_rows' => [],
                'summary_data' => ['total' => 0],
            ];
        }

        // 1. Deteksi baris awal header (lewati baris judul seperti "Tabel 2.A.1 ...")
        $headerStartRow = 1;
        for ($r = 1; $r <= min(6, $totalRowsInData); $r++) {
            $nonEmpty = array_filter($data[$r] ?? [], fn ($v) => $v !== null && trim((string) $v) !== '');
            if (count($nonEmpty) >= 2) {
                $headerStartRow = $r;
                break;
            }
        }

        // 2. Deteksi baris akhir header berdasarkan merge cell vertikal/horizontal pada worksheet
        // (abaikan merge di baris data setelah muncul baris angka, seperti B5:E5 pada Tabel 2.C)
        $firstNumericRow = PHP_INT_MAX;
        for ($r = $headerStartRow + 1; $r <= min($headerStartRow + 4, $totalRowsInData); $r++) {
            foreach ($data[$r] ?? [] as $val) {
                $vStr = trim((string) $val);
                if ($vStr !== '' && is_numeric($vStr)) {
                    $firstNumericRow = $r;
                    break 2;
                }
            }
        }

        $headerEndRow = $headerStartRow;
        $mergeList = $sheet ? $sheet->getMergeCells() : [];
        foreach ($mergeList as $range) {
            if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $range, $m)) {
                $r1 = (int) $m[2];
                $r2 = (int) $m[4];
                if ($r1 >= $headerStartRow && $r1 <= $headerStartRow + 2 && $r2 > $headerEndRow && $r2 <= $headerStartRow + 3 && $r2 < $firstNumericRow) {
                    $headerEndRow = $r2;
                }
            }
        }

        // Jika belum terdeteksi dari merge, cek apakah baris berikutnya tampak seperti sub-header
        if ($headerEndRow === $headerStartRow && isset($data[$headerStartRow + 1])) {
            $nextRow = $data[$headerStartRow + 1];
            $nextNonEmpty = array_filter($nextRow, fn ($v) => $v !== null && trim((string) $v) !== '');
            $hasNumeric = false;
            foreach ($nextNonEmpty as $v) {
                if (is_numeric(trim((string) $v))) {
                    $hasNumeric = true;
                    break;
                }
            }
            if (!$hasNumeric && trim((string) ($nextRow['A'] ?? '')) === '' && count($nextNonEmpty) >= 2) {
                $headerEndRow = $headerStartRow + 1;
            }
        }

        // 3. Tentukan jangkauan kolom aktif (minColIdx .. maxColIdx) dari seluruh baris header
        $minColIdx = PHP_INT_MAX;
        $maxColIdx = 0;
        for ($r = $headerStartRow; $r <= $headerEndRow; $r++) {
            foreach ($data[$r] ?? [] as $colLetter => $val) {
                if ($val !== null && trim((string) $val) !== '') {
                    $idx = Coordinate::columnIndexFromString($colLetter);
                    if ($idx < $minColIdx) {
                        $minColIdx = $idx;
                    }
                    if ($idx > $maxColIdx) {
                        $maxColIdx = $idx;
                    }
                }
            }
        }
        // Pastikan jangkauan merge horizontal pada header juga dihitung
        foreach ($mergeList as $range) {
            if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $range, $m)) {
                $r1 = (int) $m[2];
                $r2 = (int) $m[4];
                if ($r1 >= $headerStartRow && $r2 <= $headerEndRow) {
                    $c1 = Coordinate::columnIndexFromString($m[1]);
                    $c2 = Coordinate::columnIndexFromString($m[3]);
                    if ($c1 < $minColIdx) {
                        $minColIdx = $c1;
                    }
                    if ($c2 > $maxColIdx) {
                        $maxColIdx = $c2;
                    }
                }
            }
        }

        if ($maxColIdx === 0 || $minColIdx > $maxColIdx) {
            return [
                'dynamic_headers' => $schema['leaf_headers'] ?? [],
                'table_rows' => [],
                'summary_data' => ['total' => 0],
            ];
        }

        $colOffset = $minColIdx - 1;

        // 4. Bangun peta nilai header per (row, colIdx) dengan memperhitungkan sel tergabung
        $headerGrid = [];
        for ($r = $headerStartRow; $r <= $headerEndRow; $r++) {
            for ($c = $minColIdx; $c <= $maxColIdx; $c++) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $headerGrid[$r][$c] = trim((string) ($data[$r][$colLetter] ?? ''));
            }
        }

        $topMerges = [];
        $midMerges = [];
        foreach ($mergeList as $range) {
            if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $range, $m)) {
                $c1 = Coordinate::columnIndexFromString($m[1]);
                $r1 = (int) $m[2];
                $c2 = Coordinate::columnIndexFromString($m[3]);
                $r2 = (int) $m[4];
                if ($r1 >= $headerStartRow && $r2 <= $headerEndRow && $c1 >= $minColIdx) {
                    $masterVal = $headerGrid[$r1][$c1] ?? '';
                    for ($rr = $r1; $rr <= $r2; $rr++) {
                        for ($cc = $c1; $cc <= $c2; $cc++) {
                            if (($headerGrid[$rr][$cc] ?? '') === '') {
                                $headerGrid[$rr][$cc] = $masterVal;
                            }
                        }
                    }
                    if ($r1 === $headerStartRow) {
                        $topMerges[$c1] = [
                            'startCol' => $c1,
                            'endCol' => $c2,
                            'rowspan' => $r2 - $r1 + 1,
                            'colspan' => $c2 - $c1 + 1,
                            'label' => $masterVal,
                        ];
                    } elseif ($r1 === $headerStartRow + 1) {
                        $midMerges[$c1] = [
                            'startCol' => $c1,
                            'endCol' => $c2,
                            'rowspan' => $r2 - $r1 + 1,
                            'colspan' => $c2 - $c1 + 1,
                            'label' => $masterVal,
                        ];
                    }
                }
            }
        }

        // 5. Bangun dynamic_headers (leaf) & header_structure (2-tier atau 3-tier bertingkat)
        $colLetters = [];
        $leafHeaders = [];
        for ($c = $minColIdx; $c <= $maxColIdx; $c++) {
            $colLetters[] = Coordinate::stringFromColumnIndex($c);
            $leaf = '';
            for ($r = $headerEndRow; $r >= $headerStartRow; $r--) {
                if (($headerGrid[$r][$c] ?? '') !== '') {
                    $leaf = $headerGrid[$r][$c];
                    break;
                }
            }
            $leafHeaders[] = $leaf !== '' ? $leaf : ('Kolom ' . Coordinate::stringFromColumnIndex($c));
        }

        $headerStructure = null;
        $numHeaderRows = $headerEndRow - $headerStartRow + 1;
        if ($numHeaderRows >= 3) {
            $tier0 = [];
            $tier1 = [];
            $tier2 = [];
            $c = $minColIdx;
            while ($c <= $maxColIdx) {
                $relIdx = $c - $minColIdx;
                if (isset($topMerges[$c])) {
                    $mInfo = $topMerges[$c];
                    $rSpan = min($numHeaderRows, max(1, $mInfo['rowspan']));
                    $tier0[] = [
                        'label' => $mInfo['label'],
                        'colIdx' => $relIdx,
                        'colspan' => $mInfo['colspan'],
                        'rowspan' => $rSpan,
                    ];
                    if ($rSpan < $numHeaderRows) {
                        $cc = $mInfo['startCol'];
                        while ($cc <= $mInfo['endCol']) {
                            $relCc = $cc - $minColIdx;
                            if (isset($midMerges[$cc])) {
                                $mm = $midMerges[$cc];
                                $mSpan = min($numHeaderRows - $rSpan, max(1, $mm['rowspan']));
                                $tier1[] = [
                                    'label' => $mm['label'],
                                    'colIdx' => $relCc,
                                    'colspan' => $mm['colspan'],
                                    'rowspan' => $mSpan,
                                ];
                                if ($rSpan + $mSpan < $numHeaderRows) {
                                    for ($ccc = $mm['startCol']; $ccc <= $mm['endCol']; $ccc++) {
                                        $relCcc = $ccc - $minColIdx;
                                        $tier2[] = [
                                            'label' => $leafHeaders[$relCcc],
                                            'colIdx' => $relCcc,
                                        ];
                                    }
                                }
                                $cc = $mm['endCol'] + 1;
                            } else {
                                $midVal = $headerGrid[$headerStartRow + 1][$cc] ?? '';
                                $botVal = $headerGrid[$headerEndRow][$cc] ?? '';
                                if ($midVal === $botVal || $botVal === '') {
                                    $tier1[] = [
                                        'label' => $leafHeaders[$relCc],
                                        'colIdx' => $relCc,
                                        'colspan' => 1,
                                        'rowspan' => $numHeaderRows - $rSpan,
                                    ];
                                } else {
                                    $tier1[] = [
                                        'label' => $midVal,
                                        'colIdx' => $relCc,
                                        'colspan' => 1,
                                        'rowspan' => 1,
                                    ];
                                    $tier2[] = [
                                        'label' => $leafHeaders[$relCc],
                                        'colIdx' => $relCc,
                                    ];
                                }
                                $cc++;
                            }
                        }
                    }
                    $c = $mInfo['endCol'] + 1;
                } else {
                    $tier0[] = [
                        'label' => $leafHeaders[$relIdx],
                        'colIdx' => $relIdx,
                        'colspan' => 1,
                        'rowspan' => $numHeaderRows,
                    ];
                    $c++;
                }
            }
            if (!empty($tier2)) {
                $headerStructure = [$tier0, $tier1, $tier2];
            } elseif (!empty($tier1)) {
                $headerStructure = [$tier0, $tier1];
            }
        } elseif ($headerEndRow > $headerStartRow) {
            $tier0 = [];
            $tier1 = [];
            $c = $minColIdx;
            while ($c <= $maxColIdx) {
                $relIdx = $c - $minColIdx;
                if (isset($topMerges[$c])) {
                    $mInfo = $topMerges[$c];
                    $spansFullHeight = ($mInfo['rowspan'] >= ($headerEndRow - $headerStartRow + 1));
                    if ($spansFullHeight && $mInfo['colspan'] === 1) {
                        $tier0[] = [
                            'label' => $mInfo['label'],
                            'colIdx' => $relIdx,
                            'colspan' => 1,
                            'rowspan' => 2,
                        ];
                    } else {
                        $tier0[] = [
                            'label' => $mInfo['label'],
                            'colIdx' => $relIdx,
                            'colspan' => $mInfo['colspan'],
                            'rowspan' => 1,
                        ];
                        for ($cc = $mInfo['startCol']; $cc <= $mInfo['endCol']; $cc++) {
                            $relCc = $cc - $minColIdx;
                            $tier1[] = [
                                'label' => $leafHeaders[$relCc],
                                'colIdx' => $relCc,
                            ];
                        }
                    }
                    $c = $mInfo['endCol'] + 1;
                } else {
                    $topVal = $headerGrid[$headerStartRow][$c] ?? '';
                    $bottomVal = $headerGrid[$headerEndRow][$c] ?? '';
                    if ($topVal === $bottomVal || $bottomVal === '') {
                        $tier0[] = [
                            'label' => $leafHeaders[$relIdx],
                            'colIdx' => $relIdx,
                            'colspan' => 1,
                            'rowspan' => 2,
                        ];
                    } else {
                        $tier0[] = [
                            'label' => $topVal,
                            'colIdx' => $relIdx,
                            'colspan' => 1,
                            'rowspan' => 1,
                        ];
                        $tier1[] = [
                            'label' => $leafHeaders[$relIdx],
                            'colIdx' => $relIdx,
                        ];
                    }
                    $c++;
                }
            }
            if (!empty($tier1)) {
                $headerStructure = [$tier0, $tier1];
            }
        }

        // 6. Ekstrak baris data, baris Total/Rata-rata, merge sel data, dan Keterangan/Catatan kaki
        $dataRowMerges = [];
        foreach ($mergeList as $range) {
            if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $range, $m)) {
                $c1 = Coordinate::columnIndexFromString($m[1]);
                $r1 = (int) $m[2];
                $c2 = Coordinate::columnIndexFromString($m[3]);
                $r2 = (int) $m[4];
                if ($r1 > $headerEndRow && $c1 >= $minColIdx && $c1 <= $maxColIdx && ($c2 > $c1 || $r2 > $r1)) {
                    $dataRowMerges[] = [
                        'c1' => $c1 - $minColIdx,
                        'c2' => min($maxColIdx, $c2) - $minColIdx,
                        'r1' => $r1,
                        'r2' => $r2,
                    ];
                }
            }
        }

        $rows = [];
        $excelRowToDataIdx = [];
        $detectedTotal = false;
        $detectedAverage = false;
        $totalLabelCol = 0;
        $totalLabelText = null;
        $noteLines = [];
        $inNotes = false;

        for ($r = $headerEndRow + 1; $r <= $totalRowsInData; $r++) {
            $row = $data[$r] ?? [];
            $nonEmpty = array_filter($row, fn ($v) => $v !== null && trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            if ($inNotes) {
                $uniqueParts = array_values(array_unique(array_map(fn ($v) => trim((string) $v), $nonEmpty)));
                $noteLines[] = trim(implode(' ', $uniqueParts));
                continue;
            }

            $kind = $this->detectRowKind($row);
            if ($kind === 'note_start') {
                $inNotes = true;
                $firstText = trim((string) ($row['A'] ?? ''));
                if (preg_match('/^(?:keterangan|catatan)\s*:?\s*(.*)$/i', $firstText, $m)) {
                    if (trim($m[1]) !== '') {
                        $noteLines[] = trim($m[1]);
                    }
                } elseif ($firstText !== '') {
                    $noteLines[] = $firstText;
                }
                continue;
            }
            if ($kind === 'summary_total') {
                $detectedTotal = true;
                foreach ($colLetters as $cIdx => $colLetter) {
                    $rawTxt = trim((string) ($row[$colLetter] ?? ''));
                    $cellTxt = strtolower($rawTxt);
                    if ($cellTxt !== '' && (str_contains($cellTxt, 'jumlah') || str_starts_with($cellTxt, 'total'))) {
                        $totalLabelCol = $cIdx;
                        $totalLabelText = $rawTxt;
                        break;
                    }
                }
                continue;
            }
            if ($kind === 'summary_avg') {
                $detectedAverage = true;
                continue;
            }
            if ($detectedTotal && str_starts_with(strtolower(trim((string) ($row[$colLetters[0]] ?? ''))), 'persentase')) {
                continue;
            }

            $firstCell = trim((string) ($row['A'] ?? ''));
            if ($firstCell === '…' || $firstCell === '...') {
                continue;
            }

            $cells = [];
            $hasAnyCellValue = false;
            foreach ($colLetters as $colLetter) {
                $val = trim((string) ($row[$colLetter] ?? ''));
                if ($val !== '') {
                    $hasAnyCellValue = true;
                }
                $cells[] = $val;
            }

            if (!$hasAnyCellValue) {
                continue;
            }

            $excelRowToDataIdx[$r] = count($rows);
            $rowData = ['cells' => $cells];
            foreach ($leafHeaders as $cIdx => $hName) {
                $rowData[$hName] = $cells[$cIdx] ?? '';
            }
            $rows[] = $rowData;
        }

        $rowMerges = [];
        foreach ($dataRowMerges as $dm) {
            if (isset($excelRowToDataIdx[$dm['r1']])) {
                $startIdx = $excelRowToDataIdx[$dm['r1']];
                $endIdx = $excelRowToDataIdx[$dm['r2']] ?? $startIdx;
                $rowspan = max(1, $endIdx - $startIdx + 1);
                $colspan = max(1, $dm['c2'] - $dm['c1'] + 1);
                $rowMerges[] = [
                    'colIdx' => $dm['c1'],
                    'endCol' => $dm['c2'],
                    'startRow' => $startIdx,
                    'endRow' => max($startIdx, $endIdx),
                    'rowspan' => $rowspan,
                    'colspan' => $colspan,
                    'value' => $rows[$startIdx]['cells'][$dm['c1']] ?? '',
                ];
            }
        }

        // 7. Ekstrak warna sel & font dari Excel (Header dan Baris Data) agar tampilan mengikuti warna Excel
        $headerStyles = [];
        $cellStyles = [];
        if ($sheet !== null) {
            if ($headerStructure && is_array($headerStructure)) {
                foreach ($headerStructure as $tIdx => $tCols) {
                    $excelHeaderRow = $headerStartRow + $tIdx;
                    foreach ($tCols as $hCol) {
                        $cIdx = (int) ($hCol['colIdx'] ?? 0);
                        $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1 + $colOffset);
                        $st = $this->extractCellColorStyle($sheet, $colLetter . $excelHeaderRow);
                        if ($st !== null) {
                            $headerStyles["{$tIdx}_{$cIdx}"] = $st;
                        }
                    }
                }
            } else {
                foreach ($colLetters as $cIdx => $colLetter) {
                    $st = $this->extractCellColorStyle($sheet, $colLetter . $headerStartRow);
                    if ($st !== null) {
                        $headerStyles["0_{$cIdx}"] = $st;
                    }
                }
            }

            foreach ($excelRowToDataIdx as $excelRow => $dataIdx) {
                foreach ($colLetters as $cIdx => $colLetter) {
                    $st = $this->extractCellColorStyle($sheet, $colLetter . $excelRow);
                    if ($st !== null) {
                        $cellStyles["{$dataIdx}_{$cIdx}"] = $st;
                    }
                }
            }
        }

        $sumCols = [];
        if (($detectedTotal || $detectedAverage) && !empty($rows)) {
            foreach ($leafHeaders as $cIdx => $hName) {
                if ($cIdx === $totalLabelCol) {
                    continue;
                }
                foreach ($rows as $rItem) {
                    $cellVal = trim((string) ($rItem['cells'][$cIdx] ?? ''));
                    if ($cellVal !== '' && is_numeric($cellVal)) {
                        $sumCols[] = $cIdx;
                        break;
                    }
                }
            }
        }

        $summary = [
            'total' => count($rows),
            'header_structure' => $headerStructure,
            'row_merges' => $rowMerges,
            'header_styles' => $headerStyles,
            'cell_styles' => $cellStyles,
            'has_total' => $detectedTotal,
            'has_average' => $detectedAverage,
            'total_label_col' => $totalLabelCol,
            'total_label' => $totalLabelText ?: ($schema['total_label'] ?? 'Jumlah'),
            'sum_cols' => $sumCols,
        ];
        if (!empty($noteLines)) {
            $summary['note'] = implode("\n", $noteLines);
        }

        return [
            'dynamic_headers' => $leafHeaders,
            'table_rows' => $rows,
            'summary_data' => $summary,
        ];
    }

    private function extractCellColorStyle(?Worksheet $sheet, string $coord): ?array
    {
        if ($sheet === null) {
            return null;
        }
        try {
            $style = $sheet->getStyle($coord);
            $fill = $style->getFill();
            $bgHex = null;
            if ($fill->getFillType() !== Fill::FILL_NONE) {
                $argb = strtoupper((string) $fill->getStartColor()->getARGB());
                if (strlen($argb) === 8) {
                    $rgb = substr($argb, 2);
                    if ($rgb !== 'FFFFFF' && $rgb !== '000000') {
                        $bgHex = '#' . $rgb;
                    }
                }
            }

            $font = $style->getFont();
            $bold = (bool) $font->getBold();
            $fontHex = null;
            $fontArgb = strtoupper((string) $font->getColor()->getARGB());
            if (strlen($fontArgb) === 8) {
                $fRgb = substr($fontArgb, 2);
                if ($fRgb !== '000000' && !($bgHex === null && $fRgb === 'FFFFFF')) {
                    $fontHex = '#' . $fRgb;
                }
            }

            if ($bgHex === null && $fontHex === null && !$bold) {
                return null;
            }

            $res = [];
            if ($bgHex !== null) {
                $res['bg'] = $bgHex;
            }
            if ($fontHex !== null) {
                $res['color'] = $fontHex;
            }
            if ($bold) {
                $res['bold'] = true;
            }
            return $res;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Generic parser for any other sheets with automatic merged header detection.
     */
    private function parseGenericTable(array $data, string $tableCode, ?Worksheet $sheet = null): array
    {
        if ($sheet !== null && !empty($sheet->getMergeCells())) {
            $flex = $this->parseWorksheetFlexibly($data, $tableCode, $sheet);
            if (!empty($flex['dynamic_headers']) && !empty($flex['table_rows'])) {
                return $flex;
            }
        }

        // Check schema registry first
        $schema = self::getTableSchema($tableCode);

        $headerRow = 3;
        // Search first non-empty header row
        for ($r = 1; $r <= min(5, count($data)); $r++) {
            $nonEmpty = array_filter($data[$r] ?? [], fn($v) => $v !== null && trim((string)$v) !== '');
            if (count($nonEmpty) >= 3) {
                $headerRow = $r;
                break;
            }
        }

        $headers = [];
        foreach ($data[$headerRow] ?? [] as $col => $val) {
            $val = trim((string)$val);
            if ($val !== '') {
                $headers[$col] = $val;
            }
        }

        if (empty($headers) && $schema) {
            $headers = $schema['leaf_headers'];
        }

        $rows = [];
        $detectedTotal = false;
        $detectedAverage = false;
        $noteLines = [];
        $inNotes = false;

        for ($r = $headerRow + 1; $r <= count($data); $r++) {
            $row = $data[$r] ?? [];
            $nonEmpty = array_filter($row, fn($v) => $v !== null && trim((string)$v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            if ($inNotes) {
                $noteLines[] = trim(implode(' ', array_map(fn ($v) => trim((string) $v), $nonEmpty)));
                continue;
            }

            $kind = $this->detectRowKind($row);
            if ($kind === 'note_start') {
                $inNotes = true;
                continue;
            }
            if ($kind === 'summary_total') {
                $detectedTotal = true;
                continue;
            }
            if ($kind === 'summary_avg') {
                $detectedAverage = true;
                continue;
            }

            $cells = [];
            foreach ($headers as $col => $hName) {
                $cells[] = trim((string)($row[$col] ?? ''));
            }

            $rowData = ['cells' => $cells];
            foreach ($headers as $col => $hName) {
                $rowData[$hName] = trim((string)($row[$col] ?? ''));
            }
            $rows[] = $rowData;
        }

        $summary = ['total' => count($rows)];
        if ($schema) {
            $summary['header_structure'] = $schema['header_rows'] ?? null;
            $summary['has_total'] = ($schema['has_total'] ?? false) || $detectedTotal;
            $summary['has_average'] = ($schema['has_average'] ?? false) || $detectedAverage;
            $summary['total_label_col'] = $schema['total_label_col'] ?? 1;
            $summary['sum_cols'] = $schema['sum_cols'] ?? [];
            $summary['note'] = !empty($noteLines) ? implode("\n", $noteLines) : ($schema['note'] ?? null);
        } else {
            $summary['has_total'] = $detectedTotal;
            $summary['has_average'] = $detectedAverage;
            $summary['total_label_col'] = 1;
            $summary['sum_cols'] = [];
            if (!empty($noteLines)) {
                $summary['note'] = implode("\n", $noteLines);
            }
        }

        if (($summary['has_total'] || $summary['has_average']) && empty($summary['sum_cols']) && !empty($rows)) {
            $headerKeys = array_values($headers);
            foreach ($headerKeys as $cIdx => $hName) {
                if ($cIdx === 0 || $cIdx === ($summary['total_label_col'] ?? 1)) {
                    continue;
                }
                foreach ($rows as $rItem) {
                    $cellVal = trim((string) ($rItem['cells'][$cIdx] ?? ''));
                    if ($cellVal !== '' && is_numeric($cellVal)) {
                        $summary['sum_cols'][] = $cIdx;
                        break;
                    }
                }
            }
        }

        return [
            'dynamic_headers' => array_values($headers),
            'table_rows' => $rows,
            'summary_data' => $summary,
        ];
    }

    private function detectRowKind(array $row): string
    {
        $nonEmptyTexts = [];
        foreach ($row as $val) {
            $txt = strtolower(trim((string) $val));
            if ($txt !== '') {
                $nonEmptyTexts[] = $txt;
                if (count($nonEmptyTexts) >= 2) {
                    break;
                }
            }
        }
        $firstCol = $nonEmptyTexts[0] ?? '';
        $firstTwo = implode(' ', $nonEmptyTexts);

        if (
            str_starts_with($firstCol, 'keterangan')
            || str_starts_with($firstCol, 'kode mk:')
            || str_starts_with($firstCol, 'catatan:')
            || str_starts_with($firstCol, '●')
            || str_starts_with($firstCol, '•')
            || str_starts_with($firstCol, '*)')
            || str_starts_with($firstCol, '**)')
            || str_starts_with($firstCol, 'l: lokal')
        ) {
            return 'note_start';
        }
        $totalPattern = '/^(jumlah(\s*\*|\s+(dana|rekognisi|publikasi|hki|mitra\s+kerjasama|judul\s+pkm|diseminasi.*|jenis\s+hibah.*|penelitian|pkm|kerjasama))?|total(\s*\*|\s+sks.*)?)$/i';
        if (preg_match($totalPattern, $firstCol) || (isset($nonEmptyTexts[1]) && preg_match($totalPattern, $nonEmptyTexts[1]))) {
            return 'summary_total';
        }
        if (str_contains($firstTwo, 'rata-rata') || str_contains($firstTwo, 'rata rata')) {
            return 'summary_avg';
        }

        return 'data';
    }

    /**
     * Export LKPS submission data to a clean Excel file with merged headers support.
     */
    public function exportToExcel(string $tableCode, string $tableName, array $headers, array $rows, ?array $summaryData = null): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($tableCode);

        // Title in A1
        $sheet->setCellValue('A1', "Tabel {$tableCode} {$tableName}");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $schema = self::getTableSchema($tableCode);
        $headerStructure = $summaryData['header_structure'] ?? ($schema['header_rows'] ?? null);

        $dataStartRow = 4;

        if ($headerStructure && is_array($headerStructure) && count($headerStructure) >= 2) {
            // MULTI-LEVEL MERGED HEADERS (2 atau 3 Tiers)
            $tierCount = count($headerStructure);
            foreach ($headerStructure as $tierIdx => $tierCells) {
                if (!is_array($tierCells)) {
                    continue;
                }
                $startRow = 2 + $tierIdx;
                $colCursor = 1;
                foreach ($tierCells as $th) {
                    $label = $th['label'] ?? '';
                    $colspan = (int) ($th['colspan'] ?? 1);
                    $rowspan = (int) ($th['rowspan'] ?? 1);
                    $targetCol = isset($th['colIdx']) ? ((int) $th['colIdx'] + 1) : $colCursor;

                    $startColLetter = Coordinate::stringFromColumnIndex($targetCol);
                    $endColLetter = Coordinate::stringFromColumnIndex($targetCol + $colspan - 1);
                    $endRow = $startRow + $rowspan - 1;

                    $sheet->setCellValue($startColLetter . $startRow, $label);
                    if ($colspan > 1 || $rowspan > 1) {
                        $sheet->mergeCells("{$startColLetter}{$startRow}:{$endColLetter}{$endRow}");
                    }
                    $colCursor = $targetCol + $colspan;
                }
            }

            $maxColLetter = Coordinate::stringFromColumnIndex(count($headers));
            $headerLastRow = 1 + $tierCount;
            $sheet->getStyle("A2:{$maxColLetter}{$headerLastRow}")->getFont()->setBold(true);
            $sheet->getStyle("A2:{$maxColLetter}{$headerLastRow}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
            $sheet->getStyle("A2:{$maxColLetter}{$headerLastRow}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFF1F5F9');
            $sheet->getStyle("A2:{$maxColLetter}{$headerLastRow}")->getBorders()
                ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

            $dataStartRow = $headerLastRow + 1;
        } else {
            // SINGLE LEVEL HEADERS (Row 3)
            $colIdx = 1;
            foreach ($headers as $header) {
                $cellCoord = Coordinate::stringFromColumnIndex($colIdx) . '3';
                $sheet->setCellValue($cellCoord, $header);
                $sheet->getStyle($cellCoord)->getFont()->setBold(true);
                $sheet->getStyle($cellCoord)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $colIdx++;
            }
            $maxColLetter = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle("A3:{$maxColLetter}3")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFF1F5F9');
            $sheet->getStyle("A3:{$maxColLetter}3")->getBorders()
                ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

            $dataStartRow = 4;
        }

        // Data Rows
        $rowNum = $dataStartRow;
        foreach ($rows as $row) {
            $colIdx = 1;
            foreach ($headers as $headerKey => $headerName) {
                $val = '';
                if (isset($row['cells']) && is_array($row['cells'])) {
                    $val = $row['cells'][$colIdx - 1] ?? '';
                } elseif (isset($row[$headerName])) {
                    $val = $row[$headerName];
                } elseif (isset($row[$headerKey])) {
                    $val = $row[$headerKey];
                } elseif (is_array($row)) {
                    $val = array_values($row)[$colIdx - 1] ?? '';
                }
                if (is_array($val)) {
                    $val = json_encode($val);
                }

                $cellCoord = Coordinate::stringFromColumnIndex($colIdx) . $rowNum;
                $sheet->setCellValue($cellCoord, $val);
                $colIdx++;
            }
            $sheet->getStyle("A{$rowNum}:" . Coordinate::stringFromColumnIndex(count($headers)) . "{$rowNum}")
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR);
            $rowNum++;
        }

        // Apply custom cell merges (vertical row merges, horizontal column merges, or 2D cell blocks)
        $rowMerges = $summaryData['row_merges'] ?? [];
        if (!empty($rowMerges) && is_array($rowMerges)) {
            foreach ($rowMerges as $rm) {
                if (isset($rm['colIdx'], $rm['startRow'], $rm['endRow'])) {
                    $startColIdx = (int) $rm['colIdx'];
                    $endColIdx = isset($rm['endCol']) ? (int) $rm['endCol'] : $startColIdx;
                    $startColLetter = Coordinate::stringFromColumnIndex($startColIdx + 1);
                    $endColLetter = Coordinate::stringFromColumnIndex($endColIdx + 1);
                    $startR = $dataStartRow + (int)$rm['startRow'];
                    $endR = $dataStartRow + (int)$rm['endRow'];
                    if (($startR < $endR || $startColIdx < $endColIdx) && $endR < $rowNum && $endColIdx < count($headers)) {
                        $sheet->mergeCells("{$startColLetter}{$startR}:{$endColLetter}{$endR}");
                        if (isset($rm['value']) && $rm['value'] !== '') {
                            $sheet->setCellValue("{$startColLetter}{$startR}", $rm['value']);
                        }
                        $align = $sheet->getStyle("{$startColLetter}{$startR}:{$endColLetter}{$endR}")->getAlignment();
                        $align->setVertical(Alignment::VERTICAL_CENTER);
                        if ($startColIdx < $endColIdx) {
                            $align->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        }
                    }
                }
            }
        }

        // Total & Average rows if schema or summary defines them
        $hasTotal = $summaryData['has_total'] ?? ($schema['has_total'] ?? false);
        $hasAverage = $summaryData['has_average'] ?? ($schema['has_average'] ?? false);
        $sumCols = $summaryData['sum_cols'] ?? ($schema['sum_cols'] ?? []);
        $totalLabelCol = $summaryData['total_label_col'] ?? ($schema['total_label_col'] ?? 1);
        $dataEndRow = $rowNum - 1;

        if ($hasTotal && !empty($sumCols) && count($rows) > 0) {
            $totalColLetter = Coordinate::stringFromColumnIndex($totalLabelCol + 1);
            $exportTotalLabel = $summaryData['total_label'] ?? ($schema['total_label'] ?? 'Jumlah');
            $sheet->setCellValue($totalColLetter . $rowNum, $exportTotalLabel);
            $sheet->getStyle($totalColLetter . $rowNum)->getFont()->setBold(true);

            foreach ($sumCols as $cIdx) {
                $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
                $startCell = $colLetter . $dataStartRow;
                $endCell = $colLetter . $dataEndRow;
                $hasCheckmarks = false;
                foreach ($rows as $rItem) {
                    $rCells = $rItem['cells'] ?? (is_array($rItem) ? array_values($rItem) : []);
                    $v = mb_strtolower(trim((string) ($rCells[$cIdx] ?? '')));
                    if (in_array($v, ['√', '✓', '✔', '☑', 'v', 'x', 'ya', 'yes', 'ada', 'true'], true)) {
                        $hasCheckmarks = true;
                        break;
                    }
                }
                $formula = $hasCheckmarks
                    ? "=COUNTIF({$startCell}:{$endCell},\"?*\")+COUNT({$startCell}:{$endCell})"
                    : "=SUM({$startCell}:{$endCell})";
                $sheet->setCellValue($colLetter . $rowNum, $formula);
                $sheet->getStyle($colLetter . $rowNum)->getFont()->setBold(true);
            }

            $maxColLetter = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle("A{$rowNum}:{$maxColLetter}{$rowNum}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE2E8F0');
            $sheet->getStyle("A{$rowNum}:{$maxColLetter}{$rowNum}")->getBorders()
                ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $rowNum++;
        }

        if ($hasAverage && !empty($sumCols) && count($rows) > 0) {
            $avgColLetter = Coordinate::stringFromColumnIndex($totalLabelCol + 1);
            $sheet->setCellValue($avgColLetter . $rowNum, 'Rata-rata');
            $sheet->getStyle($avgColLetter . $rowNum)->getFont()->setBold(true);

            foreach ($sumCols as $cIdx) {
                $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
                $startCell = $colLetter . $dataStartRow;
                $endCell = $colLetter . $dataEndRow;
                $sheet->setCellValue($colLetter . $rowNum, "=AVERAGE({$startCell}:{$endCell})");
                $sheet->getStyle($colLetter . $rowNum)->getFont()->setBold(true);
            }

            $maxColLetter = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle("A{$rowNum}:{$maxColLetter}{$rowNum}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFEF3C7');
            $sheet->getStyle("A{$rowNum}:{$maxColLetter}{$rowNum}")->getBorders()
                ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $rowNum++;
        }

        // Note / Keterangan
        $note = $summaryData['note'] ?? ($schema['note'] ?? null);
        if ($note) {
            $rowNum++;
            $sheet->setCellValue("A{$rowNum}", "Keterangan :");
            $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true)->setSize(10);
            $rowNum++;
            $sheet->setCellValue("A{$rowNum}", $note);
            $sheet->getStyle("A{$rowNum}")->getFont()->setItalic(true)->setSize(9);
        }

        // Auto size columns
        for ($i = 1; $i <= max(count($headers), 5); $i++) {
            $colString = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colString)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = "LKPS_Tabel_{$tableCode}_" . date('Ymd_His') . ".xlsx";

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
