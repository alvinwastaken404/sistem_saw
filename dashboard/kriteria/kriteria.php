<?php
require_once dirname(__DIR__) . '/auth.php';
require_login();
require_once dirname(__DIR__, 2) . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sesuaikan jika nama variabel koneksi di config.php berbeda
$db = $conn ?? $koneksi ?? null;
if (!$db instanceof mysqli) {
    die('Koneksi mysqli tidak ditemukan. Cek config.php.');
}
$pid = proyek_aktif($db);

$self  = $_SERVER['PHP_SELF'];
$error = '';
$form  = ['id' => 0, 'kode' => '', 'nama' => '', 'bobot' => '', 'jenis' => ''];

// TAMBAH, UBAH, HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int) ($_POST['id'] ?? 0);

    if ($aksi === 'hapus') {
        $q = $db->prepare("DELETE FROM kriteria WHERE id_kriteria = ? AND id_proyek = $pid");
        $q->bind_param('i', $id);
        $q->execute();
    } else {
        $kode  = strtoupper(trim($_POST['kode'] ?? ''));
        $nama  = trim($_POST['nama'] ?? '');
        $jenis = $_POST['jenis'] ?? '';
        $input = str_replace(',', '.', trim($_POST['bobot'] ?? ''));
        $bobot = round((float) $input, 2);
        $form  = ['id' => $id, 'kode' => $kode, 'nama' => $nama, 'bobot' => $input, 'jenis' => $jenis];

        $cek = $db->prepare("SELECT id_kriteria FROM kriteria WHERE kode_kriteria = ? AND id_kriteria <> ? AND id_proyek = $pid");
        $cek->bind_param('si', $kode, $id);
        $cek->execute();
        $cek->store_result();

        // Total bobot kriteria lain
        $lain = (float) $db->query("SELECT COALESCE(SUM(bobot), 0) AS t FROM kriteria WHERE id_kriteria <> $id AND id_proyek = $pid")->fetch_assoc()['t'];

        if ($kode === '' || $nama === '' || !in_array($jenis, ['Benefit', 'Cost'], true)) {
            $error = 'Semua kolom wajib diisi.';
        } elseif (!is_numeric($input) || $bobot <= 0 || $bobot > 1) {
            $error = 'Bobot harus angka antara 0,01 dan 1.';
        } elseif (round($lain + $bobot, 2) > 1) {
            $error = 'Total bobot melebihi 1. Sisa bobot: ' . number_format(1 - $lain, 2, ',', '.');
        } elseif ($cek->num_rows > 0) {
            $error = 'Kode sudah dipakai, gunakan kode lain.';
        } elseif ($id > 0) {
            $q = $db->prepare("UPDATE kriteria SET kode_kriteria = ?, nama_kriteria = ?, bobot = ?, jenis_kriteria = ? WHERE id_kriteria = ? AND id_proyek = $pid");
            $q->bind_param('ssdsi', $kode, $nama, $bobot, $jenis, $id);
            $q->execute();
        } else {
            $q = $db->prepare("INSERT INTO kriteria (kode_kriteria, nama_kriteria, bobot, jenis_kriteria, id_proyek) VALUES (?, ?, ?, ?, $pid)");
            $q->bind_param('ssds', $kode, $nama, $bobot, $jenis);
            $q->execute();
        }
    }

    if ($error === '') {
        header("Location: $self");
        exit;
    }
}

$d = $db->query("SELECT MAX(CAST(SUBSTRING(kode_kriteria, 2) AS UNSIGNED)) AS maks, COALESCE(SUM(bobot), 0) AS total FROM kriteria WHERE id_proyek = $pid")->fetch_assoc();
$saran = 'C' . ((int) $d['maks'] + 1);
$total = round((float) $d['total'], 2);
$data  = $db->query("SELECT * FROM kriteria WHERE id_proyek = $pid ORDER BY id_kriteria");

include '../template/sidebar.php';
?>

