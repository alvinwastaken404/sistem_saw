<?php
require_once dirname(__DIR__) . '/auth.php';
require_login();
require_once dirname(__DIR__, 2) . '/config.php';
require_once __DIR__ . '/lib.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = $koneksi;
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$pendek = fn($s) => preg_match('/^.{0,50}/u', $s, $m) ? $m[0] : '';
$error = '';
// Cek apakah migrasi sudah dijalankan
$siap = stripos($db->query("SHOW COLUMNS FROM sub_kriteria LIKE 'nilai'")->fetch_assoc()['Type'], 'decimal') === 0;

if ($siap && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    try {
        if (($_POST['aksi'] ?? '') === 'kirim') {
            unset($_SESSION['csv_impor']);
            $f = $_FILES['csv'] ?? null;
            if (!$f || $f['error'] || $f['size'] > 2000000) throw new RuntimeException('Pilih file CSV maksimal 2 MB.');
            $_SESSION['csv_impor'] = bacaCsv($f['tmp_name']);
            header('Location: impor.php'); exit;
        }
        if (empty($_SESSION['csv_impor'])) throw new RuntimeException('Kirim file terlebih dahulu.');
        $d = olahPemetaan($_SESSION['csv_impor'], $_POST);
        $db->begin_transaction();
        try {
            $namaProyek = $pendek(trim($_POST['proyek'] ?? '')) ?: 'Proyek ' . date('d-m-Y H:i');
            $q = $db->prepare('INSERT INTO proyek (nama) VALUES (?)');
            $q->execute([$namaProyek]);
            $pid = $db->insert_id;
            $idk = [];
            $qk = $db->prepare('INSERT INTO kriteria (kode_kriteria, nama_kriteria, jenis_kriteria, bobot, id_proyek) VALUES (?,?,?,?,?)');
            foreach ($d['criteria'] as $j => $nama) {
                $qk->execute(['C' . ($j + 1), $pendek($nama), ucfirst($d['atribut'][$j]), round($d['weights'][$j], 4), $pid]);
                $idk[$j] = $db->insert_id;
            }
            $qa = $db->prepare('INSERT INTO alternatif (kode_alternatif, nama, id_proyek) VALUES (?,?,?)');
            $qs = $db->prepare('INSERT INTO sub_kriteria (id_kriteria, nama, nilai) VALUES (?,?,?)');
            $qp = $db->prepare('INSERT INTO penilaian (id_alternatif, id_kriteria, id_sub_kriteria) VALUES (?,?,?)');
            $sub = []; $no = 1;
            foreach ($d['matrix'] as $nama => $nilai) {
                $qa->execute(['A' . $no++, $pendek($nama), $pid]);
                $ida = $db->insert_id;
                foreach ($nilai as $j => $x) {
                    $x = round($x, 4);
                    if ($x <= 0) throw new RuntimeException('Rata-rata nilai harus lebih dari 0.');
                    $key = $j . ':' . $x;
                    if (!isset($sub[$key])) {
                        $qs->execute([$idk[$j], 'Impor ' . $x, $x]);
                        $sub[$key] = $db->insert_id;
                    }
                    $qp->execute([$ida, $idk[$j], $sub[$key]]);
                }
            }
            $db->commit();
        } catch (Throwable $t) { $db->rollback(); throw $t; }
        unset($_SESSION['csv_impor']);
        $_SESSION['id_proyek'] = $pid;
        header('Location: ../perhitungan/perhitungan.php'); exit;
    } catch (RuntimeException $t) {
        $error = $t instanceof mysqli_sql_exception ? 'Data gagal disimpan ke database.' : $t->getMessage();
    }
}
$d = $_SESSION['csv_impor'] ?? null;
$token = '<input type="hidden" name="csrf_token" value="' . $e(csrf_token()) . '">';
$input = 'border rounded px-2 py-1';
$tombol = 'bg-blue-600 text-white px-4 py-2 rounded shadow hover:bg-blue-700';
proyek_aktif($db);
include '../template/sidebar.php';
?>
<div class="w-full flex flex-col h-screen overflow-y-auto">
<?php include '../template/navbar.php'; ?>
<main class="w-full flex-grow p-6">
<h1 class="text-3xl text-black pb-6 font-bold">Kirim Data</h1>
<?php if (!$siap): ?>
<p class="p-4 rounded bg-yellow-100 text-yellow-800">Impor ulang sistem_pendukung.sql di phpMyAdmin.</p>
<?php else: if ($error): ?><p class="p-4 mb-4 rounded bg-red-100 text-red-800"><?= $e($error) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="bg-white p-6 rounded-lg shadow-lg border mb-6">
<?= $token ?><p class="mb-3">CSV dengan judul kolom di baris pertama. Satu baris per responden atau per alternatif.</p>
<input type="file" name="csv" accept=".csv" required> <button name="aksi" value="kirim" class="<?= $tombol ?>">Kirim</button></form>
<?php if ($d): $g = tebak($d); ?>
<form method="post" class="bg-white p-6 rounded-lg shadow-lg border overflow-x-auto"><?= $token ?>
<p class="mb-3"><?= count($d['rows']) ?> baris terbaca. Centang kriteria dan isi bobot (total 100), atau kosongkan agar dibagi rata.</p>
<label>Kolom alternatif <select name="alt" class="<?= $input ?>"><?php foreach ($d['head'] as $i => $h): ?><option value="<?= $i ?>" <?= $i === $g['alt'] ? 'selected' : '' ?>><?= $e($h) ?></option><?php endforeach; ?></select></label>
<table class="w-full text-sm my-4"><tr class="bg-blue-600 text-white"><th class="p-2">Pakai</th><th class="p-2 text-left">Kolom</th><th class="p-2">Contoh</th><th class="p-2">Jenis</th><th class="p-2">Bobot %</th></tr>
<?php foreach ($d['head'] as $i => $h): ?><tr class="border-b text-center">
<td class="p-2"><input type="checkbox" name="pakai[<?= $i ?>]" <?= in_array($i, $g['kriteria'], true) ? 'checked' : '' ?>></td>
<td class="p-2 text-left"><?= $e($h) ?></td><td class="p-2"><?= $e($d['rows'][0][$i] ?? '') ?></td>
<td class="p-2"><select name="atribut[<?= $i ?>]" class="<?= $input ?>"><option value="benefit">Benefit</option><option value="cost" <?= preg_match('/harga|biaya|berat|jarak|waktu/i', $h) && !preg_match('/murah/i', $h) ? 'selected' : '' ?>>Cost</option></select></td>
<td class="p-2"><input name="bobot[<?= $i ?>]" size="5" class="<?= $input ?>"></td></tr><?php endforeach; ?></table>
<label class="block mb-2">Minimal baris per alternatif <input type="number" name="minimum" value="1" min="1" class="<?= $input ?>"></label>
<label class="block my-3">Nama proyek <input name="proyek" maxlength="50" required class="<?= $input ?>"></label>
<button name="aksi" value="hitung" class="<?= $tombol ?>">Simpan dan hitung</button></form>
<?php endif; endif; ?>
</main></div></body></html>
