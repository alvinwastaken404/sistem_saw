<?php
require_once dirname(__DIR__) . '/auth.php';
require_login();
require_once dirname(__DIR__, 2) . '/config.php';

// Sesuaikan jika nama variabel koneksi di config.php berbeda
$db = $conn ?? $koneksi ?? null;
if (!$db instanceof mysqli) {
    die('Koneksi mysqli tidak ditemukan. Cek config.php.');
}
$pid = proyek_aktif($db);

$kriteria   = $db->query("SELECT * FROM kriteria WHERE id_proyek = $pid ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
$alternatif = $db->query("SELECT * FROM alternatif WHERE id_proyek = $pid ORDER BY id_alternatif")->fetch_all(MYSQLI_ASSOC);

$X = [];
$q = $db->query("SELECT p.id_alternatif, p.id_kriteria, s.nilai
    FROM penilaian p JOIN sub_kriteria s ON s.id_sub_kriteria = p.id_sub_kriteria
    WHERE p.id_alternatif IN (SELECT id_alternatif FROM alternatif WHERE id_proyek = $pid)");
while ($r = $q->fetch_assoc()) {
    $X[$r['id_alternatif']][$r['id_kriteria']] = (float) $r['nilai'];
}

// Cek kelengkapan data
$pesan = '';
if (!$kriteria || !$alternatif) {
    $pesan = 'Data kriteria atau alternatif masih kosong.';
} elseif (round(array_sum(array_column($kriteria, 'bobot')), 2) != 1) {
    $pesan = 'Total bobot kriteria harus 1,00.';
} else {
    foreach ($alternatif as $a) {
        foreach ($kriteria as $k) {
            if (empty($X[$a['id_alternatif']][$k['id_kriteria']])) {
                $pesan = 'Masih ada alternatif yang belum dinilai lengkap.';
            }
        }
    }
}

// Hitung SAW
$hasil = [];
if ($pesan === '') {
    $V = [];
    foreach ($kriteria as $k) {
        $idk = $k['id_kriteria'];
        $kolom = [];
        foreach ($alternatif as $a) {
            $kolom[] = $X[$a['id_alternatif']][$idk];
        }
        $min = min($kolom);
        $max = max($kolom);
        foreach ($alternatif as $a) {
            $ida = $a['id_alternatif'];
            $r = $k['jenis_kriteria'] === 'Cost' ? $min / $X[$ida][$idk] : $X[$ida][$idk] / $max;
            $V[$ida] = ($V[$ida] ?? 0) + $k['bobot'] * $r;
        }
    }

    foreach ($alternatif as $a) {
        $hasil[] = ['nama' => $a['nama'], 'nilai' => $V[$a['id_alternatif']]];
    }
    usort($hasil, fn($x, $y) => $y['nilai'] <=> $x['nilai']);
}

include '../template/sidebar.php';
?>

<style>
    @media print {
        body * { visibility: hidden; }
        #cetak, #cetak * { visibility: visible; }
        #cetak { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none; border: 0; }
        html, body, .h-screen { height: auto !important; overflow: visible !important; }
        .no-print { display: none !important; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>

<div class="w-full flex flex-col h-screen overflow-y-auto">
    <?php include '../template/navbar.php'; ?>

    <main class="w-full flex-grow p-6">
        <h1 class="text-3xl text-black pb-6 font-bold">Hasil Perhitungan</h1>

        <?php if ($pesan): ?>
            <p class="p-4 rounded bg-yellow-100 text-yellow-800"><?= $pesan ?></p>
        <?php else: ?>
            <div class="flex justify-end mb-4">
                <button type="button" onclick="window.print()"
                    class="bg-blue-600 text-white px-4 py-2 rounded shadow hover:bg-blue-700">
                    Cetak Laporan
                </button>
            </div>

            <div id="cetak" class="bg-white p-6 rounded-lg shadow-lg border">

                <table class="w-full text-sm border-collapse">
                    <thead>
                        <tr class="bg-blue-600 text-white">
                            <th class="py-3 px-4 text-left">Alternatif</th>
                            <th class="py-3 px-4 text-left">Nilai</th>
                            <th class="py-3 px-4 text-center">Rank</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil as $i => $h): ?>
                            <tr class="border-b">
                                <td class="py-3 px-4"><?= htmlspecialchars($h['nama']) ?></td>
                                <td class="py-3 px-4"><?= number_format($h['nilai'], 4, ',', '.') ?></td>
                                <td class="py-3 px-4 text-center"><?= $i + 1 ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <p class="mt-6">
                    Alternatif terbaik adalah <b><?= htmlspecialchars($hasil[0]['nama']) ?></b>
                    dengan nilai <b><?= number_format($hasil[0]['nilai'], 4, ',', '.') ?></b>.
                </p>
            </div>
        <?php endif; ?>
    </main>
</div>