<div class="w-full flex flex-col h-screen overflow-y-auto">
    <?php include '../template/navbar.php'; ?>

    <main class="w-full flex-grow p-6">
        <h1 class="text-3xl text-black pb-6 font-bold">Data Kriteria</h1>

        <div class="bg-white p-6 rounded-lg shadow-lg border">
            <div class="flex justify-between items-center mb-4">
                <p class="text-sm font-bold <?= $total == 1 ? 'text-green-600' : 'text-red-600' ?>">
                    Total bobot: <?= number_format($total, 2, ',', '.') ?>
                    <?= $total == 1 ? '' : '(harus 1,00)' ?>
                </p>
                <button type="button" onclick="bukaForm({id: 0, kode: '<?= $saran ?>'})"
                    class="bg-blue-600 text-white px-4 py-2 rounded shadow hover:bg-blue-700 transition">
                    + Tambah Kriteria
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm border-collapse">
                    <thead>
                        <tr class="bg-blue-600 text-white">
                            <th class="py-3 px-4 text-left">No</th>
                            <th class="py-3 px-4 text-left">Kode Kriteria</th>
                            <th class="py-3 px-4 text-left">Nama Kriteria</th>
                            <th class="py-3 px-4 text-left">Bobot</th>
                            <th class="py-3 px-4 text-left">Jenis</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($data->num_rows === 0): ?>
                            <tr><td colspan="6" class="py-4 text-center text-gray-500">Belum ada data.</td></tr>
                        <?php endif; ?>
                        <?php $no = 1; while ($k = $data->fetch_assoc()):
                            $isi = [
                                'id'    => $k['id_kriteria'],
                                'kode'  => $k['kode_kriteria'],
                                'nama'  => $k['nama_kriteria'],
                                'bobot' => $k['bobot'],
                                'jenis' => $k['jenis_kriteria'],
                            ];
                        ?>
                            <tr class="border-b">
                                <td class="py-3 px-4"><?= $no++ ?></td>
                                <td class="py-3 px-4"><?= htmlspecialchars($k['kode_kriteria']) ?></td>
                                <td class="py-3 px-4"><?= htmlspecialchars($k['nama_kriteria']) ?></td>
                                <td class="py-3 px-4"><?= number_format((float) $k['bobot'], 2, ',', '.') ?></td>
                                <td class="py-3 px-4"><?= htmlspecialchars($k['jenis_kriteria']) ?></td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <button type="button"
                                        data-isi="<?= htmlspecialchars(json_encode($isi), ENT_QUOTES) ?>"
                                        onclick="bukaForm(JSON.parse(this.dataset.isi))"
                                        class="bg-yellow-500 text-white px-3 py-1 rounded">Edit</button>
                                    <form method="post" class="inline"
                                        onsubmit="return confirm('Hapus kriteria ini? Sub kriteria dan penilaiannya ikut terhapus.')">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id" value="<?= $k['id_kriteria'] ?>">
                                        <button type="submit" class="bg-red-600 text-white px-3 py-1 rounded">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- FORM POP-UP -->
<dialog id="modal" class="m-auto w-full max-w-2xl rounded-xl shadow-2xl p-0">
    <form method="post">
        <div class="flex justify-between items-center px-6 py-4 border-b">
            <h2 id="judul" class="text-xl font-bold"></h2>
            <button type="button" onclick="modal.close()" class="text-2xl text-gray-500">&times;</button>
        </div>

        <div class="p-6">
            <p id="pesan" class="mb-4 text-sm text-red-600" hidden><?= htmlspecialchars($error) ?></p>
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id" id="id">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="kode" class="block mb-2 text-sm font-bold">Kode Kriteria</label>
                    <input type="text" name="kode" id="kode" maxlength="20" required
                        class="w-full border border-gray-300 rounded px-3 py-2">
                </div>
                <div>
                    <label for="nama" class="block mb-2 text-sm font-bold">Nama Kriteria</label>
                    <input type="text" name="nama" id="nama" maxlength="50" required
                        class="w-full border border-gray-300 rounded px-3 py-2">
                </div>
                <div>
                    <label for="bobot" class="block mb-2 text-sm font-bold">Bobot</label>
                    <input type="text" name="bobot" id="bobot" inputmode="decimal" placeholder="Contoh: 0,35" required
                        class="w-full border border-gray-300 rounded px-3 py-2">
                </div>
                <div>
                    <label for="jenis" class="block mb-2 text-sm font-bold">Jenis</label>
                    <select name="jenis" id="jenis" required
                        class="w-full border border-gray-300 rounded px-3 py-2">
                        <option value="">Pilih jenis</option>
                        <option value="Benefit">Benefit</option>
                        <option value="Cost">Cost</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 px-6 py-4 border-t bg-gray-50">
            <button type="button" onclick="modal.close()" class="border px-4 py-2 rounded">Batal</button>
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded font-bold">Simpan Data</button>
        </div>
    </form>
</dialog>

<script>
    const modal = document.getElementById('modal');

    function bukaForm(isi) {
        for (const kolom of ['id', 'kode', 'nama', 'bobot', 'jenis']) {
            document.getElementById(kolom).value = isi[kolom] ?? '';
        }
        document.getElementById('judul').textContent = isi.id > 0 ? 'Edit Kriteria' : 'Tambah Kriteria';
        document.getElementById('pesan').hidden = true;
        modal.showModal();
    }

    <?php if ($error): ?>
    bukaForm(<?= json_encode($form, JSON_HEX_TAG) ?>);
    document.getElementById('pesan').hidden = false;
    <?php endif; ?>
</script>