{{-- Modal Import Excel untuk LKPS --}}
<div id="lkps-import-modal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    {{-- Backdrop --}}
    <div class="fixed inset-0 transition-opacity" style="background: rgba(10,10,20,0.82)" onclick="closeLkpsImportModal()"></div>

    {{-- Modal Box --}}
    <div class="flex min-h-screen items-center justify-center p-4 sm:p-6">
        <div class="relative overflow-hidden transform transition-all duration-300 scale-95 opacity-0 rounded-2xl shadow-2xl ring-1 ring-white/10 w-full"
            style="width: 500px; max-width: calc(100vw - 2rem); background: #fff;" id="lkps-import-box">

            {{-- Header: SILADATA Dark Navy gradient --}}
            <div style="background: linear-gradient(135deg, #1B2632 0%, #2C3B4D 100%); padding: 1.25rem 1.5rem 1.5rem;">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-md" style="background:rgba(255,177,98,0.18)">
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="#FFB162">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/>
                                </svg>
                            </span>
                            <span class="text-[10px] font-bold uppercase tracking-widest" style="color:#FFB162" id="lkps-modal-code">LKPS TABLE</span>
                        </div>
                        <h3 id="lkps-modal-title" class="text-base font-bold leading-snug text-white">Import Data dari Excel</h3>
                        <p class="mt-1 text-xs text-slate-300">Unggah file Excel LAM INFOKOM Anda, data akan langsung diekstrak ke dalam sistem.</p>
                    </div>
                    <button type="button" onclick="closeLkpsImportModal()"
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:text-white transition"
                        style="background:rgba(255,255,255,0.08);">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            {{-- Body Form --}}
            <form id="lkps-import-form" action="" method="POST" enctype="multipart/form-data" class="p-6 space-y-4" onsubmit="saveLkpsScrollPosition(); window.dispatchEvent(new CustomEvent('lkps-before-import'))">
                @csrf
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/80 p-5 text-center transition hover:border-violet-400 hover:bg-violet-50/20">
                    <svg class="mx-auto h-10 w-10 text-emerald-500 mb-2" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                    <label for="excel_file_input" class="cursor-pointer">
                        <span class="block text-sm font-semibold text-slate-700">Pilih berkas Excel (.xlsx / .xls)</span>
                        <span class="mt-1 block text-xs text-slate-400">File LKPS LAM INFOKOM (Status Unggul S1Tr)</span>
                        <input id="excel_file_input" name="excel_file" type="file" accept=".xlsx,.xls" class="sr-only" required onchange="handleExcelFileSelect(this)">
                    </label>
                    <p id="selected-excel-name" class="mt-2 text-xs font-bold text-violet-600 hidden"></p>
                </div>

                <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 cursor-pointer hover:bg-slate-100/70 transition">
                    <input type="checkbox" name="include_styles" value="1"
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="text-xs text-slate-700 leading-snug">
                        <span class="font-semibold text-slate-800 block">Sertakan warna sel dari file Excel</span>
                        <span class="text-[11px] text-slate-500">Biarkan tidak dicentang agar tampilan tabel tetap bersih dan seragam (tanpa warna kuning template).</span>
                    </span>
                </label>

                <div class="rounded-xl bg-amber-50 border border-amber-200/80 p-3 text-[11px] text-amber-900 flex items-start gap-2">
                    <svg class="h-4 w-4 shrink-0 text-amber-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                    </svg>
                    <span>Sistem akan membaca sheet dengan nama/kode tabel ini secara otomatis. Data yang diimport akan menggantikan draft data pada tabel ini.</span>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closeLkpsImportModal()" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">
                        Batal
                    </button>
                    <button type="submit" id="btn-submit-import" class="rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:from-emerald-700 hover:to-teal-700 transition">
                        Mulai Import Excel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openLkpsImportModal(tableCode, tableTitle) {
        const modal = document.getElementById('lkps-import-modal');
        const box = document.getElementById('lkps-import-box');
        const form = document.getElementById('lkps-import-form');
        const codeLabel = document.getElementById('lkps-modal-code');
        const titleLabel = document.getElementById('lkps-modal-title');
        const fileNameLabel = document.getElementById('selected-excel-name');

        codeLabel.textContent = 'TABEL ' + tableCode;
        titleLabel.textContent = 'Import Data ' + tableTitle;
        form.action = '/unit/lkps/' + encodeURIComponent(tableCode) + '/import';
        fileNameLabel.classList.add('hidden');
        fileNameLabel.textContent = '';
        form.reset();

        modal.classList.remove('hidden');
        setTimeout(() => {
            box.classList.remove('scale-95', 'opacity-0');
            box.classList.add('scale-100', 'opacity-100');
        }, 10);
    }

    function closeLkpsImportModal() {
        const modal = document.getElementById('lkps-import-modal');
        const box = document.getElementById('lkps-import-box');
        box.classList.remove('scale-100', 'opacity-100');
        box.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 200);
    }

    function handleExcelFileSelect(input) {
        const label = document.getElementById('selected-excel-name');
        if (input.files && input.files[0]) {
            label.textContent = '✓ Terpilih: ' + input.files[0].name;
            label.classList.remove('hidden');
        } else {
            label.classList.add('hidden');
        }
    }

    function saveLkpsScrollPosition() {
        try {
            const mainEl = document.querySelector('main');
            sessionStorage.setItem('siladata_lkps_scroll_' + window.location.pathname, JSON.stringify({
                winY: window.scrollY || window.pageYOffset || 0,
                mainY: mainEl ? mainEl.scrollTop : 0,
            }));
        } catch (e) {}
    }

    document.addEventListener('DOMContentLoaded', function () {
        try {
            const key = 'siladata_lkps_scroll_' + window.location.pathname;
            const raw = sessionStorage.getItem(key);
            if (!raw) return;
            sessionStorage.removeItem(key);
            const pos = JSON.parse(raw);
            requestAnimationFrame(function () {
                if (pos && pos.winY > 0) {
                    window.scrollTo({ top: pos.winY, behavior: 'instant' });
                }
                const mainEl = document.querySelector('main');
                if (mainEl && pos && pos.mainY > 0) {
                    mainEl.scrollTop = pos.mainY;
                }
            });
        } catch (e) {}
    });

    // Official LAM INFOKOM 2.1 Default Table Column Templates (31 Sheets)
    const DEFAULT_TABLE_TEMPLATES = {
        '1.A.1': ['Unit Kerja', 'Nama Ketua', 'Periode Jabatan', 'Pendidikan Terakhir', 'Jabatan Fungsional', 'Tugas Pokok & Fungsi'],
        '1.A.2': ['Sumber Pendanaan', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '1.A.3': ['Penggunaan Dana', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '1.A.4': ['No', 'Nama DTPR', 'SKS Pengajaran (PS Sendiri)', 'SKS Pengajaran (PS Lain PT Sendiri)', 'SKS Pengajaran (PT Lain)', 'SKS Penelitian', 'SKS Pengabdian (PkM)', 'SKS Manajemen (PT Sendiri)', 'SKS Manajemen (PT Lain)', 'Total SKS'],
        '1.A.5': ['No', 'Jenis Tenaga Kependidikan', 'S3', 'S2', 'S1', 'D4', 'D3', 'D2', 'D1', 'SMA/SMK/MA', 'Unit Kerja'],
        '1.B':   ['Unit SPMI', 'Nama Unit SPMI', 'Dokumen SPMI', 'Auditor Certified', 'Auditor Non-Certified', 'Frekuensi Audit/Tahun', 'Bukti Certified', 'Laporan Audit'],
        '2.A.1': ['TS', 'Daya Tampung', 'Pendaftar', 'Pendaftar Afirmasi', 'Pendaftar Kebutuhan Khusus', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus'],
        '2.A.2': ['Asal Mahasiswa', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '2.A.3': ['Kategori Mahasiswa Asing', 'TS-2', 'TS-1', 'TS', 'Jumlah'],
        '2.B.1': ['PL 1', 'PL 2', 'PL 3', 'PL 4'],
        '2.B.2': ['PL 1', 'PL 2', 'PL 3', 'PL 4'],
        '2.B.3': ['CPL', 'CPMK', 'Semester 1', 'Semester 2', 'Semester 3', 'Semester 4', 'Semester 5', 'Semester 6', 'Semester 7', 'Semester 8'],
        '2.B.4': ['Tahun Lulus', 'Jumlah Lulusan', 'Jumlah Terlacak', 'Rata-rata Waktu Tunggu (Bulan)'],
        '2.B.5': ['Tahun Lulus', 'Jumlah Lulusan', 'Jumlah Terlacak', 'Profesi Infokom', 'Profesi Non-Infokom', 'Multinasional', 'Nasional', 'Wirausaha'],
        '2.B.6': ['No', 'Jenis Kemampuan', 'Sangat Baik (%)', 'Baik (%)', 'Cukup (%)', 'Kurang (%)', 'Rencana Tindak Lanjut'],
        '2.C':   ['Tahun Akademik', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '2.D':   ['Sumber Rekognisi', 'Jenis Pengakuan (Rekognisi)', 'Tahun Akademik', 'Link Bukti'],
        '3.A.1': ['Nama Prasarana', 'Daya Tampung', 'Luas Ruang (m²)', 'Kepemilikan (M/W)', 'Lisensi (L/P/T)', 'Perangkat', 'Link Bukti'],
        '3.A.2': ['No', 'Nama DTPR (Ketua)', 'Judul Penelitian', 'Jumlah Mahasiswa yang Terlibat', 'Jenis Hibah Penelitian', 'Sumber (L/N/I)', 'Durasi (tahun)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '3.A.3': ['Jenis Pengembangan DTPR', 'Nama DTPR', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '3.C.1': ['No', 'Judul Kerjasama', 'Mitra Kerja Sama', 'Sumber (L/N/I)', 'Durasi (Tahun)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '3.C.2': ['No', 'Nama DTPR', 'Judul Publikasi', 'Jenis Publikasi', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '3.C.3': ['No', 'Judul', 'Jenis HKI', 'Nama DTPR', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '4.A.1': ['Nama Prasarana PkM', 'Daya Tampung', 'Luas Ruang (m²)', 'Kepemilikan (M/W)', 'Lisensi (L/P/T)', 'Perangkat', 'Link Bukti'],
        '4.A.2': ['No', 'Nama DTPR (Ketua PkM)', 'Judul PkM', 'Jumlah Mahasiswa yang Terlibat', 'Jenis Hibah PkM', 'Sumber (L/N/I)', 'Durasi (tahun)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '4.C.1': ['No', 'Judul Kerjasama PkM', 'Mitra Kerja Sama', 'Sumber (L/N/I)', 'Durasi (Tahun)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '4.C.2': ['No', 'Nama DTPR (Ketua)', 'Judul', 'Diseminasi Hasil PkM (L/N/I)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '4.C.3': ['No', 'Judul PkM', 'Jenis HKI', 'Nama DTPR', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
        '5.1':   ['Jenis Tata Kelola', 'Nama Sistem Informasi', 'Akses (Lokal/Internet)', 'Unit Pengelola', 'Link Bukti'],
        '5.2':   ['Nama Prasarana', 'Daya Tampung', 'Luas Ruang (m²)', 'Milik sendiri (M)/Sewa (W)', 'Berlisensi (L)/Public Domain (P)/Tidak berlisensi (T)', 'Perangkat', 'Link Bukti'],
        '6':     ['Visi PT', 'Visi UPPS', 'Visi Keilmuan PS', 'Misi PT', 'Misi UPPS']
    };

    // Official LAM INFOKOM Table Schemas with Merged Headers & Rows
    const TABLE_SCHEMAS = {
        '1.A.1': {
            leafHeaders: ['Unit Kerja', 'Nama Ketua', 'Periode Jabatan', 'Pendidikan Terakhir', 'Jabatan Fungsional', 'Tugas Pokok & Fungsi'],
            hasTotal: false,
            note: 'Data yang ditulis dalam tabel ini termasuk Unit Penjaminan Mutu.',
            defaultRows: [
                { cells: ['', '', '', '', '', ''] },
                { cells: ['', '', '', '', '', ''] },
                { cells: ['', '', '', '', '', ''] },
                { cells: ['', '', '', '', '', ''] },
                { cells: ['', '', '', '', '', ''] }
            ]
        },
        '1.A.2': {
            leafHeaders: ['Sumber Pendanaan', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            hasTotal: false,
            totalLabelCol: 0,
            sumCols: [1, 2, 3],
            defaultRows: [
                { cells: ['Mahasiswa (SPP)', '0', '0', '0', ''] },
                { cells: ['Yayasan', '0', '0', '0', ''] },
                { cells: ['PTN/PTS Lain', '0', '0', '0', ''] },
                { cells: ['Pemerintah (Pusat/Daerah)', '0', '0', '0', ''] },
                { cells: ['Industri/Masyarakat', '0', '0', '0', ''] },
                { cells: ['Lainnya', '0', '0', '0', ''] }
            ]
        },
        '1.A.3': {
            leafHeaders: ['Penggunaan Dana', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            hasTotal: false,
            totalLabelCol: 0,
            sumCols: [1, 2, 3],
            defaultRows: [
                { cells: ['Pendidikan', '0', '0', '0', ''] },
                { cells: ['Penelitian', '0', '0', '0', ''] },
                { cells: ['PKM', '0', '0', '0', ''] },
                { cells: ['Investasi Prasarana', '0', '0', '0', ''] },
                { cells: ['Investasi Sarana', '0', '0', '0', ''] },
                { cells: ['Investasi SDM', '0', '0', '0', ''] },
                { cells: ['Lainnya', '0', '0', '0', ''] }
            ]
        },
        '1.A.4': {
            leafHeaders: ['No', 'Nama DTPR', 'SKS Pengajaran (PS Sendiri)', 'SKS Pengajaran (PS Lain PT Sendiri)', 'SKS Pengajaran (PT Lain)', 'SKS Penelitian', 'SKS Pengabdian (PkM)', 'SKS Manajemen (PT Sendiri)', 'SKS Manajemen (PT Lain)', 'Total SKS'],
            hasTotal: true,
            hasAverage: true,
            totalLabelCol: 1,
            sumCols: [2, 3, 4, 5, 6, 7, 8, 9],
            note: '1) SKS pengajaran sama dengan sks mata kuliah yang diajarkan. 2) SKS penelitian dan pengabdian kepada masyarakat dihitung sesuai dengan peraturan yang berlaku di PT. 3) SKS manajemen dihitung sesuai jabatan.'
        },
        '1.A.5': {
            headerRows: [
                [
                    { label: 'No.', rowspan: 2, colIdx: 0, width: '50px' },
                    { label: 'Jenis Tenaga Kependidikan', rowspan: 2, colIdx: 1, width: '220px' },
                    { label: 'Jumlah Tenaga Kependidikan dengan Pendidikan Terakhir', colspan: 8, colIdx: 2 },
                    { label: 'Unit Kerja', rowspan: 2, colIdx: 10, width: '200px' }
                ],
                [
                    { label: 'S3', colIdx: 2, width: '75px' },
                    { label: 'S2', colIdx: 3, width: '75px' },
                    { label: 'S1', colIdx: 4, width: '75px' },
                    { label: 'D4', colIdx: 5, width: '75px' },
                    { label: 'D3', colIdx: 6, width: '75px' },
                    { label: 'D2', colIdx: 7, width: '75px' },
                    { label: 'D1', colIdx: 8, width: '75px' },
                    { label: 'SMA/SMK/MA', colIdx: 9, width: '110px' }
                ]
            ],
            leafHeaders: ['No', 'Jenis Tenaga Kependidikan', 'S3', 'S2', 'S1', 'D4', 'D3', 'D2', 'D1', 'SMA/SMK/MA', 'Unit Kerja'],
            defaultRows: [
                { cells: ['1.', 'Pustakawan *)', '0', '0', '0', '0', '0', '0', '0', '0', ''] },
                { cells: ['2.', 'Laboran/Teknisi', '0', '0', '0', '0', '0', '0', '0', '0', ''] },
                { cells: ['3.', 'Administrasi', '0', '0', '0', '0', '0', '0', '0', '0', ''] },
                { cells: ['4.', 'Lainnya', '0', '0', '0', '0', '0', '0', '0', '0', ''] }
            ],
            hasTotal: true,
            totalLabelCol: 1,
            sumCols: [2, 3, 4, 5, 6, 7, 8, 9],
            note: '*) Pustakawan adalah staf perpustakaan yang memiliki ijazah atau sertifikat kompetensi pada bidang ilmu perpustakaan.'
        },
        '1.B': {
            headerRows: [
                [
                    { label: 'Unit SPMI', rowspan: 2, colIdx: 0, width: '120px' },
                    { label: 'Nama Unit SPMI', rowspan: 2, colIdx: 1, width: '200px' },
                    { label: 'Dokumen SPMI', rowspan: 2, colIdx: 2, width: '220px' },
                    { label: 'Jumlah Auditor Mutu Internal', colspan: 2, colIdx: 3 },
                    { label: 'Frekuensi audit/monev per tahun', rowspan: 2, colIdx: 5, width: '160px' },
                    { label: 'Bukti Certified Auditor', rowspan: 2, colIdx: 6, width: '180px' },
                    { label: 'Laporan Audit', rowspan: 2, colIdx: 7, width: '180px' }
                ],
                [
                    { label: 'Certified', colIdx: 3, width: '110px' },
                    { label: 'Non Certified', colIdx: 4, width: '130px' }
                ]
            ],
            leafHeaders: ['Unit SPMI', 'Nama Unit SPMI', 'Dokumen SPMI', 'Auditor Certified', 'Auditor Non-Certified', 'Frekuensi Audit/Tahun', 'Bukti Certified', 'Laporan Audit'],
            defaultRows: [
                { cells: ['PT', '', '', '', '', '', '', ''] },
                { cells: ['UPPS', '', '', '', '', '', '', ''] }
            ]
        },
        '2.A.1': {
            headerRows: [
                [
                    { label: 'TS', rowspan: 3, colIdx: 0, width: '90px' },
                    { label: 'Daya Tampung', rowspan: 3, colIdx: 1, width: '120px' },
                    { label: 'Jumlah Calon Mahasiswa', colspan: 3, rowspan: 1, colIdx: 2 },
                    { label: 'Jumlah Mahasiswa Baru', colspan: 6, rowspan: 1, colIdx: 5 },
                    { label: 'Jumlah Mahasiswa Aktif', colspan: 6, rowspan: 1, colIdx: 11 }
                ],
                [
                    { label: 'Pendaftar', rowspan: 2, colIdx: 2, width: '110px' },
                    { label: 'Pendaftar Afirmasi', rowspan: 2, colIdx: 3, width: '130px' },
                    { label: 'Pendaftar Kebutuhan Khusus', rowspan: 2, colIdx: 4, width: '160px' },
                    { label: 'Reguler', colspan: 3, rowspan: 1, colIdx: 5 },
                    { label: 'RPL', colspan: 3, rowspan: 1, colIdx: 8 },
                    { label: 'Reguler', colspan: 3, rowspan: 1, colIdx: 11 },
                    { label: 'RPL', colspan: 3, rowspan: 1, colIdx: 14 }
                ],
                [
                    { label: 'Diterima', colIdx: 5, width: '110px' },
                    { label: 'Afirmasi', colIdx: 6, width: '110px' },
                    { label: 'Kebutuhan Khusus', colIdx: 7, width: '140px' },
                    { label: 'Diterima', colIdx: 8, width: '110px' },
                    { label: 'Afirmasi', colIdx: 9, width: '110px' },
                    { label: 'Kebutuhan Khusus', colIdx: 10, width: '140px' },
                    { label: 'Diterima', colIdx: 11, width: '110px' },
                    { label: 'Afirmasi', colIdx: 12, width: '110px' },
                    { label: 'Kebutuhan Khusus', colIdx: 13, width: '140px' },
                    { label: 'Diterima', colIdx: 14, width: '110px' },
                    { label: 'Afirmasi', colIdx: 15, width: '110px' },
                    { label: 'Kebutuhan Khusus', colIdx: 16, width: '140px' }
                ]
            ],
            leafHeaders: ['TS', 'Daya Tampung', 'Pendaftar', 'Pendaftar Afirmasi', 'Pendaftar Kebutuhan Khusus', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus'],
            defaultRows: [
                { cells: ['TS-3', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', ''] },
                { cells: ['TS-2', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', ''] },
                { cells: ['TS-1', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', ''] },
                { cells: ['TS', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', ''] }
            ],
            hasTotal: true,
            totalLabelCol: 0,
            sumCols: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16],
            note: "1. Mahasiswa (baru/aktif) transfer adalah mahasiswa pindahan/alih jenjang dari PS dalam institusi sendiri atau institusi lain.\n2. RPL (Rekognisi Pembelajaran Lampau) yang dimaksud adalah RPL tipe A-1 berupa rekognisi dari pendidikan formal."
        },
        '2.B.5': {
            headerRows: [
                [
                    { label: 'Tahun Lulus', rowspan: 2, colIdx: 0, width: '110px' },
                    { label: 'Jumlah Lulusan', rowspan: 2, colIdx: 1, width: '120px' },
                    { label: 'Jumlah Lulusan yang Terlacak', rowspan: 2, colIdx: 2, width: '160px' },
                    { label: 'Profesi Kerja Bidang Infokom', rowspan: 2, colIdx: 3, width: '160px' },
                    { label: 'Profesi Kerja Bidang NON Infokom', rowspan: 2, colIdx: 4, width: '170px' },
                    { label: 'Lingkup Tempat Kerja', colspan: 3, colIdx: 5 }
                ],
                [
                    { label: 'Multinasional/Internasional', colIdx: 5, width: '180px' },
                    { label: 'Nasional', colIdx: 6, width: '120px' },
                    { label: 'Wirausaha', colIdx: 7, width: '120px' }
                ]
            ],
            leafHeaders: ['Tahun Lulus', 'Jumlah Lulusan', 'Jumlah Terlacak', 'Profesi Infokom', 'Profesi Non-Infokom', 'Multinasional', 'Nasional', 'Wirausaha'],
            defaultRows: [
                { cells: ['TS-2', '', '', '', '', '', '', ''] },
                { cells: ['TS-1', '', '', '', '', '', '', ''] },
                { cells: ['TS', '', '', '', '', '', '', ''] }
            ],
            hasTotal: true,
            totalLabelCol: 0,
            sumCols: [1, 2, 3, 4, 5, 6, 7]
        },
        '2.B.6': {
            headerRows: [
                [
                    { label: 'No', rowspan: 2, colIdx: 0, width: '50px' },
                    { label: 'Jenis Kemampuan', rowspan: 2, colIdx: 1, width: '260px' },
                    { label: 'Tingkat Kepuasan Pengguna (%)', colspan: 4, colIdx: 2 },
                    { label: 'Rencana Tindak Lanjut oleh UPPS/PS', rowspan: 2, colIdx: 6, width: '260px' }
                ],
                [
                    { label: 'Sangat Baik', colIdx: 2, width: '110px' },
                    { label: 'Baik', colIdx: 3, width: '110px' },
                    { label: 'Cukup', colIdx: 4, width: '110px' },
                    { label: 'Kurang', colIdx: 5, width: '110px' }
                ]
            ],
            leafHeaders: ['No', 'Jenis Kemampuan', 'Sangat Baik (%)', 'Baik (%)', 'Cukup (%)', 'Kurang (%)', 'Rencana Tindak Lanjut'],
            defaultRows: [
                { cells: ['1', 'Kerjasama Tim', '', '', '', '', ''] },
                { cells: ['2', 'Keahlian di Bidang Prodi', '', '', '', '', ''] },
                { cells: ['3', 'Kemampuan Berbahasa Asing (Inggris)', '', '', '', '', ''] },
                { cells: ['4', 'Kemampuan Berkomunikasi', '', '', '', '', ''] },
                { cells: ['5', 'Pengembangan Diri', '', '', '', '', ''] },
                { cells: ['6', 'Kepemimpinan', '', '', '', '', ''] },
                { cells: ['7', 'Etos Kerja', '', '', '', '', ''] }
            ],
            hasTotal: true,
            totalLabelCol: 1,
            sumCols: [2, 3, 4, 5]
        },
        '3.A.2': {
            headerRows: [
                [
                    { label: 'No', rowspan: 2, colIdx: 0, width: '50px' },
                    { label: 'Nama DTPR (Ketua)', rowspan: 2, colIdx: 1, width: '200px' },
                    { label: 'Judul Penelitian', rowspan: 2, colIdx: 2, width: '260px' },
                    { label: 'Jumlah Mahasiswa yang Terlibat', rowspan: 2, colIdx: 3, width: '150px' },
                    { label: 'Jenis Hibah Penelitian', rowspan: 2, colIdx: 4, width: '160px' },
                    { label: 'Sumber', colspan: 1, rowspan: 1, colIdx: 5, width: '100px' },
                    { label: 'Durasi (tahun)', rowspan: 2, colIdx: 6, width: '110px' },
                    { label: 'Pendanaan (Rp juta)', colspan: 3, colIdx: 7 },
                    { label: 'Link Bukti', rowspan: 2, colIdx: 10, width: '200px' }
                ],
                [
                    { label: 'L/N/I', colIdx: 5, width: '100px' },
                    { label: 'TS-2', colIdx: 7, width: '100px' },
                    { label: 'TS-1', colIdx: 8, width: '100px' },
                    { label: 'TS', colIdx: 9, width: '100px' }
                ]
            ],
            leafHeaders: ['No', 'Nama DTPR (Ketua)', 'Judul Penelitian', 'Jumlah Mahasiswa yang Terlibat', 'Jenis Hibah Penelitian', 'Sumber (L/N/I)', 'Durasi (tahun)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            defaultRows: [
                { cells: ['1', '', '', '', '', '', '', '', '', '', ''] },
                { cells: ['2', '', '', '', '', '', '', '', '', '', ''] },
                { cells: ['3', '', '', '', '', '', '', '', '', '', ''] },
                { cells: ['4', '', '', '', '', '', '', '', '', '', ''] }
            ],
            hasTotal: true,
            totalLabel: 'Jumlah Dana',
            totalLabelCol: 6,
            sumCols: [7, 8, 9],
            note: 'L: Lokal/Wilayah, N: Nasional, I : Internasional'
        },
        '4.A.2': {
            headerRows: [
                [
                    { label: 'No', rowspan: 2, colIdx: 0, width: '50px' },
                    { label: 'Nama DTPR (Ketua PkM)', rowspan: 2, colIdx: 1, width: '200px' },
                    { label: 'Judul PkM', rowspan: 2, colIdx: 2, width: '260px' },
                    { label: 'Jumlah Mahasiswa yang Terlibat', rowspan: 2, colIdx: 3, width: '150px' },
                    { label: 'Jenis Hibah PkM', rowspan: 2, colIdx: 4, width: '160px' },
                    { label: 'Sumber Dana', colspan: 1, rowspan: 1, colIdx: 5, width: '100px' },
                    { label: 'Durasi (tahun)', rowspan: 2, colIdx: 6, width: '110px' },
                    { label: 'Pendanaan (Rp Juta)', colspan: 3, colIdx: 7 },
                    { label: 'Link Bukti', rowspan: 2, colIdx: 10, width: '200px' }
                ],
                [
                    { label: 'L/N/I', colIdx: 5, width: '100px' },
                    { label: 'TS-2', colIdx: 7, width: '100px' },
                    { label: 'TS-1', colIdx: 8, width: '100px' },
                    { label: 'TS', colIdx: 9, width: '100px' }
                ]
            ],
            leafHeaders: ['No', 'Nama DTPR (Ketua PkM)', 'Judul PkM', 'Jumlah Mahasiswa yang Terlibat', 'Jenis Hibah PkM', 'Sumber (L/N/I)', 'Durasi (tahun)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            defaultRows: [
                { cells: ['1', '', '', '', '', '', '', '', '', '', ''] },
                { cells: ['2', '', '', '', '', '', '', '', '', '', ''] },
                { cells: ['3', '', '', '', '', '', '', '', '', '', ''] },
                { cells: ['4', '', '', '', '', '', '', '', '', '', ''] }
            ],
            hasTotal: true,
            totalLabel: 'Jumlah Dana',
            totalLabelCol: 6,
            sumCols: [7, 8, 9],
            note: 'L: Lokal/Wilayah, N: Nasional, I : Internasional'
        },
        '3.C.1': {
            headerRows: [
                [
                    { label: 'No', rowspan: 2, colIdx: 0, width: '50px' },
                    { label: 'Judul Kerjasama', rowspan: 2, colIdx: 1, width: '220px' },
                    { label: 'Mitra Kerja Sama', rowspan: 2, colIdx: 2, width: '200px' },
                    { label: 'Sumber', colIdx: 3, width: '110px' },
                    { label: 'Durasi (Tahun)', rowspan: 2, colIdx: 4, width: '110px' },
                    { label: 'Pendanaan (Rp Juta)', colspan: 3, colIdx: 5 },
                    { label: 'Link Bukti', rowspan: 2, colIdx: 8, width: '200px' }
                ],
                [
                    { label: 'L/N/I', colIdx: 3, width: '110px' },
                    { label: 'TS-2', colIdx: 5, width: '100px' },
                    { label: 'TS-1', colIdx: 6, width: '100px' },
                    { label: 'TS', colIdx: 7, width: '100px' }
                ]
            ],
            leafHeaders: ['No', 'Judul Kerjasama', 'Mitra Kerja Sama', 'Sumber (L/N/I)', 'Durasi (Tahun)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            hasTotal: true,
            totalLabel: 'Jumlah Dana',
            totalLabelCol: 4,
            sumCols: [5, 6, 7],
            note: 'L: Lokal/Wilayah, N: Nasional, I : Internasional'
        },
        '4.C.1': {
            headerRows: [
                [
                    { label: 'No', rowspan: 2, colIdx: 0, width: '50px' },
                    { label: 'Judul Kerjasama PkM', rowspan: 2, colIdx: 1, width: '220px' },
                    { label: 'Mitra Kerja Sama', rowspan: 2, colIdx: 2, width: '200px' },
                    { label: 'Sumber', colIdx: 3, width: '110px' },
                    { label: 'Durasi (Tahun)', rowspan: 2, colIdx: 4, width: '110px' },
                    { label: 'Pendanaan (Rp Juta)', colspan: 3, colIdx: 5 },
                    { label: 'Link Bukti', rowspan: 2, colIdx: 8, width: '200px' }
                ],
                [
                    { label: 'L/N/I', colIdx: 3, width: '110px' },
                    { label: 'TS-2', colIdx: 5, width: '100px' },
                    { label: 'TS-1', colIdx: 6, width: '100px' },
                    { label: 'TS', colIdx: 7, width: '100px' }
                ]
            ],
            leafHeaders: ['No', 'Judul Kerjasama PkM', 'Mitra Kerja Sama', 'Sumber (L/N/I)', 'Durasi (Tahun)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            hasTotal: true,
            totalLabel: 'Jumlah Dana',
            totalLabelCol: 4,
            sumCols: [5, 6, 7],
            note: 'L: Lokal/Wilayah, N: Nasional, I : Internasional'
        },
        '2.A.2': {
            headerRows: [
                [
                    { label: 'Asal Mahasiswa', rowspan: 2, colIdx: 0, width: '220px' },
                    { label: 'Jumlah Mahasiswa Baru', colspan: 4, colIdx: 1 }
                ],
                [
                    { label: 'TS-2', colIdx: 1, width: '100px' },
                    { label: 'TS-1', colIdx: 2, width: '100px' },
                    { label: 'TS', colIdx: 3, width: '100px' },
                    { label: 'Link Bukti', colIdx: 4, width: '200px' }
                ]
            ],
            leafHeaders: ['Asal Mahasiswa', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            hasTotal: true,
            totalLabelCol: 0,
            sumCols: [1, 2, 3],
            defaultRows: [
                { cells: ['Kota/Kab sama dengan PS', '0', '0', '0', ''] },
                { cells: ['Kota/Kabupaten Lain', '0', '0', '0', ''] },
                { cells: ['Provinsi Lain', '0', '0', '0', ''] },
                { cells: ['Negara Lain', '0', '0', '0', ''] }
            ]
        },
        '2.A.3': {
            leafHeaders: ['Kategori Mahasiswa Asing', 'TS-2', 'TS-1', 'TS', 'Jumlah'],
            hasTotal: false,
            totalLabelCol: 0,
            sumCols: [1, 2, 3, 4],
            defaultRows: [
                { cells: ['Mahasiswa Baru', '0', '0', '0', '0'] },
                { cells: ['Mahasiswa Aktif pada saat TS', '0', '0', '0', '0'] },
                { cells: ['Lulus pada saat TS', '0', '0', '0', '0'] },
                { cells: ['Mengundurkan Diri/DO pada saat TS', '0', '0', '0', '0'] }
            ]
        },
        '2.B.4': {
            leafHeaders: ['Tahun Lulus', 'Jumlah Lulusan', 'Jumlah Terlacak', 'Rata-rata Waktu Tunggu (Bulan)'],
            hasTotal: true,
            totalLabelCol: 0,
            sumCols: [1, 2, 3],
            defaultRows: [
                { cells: ['TS-2', '0', '0', '0'] },
                { cells: ['TS-1', '0', '0', '0'] },
                { cells: ['TS', '0', '0', '0'] }
            ]
        },
        '2.C': {
            leafHeaders: ['Tahun Akademik', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            hasTotal: true,
            totalLabelCol: 0,
            sumCols: [1, 2, 3],
            defaultRows: [
                { cells: ['Jumlah Mahasiswa Aktif', '', '', '', ''] },
                { cells: ['Bentuk Pembelajaran', 'Jumlah mahasiswa untuk setiap bentuk pembelajaran', '', '', ''] },
                { cells: ['Micro-credensial', '', '', '', ''] },
                { cells: ['RPL tipe A-2', '', '', '', ''] },
                { cells: ['Pembelajaran di PS lain', '', '', '', ''] },
                { cells: ['Pembelajaran di PT lain', '', '', '', ''] },
                { cells: ['CBL/ PBL', '', '', '', ''] }
            ],
            defaultRowMerges: [
                { colIdx: 1, endCol: 4, startRow: 1, endRow: 1, rowspan: 1, colspan: 4, value: 'Jumlah mahasiswa untuk setiap bentuk pembelajaran' }
            ]
        },
        '2.D': {
            headerRows: [
                [
                    { label: 'Sumber Rekognisi', rowspan: 2, colIdx: 0, width: '180px' },
                    { label: 'Jenis Pengakuan Lulusan (Rekognisi)', rowspan: 2, colIdx: 1, width: '240px' },
                    { label: 'Tahun Akademik', colspan: 3, colIdx: 2 },
                    { label: 'Link Bukti', rowspan: 2, colIdx: 5, width: '200px' }
                ],
                [
                    { label: 'TS-2', colIdx: 2, width: '90px' },
                    { label: 'TS-1', colIdx: 3, width: '90px' },
                    { label: 'TS', colIdx: 4, width: '90px' }
                ]
            ],
            leafHeaders: ['Sumber Rekognisi', 'Jenis Pengakuan Lulusan (Rekognisi)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            hasTotal: true,
            hasPercentage: true,
            totalLabel: 'Jumlah Rekognisi',
            pctBaseRow: 4,
            totalLabelCol: 0,
            sumCols: [2, 3, 4],
            defaultRows: [
                { cells: ['Masyarakat', '', '', '', '', ''] },
                { cells: ['Dunia Usaha', '', '', '', '', ''] },
                { cells: ['Dunia Industri', '', '', '', '', ''] },
                { cells: ['Dunia Kerja', '', '', '', '', ''] },
                { cells: ['Jumlah Lulusan', '', '', '', '', ''] }
            ]
        },
        '3.A.1': {
            leafHeaders: ['Nama Prasarana', 'Daya Tampung', 'Luas Ruang (m²)', 'Kepemilikan (M/W)', 'Lisensi (L/P/T)', 'Perangkat', 'Link Bukti'],
            hasTotal: false,
            note: '● Prasarana diisi nama laboratorium. ● Perangkat yang dimiliki diisi perangkat keras, perangkat lunak, bandwidth, device, tool dan lain-lain.',
            defaultRows: [
                { cells: ['', '', '', '', '', '', ''] },
                { cells: ['', '', '', '', '', '', ''] },
                { cells: ['', '', '', '', '', '', ''] }
            ]
        },
        '3.A.3': {
            headerRows: [
                [
                    { label: 'Tahun Akademik', colspan: 2, colIdx: 0, width: '420px' },
                    { label: 'TS-2', colIdx: 2, width: '90px' },
                    { label: 'TS-1', colIdx: 3, width: '90px' },
                    { label: 'TS', colIdx: 4, width: '90px' },
                    { label: 'Link Bukti', rowspan: 3, colIdx: 5, width: '200px' }
                ],
                [
                    { label: 'Jumlah Dosen DTPR', colspan: 2, colIdx: 0, width: '420px' },
                    { label: '', colIdx: 2, width: '90px', is_dtpr_input: true, dtpr_idx: 0 },
                    { label: '', colIdx: 3, width: '90px', is_dtpr_input: true, dtpr_idx: 1 },
                    { label: '', colIdx: 4, width: '90px', is_dtpr_input: true, dtpr_idx: 2 }
                ],
                [
                    { label: 'Jenis Pengembangan DTPR', colIdx: 0, width: '220px' },
                    { label: 'Nama DTPR', colIdx: 1, width: '200px' },
                    { label: 'Jumlah', colspan: 3, colIdx: 2, width: '270px' }
                ]
            ],
            leafHeaders: ['Jenis Pengembangan DTPR', 'Nama DTPR', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            hasTotal: false,
            note: 'Pengisian data tidak berulang, jika dosen dikirim tugas belajar di tahun TS-3, maka tidak lagi dihitung di TS-2.',
            defaultRows: [
                { cells: ['', '', '', '', '', ''] },
                { cells: ['', '', '', '', '', ''] },
                { cells: ['', '', '', '', '', ''] }
            ]
        },
        '3.C.2': {
            headerRows: [
                [
                    { label: 'No', rowspan: 2, colIdx: 0, width: '50px' },
                    { label: 'Nama DTPR', rowspan: 2, colIdx: 1, width: '200px' },
                    { label: 'Judul Publikasi', rowspan: 2, colIdx: 2, width: '260px' },
                    { label: 'Jenis Publikasi', rowspan: 2, colIdx: 3, width: '150px' },
                    { label: 'Tahun Terbit (Beri tanda √)', colspan: 3, colIdx: 4 },
                    { label: 'Link Bukti', rowspan: 2, colIdx: 7, width: '200px' }
                ],
                [
                    { label: 'TS-2', colIdx: 4, width: '90px' },
                    { label: 'TS-1', colIdx: 5, width: '90px' },
                    { label: 'TS', colIdx: 6, width: '90px' }
                ]
            ],
            leafHeaders: ['No', 'Nama DTPR', 'Judul Publikasi', 'Jenis Publikasi', 'TS-2', 'TS-1', 'TS', 'Link Bukti']
        },
        '3.C.3': {
            headerRows: [
                [
                    { label: 'No', rowspan: 2, colIdx: 0, width: '50px' },
                    { label: 'Judul', rowspan: 2, colIdx: 1, width: '240px' },
                    { label: 'Jenis HKI', rowspan: 2, colIdx: 2, width: '150px' },
                    { label: 'Nama DTPR', rowspan: 2, colIdx: 3, width: '200px' },
                    { label: 'Tahun Perolehan (Beri Tanda √)', colspan: 3, colIdx: 4 },
                    { label: 'Link Bukti', rowspan: 2, colIdx: 7, width: '200px' }
                ],
                [
                    { label: 'TS-2', colIdx: 4, width: '90px' },
                    { label: 'TS-1', colIdx: 5, width: '90px' },
                    { label: 'TS', colIdx: 6, width: '90px' }
                ]
            ],
            leafHeaders: ['No', 'Judul', 'Jenis HKI', 'Nama DTPR', 'TS-2', 'TS-1', 'TS', 'Link Bukti']
        },
        '4.A.1': {
            leafHeaders: ['Nama Prasarana PkM', 'Daya Tampung', 'Luas Ruang (m²)', 'Kepemilikan (M/W)', 'Lisensi (L/P/T)', 'Perangkat', 'Link Bukti'],
            hasTotal: false,
            note: '● Prasarana diisi nama laboratorium, nama bengkel dan lain-lain.',
            defaultRows: [
                { cells: ['', '', '', '', '', '', ''] },
                { cells: ['', '', '', '', '', '', ''] }
            ]
        },
        '4.C.2': {
            leafHeaders: ['No', 'Nama DTPR (Ketua)', 'Judul', 'Diseminasi Hasil PkM (L/N/I)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            hasTotal: true,
            totalLabel: 'Jumlah Diseminasi Hasil PkM',
            totalLabelCol: 3,
            sumCols: [4, 5, 6],
            note: 'L: Lokal/Wilayah, N: Nasional, I : Internasional'
        },
        '4.C.3': {
            headerRows: [
                [
                    { label: 'No', rowspan: 2, colIdx: 0, width: '50px' },
                    { label: 'Judul PkM', rowspan: 2, colIdx: 1, width: '240px' },
                    { label: 'Jenis HKI', rowspan: 2, colIdx: 2, width: '150px' },
                    { label: 'Nama DTPR', rowspan: 2, colIdx: 3, width: '200px' },
                    { label: 'Tahun Perolehan (Beri Tanda √)', colspan: 3, colIdx: 4 },
                    { label: 'Link Bukti', rowspan: 2, colIdx: 7, width: '200px' }
                ],
                [
                    { label: 'TS-2', colIdx: 4, width: '90px' },
                    { label: 'TS-1', colIdx: 5, width: '90px' },
                    { label: 'TS', colIdx: 6, width: '90px' }
                ]
            ],
            leafHeaders: ['No', 'Judul PkM', 'Jenis HKI', 'Nama DTPR', 'TS-2', 'TS-1', 'TS', 'Link Bukti']
        },
        '5.1': {
            leafHeaders: ['No', 'Jenis Tata Kelola', 'Nama Sistem Informasi', 'Akses (Lokal/Internet)', 'Unit Pengelola', 'Link Bukti'],
            hasTotal: false,
            defaultRows: [
                { cells: ['1', 'Pendidikan', '', '', '', ''] },
                { cells: ['2', 'Keuangan', '', '', '', ''] },
                { cells: ['3', 'SDM', '', '', '', ''] },
                { cells: ['4', 'Sarana Prasarana', '', '', '', ''] },
                { cells: ['5', 'Sistem Penjaminan Mutu', '', '', '', ''] },
                { cells: ['6', 'Kerjasama', '', '', '', ''] },
                { cells: ['7', 'Kemahasiswaan', '', '', '', ''] }
            ]
        },
        '5.2': {
            leafHeaders: ['Nama Prasarana', 'Daya Tampung', 'Luas Ruang (m²)', 'Milik sendiri (M)/Sewa (W)', 'Berlisensi (L)/Public Domain (P)/Tidak berlisensi (T)', 'Perangkat', 'Link Bukti'],
            hasTotal: false,
            note: '● Prasarana diisi prasarana untuk pembelajaran, misal: ruang kelas, nama laboratorium, ruang perpustakaan/ruang baca, dsb. ● Perangkat yang dimiliki diisi perangkat keras, perangkat lunak, bandwidth, device, tool dan bahan pustaka, dll.',
            defaultRows: [
                { cells: ['', '', '', '', '', '', ''] },
                { cells: ['', '', '', '', '', '', ''] }
            ]
        },
        '6': {
            leafHeaders: ['Visi PT', 'Visi UPPS', 'Visi Keilmuan PS', 'Misi PT', 'Misi UPPS'],
            hasTotal: false,
            defaultRows: [
                { cells: ['', '', '', '', ''] }
            ]
        }
    };

    // Alpine component definition for LKPS Table Editor
    function lkpsTableEditor(tableCode, initialHeaders, initialRows, initialSummary, userId = 0) {
        const schema = TABLE_SCHEMAS[tableCode] || null;
        const defaultHeaders = (schema && schema.leafHeaders) ? schema.leafHeaders : (DEFAULT_TABLE_TEMPLATES[tableCode] || ['Kolom 1', 'Kolom 2', 'Kolom 3']);
        let startHeaders = [];
        if (initialHeaders && Array.isArray(initialHeaders) && initialHeaders.length > 0) {
            startHeaders = initialHeaders.map(h => (h === null || h === undefined) ? '' : String(h));
        } else {
            startHeaders = [...defaultHeaders];
        }

        // Header structure (multi-level merged headers)
        // By default keep false/null so user has full freedom like standard Excel
        let initHeaderStructure = null;
        if (initialSummary && initialSummary.header_structure && Array.isArray(initialSummary.header_structure) && initialSummary.header_structure.length >= 2) {
            initHeaderStructure = JSON.parse(JSON.stringify(initialSummary.header_structure));
            initHeaderStructure.forEach(tier => {
                if (Array.isArray(tier)) {
                    tier.forEach(col => {
                        if (col && (col.label === null || col.label === undefined)) {
                            col.label = '';
                        }
                    });
                }
            });
        } else if (schema && schema.headerRows) {
            initHeaderStructure = JSON.parse(JSON.stringify(schema.headerRows));
        }

        // Pastikan initHeaderStructure mencakup semua kolom jika sebelumnya sudah ditambah kolom
        if (initHeaderStructure && Array.isArray(initHeaderStructure[0])) {
            let coveredCols = 0;
            initHeaderStructure[0].forEach(col => {
                coveredCols += (col.colspan || 1);
            });
            if (startHeaders.length > coveredCols) {
                for (let c = coveredCols; c < startHeaders.length; c++) {
                    initHeaderStructure[0].push({
                        label: (startHeaders[c] !== undefined && startHeaders[c] !== null) ? String(startHeaders[c]) : ('Kolom ' + (c + 1)),
                        rowspan: 2,
                        colIdx: c,
                        width: '170px'
                    });
                }
            }
        }

        // Extract initial column merge groups from header structure if 2-tier (preserve 3-tier intact)
        const initialGroups = [];
        let runningColIdx = 0;
        if (initHeaderStructure && Array.isArray(initHeaderStructure[0]) && initHeaderStructure.length === 2) {
            initHeaderStructure[0].forEach(col => {
                const cIdx = col.colIdx !== undefined ? col.colIdx : runningColIdx;
                col.colIdx = cIdx;
                const span = col.colspan || 1;
                if (span > 1) {
                    initialGroups.push({
                        title: col.label,
                        startCol: cIdx,
                        endCol: cIdx + span - 1
                    });
                }
                runningColIdx = cIdx + span;
            });
        }

        // Normalize initial rows
        let startRows = [];
        if (initialRows && Array.isArray(initialRows) && initialRows.length > 0) {
            startRows = initialRows.map(r => {
                if (tableCode === '2.B.1' || tableCode === '2.B.2') {
                    return JSON.parse(JSON.stringify(r));
                }
                // Generic or tabular rows
                if (r && Array.isArray(r.cells)) {
                    const cells = [...r.cells];
                    while (cells.length < startHeaders.length) cells.push('');
                    return { ...r, cells };
                }
                if (Array.isArray(r)) {
                    const cells = [...r];
                    while (cells.length < startHeaders.length) cells.push('');
                    return { cells };
                }
                if (r && typeof r === 'object') {
                    const cells = startHeaders.map((h, i) => {
                        if (r[h] !== undefined) return r[h];
                        const key = Object.keys(r)[i];
                        return key !== undefined ? r[key] : '';
                    });
                    return { ...r, cells };
                }
                return { cells: startHeaders.map(() => '') };
            });
        } else {
            // Empty state: provide standard rows if available in schema
            if (schema && schema.defaultRows) {
                startRows = JSON.parse(JSON.stringify(schema.defaultRows));
            } else if (tableCode === '2.B.1') {
                const plMap = {};
                startHeaders.forEach(h => plMap[h] = 0);
                startRows = [{ no: 1, mata_kuliah: '', sks: 3, semester: 1, profil_lulusan: plMap }];
            } else if (tableCode === '2.B.2') {
                const plMap = {};
                startHeaders.forEach(h => plMap[h] = 0);
                startRows = [{ cpl: 'CPL 01', profil_lulusan: plMap }];
            } else {
                // Default 5 empty spreadsheet rows
                startRows = Array.from({ length: 5 }, () => ({ cells: startHeaders.map(() => '') }));
            }
        }

        const draftKey = 'siladata_lkps_draft_' + (userId || 'u') + '_' + tableCode;
        const historyKey = 'siladata_lkps_history_' + (userId || 'u') + '_' + tableCode;

        return {
            tableCode: tableCode,
            draftStorageKey: draftKey,
            historyStorageKey: historyKey,
            headers: startHeaders,
            rows: startRows,
            headerStructure: initHeaderStructure,
            columnGroups: initialGroups,
            hasTotal: (initialSummary && initialSummary.has_total === true) ? true : false,
            hasAverage: (initialSummary && initialSummary.has_average === true) ? true : false,
            hasPercentage: (initialSummary && initialSummary.has_percentage === true) ? true : ((tableCode === '2.C' || tableCode === '2.D') && Boolean(initialSummary && initialSummary.has_total === true)),
            totalLabel: (initialSummary && initialSummary.total_label) ? String(initialSummary.total_label) : (schema && schema.totalLabel ? schema.totalLabel : 'Jumlah'),
            averageLabel: (initialSummary && initialSummary.average_label) ? String(initialSummary.average_label) : 'Rata-rata',
            percentageLabel: (initialSummary && initialSummary.percentage_label) ? String(initialSummary.percentage_label) : 'Persentase',
            calcRows: (initialSummary && Array.isArray(initialSummary.calc_rows)) ? initialSummary.calc_rows.map(Number) : [],
            pctBaseRow: (initialSummary && initialSummary.pct_base_row !== undefined && initialSummary.pct_base_row !== null && initialSummary.pct_base_row !== '') ? Number(initialSummary.pct_base_row) : (tableCode === '2.C' ? 0 : (tableCode === '2.D' ? 4 : null)),
            showSummaryConfigModal: false,
            totalLabelCol: initialSummary && initialSummary.total_label_col !== undefined ? initialSummary.total_label_col : (schema && schema.totalLabelCol !== undefined ? schema.totalLabelCol : 1),
            sumCols: initialSummary && initialSummary.sum_cols ? initialSummary.sum_cols : (schema && schema.sumCols ? schema.sumCols : []),
            note: initialSummary && initialSummary.note ? initialSummary.note : (schema && schema.note ? schema.note : ''),
            summary: initialSummary ? {...initialSummary} : {},
            saving: false,
            saveStatusMessage: '',

            // Auto-save & Draft Recovery State
            serverSnapshotStr: '',
            hasUnsavedChanges: false,
            pendingDraft: null,
            lastAutoSavedLabel: '',
            autoSaveTimer: null,
            historyTimer: null,

            // Undo / Redo History
            undoStack: [],
            redoStack: [],
            lastHistorySnap: '',

            // Excel Active Cell, Range Selection, Auto-Fill & Context Menu
            activeRow: 0,
            activeCol: 0,
            activeCellVal: '',
            selStart: { r: 0, c: 0 },
            selEnd: { r: 0, c: 0 },
            selAnchorMin: null,
            selAnchorMax: null,
            dragOriginPoint: null,
            dragMoved: false,
            colDragOriginPoint: null,
            colDragMoved: false,
            isSelecting: false,
            isFilling: false,
            fillEndRow: null,
            contextMenu: { show: false, x: 0, y: 0, r: 0, c: 0 },

            // Excel Column Header Selection (Garis Biru di Pinggir) & Quick Merge
            selectedHeaderCols: [],
            colSelAnchor: null,
            isSelectingCols: false,
            colSelectStickyMode: false,
            headerSubSelectOnly: false,
            editingHeaderCol: null,
            editingTier0GroupCol: null,
            showQuickMergeModal: false,
            quickMergeTitle: '',
            colContextMenu: { show: false, x: 0, y: 0, cIdx: 0 },

            // Paste Assistant Modal State
            showPasteModal: false,
            pasteRawText: '',
            pasteMode: 'replace', // 'replace' | 'append'
            pasteHasHeaders: false,
            pastePreviewRows: [],
            pastePreviewCols: [],

            // Merge Columns & Rows Modal State
            showMergeModal: false,
            mergeTab: 'rows', // 'rows' | 'columns' | 'active'
            mergeGroupTitle: '',
            selectedColumnsToMerge: [],
            rowMergeColIdx: 0,
            selectedRowsToMerge: [],
            rowMergeValue: '',
            rowMerges: (initialSummary && Array.isArray(initialSummary.row_merges)) ? JSON.parse(JSON.stringify(initialSummary.row_merges)) : [],
            headerStyles: (initialSummary && initialSummary.header_styles && typeof initialSummary.header_styles === 'object') ? JSON.parse(JSON.stringify(initialSummary.header_styles)) : {},
            cellStyles: (initialSummary && initialSummary.cell_styles && typeof initialSummary.cell_styles === 'object') ? JSON.parse(JSON.stringify(initialSummary.cell_styles)) : {},
            dtprCounts: (initialSummary && Array.isArray(initialSummary.dtpr_counts)) ? [...initialSummary.dtpr_counts] : ['', '', ''],
            roadmapLink: (initialSummary && initialSummary.roadmap_link) ? String(initialSummary.roadmap_link) : '',

            init() {
                if (this.tableCode === '2.B.1') {
                    this.calcSummary2B1();
                }
                if (this.rows.length > 0 && this.rows[0].cells) {
                    this.activeCellVal = this.rows[0].cells[0] || '';
                }
                this.syncHeaderStructure();

                // Simpan snapshot awal server untuk mendeteksi perubahan belum disimpan
                this.serverSnapshotStr = JSON.stringify(this.buildStateSnapshot());
                this.lastHistorySnap = this.serverSnapshotStr;
                this.restoreHistoryStack();

                window.addEventListener('lkps-before-import', () => {
                    this.pushHistoryNow();
                    this.persistHistoryStack();
                    try { localStorage.removeItem(this.draftStorageKey); } catch (e) {}
                });

                // Periksa apakah ada pekerjaan belum tersimpan dari sesi sebelumnya
                this.checkPendingDraft();

                // Pantau perubahan seluruh data tabel untuk auto-save lokal real-time
                this.$watch('rows', () => this.onDataMutated());
                this.$watch('headers', () => this.onDataMutated());
                this.$watch('headerStructure', () => this.onDataMutated());
                this.$watch('columnGroups', () => this.onDataMutated());
                this.$watch('rowMerges', () => this.onDataMutated());
                this.$watch('hasTotal', () => this.onDataMutated());
                this.$watch('hasAverage', () => this.onDataMutated());
                this.$watch('hasPercentage', () => this.onDataMutated());
                this.$watch('totalLabel', () => this.onDataMutated());
                this.$watch('averageLabel', () => this.onDataMutated());
                this.$watch('percentageLabel', () => this.onDataMutated());
                this.$watch('calcRows', () => this.onDataMutated());
                this.$watch('pctBaseRow', () => this.onDataMutated());
                this.$watch('hasAverage', () => this.onDataMutated());
                this.$watch('sumCols', () => this.onDataMutated());
                this.$watch('note', () => this.onDataMutated());

                // Event listener global untuk drag selection, fill handle, context menu, beforeunload, & keyboard shortcuts
                window.addEventListener('mouseup', () => this.onGlobalMouseUp());
                window.addEventListener('blur', () => {
                    this.isSelecting = false;
                    this.isSelectingCols = false;
                    this.isFilling = false;
                    this.fillEndRow = null;
                    this.dragOriginPoint = null;
                    this.dragMoved = false;
                    this.colDragOriginPoint = null;
                    this.colDragMoved = false;
                });
                window.addEventListener('click', () => {
                    this.contextMenu.show = false;
                    this.colContextMenu.show = false;
                });
                window.addEventListener('beforeunload', (e) => {
                    this.flushAutoSave();
                    if (this.hasUnsavedChanges && !this.saving) {
                        e.preventDefault();
                        e.returnValue = '';
                    }
                });
                window.addEventListener('pagehide', () => this.flushAutoSave());

                window.addEventListener('lkps-restore-draft', () => this.restorePendingDraft());
                window.addEventListener('lkps-discard-draft', () => this.discardPendingDraft());
            },

            buildStateSnapshot() {
                return {
                    headers: JSON.parse(JSON.stringify(this.headers)),
                    rows: JSON.parse(JSON.stringify(this.rows)),
                    headerStructure: this.headerStructure ? JSON.parse(JSON.stringify(this.headerStructure)) : null,
                    columnGroups: JSON.parse(JSON.stringify(this.columnGroups || [])),
                    rowMerges: JSON.parse(JSON.stringify(this.rowMerges || [])),
                    headerStyles: JSON.parse(JSON.stringify(this.headerStyles || {})),
                    cellStyles: JSON.parse(JSON.stringify(this.cellStyles || {})),
                    hasTotal: Boolean(this.hasTotal),
                    hasAverage: Boolean(this.hasAverage),
                    hasPercentage: Boolean(this.hasPercentage),
                    totalLabel: String(this.totalLabel || 'Jumlah'),
                    averageLabel: String(this.averageLabel || 'Rata-rata'),
                    percentageLabel: String(this.percentageLabel || 'Persentase'),
                    calcRows: JSON.parse(JSON.stringify(this.calcRows || [])),
                    pctBaseRow: (this.pctBaseRow !== undefined && this.pctBaseRow !== null && this.pctBaseRow !== '') ? Number(this.pctBaseRow) : null,
                    totalLabelCol: this.totalLabelCol,
                    sumCols: JSON.parse(JSON.stringify(this.sumCols || [])),
                    note: String(this.note || ''),
                };
            },

            applyStateSnapshot(snap) {
                if (!snap) return;
                this.headers = JSON.parse(JSON.stringify(snap.headers || []));
                this.rows = JSON.parse(JSON.stringify(snap.rows || []));
                this.headerStructure = snap.headerStructure ? JSON.parse(JSON.stringify(snap.headerStructure)) : null;
                this.columnGroups = JSON.parse(JSON.stringify(snap.columnGroups || []));
                this.rowMerges = JSON.parse(JSON.stringify(snap.rowMerges || []));
                this.headerStyles = JSON.parse(JSON.stringify(snap.headerStyles || {}));
                this.cellStyles = JSON.parse(JSON.stringify(snap.cellStyles || {}));
                this.hasTotal = Boolean(snap.hasTotal);
                this.hasAverage = Boolean(snap.hasAverage);
                this.hasPercentage = Boolean(snap.hasPercentage);
                this.totalLabel = snap.totalLabel || 'Jumlah';
                this.averageLabel = snap.averageLabel || 'Rata-rata';
                this.percentageLabel = snap.percentageLabel || 'Persentase';
                this.calcRows = Array.isArray(snap.calcRows) ? snap.calcRows.map(Number) : [];
                this.pctBaseRow = (snap.pctBaseRow !== undefined && snap.pctBaseRow !== null && snap.pctBaseRow !== '') ? Number(snap.pctBaseRow) : null;
                if (snap.totalLabelCol !== undefined) this.totalLabelCol = snap.totalLabelCol;
                this.sumCols = JSON.parse(JSON.stringify(snap.sumCols || []));
                this.note = String(snap.note || '');

                if (this.tableCode === '2.B.1') {
                    this.calcSummary2B1();
                }

                this.activeRow = Math.min(this.activeRow, Math.max(0, this.rows.length - 1));
                this.activeCol = Math.min(this.activeCol, Math.max(0, this.headers.length - 1));
                if (this.rows[this.activeRow] && this.rows[this.activeRow].cells) {
                    this.activeCellVal = this.rows[this.activeRow].cells[this.activeCol] || '';
                } else {
                    this.activeCellVal = '';
                }
                this.lastHistorySnap = JSON.stringify(this.buildStateSnapshot());
            },

            onDataMutated() {
                const currentSnap = JSON.stringify(this.buildStateSnapshot());
                this.hasUnsavedChanges = (currentSnap !== this.serverSnapshotStr);

                // Debounce auto-save ke localStorage
                clearTimeout(this.autoSaveTimer);
                this.autoSaveTimer = setTimeout(() => {
                    this.flushAutoSave();
                }, 250);

                // Debounce pencatatan history untuk Undo/Redo
                clearTimeout(this.historyTimer);
                this.historyTimer = setTimeout(() => {
                    this.recordHistorySnapshot();
                }, 350);
            },

            persistHistoryStack() {
                try {
                    sessionStorage.setItem(this.historyStorageKey, JSON.stringify({
                        undoStack: this.undoStack.slice(-40),
                        redoStack: this.redoStack.slice(-40),
                        lastHistorySnap: this.lastHistorySnap,
                    }));
                } catch (e) {}
            },

            restoreHistoryStack() {
                try {
                    const raw = sessionStorage.getItem(this.historyStorageKey);
                    if (!raw) return;
                    const parsed = JSON.parse(raw);
                    if (!parsed || typeof parsed !== 'object') return;

                    const savedUndo = Array.isArray(parsed.undoStack) ? parsed.undoStack : [];
                    const savedRedo = Array.isArray(parsed.redoStack) ? parsed.redoStack : [];
                    const prevSnap = typeof parsed.lastHistorySnap === 'string' ? parsed.lastHistorySnap : '';

                    if (prevSnap && prevSnap !== this.serverSnapshotStr) {
                        // Kondisi berubah setelah reload (mis. setelah Import Excel):
                        // simpan snapshot sebelum import ke undoStack agar bisa Undo/Redo lintas import
                        this.undoStack = [...savedUndo, prevSnap].slice(-40);
                        this.redoStack = [];
                        this.lastHistorySnap = this.serverSnapshotStr;
                        this.persistHistoryStack();
                    } else {
                        this.undoStack = savedUndo.slice(-40);
                        this.redoStack = savedRedo.slice(-40);
                        this.lastHistorySnap = this.serverSnapshotStr;
                    }
                } catch (e) {}
            },

            recordHistorySnapshot() {
                const currentSnap = JSON.stringify(this.buildStateSnapshot());
                if (currentSnap === this.lastHistorySnap) return;
                if (this.lastHistorySnap) {
                    this.undoStack.push(this.lastHistorySnap);
                    if (this.undoStack.length > 40) this.undoStack.shift();
                    this.redoStack = [];
                }
                this.lastHistorySnap = currentSnap;
                this.persistHistoryStack();
            },

            pushHistoryNow() {
                clearTimeout(this.historyTimer);
                this.recordHistorySnapshot();
            },

            undo() {
                clearTimeout(this.historyTimer);
                const currentSnap = JSON.stringify(this.buildStateSnapshot());
                if (currentSnap !== this.lastHistorySnap && this.lastHistorySnap) {
                    this.redoStack.push(currentSnap);
                    this.applyStateSnapshot(JSON.parse(this.lastHistorySnap));
                    this.persistHistoryStack();
                    this.saveStatusMessage = '↶ Undo dilakukan';
                    setTimeout(() => { if (this.saveStatusMessage.includes('Undo')) this.saveStatusMessage = ''; }, 2000);
                    return;
                }
                if (this.undoStack.length === 0) return;
                const prev = this.undoStack.pop();
                this.redoStack.push(currentSnap);
                this.applyStateSnapshot(JSON.parse(prev));
                this.persistHistoryStack();
                this.saveStatusMessage = '↶ Undo dilakukan';
                setTimeout(() => { if (this.saveStatusMessage.includes('Undo')) this.saveStatusMessage = ''; }, 2000);
            },

            redo() {
                if (this.redoStack.length === 0) return;
                const currentSnap = JSON.stringify(this.buildStateSnapshot());
                this.undoStack.push(currentSnap);
                const next = this.redoStack.pop();
                this.applyStateSnapshot(JSON.parse(next));
                this.persistHistoryStack();
                this.saveStatusMessage = '↷ Redo dilakukan';
                setTimeout(() => { if (this.saveStatusMessage.includes('Redo')) this.saveStatusMessage = ''; }, 2000);
            },

            flushAutoSave() {
                try {
                    const snap = this.buildStateSnapshot();
                    const snapStr = JSON.stringify(snap);
                    if (snapStr === this.serverSnapshotStr) {
                        localStorage.removeItem(this.draftStorageKey);
                        this.hasUnsavedChanges = false;
                        this.lastAutoSavedLabel = '';
                        return;
                    }

                    const now = new Date();
                    const payload = {
                        tableCode: this.tableCode,
                        savedAt: now.toISOString(),
                        savedTimeLabel: now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }),
                        savedDateLabel: now.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }),
                        rowCount: this.rows.length,
                        colCount: this.headers.length,
                        state: snap,
                    };
                    localStorage.setItem(this.draftStorageKey, JSON.stringify(payload));
                    this.lastAutoSavedLabel = payload.savedTimeLabel;
                } catch (e) {}
            },

            checkPendingDraft() {
                try {
                    const raw = localStorage.getItem(this.draftStorageKey);
                    if (!raw) return;
                    const parsed = JSON.parse(raw);
                    if (!parsed || !parsed.state) {
                        localStorage.removeItem(this.draftStorageKey);
                        return;
                    }
                    const draftSnapStr = JSON.stringify(parsed.state);
                    if (draftSnapStr === this.serverSnapshotStr) {
                        localStorage.removeItem(this.draftStorageKey);
                        return;
                    }
                    this.pendingDraft = parsed;
                    window.dispatchEvent(new CustomEvent('lkps-draft-available', {
                        detail: {
                            tableCode: this.tableCode,
                            savedTimeLabel: parsed.savedTimeLabel || '',
                            savedDateLabel: parsed.savedDateLabel || '',
                            rowCount: parsed.rowCount || 0,
                            colCount: parsed.colCount || 0,
                        }
                    }));
                } catch (e) {
                    localStorage.removeItem(this.draftStorageKey);
                }
            },

            restorePendingDraft() {
                if (!this.pendingDraft || !this.pendingDraft.state) return;
                this.applyStateSnapshot(this.pendingDraft.state);
                this.hasUnsavedChanges = true;
                this.lastAutoSavedLabel = this.pendingDraft.savedTimeLabel || '';
                this.pendingDraft = null;
                window.dispatchEvent(new CustomEvent('lkps-draft-resolved', { detail: { restored: true } }));
                this.saveStatusMessage = '✓ Pekerjaan sebelumnya berhasil dipulihkan! Jangan lupa klik Simpan Data.';
                setTimeout(() => { if (this.saveStatusMessage.includes('dipulihkan')) this.saveStatusMessage = ''; }, 5000);
            },

            discardPendingDraft() {
                try {
                    localStorage.removeItem(this.draftStorageKey);
                } catch (e) {}
                this.pendingDraft = null;
                this.hasUnsavedChanges = false;
                this.lastAutoSavedLabel = '';
                window.dispatchEvent(new CustomEvent('lkps-draft-resolved', { detail: { restored: false } }));
            },

            getCellColWidth(cIdx) {
                if (this.headerStructure) {
                    if (this.headerStructure[1]) {
                        const sub = this.headerStructure[1].find(s => s.colIdx === cIdx);
                        if (sub && sub.width) return 'min-width: ' + sub.width + (String(sub.width).trim().endsWith(';') ? '' : ';');
                    }
                    if (this.headerStructure[0]) {
                        const top = this.headerStructure[0].find(t => t.colIdx === cIdx && (!t.colspan || t.colspan === 1));
                        if (top && top.width) return 'min-width: ' + top.width + (String(top.width).trim().endsWith(';') ? '' : ';');
                    }
                }
                if (cIdx === 0 && (this.headers[0] === 'No' || this.headers[0] === 'No.')) {
                    return 'min-width: 60px; width: 60px;';
                }
                return 'min-width: 170px;';
            },

            onHeaderTier0Input(col) {
                if ((col.colspan || 1) > 1) {
                    const group = this.columnGroups ? this.columnGroups.find(g => g.startCol === col.colIdx) : null;
                    if (group) group.title = col.label;
                } else if (col.colIdx !== undefined && this.headers[col.colIdx] !== undefined) {
                    this.headers[col.colIdx] = col.label;
                }
            },

            syncHeaderStructure() {
                if (!this.headerStructure || !Array.isArray(this.headerStructure) || this.headerStructure.length < 2) {
                    return;
                }
                if (this.headerStructure.length >= 3) {
                    return;
                }
                if (this.columnGroups && this.columnGroups.length > 0) {
                    this.rebuildHeaderStructure();
                    return;
                }
                if (!this.headerStructure[0]) this.headerStructure[0] = [];
                const tier0 = this.headerStructure[0];
                const coveredColIndices = new Set();
                tier0.forEach(col => {
                    const start = col.colIdx !== undefined ? col.colIdx : 0;
                    const span = col.colspan || 1;
                    for (let i = start; i < start + span; i++) {
                        coveredColIndices.add(i);
                    }
                });

                for (let cIdx = 0; cIdx < this.headers.length; cIdx++) {
                    if (!coveredColIndices.has(cIdx)) {
                        tier0.push({
                            label: (this.headers[cIdx] !== undefined && this.headers[cIdx] !== null) ? String(this.headers[cIdx]) : ('Kolom ' + (cIdx + 1)),
                            rowspan: 2,
                            colIdx: cIdx,
                            width: (cIdx === 0 && (this.headers[0] === 'No' || this.headers[0] === 'No.')) ? '50px' : '170px'
                        });
                        coveredColIndices.add(cIdx);
                    }
                }
                tier0.sort((a, b) => (a.colIdx || 0) - (b.colIdx || 0));
            },

            // ── Active Cell Tracking, Range Selection & Formula Bar ──
            onCellFocus(r, c) {
                this.activeRow = r;
                this.activeCol = c;
                const b = this.getSelectionBounds();
                if (r < b.minR || r > b.maxR || c < b.minC || c > b.maxC) {
                    this.isSelecting = false;
                    this.isFilling = false;
                    this.fillEndRow = null;
                    const m = this.getCellRowMerge(r, c);
                    const cellMaxR = m ? Number(m.endRow) : r;
                    const cellMaxC = m ? Number(m.endCol !== undefined ? m.endCol : m.colIdx) : c;
                    this.selStart = { r, c };
                    this.selEnd = { r: cellMaxR, c: cellMaxC };
                    this.selAnchorMin = { r, c };
                    this.selAnchorMax = { r: cellMaxR, c: cellMaxC };
                }
                if (this.rows[r] && this.rows[r].cells) {
                    this.activeCellVal = this.rows[r].cells[c] || '';
                } else {
                    this.activeCellVal = '';
                }
            },

            onCellMouseDown(e, r, c) {
                if (e.button === 2) return; // Abaikan klik kanan agar seleksi tidak hilang sebelum context menu
                this.contextMenu.show = false;
                this.colContextMenu.show = false;
                this.editingHeaderCol = null;
                if (this.selectedHeaderCols.length > 0 && !this.colSelectStickyMode) {
                    this.clearHeaderSelection();
                }

                const m = this.getCellRowMerge(r, c);
                const cellMaxR = m ? Number(m.endRow) : r;
                const cellMaxC = m ? Number(m.endCol !== undefined ? m.endCol : m.colIdx) : c;

                if (e.shiftKey) {
                    e.preventDefault();
                    const baseR = this.selStart ? this.selStart.r : this.activeRow;
                    const baseC = this.selStart ? this.selStart.c : this.activeCol;
                    this.selStart = { r: Math.min(baseR, r), c: Math.min(baseC, c) };
                    this.selEnd = { r: Math.max(baseR, cellMaxR), c: Math.max(baseC, cellMaxC) };
                    return;
                }
                this.activeRow = r;
                this.activeCol = c;
                this.activeCellVal = this.rows[r]?.cells?.[c] || '';
                this.selAnchorMin = { r, c };
                this.selAnchorMax = { r: cellMaxR, c: cellMaxC };
                this.selStart = { r, c };
                this.selEnd = { r: cellMaxR, c: cellMaxC };
                this.dragOriginPoint = (e && typeof e.clientX === 'number') ? { x: e.clientX, y: e.clientY } : null;
                this.dragMoved = false;
                this.isSelecting = true;
            },

            onCellMouseEnter(eOrR, rOrC, maybeC) {
                let e = null, r, c;
                if (eOrR && typeof eOrR === 'object') {
                    e = eOrR; r = rOrC; c = maybeC;
                } else {
                    r = eOrR; c = rOrC;
                }
                if (e && typeof e.buttons === 'number' && (e.buttons & 1) === 0) {
                    this.isSelecting = false;
                    this.dragOriginPoint = null;
                    this.dragMoved = false;
                    if (this.isFilling) {
                        this.applyFillHandle();
                        this.isFilling = false;
                        this.fillEndRow = null;
                    }
                    return;
                }
                if (this.isSelecting) {
                    if (e && typeof e.clientX === 'number' && this.dragOriginPoint && !this.dragMoved) {
                        const dist = Math.hypot(e.clientX - this.dragOriginPoint.x, e.clientY - this.dragOriginPoint.y);
                        if (dist < 4) return;
                        this.dragMoved = true;
                    }
                    const m = this.getCellRowMerge(r, c);
                    const targetMaxR = m ? m.endRow : r;
                    const targetMaxC = m ? (m.endCol !== undefined ? m.endCol : m.colIdx) : c;
                    const aMin = this.selAnchorMin || this.selStart;
                    const aMax = this.selAnchorMax || this.selStart;
                    this.selStart = { r: Math.min(aMin.r, r), c: Math.min(aMin.c, c) };
                    this.selEnd = { r: Math.max(aMax.r, targetMaxR), c: Math.max(aMax.c, targetMaxC) };
                } else if (this.isFilling) {
                    this.fillEndRow = r;
                }
            },

            onGlobalMouseUp() {
                if (this.isSelecting) {
                    this.isSelecting = false;
                }
                this.dragOriginPoint = null;
                this.dragMoved = false;
                if (this.isSelectingCols) {
                    this.isSelectingCols = false;
                }
                this.colDragOriginPoint = null;
                this.colDragMoved = false;
                if (this.isFilling) {
                    this.applyFillHandle();
                    this.isFilling = false;
                    this.fillEndRow = null;
                }
            },

            // ── Excel-Style Header Column Selection (Garis Biru di Pinggir) & Quick Merge ──
            isColHeaderSelected(cIdx) {
                return this.selectedHeaderCols.includes(cIdx);
            },

            isTopHeaderRowColSelected(cIdx) {
                return !this.headerSubSelectOnly && this.isColHeaderSelected(cIdx);
            },

            isColGroupSelected(col) {
                const span = col?.colspan || 1;
                if (span <= 1 || this.headerSubSelectOnly || col.colIdx === undefined) return false;
                for (let i = col.colIdx; i < col.colIdx + span; i++) {
                    if (!this.selectedHeaderCols.includes(i)) return false;
                }
                return true;
            },

            getSelectedSingleGroup() {
                if (this.headerSubSelectOnly || this.selectedHeaderCols.length < 2 || !this.columnGroups || this.columnGroups.length === 0) {
                    return null;
                }
                const minC = Math.min(...this.selectedHeaderCols);
                const maxC = Math.max(...this.selectedHeaderCols);
                const match = this.columnGroups.find(g => g.startCol === minC && g.endCol === maxC);
                if (!match) return null;
                return (this.selectedHeaderCols.length === (maxC - minC + 1)) ? match : null;
            },

            canQuickMergeSelectedHeaders() {
                if (this.selectedHeaderCols.length < 2 || this.headerSubSelectOnly) return false;
                return !this.getSelectedSingleGroup();
            },

            clearHeaderSelection() {
                this.selectedHeaderCols = [];
                this.colSelAnchor = null;
                this.headerSubSelectOnly = false;
            },

            collapseGridSelectionToActive() {
                if (this.rows.length === 0 || this.headers.length === 0) return;
                const r = Math.min(Math.max(0, this.activeRow), this.rows.length - 1);
                const c = Math.min(Math.max(0, this.activeCol), this.headers.length - 1);
                const m = this.getCellRowMerge(r, c);
                this.isSelecting = false;
                this.isFilling = false;
                this.fillEndRow = null;
                this.selStart = { r, c };
                this.selEnd = m
                    ? { r: Number(m.endRow), c: m.endCol !== undefined ? Number(m.endCol) : Number(m.colIdx) }
                    : { r, c };
                this.selAnchorMin = { ...this.selStart };
                this.selAnchorMax = { ...this.selEnd };
            },

            setHeaderRangeSelection(fromIdx, toIdx, expandGroups = true) {
                let start = Math.min(fromIdx, toIdx);
                let end = Math.max(fromIdx, toIdx);
                if (expandGroups && this.columnGroups && this.columnGroups.length > 0) {
                    let changed = true;
                    while (changed) {
                        changed = false;
                        for (const g of this.columnGroups) {
                            if (g.startCol <= end && g.endCol >= start) {
                                if (g.startCol < start) { start = g.startCol; changed = true; }
                                if (g.endCol > end) { end = g.endCol; changed = true; }
                            }
                        }
                    }
                }
                const cols = [];
                for (let i = start; i <= end; i++) {
                    cols.push(i);
                }
                this.selectedHeaderCols = cols;
            },

            blurActiveCellInput() {
                const active = document.activeElement;
                if (active && active.tagName === 'INPUT' && active.id && (active.id.startsWith('cell-') || active.id.startsWith('header-input-') || active.id.startsWith('header-group-input-'))) {
                    active.blur();
                }
            },

            onColHeaderMouseDown(e, cIdx, span = 1, isSubHeader = false) {
                if (e.button === 2) return;
                if (this.editingHeaderCol === cIdx && isSubHeader) return;
                if (span > 1 && this.editingTier0GroupCol === cIdx) return;

                this.blurActiveCellInput();
                this.collapseGridSelectionToActive();
                this.colContextMenu.show = false;
                this.contextMenu.show = false;
                this.editingHeaderCol = null;
                this.editingTier0GroupCol = null;

                let grpStart = cIdx;
                let grpEnd = cIdx;
                if (!isSubHeader) {
                    this.headerSubSelectOnly = false;
                    if (span > 1) {
                        grpStart = cIdx;
                        grpEnd = cIdx + span - 1;
                    } else {
                        const gIdx = this.getColumnGroupAt(cIdx);
                        if (gIdx > -1) {
                            grpStart = this.columnGroups[gIdx].startCol;
                            grpEnd = this.columnGroups[gIdx].endCol;
                        }
                    }
                } else {
                    this.headerSubSelectOnly = true;
                }

                if (e.shiftKey && this.colSelAnchor !== null) {
                    e.preventDefault();
                    this.setHeaderRangeSelection(this.colSelAnchor, grpEnd, !isSubHeader);
                } else if (e.ctrlKey || e.metaKey || this.colSelectStickyMode) {
                    e.preventDefault();
                    let allPresent = true;
                    for (let i = grpStart; i <= grpEnd; i++) {
                        if (!this.selectedHeaderCols.includes(i)) {
                            allPresent = false;
                            break;
                        }
                    }
                    if (allPresent) {
                        this.selectedHeaderCols = this.selectedHeaderCols.filter(i => i < grpStart || i > grpEnd);
                    } else {
                        const nextSet = new Set(this.selectedHeaderCols);
                        for (let i = grpStart; i <= grpEnd; i++) nextSet.add(i);
                        this.selectedHeaderCols = Array.from(nextSet).sort((a, b) => a - b);
                    }
                    if (this.colSelAnchor === null) this.colSelAnchor = grpStart;
                } else {
                    e.preventDefault();
                    this.colSelAnchor = grpStart;
                    const cols = [];
                    for (let i = grpStart; i <= grpEnd; i++) cols.push(i);
                    this.selectedHeaderCols = cols;
                    this.colDragOriginPoint = (e && typeof e.clientX === 'number') ? { x: e.clientX, y: e.clientY } : null;
                    this.colDragMoved = false;
                    this.isSelectingCols = true;
                }
            },

            onColHeaderMouseEnter(eOrCIdx, cIdxOrSpan = 1, spanOrIsSub = false, maybeIsSub = false) {
                let e = null, cIdx, span, isSubHeader;
                if (eOrCIdx && typeof eOrCIdx === 'object') {
                    e = eOrCIdx; cIdx = cIdxOrSpan; span = typeof spanOrIsSub === 'number' ? spanOrIsSub : 1; isSubHeader = Boolean(maybeIsSub);
                } else {
                    cIdx = eOrCIdx; span = typeof cIdxOrSpan === 'number' ? cIdxOrSpan : 1; isSubHeader = Boolean(spanOrIsSub);
                }
                if (e && typeof e.buttons === 'number' && (e.buttons & 1) === 0) {
                    this.isSelectingCols = false;
                    this.colDragOriginPoint = null;
                    this.colDragMoved = false;
                    return;
                }
                if (!this.isSelectingCols || this.colSelAnchor === null) return;
                if (e && typeof e.clientX === 'number' && this.colDragOriginPoint && !this.colDragMoved) {
                    const dist = Math.hypot(e.clientX - this.colDragOriginPoint.x, e.clientY - this.colDragOriginPoint.y);
                    if (dist < 4) return;
                    this.colDragMoved = true;
                }
                const targetIdx = span > 1 ? (cIdx + span - 1) : cIdx;
                this.setHeaderRangeSelection(this.colSelAnchor, targetIdx, !this.headerSubSelectOnly && !isSubHeader);
            },

            toggleColHeaderSelect(e, cIdx, isSubHeader = false) {
                e.stopPropagation();
                e.preventDefault();
                this.blurActiveCellInput();
                this.collapseGridSelectionToActive();
                this.editingHeaderCol = null;
                this.editingTier0GroupCol = null;
                this.headerSubSelectOnly = isSubHeader;
                const pos = this.selectedHeaderCols.indexOf(cIdx);
                if (pos > -1) {
                    this.selectedHeaderCols.splice(pos, 1);
                } else {
                    this.selectedHeaderCols.push(cIdx);
                    this.selectedHeaderCols.sort((a, b) => a - b);
                }
                if (this.colSelAnchor === null) this.colSelAnchor = cIdx;
            },

            toggleColGroupSelect(e, col) {
                e.stopPropagation();
                e.preventDefault();
                this.blurActiveCellInput();
                this.collapseGridSelectionToActive();
                this.editingHeaderCol = null;
                this.editingTier0GroupCol = null;
                this.headerSubSelectOnly = false;
                const start = col.colIdx;
                const end = col.colIdx + (col.colspan || 1) - 1;
                if (this.isColGroupSelected(col)) {
                    this.selectedHeaderCols = this.selectedHeaderCols.filter(i => i < start || i > end);
                } else {
                    const nextSet = new Set(this.selectedHeaderCols);
                    for (let i = start; i <= end; i++) nextSet.add(i);
                    this.selectedHeaderCols = Array.from(nextSet).sort((a, b) => a - b);
                    this.colSelAnchor = start;
                }
            },

            startEditingHeaderCol(cIdx) {
                this.blurActiveCellInput();
                this.clearHeaderSelection();
                this.editingHeaderCol = cIdx;
                this.isSelectingCols = false;
                this.$nextTick(() => {
                    const el = document.getElementById('header-input-' + cIdx);
                    if (el) {
                        el.focus();
                        el.select();
                    }
                });
            },

            startEditingTier0Group(col) {
                if (!col || col.colIdx === undefined) return;
                this.blurActiveCellInput();
                this.clearHeaderSelection();
                this.editingTier0GroupCol = col.colIdx;
                this.isSelectingCols = false;
                this.$nextTick(() => {
                    const el = document.getElementById('header-group-input-' + col.colIdx);
                    if (el) {
                        el.focus();
                        el.select();
                    }
                });
            },

            clearSubHeaderTitle(cIdx) {
                this.pushHistoryNow();
                if (this.headers[cIdx] !== undefined) {
                    this.headers[cIdx] = '';
                }
                if (this.headerStructure && Array.isArray(this.headerStructure[1])) {
                    const sub = this.headerStructure[1].find(s => s.colIdx === cIdx);
                    if (sub) sub.label = '';
                }
                this.saveStatusMessage = '✓ Judul sub-kolom dikosongkan.';
                setTimeout(() => { if (this.saveStatusMessage.includes('dikosongkan')) this.saveStatusMessage = ''; }, 2500);
            },

            finishEditingHeaderCol() {
                this.editingHeaderCol = null;
                this.syncHeaderStructure();
            },

            getColHeaderSelectionStyle(cIdx, isTopRow = false, isBottomRow = false, isSubColCell = false) {
                if (this.headerSubSelectOnly && !isSubColCell) return '';
                if (!this.isColHeaderSelected(cIdx)) return '';
                const hasLeft = this.isColHeaderSelected(cIdx - 1);
                const hasRight = this.isColHeaderSelected(cIdx + 1);
                const shadows = [];
                if (isTopRow) shadows.push('inset 0 2.5px 0 0 #2563eb');
                if (isBottomRow) shadows.push('inset 0 -2.5px 0 0 #2563eb');
                if (!hasLeft) shadows.push('inset 2.5px 0 0 0 #2563eb');
                if (!hasRight) shadows.push('inset -2.5px 0 0 0 #2563eb');
                return 'background-color: #dbeafe !important; box-shadow: ' + shadows.join(', ') + ';';
            },

            getColGroupHeaderSelectionStyle(col) {
                if (!this.isColGroupSelected(col)) return '';
                const span = col.colspan || 1;
                const hasLeft = this.isColHeaderSelected(col.colIdx - 1) && !this.headerSubSelectOnly;
                const hasRight = this.isColHeaderSelected(col.colIdx + span) && !this.headerSubSelectOnly;
                const shadows = [];
                if (!hasLeft) shadows.push('inset 2.5px 0 0 0 #2563eb');
                if (!hasRight) shadows.push('inset -2.5px 0 0 0 #2563eb');
                return 'background-color: #dbeafe !important;' + (shadows.length ? ' box-shadow: ' + shadows.join(', ') + ';' : '');
            },

            getHeaderCustomStyle(tierIdx, colIdx) {
                const st = (this.headerStyles && this.headerStyles[tierIdx + '_' + colIdx]) ? this.headerStyles[tierIdx + '_' + colIdx] : null;
                if (!st) return '';
                let css = '';
                if (st.bg) css += 'background-color: ' + st.bg + '; ';
                if (st.color) css += 'color: ' + st.color + '; ';
                if (st.bold) css += 'font-weight: 700; ';
                return css;
            },

            getCellCustomStyle(rIdx, cIdx) {
                const st = (this.cellStyles && this.cellStyles[rIdx + '_' + cIdx]) ? this.cellStyles[rIdx + '_' + cIdx] : null;
                if (!st) return '';
                let css = '';
                if (st.bg) css += 'background-color: ' + st.bg + '; ';
                if (st.color) css += 'color: ' + st.color + '; ';
                if (st.bold) css += 'font-weight: 700; ';
                return css;
            },

            getCellInputStyle(rIdx, cIdx) {
                const st = (this.cellStyles && this.cellStyles[rIdx + '_' + cIdx]) ? this.cellStyles[rIdx + '_' + cIdx] : null;
                if (!st) return '';
                let css = '';
                if (st.color) css += 'color: ' + st.color + '; ';
                if (st.bold) css += 'font-weight: 700; ';
                return css;
            },

            getCellStyle(rIdx, cIdx) {
                if (this.isCellRowHidden(rIdx, cIdx)) {
                    return 'display: none !important;';
                }
                const selStyle = this.getCellSelectionStyle(rIdx, cIdx);
                const customStyle = selStyle ? '' : this.getCellCustomStyle(rIdx, cIdx);
                return this.getCellColWidth(cIdx) + customStyle + selStyle;
            },

            getCellSelectionStyle(rIdx, cIdx) {
                const b = this.getSelectionBounds();
                const m = this.getCellRowMerge(rIdx, cIdx);
                const cellEndR = m ? Number(m.endRow) : rIdx;
                const cellEndC = m ? Number(m.endCol !== undefined ? m.endCol : m.colIdx) : cIdx;

                const inRange = rIdx <= b.maxR && cellEndR >= b.minR && cIdx <= b.maxC && cellEndC >= b.minC;
                const isActive = (this.activeRow === rIdx && this.activeCol === cIdx);
                if (!inRange) {
                    return isActive ? 'position: relative; z-index: 8; box-shadow: inset 0 0 0 2px #059669; background-color: #ffffff;' : '';
                }

                const isSingle = (b.minR === rIdx && b.maxR === cellEndR && b.minC === cIdx && b.maxC === cellEndC);
                if (isSingle) {
                    return 'position: relative; z-index: 8; box-shadow: inset 0 0 0 2px #059669; background-color: #ffffff;';
                }

                const shadows = [];
                if (rIdx <= b.minR) shadows.push('inset 0 2.5px 0 0 #2563eb');
                if (cellEndR >= b.maxR) shadows.push('inset 0 -2.5px 0 0 #2563eb');
                if (cIdx <= b.minC) shadows.push('inset 2.5px 0 0 0 #2563eb');
                if (cellEndC >= b.maxC) shadows.push('inset -2.5px 0 0 0 #2563eb');
                if (isActive) {
                    return 'position: relative; z-index: 8; background-color: #ffffff; box-shadow: ' + shadows.join(', ') + ';';
                }
                return 'position: relative; z-index: 5; background-color: #eff6ff; box-shadow: ' + shadows.join(', ') + ';';
            },

            openQuickMergeModal() {
                if (this.selectedHeaderCols.length < 2) {
                    alert('Tandai minimal 2 judul kolom terlebih dahulu (klik & seret judul kolom atau klik penanda kolom).');
                    return;
                }
                const sorted = [...this.selectedHeaderCols].sort((a, b) => a - b);
                this.selectedColumnsToMerge = [];
                for (let c = sorted[0]; c <= sorted[sorted.length - 1]; c++) {
                    this.selectedColumnsToMerge.push(c);
                }
                this.quickMergeTitle = '';
                this.showQuickMergeModal = true;
                this.$nextTick(() => {
                    const el = document.getElementById('quick-merge-title-input');
                    if (el) el.focus();
                });
            },

            confirmQuickMergeColumns() {
                const title = (this.quickMergeTitle || '').trim();
                if (!title) {
                    alert('Masukkan nama judul gabungan kolom terlebih dahulu.');
                    return;
                }
                this.pushHistoryNow();
                this.mergeGroupTitle = title;
                this.applyMultiColumnMerge();
                this.showQuickMergeModal = false;
                this.clearHeaderSelection();
                this.colSelectStickyMode = false;
                this.saveStatusMessage = `✓ ${this.selectedColumnsToMerge.length} kolom berhasil digabung di bawah "${title}".`;
                setTimeout(() => { if (this.saveStatusMessage.includes('digabung')) this.saveStatusMessage = ''; }, 3500);
            },

            getColumnGroupAt(cIdx) {
                if (!this.columnGroups || this.columnGroups.length === 0) return -1;
                return this.columnGroups.findIndex(g => cIdx >= g.startCol && cIdx <= g.endCol);
            },

            insertColumnAt(targetIdx, position = 'right') {
                this.pushHistoryNow();
                const insertIdx = position === 'left' ? targetIdx : targetIdx + 1;
                const newName = 'Kolom ' + (this.headers.length + 1);
                this.headers.splice(insertIdx, 0, newName);
                this.rows.forEach(r => {
                    if (!r.cells) r.cells = [];
                    r.cells.splice(insertIdx, 0, '');
                });
                this.rowMerges.forEach(m => {
                    if (m.colIdx >= insertIdx) m.colIdx += 1;
                });
                if (this.columnGroups && this.columnGroups.length > 0) {
                    this.columnGroups.forEach(g => {
                        if (insertIdx <= g.startCol) {
                            g.startCol++;
                            g.endCol++;
                        } else if (insertIdx <= g.endCol) {
                            g.endCol++;
                        }
                    });
                }
                this.syncHeaderStructure();
                this.clearHeaderSelection();
                this.startEditingHeaderCol(insertIdx);
                this.saveStatusMessage = `✓ Kolom baru disisipkan.`;
                setTimeout(() => { if (this.saveStatusMessage.includes('disisipkan')) this.saveStatusMessage = ''; }, 2500);
            },

            openColContextMenu(e, cIdx) {
                e.preventDefault();
                e.stopPropagation();
                if (!this.isColHeaderSelected(cIdx)) {
                    this.selectedHeaderCols = [cIdx];
                    this.colSelAnchor = cIdx;
                }
                const menuW = 230;
                const menuH = 240;
                const x = Math.min(e.clientX, window.innerWidth - menuW - 12);
                const y = Math.min(e.clientY, window.innerHeight - menuH - 12);
                this.colContextMenu = { show: true, x: Math.max(8, x), y: Math.max(8, y), cIdx };
            },

            getSelectionBounds() {
                const r1 = this.selStart?.r ?? this.activeRow ?? 0;
                const c1 = this.selStart?.c ?? this.activeCol ?? 0;
                const r2 = this.selEnd?.r ?? r1;
                const c2 = this.selEnd?.c ?? c1;
                return {
                    minR: Math.min(r1, r2),
                    maxR: Math.max(r1, r2),
                    minC: Math.min(c1, c2),
                    maxC: Math.max(c1, c2),
                };
            },

            isCellSelected(r, c) {
                const b = this.getSelectionBounds();
                return r >= b.minR && r <= b.maxR && c >= b.minC && c <= b.maxC;
            },

            isSingleMergedCellSelected() {
                const b = this.getSelectionBounds();
                const exactSingle = this.getCellRowMerge(b.minR, b.minC);
                if (!exactSingle) return false;
                const endC = exactSingle.endCol !== undefined ? Number(exactSingle.endCol) : Number(exactSingle.colIdx);
                return Number(exactSingle.endRow) === b.maxR && endC === b.maxC;
            },

            isMultiCellSelected() {
                const b = this.getSelectionBounds();
                if (b.minR === b.maxR && b.minC === b.maxC) return false;
                return !this.isSingleMergedCellSelected();
            },

            getSelectionStats() {
                const b = this.getSelectionBounds();
                let count = 0;
                let numericCount = 0;
                let sum = 0;
                for (let r = b.minR; r <= b.maxR; r++) {
                    const row = this.rows[r];
                    if (!row || !row.cells) continue;
                    for (let c = b.minC; c <= b.maxC; c++) {
                        const raw = String(row.cells[c] ?? '').trim();
                        if (raw !== '') {
                            count++;
                            const cleaned = raw.replace(/\s+/g, '').replace(/,/g, '.');
                            const num = Number(cleaned);
                            if (!isNaN(num) && cleaned !== '') {
                                numericCount++;
                                sum += num;
                            }
                        }
                    }
                }
                const avg = numericCount > 0 ? (sum / numericCount) : 0;
                return {
                    totalCells: (b.maxR - b.minR + 1) * (b.maxC - b.minC + 1),
                    filledCount: count,
                    numericCount,
                    sum: Number.isInteger(sum) ? sum : Number(sum.toFixed(2)),
                    avg: Number.isInteger(avg) ? avg : Number(avg.toFixed(2)),
                };
            },

            selectColumn(cIdx) {
                if (this.rows.length === 0) return;
                this.blurActiveCellInput();
                this.clearHeaderSelection();
                this.activeRow = 0;
                this.activeCol = cIdx;
                this.selStart = { r: 0, c: cIdx };
                this.selEnd = { r: this.rows.length - 1, c: cIdx };
                this.activeCellVal = this.rows[0]?.cells?.[cIdx] || '';
            },

            selectRow(rIdx) {
                if (this.headers.length === 0) return;
                this.blurActiveCellInput();
                this.clearHeaderSelection();
                this.activeRow = rIdx;
                this.activeCol = 0;
                this.selStart = { r: rIdx, c: 0 };
                this.selEnd = { r: rIdx, c: this.headers.length - 1 };
                this.activeCellVal = this.rows[rIdx]?.cells?.[0] || '';
            },

            startFillHandle(e) {
                e.preventDefault();
                e.stopPropagation();
                this.isFilling = true;
                this.fillEndRow = this.activeRow;
            },

            isFillPreviewCell(rIdx, cIdx) {
                if (!this.isFilling || this.fillEndRow === null) return false;
                const b = this.getSelectionBounds();
                if (cIdx < b.minC || cIdx > b.maxC) return false;
                return rIdx > b.maxR && rIdx <= this.fillEndRow;
            },

            applyFillHandle() {
                if (this.fillEndRow === null) return;
                const b = this.getSelectionBounds();
                if (this.fillEndRow <= b.maxR) return;
                this.pushHistoryNow();

                for (let c = b.minC; c <= b.maxC; c++) {
                    const sourceVals = [];
                    for (let r = b.minR; r <= b.maxR; r++) {
                        sourceVals.push(this.rows[r]?.cells?.[c] ?? '');
                    }

                    // Deteksi pola angka berurutan (misal 1, 2 -> lanjutkan 3, 4, 5)
                    let isNumericSeq = false;
                    let step = 1;
                    if (sourceVals.length >= 2 && sourceVals.every(v => /^\s*-?\d+\s*$/.test(String(v)))) {
                        const nums = sourceVals.map(v => parseInt(String(v).trim(), 10));
                        const diff = nums[1] - nums[0];
                        if (nums.every((n, idx) => idx === 0 || (n - nums[idx - 1]) === diff)) {
                            isNumericSeq = true;
                            step = diff;
                        }
                    }

                    for (let targetR = b.maxR + 1; targetR <= this.fillEndRow; targetR++) {
                        if (!this.rows[targetR]) continue;
                        if (!this.rows[targetR].cells) this.rows[targetR].cells = this.headers.map(() => '');
                        const offset = targetR - b.maxR;
                        if (isNumericSeq) {
                            const lastNum = parseInt(String(sourceVals[sourceVals.length - 1]).trim(), 10);
                            this.rows[targetR].cells[c] = String(lastNum + (step * offset));
                        } else {
                            this.rows[targetR].cells[c] = sourceVals[(offset - 1) % sourceVals.length];
                        }
                    }
                }

                this.selEnd = { r: this.fillEndRow, c: b.maxC };
                this.saveStatusMessage = '✓ Isian otomatis (Auto-Fill) diterapkan.';
                setTimeout(() => { if (this.saveStatusMessage.includes('Auto-Fill')) this.saveStatusMessage = ''; }, 2500);
            },

            async copySelection(copyAll = false) {
                let minR, maxR, minC, maxC;
                if (copyAll) {
                    minR = 0;
                    maxR = Math.max(0, this.rows.length - 1);
                    minC = 0;
                    maxC = Math.max(0, this.headers.length - 1);
                } else {
                    const b = this.getSelectionBounds();
                    minR = b.minR; maxR = b.maxR; minC = b.minC; maxC = b.maxC;
                }

                const lines = [];
                if (copyAll) {
                    lines.push(this.headers.join('\t'));
                }
                for (let r = minR; r <= maxR; r++) {
                    const row = this.rows[r];
                    if (!row || !row.cells) continue;
                    const rowVals = [];
                    for (let c = minC; c <= maxC; c++) {
                        let val = String(row.cells[c] ?? '');
                        if (val.includes('\t') || val.includes('\n') || val.includes('"')) {
                            val = '"' + val.replace(/"/g, '""') + '"';
                        }
                        rowVals.push(val);
                    }
                    lines.push(rowVals.join('\t'));
                }

                const tsv = lines.join('\n');
                try {
                    await navigator.clipboard.writeText(tsv);
                    const cellCount = (maxR - minR + 1) * (maxC - minC + 1);
                    this.saveStatusMessage = copyAll
                        ? `✓ Seluruh tabel (${this.rows.length} baris) disalin ke clipboard!`
                        : `✓ ${cellCount} sel disalin! Bisa langsung di-paste ke Excel atau sel lain.`;
                    setTimeout(() => { if (this.saveStatusMessage.includes('disalin')) this.saveStatusMessage = ''; }, 3000);
                } catch (err) {
                    this.saveStatusMessage = 'Gagal menyalin ke clipboard browser.';
                }
            },

            clearSelectedCells() {
                this.pushHistoryNow();
                const b = this.getSelectionBounds();
                for (let r = b.minR; r <= b.maxR; r++) {
                    if (!this.rows[r]) continue;
                    if (!this.rows[r].cells) this.rows[r].cells = this.headers.map(() => '');
                    for (let c = b.minC; c <= b.maxC; c++) {
                        this.rows[r].cells[c] = '';
                    }
                }
                this.activeCellVal = '';
                this.saveStatusMessage = '✓ Sel terpilih dikosongkan.';
                setTimeout(() => { if (this.saveStatusMessage.includes('dikosongkan')) this.saveStatusMessage = ''; }, 2000);
            },

            duplicateRow(index) {
                this.pushHistoryNow();
                const source = this.rows[index];
                if (!source) return;
                const cloned = JSON.parse(JSON.stringify(source));
                delete cloned.is_total;
                this.rows.splice(index + 1, 0, cloned);
                this.saveStatusMessage = `✓ Baris ${index + 1} berhasil diduplikat.`;
                setTimeout(() => { if (this.saveStatusMessage.includes('diduplikat')) this.saveStatusMessage = ''; }, 2500);
            },

            openContextMenu(e, r, c) {
                e.preventDefault();
                e.stopPropagation();
                if (!this.isCellSelected(r, c)) {
                    this.activeRow = r;
                    this.activeCol = c;
                    this.selStart = { r, c };
                    this.selEnd = { r, c };
                }
                const menuW = 210;
                const menuH = 240;
                const x = Math.min(e.clientX, window.innerWidth - menuW - 12);
                const y = Math.min(e.clientY, window.innerHeight - menuH - 12);
                this.contextMenu = { show: true, x: Math.max(8, x), y: Math.max(8, y), r, c };
            },

            updateActiveCellValue(val) {
                this.activeCellVal = val;
                if (this.rows[this.activeRow]) {
                    if (!this.rows[this.activeRow].cells) {
                        this.rows[this.activeRow].cells = this.headers.map(() => '');
                    }
                    this.rows[this.activeRow].cells[this.activeCol] = val;
                    const mergeAnchor = this.getCellRowMerge(this.activeRow, this.activeCol);
                    if (mergeAnchor) {
                        mergeAnchor.value = val;
                    }
                }
            },

            getColLetter(idx) {
                let s = '';
                let num = idx;
                while (num >= 0) {
                    s = String.fromCharCode((num % 26) + 65) + s;
                    num = Math.floor(num / 26) - 1;
                }
                return s;
            },

            getActiveCellCoord() {
                const b = this.getSelectionBounds();
                const startCoord = this.getColLetter(b.minC) + (b.minR + 1);
                if ((b.minR !== b.maxR || b.minC !== b.maxC) && !this.isSingleMergedCellSelected()) {
                    return startCoord + ':' + this.getColLetter(b.maxC) + (b.maxR + 1);
                }
                return startCoord;
            },

            getActiveColName() {
                const colLetter = this.getColLetter(this.activeCol);
                const raw = this.headers[this.activeCol];
                if (raw === '') return colLetter;
                const name = (raw !== undefined && raw !== null) ? raw : ('Kolom ' + (this.activeCol + 1));
                return `${colLetter}: ${name}`;
            },

            focusCell(r, c, preserveSelection = false, selectAllText = true) {
                if (r < 0) r = 0;
                if (r >= this.rows.length) r = this.rows.length - 1;
                if (c < 0) c = 0;
                if (c >= this.headers.length) c = this.headers.length - 1;

                const covering = this.getMergeCoveringCell(r, c);
                if (covering && !preserveSelection) {
                    r = Number(covering.startRow);
                    c = Number(covering.colIdx);
                }

                this.activeRow = r;
                this.activeCol = c;
                if (!preserveSelection) {
                    const m = this.getCellRowMerge(r, c);
                    const cellMaxR = m ? Number(m.endRow) : r;
                    const cellMaxC = m ? Number(m.endCol !== undefined ? m.endCol : m.colIdx) : c;
                    this.selStart = { r, c };
                    this.selEnd = { r: cellMaxR, c: cellMaxC };
                } else {
                    const endR = covering ? Math.max(r, Number(covering.endRow)) : r;
                    const endC = covering ? Math.max(c, Number(covering.endCol !== undefined ? covering.endCol : covering.colIdx)) : c;
                    this.selEnd = { r: endR, c: endC };
                }

                if (this.rows[r] && this.rows[r].cells) {
                    this.activeCellVal = this.rows[r].cells[c] || '';
                }

                this.$nextTick(() => {
                    const el = document.getElementById(`cell-${r}-${c}`);
                    if (el) {
                        el.focus();
                        if (selectAllText && !preserveSelection) {
                            el.select();
                        } else if (!selectAllText) {
                            const len = el.value.length;
                            el.setSelectionRange(len, len);
                        }
                        el.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
                    }
                });
            },

            // ── Full Excel Keyboard Navigation ──
            handleKeyNavigation(e, rIdx, cIdx) {
                const isMod = e.ctrlKey || e.metaKey;

                if (isMod && e.key.toLowerCase() === 's') {
                    e.preventDefault();
                    this.saveTableData();
                    return;
                }

                if (isMod && e.key.toLowerCase() === 'z') {
                    e.preventDefault();
                    if (e.shiftKey) {
                        this.redo();
                    } else {
                        this.undo();
                    }
                    return;
                }

                if (isMod && e.key.toLowerCase() === 'y') {
                    e.preventDefault();
                    this.redo();
                    return;
                }

                if (isMod && e.key.toLowerCase() === 'c' && this.isMultiCellSelected()) {
                    e.preventDefault();
                    this.copySelection(false);
                    return;
                }

                if ((e.key === 'Delete' || e.key === 'Backspace') && this.isMultiCellSelected()) {
                    e.preventDefault();
                    this.clearSelectedCells();
                    return;
                }

                if (e.key === 'F2') {
                    e.preventDefault();
                    const el = e.target;
                    if (el) {
                        const len = el.value.length;
                        el.setSelectionRange(len, len);
                    }
                    return;
                }

                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (e.shiftKey) {
                        // Shift + Enter: Move Up
                        if (rIdx > 0) this.focusCell(rIdx - 1, cIdx);
                    } else {
                        // Enter: Move Down (Auto-add row if at bottom, just like Excel!)
                        const curMerge = this.getCellRowMerge(rIdx, cIdx);
                        const nextR = curMerge ? Number(curMerge.endRow) + 1 : rIdx + 1;
                        if (nextR >= this.rows.length) {
                            this.addRow();
                        }
                        this.focusCell(nextR, cIdx);
                    }
                } else if (e.key === 'Tab') {
                    const curMerge = this.getCellRowMerge(rIdx, cIdx);
                    if (e.shiftKey) {
                        // Shift + Tab: Move Left
                        if (cIdx > 0) {
                            e.preventDefault();
                            this.focusCell(rIdx, cIdx - 1);
                        } else if (rIdx > 0) {
                            e.preventDefault();
                            this.focusCell(rIdx - 1, this.headers.length - 1);
                        }
                    } else {
                        // Tab: Move Right (Wrap to next row if at end)
                        const nextC = (curMerge && curMerge.endCol !== undefined ? Number(curMerge.endCol) : cIdx) + 1;
                        if (nextC < this.headers.length) {
                            e.preventDefault();
                            this.focusCell(rIdx, nextC);
                        } else {
                            e.preventDefault();
                            const nextR = curMerge ? Number(curMerge.endRow) + 1 : rIdx + 1;
                            if (nextR >= this.rows.length) {
                                this.addRow();
                            }
                            this.focusCell(nextR, 0);
                        }
                    }
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    const curMerge = !e.shiftKey ? this.getCellRowMerge(rIdx, cIdx) : null;
                    const baseR = e.shiftKey ? this.selEnd.r : (curMerge ? Number(curMerge.endRow) : rIdx);
                    const baseC = e.shiftKey ? this.selEnd.c : cIdx;
                    const nextR = baseR + 1;
                    if (nextR < this.rows.length) {
                        this.focusCell(nextR, baseC, e.shiftKey);
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    const baseR = e.shiftKey ? this.selEnd.r : rIdx;
                    const baseC = e.shiftKey ? this.selEnd.c : cIdx;
                    if (baseR > 0) {
                        this.focusCell(baseR - 1, baseC, e.shiftKey);
                    }
                } else if (e.key === 'ArrowRight') {
                    if (e.shiftKey) {
                        e.preventDefault();
                        const nextC = this.selEnd.c + 1;
                        if (nextC < this.headers.length) {
                            this.focusCell(this.selEnd.r, nextC, true);
                        }
                        return;
                    }
                    const input = e.target;
                    if (input && (input.selectionStart === input.value.length && input.selectionEnd === input.value.length || (input.selectionStart === 0 && input.selectionEnd === input.value.length))) {
                        const curMerge = this.getCellRowMerge(rIdx, cIdx);
                        const nextC = (curMerge && curMerge.endCol !== undefined ? Number(curMerge.endCol) : cIdx) + 1;
                        if (nextC < this.headers.length) {
                            e.preventDefault();
                            this.focusCell(rIdx, nextC);
                        }
                    }
                } else if (e.key === 'ArrowLeft') {
                    if (e.shiftKey) {
                        e.preventDefault();
                        const prevC = this.selEnd.c - 1;
                        if (prevC >= 0) {
                            this.focusCell(this.selEnd.r, prevC, true);
                        }
                        return;
                    }
                    const input = e.target;
                    if (input && ((input.selectionStart === 0 && input.selectionEnd === 0) || (input.selectionStart === 0 && input.selectionEnd === input.value.length))) {
                        if (cIdx > 0) {
                            e.preventDefault();
                            this.focusCell(rIdx, cIdx - 1);
                        }
                    }
                } else if (e.key === 'Escape') {
                    const m = this.getCellRowMerge(rIdx, cIdx);
                    const cellMaxR = m ? Number(m.endRow) : rIdx;
                    const cellMaxC = m ? Number(m.endCol !== undefined ? m.endCol : m.colIdx) : cIdx;
                    this.isSelecting = false;
                    this.isFilling = false;
                    this.selStart = { r: rIdx, c: cIdx };
                    this.selEnd = { r: cellMaxR, c: cellMaxC };
                    this.clearHeaderSelection();
                    this.contextMenu.show = false;
                    this.colContextMenu.show = false;
                    if (e.target) e.target.blur();
                }
            },

            // ── Robust TSV / CSV Parser for Excel Clipboard ──
            parseTSV(text) {
                const rows = [];
                let currentRow = [];
                let currentCell = '';
                let insideQuote = false;

                for (let i = 0; i < text.length; i++) {
                    const char = text[i];
                    const nextChar = text[i + 1];

                    if (char === '"') {
                        if (insideQuote && nextChar === '"') {
                            currentCell += '"';
                            i++;
                        } else {
                            insideQuote = !insideQuote;
                        }
                    } else if (char === '\t' && !insideQuote) {
                        currentRow.push(currentCell.trim());
                        currentCell = '';
                    } else if ((char === '\r' || char === '\n') && !insideQuote) {
                        if (char === '\r' && nextChar === '\n') {
                            i++;
                        }
                        currentRow.push(currentCell.trim());
                        if (currentRow.some(c => c !== '')) {
                            rows.push(currentRow);
                        }
                        currentRow = [];
                        currentCell = '';
                    } else {
                        currentCell += char;
                    }
                }
                if (currentCell !== '' || currentRow.length > 0) {
                    currentRow.push(currentCell.trim());
                    if (currentRow.some(c => c !== '')) {
                        rows.push(currentRow);
                    }
                }
                return rows;
            },

            // ── Direct In-Cell Paste (Cmd+V / Ctrl+V) ──
            handleExcelPaste(e, startR, startC) {
                const clipboardData = (e.clipboardData || window.clipboardData);
                if (!clipboardData) return;
                const text = clipboardData.getData('text');
                if (!text || (!text.includes('\t') && !text.includes('\n'))) {
                    // Single string paste, let default input behavior happen
                    return;
                }
                e.preventDefault();

                const parsedRows = this.parseTSV(text);
                if (parsedRows.length === 0) return;

                for (let r = 0; r < parsedRows.length; r++) {
                    const targetR = startR + r;
                    while (targetR >= this.rows.length) {
                        this.addRow();
                    }

                    const cols = parsedRows[r];
                    for (let c = 0; c < cols.length; c++) {
                        const targetC = startC + c;
                        if (targetC < this.headers.length) {
                            if (!this.rows[targetR].cells) {
                                this.rows[targetR].cells = this.headers.map(() => '');
                            }
                            this.rows[targetR].cells[targetC] = cols[c];
                        }
                    }
                }

                // Update active cell val if affected
                if (this.rows[startR] && this.rows[startR].cells) {
                    this.activeCellVal = this.rows[startR].cells[startC] || '';
                }

                this.saveStatusMessage = `✓ Berhasil menempel ${parsedRows.length} baris data dari Excel!`;
                setTimeout(() => {
                    if (this.saveStatusMessage.startsWith('✓ Berhasil menempel')) {
                        this.saveStatusMessage = '';
                    }
                }, 4000);
            },

            // ── Dedicated Paste Assistant Modal ──
            openPasteModal() {
                this.pasteRawText = '';
                this.pastePreviewRows = [];
                this.pastePreviewCols = [];
                this.pasteHasHeaders = false;
                this.pasteMode = 'replace';
                this.showPasteModal = true;
            },

            closePasteModal() {
                this.showPasteModal = false;
            },

            onPasteInputChange() {
                if (!this.pasteRawText.trim()) {
                    this.pastePreviewRows = [];
                    this.pastePreviewCols = [];
                    return;
                }
                const parsed = this.parseTSV(this.pasteRawText);
                if (parsed.length > 0) {
                    this.pastePreviewRows = parsed;
                    const maxCols = Math.max(...parsed.map(r => r.length));
                    this.pastePreviewCols = Array.from({ length: maxCols }, (_, i) => this.headers[i] || `Kolom ${i + 1}`);
                }
            },

            applyPasteModal() {
                if (this.pastePreviewRows.length === 0) {
                    alert('Silakan tempel (Paste) data dari berkas Excel Anda terlebih dahulu.');
                    return;
                }
                let dataRows = [...this.pastePreviewRows];
                if (this.pasteHasHeaders && dataRows.length > 0) {
                    dataRows = dataRows.slice(1);
                }
                if (dataRows.length === 0) {
                    alert('Tidak ada baris data setelah melewati baris judul.');
                    return;
                }

                if (this.pasteMode === 'replace') {
                    this.rows = [];
                    this.rowMerges = sc.defaultRowMerges ? JSON.parse(JSON.stringify(sc.defaultRowMerges)) : [];
                }

                dataRows.forEach(rowCols => {
                    const cells = this.headers.map((_, i) => rowCols[i] !== undefined ? rowCols[i] : '');
                    this.rows.push({ cells });
                });

                if (this.rows.length > 0 && this.rows[0].cells) {
                    this.activeRow = 0;
                    this.activeCol = 0;
                    this.activeCellVal = this.rows[0].cells[0] || '';
                }

                this.showPasteModal = false;
                this.saveStatusMessage = `✓ Berhasil menerapkan ${dataRows.length} baris data dari Excel!`;
                setTimeout(() => {
                    if (this.saveStatusMessage.startsWith('✓ Berhasil menerapkan')) {
                        this.saveStatusMessage = '';
                    }
                }, 4000);
            },

            // ── Quick Row Operations ──
            addRowsBatch(count) {
                for (let i = 0; i < count; i++) {
                    this.addRow();
                }
                this.saveStatusMessage = `✓ Ditambahkan ${count} baris baru.`;
                setTimeout(() => { if (this.saveStatusMessage.includes('baris baru')) this.saveStatusMessage = ''; }, 3000);
            },

            removeEmptyRows() {
                const initialLen = this.rows.length;
                this.rows = this.rows.filter(r => {
                    if (r.is_total) return true;
                    if (!r.cells) return false;
                    return r.cells.some(c => String(c).trim() !== '');
                });
                if (this.rows.length === 0) {
                    this.addRow();
                }
                const removed = initialLen - this.rows.length;
                this.saveStatusMessage = removed > 0 ? `✓ ${removed} baris kosong berhasil dibersihkan.` : 'Tidak ada baris kosong.';
                setTimeout(() => { this.saveStatusMessage = ''; }, 3000);
            },

            clearAllRows() {
                if (!confirm('Kosongkan semua data baris pada tabel ini?')) return;
                this.rows = Array.from({ length: 5 }, () => ({ cells: this.headers.map(() => '') }));
                this.rowMerges = [];
                this.activeRow = 0;
                this.activeCol = 0;
                this.activeCellVal = '';
                this.saveStatusMessage = '✓ Tabel telah dikosongkan.';
                setTimeout(() => { this.saveStatusMessage = ''; }, 3000);
            },

            // ── Reset Penuh ke Template Awal (Struktur + Data Awal) ──
            resetToDefaultTemplate() {
                if (!confirm(`Reset seluruh Tabel ${this.tableCode} ke template awal resmi LAM INFOKOM? Seluruh isi data saat ini akan dikembalikan ke kondisi awal (Anda tetap dapat Undo jika diperlukan).`)) return;
                this.pushHistoryNow();

                const sc = TABLE_SCHEMAS[this.tableCode];
                if (sc) {
                    this.headers = [...sc.leafHeaders];
                    this.headerStructure = sc.headerRows ? JSON.parse(JSON.stringify(sc.headerRows)) : null;
                    this.columnGroups = [];
                    if (this.headerStructure && Array.isArray(this.headerStructure[0]) && this.headerStructure.length === 2) {
                        let runCol = 0;
                        this.headerStructure[0].forEach(col => {
                            const cIdx = col.colIdx !== undefined ? col.colIdx : runCol;
                            col.colIdx = cIdx;
                            const span = col.colspan || 1;
                            if (span > 1) {
                                this.columnGroups.push({
                                    title: col.label,
                                    startCol: cIdx,
                                    endCol: cIdx + span - 1
                                });
                            }
                            runCol = cIdx + span;
                        });
                    }
                    this.rowMerges = sc.defaultRowMerges ? JSON.parse(JSON.stringify(sc.defaultRowMerges)) : [];
                    this.headerStyles = {};
                    this.cellStyles = {};
                    this.dtprCounts = ['', '', ''];
                    this.roadmapLink = '';
                    this.hasTotal = sc.hasTotal || false;
                    this.hasAverage = sc.hasAverage || false;
                    this.hasPercentage = sc.hasPercentage !== undefined ? Boolean(sc.hasPercentage) : (this.tableCode === '2.C' && Boolean(sc.hasTotal));
                    this.totalLabel = sc.totalLabel || 'Jumlah';
                    this.averageLabel = 'Rata-rata';
                    this.percentageLabel = 'Persentase';
                    this.calcRows = [];
                    this.pctBaseRow = sc.pctBaseRow !== undefined ? sc.pctBaseRow : (this.tableCode === '2.C' ? 0 : null);
                    this.totalLabelCol = sc.totalLabelCol !== undefined ? sc.totalLabelCol : 1;
                    this.sumCols = sc.sumCols ? [...sc.sumCols] : [];
                    this.note = sc.note || '';
                    if (sc.defaultRows) {
                        this.rows = JSON.parse(JSON.stringify(sc.defaultRows));
                    } else {
                        this.rows = Array.from({ length: 5 }, () => ({ cells: this.headers.map(() => '') }));
                    }
                } else {
                    const def = DEFAULT_TABLE_TEMPLATES[this.tableCode];
                    if (def && def.length > 0) {
                        this.headers = [...def];
                    }
                    this.headerStructure = null;
                    this.columnGroups = [];
                    this.rowMerges = [];
                    this.hasTotal = false;
                    this.hasAverage = false;
                    this.hasPercentage = false;
                    this.calcRows = [];
                    this.pctBaseRow = null;
                    this.sumCols = [];
                    this.note = '';
                    this.rows = Array.from({ length: 5 }, () => ({ cells: this.headers.map(() => '') }));
                }

                this.activeRow = 0;
                this.activeCol = 0;
                this.activeCellVal = (this.rows[0] && this.rows[0].cells) ? (this.rows[0].cells[0] || '') : '';
                this.saveStatusMessage = '✓ Tabel berhasil direset ke template awal!';
                setTimeout(() => { this.saveStatusMessage = ''; }, 4000);
            },

            // ── Reset to Official LAM INFOKOM Template ──
            resetToDefaultColumns() {
                const sc = TABLE_SCHEMAS[this.tableCode];
                if (sc) {
                    if (!confirm(`Kembalikan Tabel ${this.tableCode} ke format standar resmi LAM INFOKOM? Data kustom dan gabungan kolom/baris yang belum disimpan akan dipulihkan ke template asli.`)) return;
                    this.headers = [...sc.leafHeaders];
                    this.headerStructure = sc.headerRows ? JSON.parse(JSON.stringify(sc.headerRows)) : null;
                    this.columnGroups = [];
                    if (this.headerStructure && Array.isArray(this.headerStructure[0]) && this.headerStructure.length === 2) {
                        let runCol = 0;
                        this.headerStructure[0].forEach(col => {
                            const cIdx = col.colIdx !== undefined ? col.colIdx : runCol;
                            col.colIdx = cIdx;
                            const span = col.colspan || 1;
                            if (span > 1) {
                                this.columnGroups.push({
                                    title: col.label,
                                    startCol: cIdx,
                                    endCol: cIdx + span - 1
                                });
                            }
                            runCol = cIdx + span;
                        });
                    }
                    this.rowMerges = sc.defaultRowMerges ? JSON.parse(JSON.stringify(sc.defaultRowMerges)) : [];
                    this.headerStyles = {};
                    this.cellStyles = {};
                    this.dtprCounts = ['', '', ''];
                    this.roadmapLink = '';
                    this.hasTotal = sc.hasTotal || false;
                    this.hasAverage = sc.hasAverage || false;
                    this.hasPercentage = sc.hasPercentage !== undefined ? Boolean(sc.hasPercentage) : (this.tableCode === '2.C' && Boolean(sc.hasTotal));
                    this.totalLabel = sc.totalLabel || 'Jumlah';
                    this.averageLabel = 'Rata-rata';
                    this.percentageLabel = 'Persentase';
                    this.calcRows = [];
                    this.pctBaseRow = sc.pctBaseRow !== undefined ? sc.pctBaseRow : (this.tableCode === '2.C' ? 0 : null);
                    this.totalLabelCol = sc.totalLabelCol !== undefined ? sc.totalLabelCol : 1;
                    this.sumCols = sc.sumCols || [];
                    this.note = sc.note || '';
                    if (sc.defaultRows) {
                        this.rows = JSON.parse(JSON.stringify(sc.defaultRows));
                    } else {
                        this.rows = Array.from({ length: 5 }, () => ({ cells: this.headers.map(() => '') }));
                    }
                    this.activeRow = 0;
                    this.activeCol = 0;
                    this.activeCellVal = '';
                    this.saveStatusMessage = '✓ Format standar resmi LAM INFOKOM berhasil dipulihkan!';
                    setTimeout(() => { this.saveStatusMessage = ''; }, 4000);
                    return;
                }

                const def = DEFAULT_TABLE_TEMPLATES[this.tableCode];
                if (!def || def.length === 0) return;
                if (!confirm('Kembalikan judul kolom ke template standar LAM INFOKOM?')) return;
                this.headers = [...def];
                this.headerStructure = null;
                this.columnGroups = [];
                this.rows.forEach(r => {
                    if (!r.cells) r.cells = [];
                    while (r.cells.length < this.headers.length) {
                        r.cells.push('');
                    }
                });
            },

            // ── Generic Row Manipulation ──
            addRow() {
                const newCells = this.headers.map(() => '');
                this.rows.push({ cells: newCells });
            },

            insertRow(index, position = 'below') {
                const targetIdx = position === 'above' ? index : index + 1;
                const newCells = this.headers.map(() => '');
                this.rows.splice(targetIdx, 0, { cells: newCells });

                // Update rowMerges index
                this.rowMerges.forEach(m => {
                    if (m.startRow >= targetIdx) {
                        m.startRow += 1;
                        m.endRow += 1;
                    } else if (m.startRow < targetIdx && m.endRow >= targetIdx) {
                        m.endRow += 1;
                        m.rowspan += 1;
                    }
                });

                this.$nextTick(() => {
                    this.focusCell(targetIdx, 0);
                });
            },

            removeRow(index) {
                this.rows.splice(index, 1);
                // Adjust 2D cell merges
                this.rowMerges = this.rowMerges.filter(m => {
                    if (m.startRow <= index && m.endRow >= index) {
                        const rSpan = m.rowspan || (m.endRow - m.startRow + 1);
                        const cSpan = m.colspan || 1;
                        if (rSpan <= 1) return false;
                        if (rSpan <= 2 && cSpan <= 1) return false;
                    }
                    return true;
                });
                this.rowMerges.forEach(m => {
                    if (m.startRow > index) {
                        m.startRow -= 1;
                        m.endRow -= 1;
                    } else if (m.startRow <= index && m.endRow >= index) {
                        m.endRow -= 1;
                        m.rowspan = Math.max(1, (m.rowspan || 1) - 1);
                    }
                });

                if (this.tableCode === '2.B.1') {
                    this.calcSummary2B1();
                }
            },

            setCellVal(row, cIdx, val) {
                if (!row.cells) row.cells = [];
                row.cells[cIdx] = val;
                const rIdx = this.rows.indexOf(row);
                if (rIdx > -1) {
                    const mergeAnchor = this.getCellRowMerge(rIdx, cIdx);
                    if (mergeAnchor) {
                        mergeAnchor.value = val;
                    }
                }
                if (this.activeRow === rIdx && this.activeCol === cIdx) {
                    this.activeCellVal = val;
                }
            },

            // ── Live Calculation & Total / Average Rows ──
            getTargetRowIndices() {
                if (Array.isArray(this.calcRows) && this.calcRows.length > 0) {
                    return this.calcRows.filter(idx => idx >= 0 && idx < this.rows.length);
                }
                const indices = [];
                this.rows.forEach((r, idx) => {
                    if (!r || !r.cells || r.is_total) return;
                    if (this.tableCode === '2.C' && idx === 0) return;
                    if (this.tableCode === '2.D' && String(r.cells[0] ?? '').trim().toLowerCase() === 'jumlah lulusan') return;
                    indices.push(idx);
                });
                return indices;
            },

            countDistinctNonEmpty(colIdx) {
                const set = new Set();
                for (const r of this.rows) {
                    if (!r || !r.cells || r.is_total) continue;
                    const v = String(r.cells[colIdx] ?? '').trim();
                    if (v !== '' && v !== '-' && v !== '…' && v !== '...') set.add(v.toLowerCase());
                }
                return set.size;
            },

            countNonEmptyRows(colIdx) {
                let count = 0;
                for (const r of this.rows) {
                    if (!r || !r.cells || r.is_total) continue;
                    const v = String(r.cells[colIdx] ?? '').trim();
                    if (v !== '' && v !== '-' && v !== '…' && v !== '...') count++;
                }
                return count;
            },

            parseCalcNumericValue(raw) {
                const s = String(raw ?? '').trim();
                if (s === '' || s === '-' || s === '…' || s === '...') return null;
                const lower = s.toLowerCase();
                if (['√', '✓', '✔', '☑', 'v', 'x', 'ya', 'yes', 'ada', 'true'].includes(lower)) {
                    return 1;
                }
                const val = parseFloat(s);
                return isNaN(val) ? null : val;
            },

            calcColumnSum(colIdx) {
                let sum = 0;
                for (const idx of this.getTargetRowIndices()) {
                    const r = this.rows[idx];
                    if (!r || !r.cells || r.is_total) continue;
                    const val = this.parseCalcNumericValue(r.cells[colIdx]);
                    if (val !== null) sum += val;
                }
                return Number.isInteger(sum) ? sum : Number(sum.toFixed(2));
            },

            calcColumnAvg(colIdx) {
                let sum = 0;
                let count = 0;
                for (const idx of this.getTargetRowIndices()) {
                    const r = this.rows[idx];
                    if (!r || !r.cells || r.is_total) continue;
                    const val = this.parseCalcNumericValue(r.cells[colIdx]);
                    if (val !== null) {
                        sum += val;
                        count++;
                    }
                }
                if (count === 0) return 0;
                const avg = sum / count;
                return Number.isInteger(avg) ? avg : Number(avg.toFixed(2));
            },

            calcColumnPct(colIdx) {
                const colSum = Number(this.calcColumnSum(colIdx)) || 0;
                if (this.pctBaseRow !== null && this.rows[this.pctBaseRow] && this.rows[this.pctBaseRow].cells) {
                    const baseVal = parseFloat(this.rows[this.pctBaseRow].cells[colIdx]);
                    if (isNaN(baseVal) || baseVal <= 0) return '0.0%';
                    return ((colSum / baseVal) * 100).toFixed(1) + '%';
                }
                let grandSum = 0;
                for (const sCol of (this.sumCols || [])) {
                    grandSum += Number(this.calcColumnSum(sCol)) || 0;
                }
                if (grandSum <= 0) return '0.0%';
                return ((colSum / grandSum) * 100).toFixed(1) + '%';
            },

            calcColumnPct2C(colIdx) {
                return this.calcColumnPct(colIdx);
            },

            togglePercentageRow() {
                this.hasPercentage = !this.hasPercentage;
                if (this.hasPercentage) {
                    this.ensureSumColsDetected();
                    this.saveStatusMessage = '✓ Baris Persentase diaktifkan.';
                } else {
                    this.saveStatusMessage = 'Baris Persentase dimatikan.';
                }
                setTimeout(() => { this.saveStatusMessage = ''; }, 3000);
            },

            toggleCalcCol(cIdx) {
                if (!Array.isArray(this.sumCols)) this.sumCols = [];
                if (this.sumCols.includes(cIdx)) {
                    this.sumCols = this.sumCols.filter(i => i !== cIdx);
                } else {
                    this.sumCols = [...this.sumCols, cIdx].sort((a, b) => a - b);
                }
            },

            toggleCalcRow(rIdx) {
                if (!Array.isArray(this.calcRows) || this.calcRows.length === 0) {
                    const base = this.getTargetRowIndices();
                    this.calcRows = base.includes(rIdx) ? base.filter(i => i !== rIdx) : [...base, rIdx].sort((a, b) => a - b);
                    return;
                }
                if (this.calcRows.includes(rIdx)) {
                    this.calcRows = this.calcRows.filter(i => i !== rIdx);
                } else {
                    this.calcRows = [...this.calcRows, rIdx].sort((a, b) => a - b);
                }
            },

            autoDetectCalcConfig() {
                this.sumCols = [];
                this.ensureSumColsDetected();
                this.calcRows = [];
                this.pctBaseRow = (this.tableCode === '2.C') ? 0 : null;
                this.saveStatusMessage = '✓ Kolom & baris hitung dideteksi otomatis!';
                setTimeout(() => { this.saveStatusMessage = ''; }, 3000);
            },

            ensureSumColsDetected() {
                if (!Array.isArray(this.sumCols) || this.sumCols.length === 0) {
                    this.sumCols = [];
                    this.headers.forEach((h, i) => {
                        if (i !== this.totalLabelCol && this.rows.some(r => r.cells && !isNaN(parseFloat(r.cells[i])) && String(r.cells[i]).trim() !== '')) {
                            this.sumCols.push(i);
                        }
                    });
                }
            },

            addTotalRow() {
                this.hasTotal = true;
                if (!Array.isArray(this.sumCols)) this.sumCols = [];
                const newCells = this.headers.map((_, i) => {
                    if (i === this.totalLabelCol) return 'Total';
                    if (this.sumCols.includes(i)) return String(this.calcColumnSum(i));
                    // Auto-detect numeric columns if sumCols not configured
                    const hasNumbers = this.rows.some(r => r.cells && !r.is_total && !isNaN(parseFloat(r.cells[i])) && String(r.cells[i]).trim() !== '');
                    if (hasNumbers && !this.sumCols.includes(i) && i !== 0 && i !== this.totalLabelCol) {
                        this.sumCols.push(i);
                        return String(this.calcColumnSum(i));
                    }
                    return '';
                });
                this.rows.push({ cells: newCells, is_total: true });
            },

            removeTotalRows() {
                this.rows = this.rows.filter(r => {
                    if (r.is_total) return false;
                    if (r.cells && r.cells.some(c => String(c).trim().toLowerCase() === 'total')) return false;
                    return true;
                });
                this.hasTotal = false;
                this.saveStatusMessage = '✓ Baris total telah dihapus.';
                setTimeout(() => { this.saveStatusMessage = ''; }, 3000);
            },

            toggleTotalRow() {
                this.hasTotal = !this.hasTotal;
                if (this.hasTotal) {
                    this.ensureSumColsDetected();
                    this.saveStatusMessage = '✓ Baris Total diaktifkan.';
                } else {
                    this.saveStatusMessage = '✓ Baris Total dinonaktifkan.';
                }
                setTimeout(() => { if (this.saveStatusMessage.includes('Baris Total')) this.saveStatusMessage = ''; }, 3000);
            },

            toggleAverageRow() {
                this.hasAverage = !this.hasAverage;
                if (this.hasAverage) {
                    this.ensureSumColsDetected();
                    this.saveStatusMessage = '✓ Baris Rata-rata diaktifkan.';
                } else {
                    this.saveStatusMessage = '✓ Baris Rata-rata dinonaktifkan.';
                }
                setTimeout(() => { if (this.saveStatusMessage.includes('Baris Rata-rata')) this.saveStatusMessage = ''; }, 3000);
            },

            clearColumnGroups() {
                this.headerStructure = null;
                this.columnGroups = [];
                this.saveStatusMessage = '✓ Gabungan kolom dilepas, kolom kembali ke mode bebas.';
                setTimeout(() => { this.saveStatusMessage = ''; }, 3000);
            },

            // ── Generic & Dynamic Column Manipulation ──
            addColumn() {
                const colName = prompt('Masukkan judul kolom baru:', 'Kolom ' + (this.headers.length + 1));
                if (colName === null || colName.trim() === '') return;
                const finalName = colName.trim();
                const newColIdx = this.headers.length;
                this.headers.push(finalName);

                this.rows.forEach(r => {
                    if (!r.cells) r.cells = [];
                    r.cells.push('');
                });

                if (this.headerStructure && Array.isArray(this.headerStructure) && this.headerStructure.length >= 2) {
                    this.syncHeaderStructure();
                }

                this.saveStatusMessage = `✓ Kolom "${finalName}" berhasil ditambahkan.`;
                setTimeout(() => { if (this.saveStatusMessage.includes(finalName)) this.saveStatusMessage = ''; }, 3000);
            },

            removeColumn(index) {
                if (this.headers.length <= 1) {
                    alert('Tabel minimal harus memiliki 1 kolom.');
                    return;
                }
                const colName = this.headers[index];
                if (!confirm(`Hapus kolom "${colName}"? Data dalam kolom ini akan dihapus.`)) {
                    return;
                }
                this.headers.splice(index, 1);
                this.rows.forEach(r => {
                    if (r.cells) {
                        r.cells.splice(index, 1);
                    }
                });
                this.rowMerges = this.rowMerges.filter(m => {
                    const startC = Number(m.colIdx);
                    const endC = m.endCol !== undefined ? Number(m.endCol) : startC;
                    const rSpan = m.rowspan || (m.endRow - m.startRow + 1);
                    if (index >= startC && index <= endC) {
                        const newCSpan = (endC - startC);
                        if (newCSpan <= 0) return false;
                        if (newCSpan === 1 && rSpan <= 1) return false;
                    }
                    return true;
                });
                this.rowMerges.forEach(m => {
                    const startC = Number(m.colIdx);
                    const endC = m.endCol !== undefined ? Number(m.endCol) : startC;
                    if (startC > index) {
                        m.colIdx -= 1;
                        if (m.endCol !== undefined) m.endCol -= 1;
                    } else if (index >= startC && index <= endC) {
                        if (m.endCol !== undefined) m.endCol -= 1;
                        m.colspan = Math.max(1, (m.colspan || 1) - 1);
                    }
                });

                if (this.headerStructure && Array.isArray(this.headerStructure) && this.headerStructure.length >= 2) {
                    if (this.columnGroups && this.columnGroups.length > 0) {
                        this.columnGroups.forEach(g => {
                            if (index < g.startCol) {
                                g.startCol--;
                                g.endCol--;
                            } else if (index >= g.startCol && index <= g.endCol) {
                                g.endCol--;
                            }
                        });
                        this.columnGroups = this.columnGroups.filter(g => g.startCol < g.endCol);
                        this.rebuildHeaderStructure();
                    } else {
                        const dissolvedSingleCols = new Set();
                        const nextTier0 = [];
                        (this.headerStructure[0] || []).forEach(c => {
                            const start = c.colIdx !== undefined ? c.colIdx : 0;
                            const span = c.colspan || 1;
                            const end = start + span - 1;
                            if (index >= start && index <= end) {
                                const newSpan = span - 1;
                                if (newSpan >= 2) {
                                    nextTier0.push({ ...c, colspan: newSpan });
                                } else if (newSpan === 1 && span > 1) {
                                    const remOldIdx = (index === start) ? start + 1 : start;
                                    const remNewIdx = remOldIdx > index ? remOldIdx - 1 : remOldIdx;
                                    dissolvedSingleCols.add(remOldIdx);
                                    nextTier0.push({
                                        label: this.headers[remNewIdx] || c.label,
                                        rowspan: 2,
                                        colIdx: remNewIdx,
                                        width: c.width || '170px'
                                    });
                                }
                            } else {
                                nextTier0.push({ ...c, colIdx: start > index ? start - 1 : start });
                            }
                        });
                        const nextTier1 = (this.headerStructure[1] || [])
                            .filter(s => s.colIdx !== index && !dissolvedSingleCols.has(s.colIdx))
                            .map(s => ({ ...s, colIdx: s.colIdx > index ? s.colIdx - 1 : s.colIdx }));
                        if (nextTier1.length === 0) {
                            this.headerStructure = null;
                        } else {
                            this.headerStructure = [nextTier0, nextTier1];
                            this.syncHeaderStructure();
                        }
                    }
                }

                this.clearHeaderSelection();
                this.editingHeaderCol = null;
                this.editingTier0GroupCol = null;
                this.activeCol = Math.min(this.activeCol, Math.max(0, this.headers.length - 1));
                this.collapseGridSelectionToActive();
                if (this.rows[this.activeRow] && this.rows[this.activeRow].cells) {
                    this.activeCellVal = this.rows[this.activeRow].cells[this.activeCol] || '';
                } else {
                    this.activeCellVal = '';
                }

                this.saveStatusMessage = `✓ Kolom "${colName}" dihapus.`;
                setTimeout(() => { if (this.saveStatusMessage.includes(colName)) this.saveStatusMessage = ''; }, 3000);
            },

            // ── Interactive Merge Columns & Rows Feature ──
            openMergeModal(defaultTab = 'rows') {
                const b = this.getSelectionBounds();
                this.mergeTab = defaultTab;
                this.mergeGroupTitle = '';

                if (this.selectedHeaderCols.length >= 2) {
                    const sortedCols = [...this.selectedHeaderCols].sort((a, b) => a - b);
                    const cols = [];
                    for (let c = sortedCols[0]; c <= sortedCols[sortedCols.length - 1]; c++) cols.push(c);
                    this.selectedColumnsToMerge = cols;
                } else if (b.maxC > b.minC) {
                    const cols = [];
                    for (let c = b.minC; c <= b.maxC; c++) cols.push(c);
                    this.selectedColumnsToMerge = cols;
                } else {
                    this.selectedColumnsToMerge = [];
                }

                this.rowMergeColIdx = this.selectedHeaderCols.length === 1 ? this.selectedHeaderCols[0] : (b.minC || 0);
                if (b.maxR > b.minR) {
                    const rList = [];
                    for (let r = b.minR; r <= b.maxR; r++) rList.push(r);
                    this.selectedRowsToMerge = rList;
                    this.rowMergeValue = this.rows[b.minR]?.cells?.[this.rowMergeColIdx] || '';
                } else {
                    this.selectedRowsToMerge = [];
                    this.rowMergeValue = '';
                }

                this.showMergeModal = true;
            },

            closeMergeModal() {
                this.showMergeModal = false;
            },

            // Row Selection & Merge (Rowspan)
            toggleRowToMerge(rIdx) {
                rIdx = parseInt(rIdx);
                const pos = this.selectedRowsToMerge.indexOf(rIdx);
                if (pos > -1) {
                    this.selectedRowsToMerge.splice(pos, 1);
                } else {
                    this.selectedRowsToMerge.push(rIdx);
                }
                this.selectedRowsToMerge.sort((a, b) => a - b);
                if (this.selectedRowsToMerge.length > 0 && !this.rowMergeValue) {
                    const firstRow = this.rows[this.selectedRowsToMerge[0]];
                    if (firstRow && firstRow.cells) {
                        this.rowMergeValue = firstRow.cells[this.rowMergeColIdx] || '';
                    }
                }
            },

            selectAllRowsToMerge() {
                this.selectedRowsToMerge = this.rows.map((_, i) => i);
            },

            clearRowsToMerge() {
                this.selectedRowsToMerge = [];
                this.rowMergeValue = '';
            },

            applyMultiRowMerge() {
                if (this.selectedRowsToMerge.length < 2) {
                    alert('Pilih minimal 2 baris yang ingin digabungkan.');
                    return;
                }
                const sorted = [...this.selectedRowsToMerge].sort((a, b) => a - b);
                const startRow = sorted[0];
                const endRow = sorted[sorted.length - 1];
                const colIdx = parseInt(this.rowMergeColIdx);
                const val = (this.rowMergeValue || '').trim();

                if (this.rows[startRow] && this.rows[startRow].cells) {
                    this.rows[startRow].cells[colIdx] = val;
                }

                this.rowMerges = this.rowMerges.filter(m => !(m.colIdx === colIdx && ((m.startRow >= startRow && m.startRow <= endRow) || (m.endRow >= startRow && m.endRow <= endRow))));

                this.rowMerges.push({
                    colIdx: colIdx,
                    colName: this.headers[colIdx] || ('Kolom ' + (colIdx + 1)),
                    startRow: startRow,
                    endRow: endRow,
                    rowspan: (endRow - startRow + 1),
                    value: val
                });

                this.showMergeModal = false;
                this.saveStatusMessage = `✓ Kolom "${this.headers[colIdx]}" baris ${startRow + 1} s/d ${endRow + 1} berhasil digabungkan!`;
                setTimeout(() => { this.saveStatusMessage = ''; }, 3000);
            },

            removeRowMerge(index) {
                this.rowMerges.splice(index, 1);
            },

            unmergeCell(rIdx, cIdx) {
                const idx = this.rowMerges.findIndex(m => m.colIdx === cIdx && m.startRow === rIdx);
                if (idx > -1) {
                    this.rowMerges.splice(idx, 1);
                    this.saveStatusMessage = '✓ Sel berhasil dipisahkan kembali.';
                    setTimeout(() => { this.saveStatusMessage = ''; }, 2500);
                }
            },

            clearAllRowMerges() {
                if (!confirm('Hapus semua penggabungan baris?')) return;
                this.rowMerges = [];
            },

            getCellRowMerge(rIdx, cIdx) {
                return this.rowMerges.find(m => m.colIdx === cIdx && m.startRow === rIdx) || null;
            },

            getMergeCoveringCell(rIdx, cIdx) {
                return this.rowMerges.find(m => {
                    const startC = Number(m.colIdx);
                    const endC = m.endCol !== undefined ? Number(m.endCol) : startC;
                    const startR = Number(m.startRow);
                    const endR = Number(m.endRow);
                    return rIdx >= startR && rIdx <= endR && cIdx >= startC && cIdx <= endC;
                }) || null;
            },

            isCellRowHidden(rIdx, cIdx) {
                return this.rowMerges.some(m => {
                    const startC = Number(m.colIdx);
                    const endC = m.endCol !== undefined ? Number(m.endCol) : startC;
                    const startR = Number(m.startRow);
                    const endR = Number(m.endRow);
                    const insideBox = (rIdx >= startR && rIdx <= endR && cIdx >= startC && cIdx <= endC);
                    const isAnchor = (rIdx === startR && cIdx === startC);
                    return insideBox && !isAnchor;
                });
            },

            canMergeSelectedCells() {
                const b = this.getSelectionBounds();
                const total = (b.maxR - b.minR + 1) * (b.maxC - b.minC + 1);
                if (total < 2) return false;
                const exactSingle = this.getCellRowMerge(b.minR, b.minC);
                if (exactSingle) {
                    const endC = exactSingle.endCol !== undefined ? Number(exactSingle.endCol) : Number(exactSingle.colIdx);
                    if (Number(exactSingle.endRow) === b.maxR && endC === b.maxC) {
                        return false;
                    }
                }
                return true;
            },

            selectionHasMerge() {
                const b = this.getSelectionBounds();
                return this.rowMerges.some(m => {
                    const startC = Number(m.colIdx);
                    const endC = m.endCol !== undefined ? Number(m.endCol) : startC;
                    const startR = Number(m.startRow);
                    const endR = Number(m.endRow);
                    return startR <= b.maxR && endR >= b.minR && startC <= b.maxC && endC >= b.minC;
                });
            },

            mergeSelectedCells() {
                const b = this.getSelectionBounds();
                if (!this.canMergeSelectedCells()) return;
                this.pushHistoryNow();

                // Cari teks pertama yang ada di dalam blok sel (termasuk dari sel gabungan yang tertimpa)
                let mergedVal = '';
                for (let r = b.minR; r <= b.maxR && !mergedVal; r++) {
                    for (let c = b.minC; c <= b.maxC && !mergedVal; c++) {
                        const existing = this.getCellRowMerge(r, c);
                        if (existing && String(existing.value || '').trim() !== '') {
                            mergedVal = String(existing.value).trim();
                            break;
                        }
                        const cellText = String(this.rows[r]?.cells?.[c] ?? '').trim();
                        if (cellText !== '') {
                            mergedVal = cellText;
                            break;
                        }
                    }
                }

                // Hapus merge lama yang bertumpukan dengan rentang kotak baru
                this.rowMerges = this.rowMerges.filter(m => {
                    const startC = Number(m.colIdx);
                    const endC = m.endCol !== undefined ? Number(m.endCol) : startC;
                    const startR = Number(m.startRow);
                    const endR = Number(m.endRow);
                    const overlaps = (startR <= b.maxR && endR >= b.minR && startC <= b.maxC && endC >= b.minC);
                    return !overlaps;
                });

                // Sinkronkan nilai ke sel anchor dan bersihkan sel tersembunyi lainnya
                for (let r = b.minR; r <= b.maxR; r++) {
                    if (!this.rows[r]) continue;
                    if (!this.rows[r].cells) this.rows[r].cells = this.headers.map(() => '');
                    for (let c = b.minC; c <= b.maxC; c++) {
                        this.rows[r].cells[c] = (r === b.minR && c === b.minC) ? mergedVal : '';
                    }
                }

                const colSpan = b.maxC - b.minC + 1;
                const rowSpan = b.maxR - b.minR + 1;
                const startColName = this.headers[b.minC] || ('Kolom ' + (b.minC + 1));
                const endColName = this.headers[b.maxC] || ('Kolom ' + (b.maxC + 1));

                this.rowMerges.push({
                    colIdx: b.minC,
                    endCol: b.maxC,
                    colspan: colSpan,
                    colName: b.minC === b.maxC ? startColName : `${startColName} – ${endColName}`,
                    startRow: b.minR,
                    endRow: b.maxR,
                    rowspan: rowSpan,
                    value: mergedVal,
                });

                this.isSelecting = false;
                this.isFilling = false;
                this.fillEndRow = null;
                this.selAnchorMin = { r: b.minR, c: b.minC };
                this.selAnchorMax = { r: b.maxR, c: b.maxC };
                this.activeRow = b.minR;
                this.activeCol = b.minC;
                this.activeCellVal = mergedVal;
                this.selStart = { r: b.minR, c: b.minC };
                this.selEnd = { r: b.maxR, c: b.maxC };

                this.$nextTick(() => {
                    const el = document.getElementById(`cell-${b.minR}-${b.minC}`);
                    if (el) el.focus();
                });

                this.saveStatusMessage = `✓ ${rowSpan} baris × ${colSpan} kolom berhasil digabungkan!`;
                setTimeout(() => { if (this.saveStatusMessage.includes('berhasil digabungkan')) this.saveStatusMessage = ''; }, 3000);
            },

            unmergeSelectedCells() {
                if (!this.selectionHasMerge()) return;
                this.pushHistoryNow();
                const b = this.getSelectionBounds();
                this.rowMerges = this.rowMerges.filter(m => {
                    const startC = Number(m.colIdx);
                    const endC = m.endCol !== undefined ? Number(m.endCol) : startC;
                    const startR = Number(m.startRow);
                    const endR = Number(m.endRow);
                    const overlaps = (startR <= b.maxR && endR >= b.minR && startC <= b.maxC && endC >= b.minC);
                    return !overlaps;
                });
                this.isSelecting = false;
                this.isFilling = false;
                this.selAnchorMin = { r: b.minR, c: b.minC };
                this.selAnchorMax = { r: b.minR, c: b.minC };
                this.activeRow = b.minR;
                this.activeCol = b.minC;
                this.selStart = { r: b.minR, c: b.minC };
                this.selEnd = { r: b.minR, c: b.minC };
                this.activeCellVal = this.rows[b.minR]?.cells?.[b.minC] || '';
                this.$nextTick(() => {
                    const el = document.getElementById(`cell-${b.minR}-${b.minC}`);
                    if (el) el.focus();
                });
                this.saveStatusMessage = '✓ Sel berhasil dipisahkan kembali.';
                setTimeout(() => { if (this.saveStatusMessage.includes('dipisahkan')) this.saveStatusMessage = ''; }, 2500);
            },

            // Column Selection & Merge (Colspan)
            toggleColumnToMerge(colIdx) {
                colIdx = parseInt(colIdx);
                const pos = this.selectedColumnsToMerge.indexOf(colIdx);
                if (pos > -1) {
                    this.selectedColumnsToMerge.splice(pos, 1);
                } else {
                    this.selectedColumnsToMerge.push(colIdx);
                }
                this.selectedColumnsToMerge.sort((a, b) => a - b);
            },

            selectAllColumnsToMerge() {
                this.selectedColumnsToMerge = this.headers.map((_, i) => i);
            },

            clearColumnsToMerge() {
                this.selectedColumnsToMerge = [];
            },

            rebuildHeaderStructure() {
                if (!this.columnGroups || this.columnGroups.length === 0) {
                    this.headerStructure = null;
                    return;
                }

                const prevTier0 = (this.headerStructure && this.headerStructure[0]) ? this.headerStructure[0] : [];
                const prevTier1 = (this.headerStructure && this.headerStructure[1]) ? this.headerStructure[1] : [];

                const tier0 = [];
                const tier1 = [];
                const sortedGroups = [...this.columnGroups].sort((a, b) => a.startCol - b.startCol);

                let colIdx = 0;
                while (colIdx < this.headers.length) {
                    const group = sortedGroups.find(g => g.startCol === colIdx);
                    if (group) {
                        const count = (group.endCol - group.startCol + 1);
                        const prevCol = prevTier0.find(c => c.colIdx === group.startCol && (c.colspan || 1) > 1);
                        tier0.push({
                            label: (group.title !== undefined && group.title !== null) ? String(group.title) : '',
                            colspan: count,
                            colIdx: group.startCol,
                            width: prevCol?.width || undefined
                        });
                        for (let i = group.startCol; i <= group.endCol; i++) {
                            const prevSub = prevTier1.find(s => s.colIdx === i);
                            tier1.push({
                                label: (this.headers[i] !== undefined && this.headers[i] !== null) ? String(this.headers[i]) : ('Kolom ' + (i + 1)),
                                colIdx: i,
                                width: prevSub?.width || '85px'
                            });
                        }
                        colIdx = group.endCol + 1;
                    } else {
                        const prevCol = prevTier0.find(c => c.colIdx === colIdx && (!c.colspan || c.colspan === 1));
                        const defaultWidth = (colIdx === 0 && (this.headers[0] === 'No' || this.headers[0] === 'No.')) ? '50px' : '170px';
                        tier0.push({
                            label: (this.headers[colIdx] !== undefined && this.headers[colIdx] !== null) ? String(this.headers[colIdx]) : ('Kolom ' + (colIdx + 1)),
                            rowspan: 2,
                            colIdx: colIdx,
                            width: prevCol?.width || defaultWidth
                        });
                        colIdx++;
                    }
                }

                this.headerStructure = [tier0, tier1];
            },

            applyMultiColumnMerge() {
                if (this.selectedColumnsToMerge.length < 2) {
                    alert('Pilih minimal 2 kolom yang ingin digabungkan.');
                    return;
                }
                if (!this.mergeGroupTitle || this.mergeGroupTitle.trim() === '') {
                    alert('Silakan masukkan judul grup / header induk kolom yang digabung.');
                    return;
                }

                const sorted = [...this.selectedColumnsToMerge].sort((a, b) => a - b);
                const startIdx = sorted[0];
                const endIdx = sorted[sorted.length - 1];
                const title = this.mergeGroupTitle.trim();

                if (!Array.isArray(this.columnGroups)) this.columnGroups = [];
                this.columnGroups = this.columnGroups.filter(g => !(g.startCol <= endIdx && g.endCol >= startIdx));

                this.columnGroups.push({
                    title: title,
                    startCol: startIdx,
                    endCol: endIdx
                });

                this.rebuildHeaderStructure();
                this.showMergeModal = false;
            },

            removeColumnGroup(index) {
                this.columnGroups.splice(index, 1);
                this.rebuildHeaderStructure();
            },

            unmergeColumns() {
                if (!confirm('Pisahkan semua gabungan kolom dan kembalikan ke judul kolom satu tingkat?')) return;
                this.columnGroups = [];
                this.headerStructure = null;
            },

            // ── Tabel 2.B.1 Helpers ──
            addRow2B1() {
                const plMap = {};
                this.headers.forEach(h => plMap[h] = 0);
                this.rows.push({
                    no: this.rows.length + 1,
                    mata_kuliah: '',
                    sks: 3,
                    semester: 1,
                    profil_lulusan: plMap
                });
                this.calcSummary2B1();
            },

            addPlColumn() {
                const nextNum = this.headers.length + 1;
                const newPl = 'PL ' + nextNum;
                this.headers.push(newPl);
                this.rows.forEach(r => {
                    if (!r.profil_lulusan) r.profil_lulusan = {};
                    r.profil_lulusan[newPl] = 0;
                });
            },

            removePlColumn(index) {
                const plName = this.headers[index];
                this.headers.splice(index, 1);
                this.rows.forEach(r => {
                    if (r.profil_lulusan && r.profil_lulusan[plName] !== undefined) {
                        delete r.profil_lulusan[plName];
                    }
                });
            },

            togglePlCheck(row, plName, isChecked) {
                if (!row.profil_lulusan) row.profil_lulusan = {};
                row.profil_lulusan[plName] = isChecked ? 1 : 0;
            },

            calcSummary2B1() {
                const totalSks = this.rows.reduce((sum, r) => sum + (parseFloat(r.sks) || 0), 0);
                this.summary.total_sks = totalSks;
                this.summary.total_mk = this.rows.length;
            },

            // ── Tabel 2.B.2 Helpers ──
            addRow2B2() {
                const plMap = {};
                this.headers.forEach(h => plMap[h] = 0);
                const nextNum = this.rows.length + 1;
                this.rows.push({
                    cpl: 'CPL ' + (nextNum < 10 ? '0' + nextNum : nextNum),
                    profil_lulusan: plMap
                });
            },

            // ── Save to Server ──
            async saveTableData() {
                this.saving = true;
                this.saveStatusMessage = 'Menyimpan data...';

                let payloadRows = [];
                if (this.tableCode === '2.B.1' || this.tableCode === '2.B.2') {
                    payloadRows = this.rows;
                } else {
                    payloadRows = this.rows.map(r => {
                        const rowObj = { cells: r.cells || [] };
                        if (r.is_total) rowObj.is_total = true;
                        this.headers.forEach((h, idx) => {
                            rowObj[h] = (r.cells && r.cells[idx] !== undefined) ? r.cells[idx] : '';
                        });
                        return rowObj;
                    });
                }

                const summaryPayload = {
                    ...this.summary,
                    header_structure: this.headerStructure,
                    row_merges: this.rowMerges,
                    header_styles: this.headerStyles,
                    cell_styles: this.cellStyles,
                    dtpr_counts: this.dtprCounts,
                    roadmap_link: this.roadmapLink,
                    has_total: this.hasTotal,
                    has_average: this.hasAverage,
                    has_percentage: this.hasPercentage,
                    total_label: this.totalLabel || 'Jumlah',
                    average_label: this.averageLabel || 'Rata-rata',
                    percentage_label: this.percentageLabel || 'Persentase',
                    calc_rows: this.calcRows,
                    pct_base_row: this.pctBaseRow,
                    total_label_col: this.totalLabelCol,
                    sum_cols: this.sumCols,
                    note: this.note,
                };

                try {
                    const response = await fetch('/unit/lkps/' + encodeURIComponent(this.tableCode) + '/save', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            table_code: this.tableCode,
                            dynamic_headers: this.headers,
                            rows: payloadRows,
                            summary_data: summaryPayload,
                        })
                    });

                    const res = await response.json();
                    if (res.success) {
                        try {
                            localStorage.removeItem(this.draftStorageKey);
                        } catch (e) {}
                        this.serverSnapshotStr = JSON.stringify(this.buildStateSnapshot());
                        this.hasUnsavedChanges = false;
                        this.lastAutoSavedLabel = '';
                        this.saveStatusMessage = '✓ Data berhasil disimpan (' + new Date().toLocaleTimeString('id-ID') + ')';
                        setTimeout(() => {
                            window.location.reload();
                        }, 700);
                    } else {
                        this.saveStatusMessage = 'Gagal: ' + (res.message || 'Terjadi kesalahan');
                    }
                } catch (err) {
                    this.saveStatusMessage = 'Kesalahan jaringan: ' + err.message;
                } finally {
                    this.saving = false;
                }
            }
        };
    }
</script>
