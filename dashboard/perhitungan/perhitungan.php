<?php
require_once dirname(__DIR__) . '/auth.php';
require_login();
require_once dirname(__DIR__, 2) . '/config.php';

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
$R = $V = [];
if ($pesan === '') {
    foreach ($kriteria as $k) {
        $idk = $k['id_kriteria'];
        $kolom = array_map(fn($a) => $X[$a['id_alternatif']][$idk], $alternatif);
        foreach ($alternatif as $a) {
            $ida = $a['id_alternatif'];
            $R[$ida][$idk] = $k['jenis_kriteria'] === 'Cost'
                ? min($kolom) / $X[$ida][$idk]
                : $X[$ida][$idk] / max($kolom);
            $V[$ida] = ($V[$ida] ?? 0) + $k['bobot'] * $R[$ida][$idk];
        }
    }
}

function tabel($judul, $alternatif, $kepala, $isi, $desimal)
{
    echo '<div class="bg-white p-6 rounded-lg shadow-lg border mb-6 overflow-x-auto">';
    echo '<h2 class="text-xl font-bold mb-4">' . $judul . '</h2>';
    echo '<table class="w-full text-sm border-collapse"><tr class="bg-blue-600 text-white">';
    echo '<th class="py-3 px-4 text-left">Alternatif</th>';
    foreach ($kepala as $h) {
        echo '<th class="py-3 px-4 text-left">' . htmlspecialchars($h) . '</th>';
    }
    echo '</tr>';
    foreach ($alternatif as $a) {
        echo '<tr class="border-b"><td class="py-3 px-4">' . htmlspecialchars($a['nama']) . '</td>';
        foreach ($isi[$a['id_alternatif']] as $n) {
            echo '<td class="py-3 px-4">' . number_format($n, $desimal, ',', '.') . '</td>';
        }
        echo '</tr>';
    }
    echo '</table></div>';
}

include '../template/sidebar.php';
?>

<div class="w-full flex flex-col h-screen overflow-y-auto">
    <?php include '../template/navbar.php'; ?>

    <main class="w-full flex-grow p-6">
        <h1 class="text-3xl text-black pb-6 font-bold">Perhitungan</h1>
        <a href="../hasil/hasil_akhir.php" class="inline-block mb-4 bg-blue-600 text-white px-4 py-2 rounded shadow hover:bg-blue-700">Lihat Hasil &amp; Ranking</a>

        <?php if ($pesan): ?>
            <p class="p-4 rounded bg-yellow-100 text-yellow-800"><?= $pesan ?></p>
        <?php else:
            $kode = array_column($kriteria, 'kode_kriteria');
            tabel('1. Matriks Keputusan (X)', $alternatif, $kode, $X ? array_map(function ($baris) use ($kriteria) {
                return array_map(fn($k) => $baris[$k['id_kriteria']], $kriteria);
            }, $X) : [], 0);
            tabel('2. Matriks Ternormalisasi (R)', $alternatif, $kode, $R, 4);
            tabel('3. Nilai Preferensi (V)', $alternatif, ['V'], array_map(fn($v) => [$v], $V), 4);
        endif; ?>
    </main>
</div>