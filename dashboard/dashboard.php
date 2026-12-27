<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once dirname(__DIR__) . '/config.php';

$db = $conn ?? $koneksi ?? null;
if (!$db instanceof mysqli) {
    die('Koneksi mysqli tidak ditemukan. Cek config.php.');
}
$pid = proyek_aktif($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $id = (int) ($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'buka') $_SESSION['id_proyek'] = $id;
    if ($aksi === 'hapus') $db->query("DELETE FROM proyek WHERE id_proyek = $id");
    if ($aksi === 'baru' && trim($_POST['nama'] ?? '') !== '') {
        $q = $db->prepare('INSERT INTO proyek (nama) VALUES (?)');
        $nama = trim($_POST['nama']);
        $q->bind_param('s', $nama);
        $q->execute();
        $_SESSION['id_proyek'] = $db->insert_id;
    }
    header('Location: dashboard.php');
    exit;
}
$daftar = $db->query('SELECT p.*,
    (SELECT GROUP_CONCAT(nama SEPARATOR ", ") FROM alternatif a WHERE a.id_proyek = p.id_proyek) AS alt,
    (SELECT GROUP_CONCAT(nama_kriteria SEPARATOR ", ") FROM kriteria k WHERE k.id_proyek = p.id_proyek) AS krit
    FROM proyek p ORDER BY p.id_proyek DESC')->fetch_all(MYSQLI_ASSOC);

$stats = [
    ['label' => 'Alternatif', 'count' => (int) $db->query("SELECT COUNT(*) FROM alternatif WHERE id_proyek = $pid")->fetch_row()[0], 'icon' => 'fa-layer-group', 'color' => 'blue', 'url' => 'alternatif/alternatif.php'],
    ['label' => 'Kriteria', 'count' => (int) $db->query("SELECT COUNT(*) FROM kriteria WHERE id_proyek = $pid")->fetch_row()[0], 'icon' => 'fa-tasks', 'color' => 'yellow', 'url' => 'kriteria/kriteria.php'],
    ['label' => 'Penilaian', 'count' => (int) $db->query("SELECT COUNT(*) FROM penilaian p JOIN alternatif a ON a.id_alternatif = p.id_alternatif WHERE a.id_proyek = $pid")->fetch_row()[0], 'icon' => 'fa-clipboard-check', 'color' => 'green', 'url' => 'penilaian/penilaian.php'],
    ['label' => 'Pengguna', 'count' => (int) $db->query('SELECT COUNT(*) FROM `user`')->fetch_row()[0], 'icon' => 'fa-users', 'color' => 'purple', 'url' => 'user/user.php'],
];

include __DIR__ . '/template/sidebar.php';
?>

<div class="w-full flex flex-col h-screen overflow-y-auto">
    <?php include __DIR__ . '/template/navbar.php'; ?>

    <main class="w-full flex-grow p-6">
        <div class="mb-8">
            <p class="text-sm font-bold uppercase tracking-wider text-blue-600">Ringkasan sistem</p>
            <h1 class="mt-1 text-3xl font-bold text-gray-800">Dashboard</h1>
            <p class="mt-2 text-gray-500">Selamat datang, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Pengguna', ENT_QUOTES, 'UTF-8') ?>. Berikut ringkasan data SAW Anda.</p>
        </div>

        <form method="post" class="mb-5 flex flex-wrap items-center gap-2">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="aksi" value="buka">
            <label for="proyek-aktif" class="font-bold text-gray-800">Proyek aktif</label>
            <select id="proyek-aktif" name="id" onchange="this.form.submit()" class="border rounded px-3 py-2 bg-white">
                <?php foreach ($daftar as $p): ?>
                <option value="<?= (int) $p['id_proyek'] ?>" <?= (int) $p['id_proyek'] === $pid ? 'selected' : '' ?>><?= htmlspecialchars($p['nama']) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button class="border px-3 py-2 rounded">Aktifkan</button></noscript>
        </form>
        <section class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan data">
            <?php foreach ($stats as $stat): ?>
                <a href="<?= htmlspecialchars($stat['url'], ENT_QUOTES, 'UTF-8') ?>" class="flex items-center rounded-xl border border-gray-100 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                    <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-<?= $stat['color'] ?>-100 text-<?= $stat['color'] ?>-600">
                        <i class="fas <?= $stat['icon'] ?> text-lg"></i>
                    </span>
                    <span class="ml-4">
                        <span class="block text-sm font-semibold text-gray-500"><?= htmlspecialchars($stat['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="mt-1 block text-2xl font-bold text-gray-800"><?= $stat['count'] ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </section>

        <section class="mt-8 rounded-xl border bg-white p-6 shadow-sm overflow-x-auto">
            <h2 class="text-xl font-bold text-gray-800 mb-3">Proyek</h2>
            <?php $t = '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">'; ?>
            <a href="impor/impor.php" class="inline-block bg-blue-600 text-white px-4 py-2 rounded font-bold"><i class="fas fa-upload mr-2"></i>Kirim Data</a>
            <form method="post" class="inline-block my-3 sm:ml-4"><?= $t ?><input name="nama" maxlength="50" required placeholder="Nama proyek kosong" class="border rounded px-2 py-2"> <button name="aksi" value="baru" class="border px-3 py-2 rounded">Buat</button></form>
            <table class="w-full text-sm">
                <tr class="bg-blue-600 text-white text-left"><th class="p-2">Proyek</th><th class="p-2">Alternatif</th><th class="p-2">Kriteria</th><th class="p-2">Aksi</th></tr>
                <?php foreach ($daftar as $p): ?>
                <tr class="border-b <?= (int) $p['id_proyek'] === $pid ? 'bg-blue-50' : '' ?>">
                    <td class="p-2 font-bold"><?= htmlspecialchars($p['nama']) ?></td>
                    <td class="p-2"><?= htmlspecialchars($p['alt'] ?? '-') ?></td>
                    <td class="p-2"><?= htmlspecialchars($p['krit'] ?? '-') ?></td>
                    <td class="p-2"><form method="post" class="flex gap-2"><?= $t ?><input type="hidden" name="id" value="<?= (int) $p['id_proyek'] ?>">
                        <?php if ((int) $p['id_proyek'] === $pid): ?><span class="text-green-600 font-bold">Aktif</span><?php else: ?><button name="aksi" value="buka" class="text-blue-600 font-bold">Aktifkan</button><?php endif; ?>
                        <button name="aksi" value="hapus" class="text-red-600" onclick="return confirm('Hapus proyek beserta datanya?')">Hapus</button></form></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </section>

        <section class="mt-8 rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-bold text-gray-800">Mulai kelola data</h2>
                    <p class="mt-1 text-sm text-gray-500">Lengkapi data penilaian sebelum melihat hasil perhitungan.</p>
                </div>
                <a href="alternatif/alternatif.php" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 font-bold text-white transition hover:bg-blue-700">
                    <i class="fas fa-arrow-right mr-2"></i> Buka Data Alternatif
                </a>
            </div>
            <div class="mt-6 grid grid-cols-1 gap-4 border-t pt-6 sm:grid-cols-3">
                <a href="kriteria/kriteria.php" class="rounded-lg bg-gray-50 p-4 transition hover:bg-blue-50">
                    <i class="fas fa-sliders-h text-blue-600"></i>
                    <h3 class="mt-3 font-bold text-gray-800">Atur kriteria</h3>
                    <p class="mt-1 text-sm text-gray-500">Tetapkan jenis dan bobot setiap kriteria.</p>
                </a>
                <a href="penilaian/penilaian.php" class="rounded-lg bg-gray-50 p-4 transition hover:bg-blue-50">
                    <i class="fas fa-clipboard-list text-blue-600"></i>
                    <h3 class="mt-3 font-bold text-gray-800">Isi penilaian</h3>
                    <p class="mt-1 text-sm text-gray-500">Masukkan nilai untuk setiap alternatif.</p>
                </a>
                <a href="hasil/hasil_akhir.php" class="rounded-lg bg-gray-50 p-4 transition hover:bg-blue-50">
                    <i class="fas fa-chart-bar text-blue-600"></i>
                    <h3 class="mt-3 font-bold text-gray-800">Lihat hasil</h3>
                    <p class="mt-1 text-sm text-gray-500">Tinjau peringkat berdasarkan metode SAW.</p>
                </a>
            </div>
        </section>
    </main>
</div>
