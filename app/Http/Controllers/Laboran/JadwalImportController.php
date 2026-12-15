<?php

namespace App\Http\Controllers\Laboran;

use App\Http\Controllers\Controller;
use App\Models\Kelompok;
use App\Models\Praktikum;
use App\Models\SesiPraktikum;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class JadwalImportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file_jadwal' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
        ]);

        $file = $request->file('file_jadwal');
        $ekstensi = strtolower($file->getClientOriginalExtension());

        try {
            $rawSheet = in_array($ekstensi, ['csv', 'txt'], true)
                ? $this->bacaCsvRaw($file->getRealPath())
                : $this->bacaExcelRaw($file->getRealPath());

            if (empty($rawSheet)) {
                return back()->withErrors(['file_jadwal' => 'File tidak berisi data jadwal.']);
            }

            $rows = $this->isFormatRekapGambar($rawSheet)
                ? $this->normalisasiDariFormatGambar($rawSheet)
                : $this->normalisasiDariFormatDatar($rawSheet);

            if (empty($rows)) {
                return back()->withErrors(['file_jadwal' => 'Tidak ada baris jadwal/praktikan valid yang dapat diproses dari file.']);
            }

            $jumlahBaris = 0;
            $aslabBelumTerdaftar = [];
            $hasKelompokDosenCol = Schema::hasColumn('kelompoks', 'dosen_pengampu');
            $hasPraktikumDosenCol = Schema::hasColumn('praktikums', 'dosen_pengampu');

            DB::transaction(function () use (
                $rows,
                &$jumlahBaris,
                &$aslabBelumTerdaftar,
                $hasKelompokDosenCol,
                $hasPraktikumDosenCol
            ) {
                foreach ($rows as $row) {
                    $namaPraktikum = $this->bersihkanTeks((string) ($row['nama_praktikum'] ?? ''));
                    $nimMahasiswa = preg_replace('/\s+/', '', (string) ($row['nim_mahasiswa'] ?? '')) ?? '';
                    $namaMahasiswa = $this->bersihkanTeks((string) ($row['nama_mahasiswa'] ?? ''));

                    if ($namaPraktikum === '' || $nimMahasiswa === '' || $namaMahasiswa === '') {
                        continue;
                    }

                    $namaLab = $this->bersihkanTeks((string) ($row['nama_lab'] ?? 'Laboratorium Terpadu'));
                    $tahunAjaran = $this->bersihkanTeks((string) ($row['tahun_ajaran'] ?? '2026/2027'));
                    $dosenPengampu = $this->bersihkanTeks((string) ($row['dosen_pengampu'] ?? ''));

                    $praktikum = Praktikum::firstOrCreate(
                        [
                            'nama_praktikum' => $namaPraktikum,
                            'tahun_ajaran' => $tahunAjaran !== '' ? $tahunAjaran : '2026/2027',
                        ],
                        [
                            'nama_lab' => $namaLab !== '' ? $namaLab : 'Laboratorium Terpadu',
                            'is_pindah_kelompok_open' => true,
                        ]
                    );

                    if ($hasPraktikumDosenCol && $dosenPengampu !== '') {
                        $praktikum->update(['dosen_pengampu' => $dosenPengampu]);
                    }

                    $nomorSesi = (int) ($row['nomor_sesi'] ?? 1);
                    $judulSesi = $this->bersihkanTeks((string) ($row['judul_sesi'] ?? "Sesi {$nomorSesi}"));

                    SesiPraktikum::updateOrCreate(
                        [
                            'praktikum_id' => $praktikum->id,
                            'nomor_sesi' => $nomorSesi > 0 ? $nomorSesi : 1,
                        ],
                        [
                            'judul_sesi' => $judulSesi !== '' ? $judulSesi : "Sesi {$nomorSesi}",
                            'acc_deadline' => $this->parseTanggal($row['acc_deadline'] ?? null),
                            'revisi_deadline' => $this->parseTanggal($row['revisi_deadline'] ?? null),
                            'final_deadline' => $this->parseTanggal($row['final_deadline'] ?? null),
                            'is_open' => true,
                        ]
                    );

                    $namaAslab = $this->bersihkanTeks((string) ($row['nama_aslab'] ?? ''));
                    $noWaAslab = $this->bersihkanTeks((string) (
                        $row['no_wa_aslab']
                        ?? $row['no_hp_aslab']
                        ?? $row['no_wa']
                        ?? $row['wa_aslab']
                        ?? ''
                    ));

                    $aslabUser = $this->cariAkunAslabByNamaDanWa($namaAslab, $noWaAslab);
                    $aslabId = $aslabUser?->id;

                    if (!$aslabUser && ($namaAslab !== '' || $noWaAslab !== '')) {
                        $labelAslab = $namaAslab !== '' && $noWaAslab !== ''
                            ? "{$namaAslab} ({$noWaAslab})"
                            : ($namaAslab !== '' ? $namaAslab : $noWaAslab);
                        $aslabBelumTerdaftar[$labelAslab] = $labelAslab;
                    }

                    $namaKelompok = $this->bersihkanTeks((string) ($row['nama_kelompok'] ?? 'Kelompok 1'));
                    $jadwal = $this->bersihkanTeks((string) ($row['jadwal'] ?? ''));

                    $dataKelompok = [
                        'jadwal' => $jadwal !== '' ? $jadwal : null,
                        'aslab_id' => $aslabId,
                    ];

                    if ($hasKelompokDosenCol) {
                        $dataKelompok['dosen_pengampu'] = $dosenPengampu !== '' ? $dosenPengampu : null;
                    }

                    $kelompok = Kelompok::updateOrCreate(
                        [
                            'praktikum_id' => $praktikum->id,
                            'nama_kelompok' => $namaKelompok !== '' ? $namaKelompok : 'Kelompok 1',
                        ],
                        $dataKelompok
                    );

                    $mahasiswa = User::firstOrCreate(
                        ['nim_nip' => $nimMahasiswa],
                        [
                            'name' => $namaMahasiswa,
                            'role' => 'mahasiswa',
                            'is_password_changed' => false,
                            'password' => Hash::make($nimMahasiswa),
                        ]
                    );

                    $kelompok->anggota()->syncWithoutDetaching([$mahasiswa->id]);
                    $jumlahBaris++;
                }
            });

            $redirect = back()->with('success', "Berhasil mengimpor {$jumlahBaris} data jadwal & peserta praktikum.");

            if (!empty($aslabBelumTerdaftar)) {
                $daftarNama = implode(', ', array_values($aslabBelumTerdaftar));
                $redirect->with(
                    'warning',
                    "Jadwal tetap dibuat, namun Aslab berikut belum cocok/memiliki akun sehingga statusnya masih dalam pencocokan: {$daftarNama}."
                );
            }

            return $redirect;
        } catch (RuntimeException $e) {
            return back()->withErrors(['file_jadwal' => $e->getMessage()]);
        }
    }

    private function bersihkanTeks(string $teks): string
    {
        $teks = str_replace("\xC2\xA0", ' ', $teks);
        $teks = preg_replace('/[ \t]+/u', ' ', $teks) ?? $teks;
        return trim($teks);
    }

    private function isFormatRekapGambar(array $rawSheet): bool
    {
        foreach ($rawSheet as $row) {
            $gabung = mb_strtoupper($this->bersihkanTeks(implode(' ', array_map(
                fn ($v) => (string) $v,
                $row
            ))));

            if (
                str_contains($gabung, 'DETAIL KELAS SESI')
                && str_contains($gabung, 'PRAKTIKAN')
            ) {
                return true;
            }
        }

        return false;
    }

    private function normalisasiDariFormatGambar(array $rawSheet): array
    {
        $judulPraktikum = 'Pemrograman Berbasis Web';
        $tahunAjaran = '2026/2027';
        $headerRowIndex = null;
        $colMap = [];

        foreach ($rawSheet as $idx => $row) {
            $teksBaris = $this->bersihkanTeks(implode(' ', array_filter(array_map(
                fn ($v) => $this->bersihkanTeks((string) $v),
                $row
            ), fn ($v) => $v !== '')));

            if ($teksBaris !== '') {
                if (preg_match('/JADWAL PRAKTIKUM\s+(.+?)(?=\s+PROGRAM STUDI|\s+UNIVERSITAS|$)/iu', $teksBaris, $m)) {
                    $judulPraktikum = $this->bersihkanTeks(mb_convert_case($m[1], MB_CASE_TITLE, 'UTF-8'));
                }
                if (preg_match('/(\d{4}\/\d{4})/', $teksBaris, $mTahun)) {
                    $tahunAjaran = $mTahun[1];
                }
            }

            foreach ($row as $cIdx => $cellVal) {
                $norm = mb_strtoupper($this->bersihkanTeks((string) $cellVal));
                if (str_contains($norm, 'DETAIL KELAS SESI')) {
                    $headerRowIndex = $idx;
                    $colMap['detail'] = $cIdx;
                } elseif (str_contains($norm, 'DOSEN') && str_contains($norm, 'ASISTEN')) {
                    $colMap['dosen_aslab'] = $cIdx;
                } elseif (str_contains($norm, 'PRAKTIKAN')) {
                    $colMap['praktikan'] = $cIdx;
                } elseif (str_contains($norm, 'DEADLINE') || str_contains($norm, 'BATAS WAKTU')) {
                    $colMap['deadline'] = $cIdx;
                }
            }

            if ($headerRowIndex !== null) {
                break;
            }
        }

        if ($headerRowIndex === null || !isset($colMap['detail'], $colMap['praktikan'])) {
            return [];
        }

        $blocks = [];
        $currentKey = null;

        for ($i = $headerRowIndex + 1; $i < count($rawSheet); $i++) {
            $row = $rawSheet[$i];
            $noVal = isset($row[0]) ? $this->bersihkanTeks((string) $row[0]) : '';
            $detailRaw = (string) ($row[$colMap['detail']] ?? '');
            $praktikanRaw = (string) ($row[$colMap['praktikan']] ?? '');
            $dosenAslabRaw = isset($colMap['dosen_aslab']) ? (string) ($row[$colMap['dosen_aslab']] ?? '') : '';
            $deadlineRaw = isset($colMap['deadline']) ? (string) ($row[$colMap['deadline']] ?? '') : '';

            if (
                $noVal === ''
                && $this->bersihkanTeks($detailRaw) === ''
                && $this->bersihkanTeks($praktikanRaw) === ''
                && $this->bersihkanTeks($dosenAslabRaw) === ''
                && $this->bersihkanTeks($deadlineRaw) === ''
            ) {
                continue;
            }

            if ($noVal !== '' && preg_match('/^\d+$/', $noVal)) {
                $currentKey = 'no_' . $noVal;
                if (!isset($blocks[$currentKey])) {
                    $blocks[$currentKey] = [
                        'detail_parts' => [],
                        'dosen_parts' => [],
                        'deadline_parts' => [],
                        'praktikan_parts' => [],
                    ];
                }
            } elseif ($currentKey === null) {
                $currentKey = 'default_0';
                $blocks[$currentKey] = [
                    'detail_parts' => [],
                    'dosen_parts' => [],
                    'deadline_parts' => [],
                    'praktikan_parts' => [],
                ];
            }

            if ($this->bersihkanTeks($detailRaw) !== '') {
                $blocks[$currentKey]['detail_parts'][] = $detailRaw;
            }
            if ($this->bersihkanTeks($dosenAslabRaw) !== '') {
                $blocks[$currentKey]['dosen_parts'][] = $dosenAslabRaw;
            }
            if ($this->bersihkanTeks($deadlineRaw) !== '') {
                $blocks[$currentKey]['deadline_parts'][] = $deadlineRaw;
            }
            if ($this->bersihkanTeks($praktikanRaw) !== '') {
                $blocks[$currentKey]['praktikan_parts'][] = $praktikanRaw;
            }
        }

        $hasil = [];
        foreach ($blocks as $block) {
            $detailGabung = implode("\n", $block['detail_parts']);
            $dosenGabung = implode("\n", $block['dosen_parts']);
            $deadlineGabung = implode("\n", $block['deadline_parts']);
            $praktikanGabung = implode("\n", $block['praktikan_parts']);

            $detailParsed = $this->parseDetailKelas($detailGabung, $judulPraktikum);
            $dosenAslabParsed = $this->parseDosenAslab($dosenGabung);
            $deadlineParsed = $this->parseDeadlineBlok($deadlineGabung);
            $daftarMhs = $this->parseDaftarPraktikan($praktikanGabung);

            foreach ($daftarMhs as $mhs) {
                $hasil[] = [
                    'nama_praktikum' => $detailParsed['nama_praktikum'],
                    'tahun_ajaran' => $tahunAjaran,
                    'nama_lab' => $detailParsed['nama_lab'],
                    'nomor_sesi' => 1,
                    'judul_sesi' => 'Sesi 1',
                    'nama_kelompok' => $detailParsed['nama_kelompok'],
                    'jadwal' => $detailParsed['jadwal'],
                    'dosen_pengampu' => $dosenAslabParsed['dosen_pengampu'],
                    'acc_deadline' => $deadlineParsed['acc_deadline'],
                    'revisi_deadline' => $deadlineParsed['revisi_deadline'],
                    'final_deadline' => $deadlineParsed['final_deadline'],
                    'nama_aslab' => $dosenAslabParsed['nama_aslab'],
                    'no_wa_aslab' => $dosenAslabParsed['no_wa_aslab'],
                    'nim_mahasiswa' => $mhs['nim'],
                    'nama_mahasiswa' => $mhs['nama'],
                ];
            }
        }

        return $hasil;
    }

    private function parseDetailKelas(string $raw, ?string $fallbackPraktikum): array
    {
        $bersihRaw = str_replace("\xC2\xA0", ' ', $raw);
        $lines = array_values(array_filter(array_map(
            function ($l) {
                $item = preg_replace('/^[•\-\*📅🕒\s]+/u', '', (string) $l) ?? (string) $l;
                return $this->bersihkanTeks($item);
            },
            preg_split('/\r\n|\r|\n/', $bersihRaw) ?: []
        ), fn ($l) => $l !== ''));

        $namaPraktikum = $this->bersihkanTeks((string) ($fallbackPraktikum ?: 'Pemrograman Berbasis Web'));
        $namaKelompok = 'Kelompok 1';
        $namaLab = 'Laboratorium Terpadu';
        $pertemuan = [];

        foreach ($lines as $idx => $line) {
            if (preg_match('/^Kelompok\s+\d+.*/iu', $line, $mKel)) {
                $namaKelompok = $this->bersihkanTeks($mKel[0]);
                continue;
            }

            if (preg_match('/^Laboratorium\s*:?\s*(.*)$/iu', $line, $mLab)) {
                $valLab = $this->bersihkanTeks($mLab[1]);
                if ($valLab !== '') {
                    $namaLab = $valLab;
                } elseif (isset($lines[$idx + 1])) {
                    $nextLine = $this->bersihkanTeks($lines[$idx + 1]);
                    if (
                        $nextLine !== ''
                        && !str_starts_with(mb_strtoupper($nextLine), 'KELAS:')
                        && !preg_match('/^KELOMPOK\s+\d+/iu', $nextLine)
                        && !preg_match('/^PERTEMUAN\s+\d+/iu', $nextLine)
                    ) {
                        $namaLab = $nextLine;
                    }
                }
                continue;
            }

            if (preg_match('/^Pertemuan\s+\d+\s*:?\s*(.*)$/iu', $line, $mPert)) {
                $isiPert = $this->bersihkanTeks($mPert[1]);
                $jamBerikutnya = '';
                if (isset($lines[$idx + 1]) && preg_match('/\d{1,2}[:.]\d{2}/', $lines[$idx + 1])) {
                    $jamBerikutnya = $this->bersihkanTeks($lines[$idx + 1]);
                }
                $gabungPert = $this->bersihkanTeks($isiPert . ($jamBerikutnya !== '' ? " ({$jamBerikutnya})" : ''));
                if ($gabungPert !== '') {
                    $pertemuan[] = $gabungPert;
                }
            }
        }

        if (empty($pertemuan)) {
            foreach ($lines as $line) {
                if (preg_match('/(Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu)/iu', $line)) {
                    $pertemuan[] = $line;
                }
            }
        }

        return [
            'nama_praktikum' => $namaPraktikum !== '' ? $namaPraktikum : 'Pemrograman Berbasis Web',
            'nama_kelompok' => $namaKelompok,
            'nama_lab' => $namaLab,
            'jadwal' => implode(' | ', array_unique($pertemuan)),
        ];
    }

    private function parseDosenAslab(string $raw): array
    {
        $bersihRaw = str_replace("\xC2\xA0", ' ', $raw);
        $rawLines = preg_split('/\r\n|\r|\n/', $bersihRaw) ?: [];

        $lines = [];
        foreach ($rawLines as $l) {
            $item = preg_replace('/^[📞📱WA\s]+/iu', '', (string) $l) ?? (string) $l;
            $item = $this->bersihkanTeks($item);
            if ($item !== '' && $item !== ':') {
                $lines[] = $item;
            }
        }

        $dosenPengampu = '';
        $namaAslab = '';
        $noWaAslab = '';
        $modeDosen = false;
        $modeAslab = false;

        foreach ($lines as $line) {
            $lower = mb_strtolower($line);

            if (preg_match('/^dosen(?:\s+pengampu)?\s*:?\s*(.*)$/iu', $line, $mDosen)) {
                $modeDosen = true;
                $modeAslab = false;
                $valDosen = trim((string) ($mDosen[1] ?? ''), " \t\n\r\0\x0B:");
                if ($valDosen !== '') {
                    $dosenPengampu = $valDosen;
                    $modeDosen = false;
                }
                continue;
            }

            if (preg_match('/^(?:asisten|aslab)\s*:?\s*(.*)$/iu', $line, $mAslab)) {
                $modeDosen = false;
                $modeAslab = true;
                $valAslab = trim((string) ($mAslab[1] ?? ''), " \t\n\r\0\x0B:");
                if ($valAslab !== '' && !preg_match('/^(\+?62|08)[\d\s\-–—]{6,}$/u', $valAslab)) {
                    $namaAslab = $valAslab;
                    $modeAslab = false;
                }
                continue;
            }

            if ($modeDosen && $dosenPengampu === '') {
                if (!str_contains($lower, 'asisten') && !str_contains($lower, 'aslab')) {
                    $dosenPengampu = trim($line, " \t\n\r\0\x0B:");
                    $modeDosen = false;
                    continue;
                }
                $modeDosen = false;
            }

            if (preg_match('/(\+?62|08)[\d\s\-–—]{7,22}/u', $line, $mWa)) {
                $noWaAslab = $this->bersihkanTeks($mWa[0]);
                $sisa = preg_replace('/(\+?62|08)[\d\s\-–—]{7,22}/u', '', $line) ?? '';
                $sisa = trim(preg_replace('/^[📞📱WA\s:\-–—|]+/iu', '', $sisa) ?? '', " -–—|:/,");

                if ($modeAslab && $namaAslab === '' && $sisa !== '') {
                    $namaAslab = $sisa;
                    $modeAslab = false;
                }
                continue;
            }

            if ($modeAslab && $namaAslab === '') {
                $namaAslab = trim($line, " \t\n\r\0\x0B:");
                $modeAslab = false;
            }
        }

        return [
            'dosen_pengampu' => $dosenPengampu,
            'nama_aslab' => $namaAslab,
            'no_wa_aslab' => $noWaAslab,
        ];
    }

    private function parseDaftarPraktikan(string $raw): array
    {
        $bersihRaw = str_replace("\xC2\xA0", ' ', $raw);
        $lines = preg_split('/\r\n|\r|\n/', $bersihRaw) ?: [];
        $list = [];
        $lastIdx = null;

        foreach ($lines as $line) {
            $bersih = $this->bersihkanTeks((string) $line);
            if ($bersih === '') {
                continue;
            }

            if (preg_match('/^(?:\d+\.?\s*)?(\d{6,20})\s*[-–—:|]\s*(.+)$/u', $bersih, $m)) {
                $list[] = [
                    'nim' => preg_replace('/\s+/', '', trim($m[1])) ?? trim($m[1]),
                    'nama' => $this->bersihkanTeks($m[2]),
                ];
                $lastIdx = count($list) - 1;
            } elseif ($lastIdx !== null && !preg_match('/^\d{6,20}/u', $bersih)) {
                $list[$lastIdx]['nama'] = $this->bersihkanTeks($list[$lastIdx]['nama'] . ' ' . $bersih);
            }
        }

        return $list;
    }

    private function parseDeadlineBlok(string $raw): array
    {
        $bersihRaw = str_replace("\xC2\xA0", ' ', $raw);
        $revisi = null;
        $final = null;

        if (preg_match('/Laporan\s+Sementara\s*:?\s*([^\n]+(?:\nJam\s*:?\s*[^\n]+)?)/iu', $bersihRaw, $mRev)) {
            $revisi = $this->parseTanggalIndo($mRev[1]);
        }

        if (preg_match('/Laporan\s+Akhir\s*:?\s*([^\n]+(?:\nJam\s*:?\s*[^\n]+)?)/iu', $bersihRaw, $mFin)) {
            $final = $this->parseTanggalIndo($mFin[1]);
        }

        return [
            'acc_deadline' => null,
            'revisi_deadline' => $revisi,
            'final_deadline' => $final,
        ];
    }

    private function parseTanggalIndo(string $teks): ?Carbon
    {
        $mapBulan = [
            'januari' => 'January',
            'january' => 'January',
            'februari' => 'February',
            'february' => 'February',
            'maret' => 'March',
            'march' => 'March',
            'april' => 'April',
            'mei' => 'May',
            'may' => 'May',
            'juni' => 'June',
            'june' => 'June',
            'juli' => 'July',
            'july' => 'July',
            'agustus' => 'August',
            'august' => 'August',
            'september' => 'September',
            'oktober' => 'October',
            'october' => 'October',
            'november' => 'November',
            'desember' => 'December',
            'december' => 'December',
        ];

        $jam = '17:00';
        if (preg_match('/Jam\s*:?\s*(\d{1,2}[:.]\d{2})/iu', $teks, $mJam)) {
            $jam = str_replace('.', ':', $mJam[1]);
        }

        if (preg_match('/(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})/u', $teks, $mTgl)) {
            $hari = $mTgl[1];
            $bulanLower = mb_strtolower($mTgl[2]);
            $tahun = $mTgl[3];
            $bulanInggris = $mapBulan[$bulanLower] ?? $mTgl[2];

            try {
                return Carbon::parse("{$hari} {$bulanInggris} {$tahun} {$jam}");
            } catch (\Throwable) {
                return null;
            }
        }

        return $this->parseTanggal($teks);
    }

    private function normalisasiDariFormatDatar(array $rawSheet): array
    {
        if (count($rawSheet) < 2) {
            return [];
        }

        $header = array_map(function ($col) {
            $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col) ?? (string) $col;
            return mb_strtolower($this->bersihkanTeks($clean));
        }, $rawSheet[0]);

        $data = [];
        for ($i = 1; $i < count($rawSheet); $i++) {
            $line = $rawSheet[$i];
            if (empty(array_filter($line, fn ($v) => $this->bersihkanTeks((string) $v) !== ''))) {
                continue;
            }

            $item = [];
            foreach ($header as $idx => $key) {
                if ($key !== '') {
                    $item[$key] = $line[$idx] ?? null;
                }
            }
            $data[] = $item;
        }

        return $data;
    }

    private function normalisasiWa(?string $noWa): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $noWa) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }

        if (str_starts_with($digits, '8')) {
            return '0' . $digits;
        }

        return $digits;
    }

    private function normalisasiNamaPerbandingan(string $nama): string
    {
        $bersih = $this->bersihkanTeks($nama);
        $bersih = mb_strtolower($bersih);
        $bersih = preg_replace('/[^a-z0-9\s]/u', ' ', $bersih) ?? $bersih;
        $bersih = preg_replace('/\s+/u', ' ', $bersih) ?? $bersih;
        return trim($bersih);
    }

    private function cariAkunAslabByNamaDanWa(string $namaAslab, string $noWa): ?User
    {
        $namaBersih = $this->bersihkanTeks($namaAslab);
        $waNormal = $this->normalisasiWa($noWa);

        $semuaAslab = User::where('role', 'aslab')->get();
        if ($semuaAslab->isEmpty()) {
            return null;
        }

        if ($waNormal !== '') {
            $cocokWa = $semuaAslab->filter(
                fn ($aslab) => $this->normalisasiWa((string) $aslab->no_hp) === $waNormal
            );

            if ($cocokWa->count() === 1) {
                return $cocokWa->first();
            }
        }

        if ($namaBersih === '' || $namaBersih === '-') {
            return null;
        }

        $targetNama = $this->normalisasiNamaPerbandingan($namaBersih);

        $cocokNamaPersis = $semuaAslab->filter(
            fn ($aslab) => $this->normalisasiNamaPerbandingan((string) $aslab->name) === $targetNama
        );
        if ($cocokNamaPersis->count() === 1) {
            return $cocokNamaPersis->first();
        }

        $targetTokens = array_values(array_filter(
            explode(' ', $targetNama),
            fn ($t) => mb_strlen($t) >= 2
        ));

        if (count($targetTokens) >= 2) {
            $cocokToken = $semuaAslab->filter(function ($aslab) use ($targetTokens) {
                $dbTokens = array_values(array_filter(
                    explode(' ', $this->normalisasiNamaPerbandingan((string) $aslab->name)),
                    fn ($t) => mb_strlen($t) >= 2
                ));
                return count(array_intersect($targetTokens, $dbTokens)) >= 2;
            });

            if ($cocokToken->count() === 1) {
                return $cocokToken->first();
            }
        }

        return null;
    }

    private function bacaCsvRaw(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka file CSV.');
        }

        $barisPertama = fgets($handle);
        if ($barisPertama === false) {
            fclose($handle);
            return [];
        }

        $delimiter = substr_count($barisPertama, ';') > substr_count($barisPertama, ',') ? ';' : ',';
        rewind($handle);

        $rows = [];
        while (($line = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($line) === 1 && $this->bersihkanTeks((string) $line[0]) === '') {
                continue;
            }
            $rows[] = $line;
        }

        fclose($handle);
        return $rows;
    }

    private function bacaExcelRaw(string $path): array
    {
        if (!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            throw new RuntimeException(
                'Pembacaan file Excel (.xlsx/.xls) membutuhkan PhpSpreadsheet/Laravel Excel, atau gunakan file berformat .csv.'
            );
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        return $spreadsheet->getActiveSheet()->toArray();
    }

    private function parseTanggal(mixed $value): ?Carbon
    {
        if ($value === null || $this->bersihkanTeks((string) $value) === '') {
            return null;
        }

        if (is_numeric($value) && class_exists(\PhpOffice\PhpSpreadsheet\Shared\Date::class)) {
            return Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value));
        }

        try {
            return Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }
}