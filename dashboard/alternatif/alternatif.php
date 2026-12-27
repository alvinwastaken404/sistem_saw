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
$form  = ['id' => 0, 'kode' => '', 'nama' => ''];

// TAMBAH, UBAH, HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int) ($_POST['id'] ?? 0);
    $kode = strtoupper(trim($_POST['kode'] ?? ''));
    $nama = trim($_POST['nama'] ?? '');

    if ($aksi === 'hapus') {
        $q = $db->prepare("DELETE FROM alternatif WHERE id_alternatif = ? AND id_proyek = $pid");
        $q->bind_param('i', $id);
        $q->execute();
    } else {
        $form = ['id' => $id, 'kode' => $kode, 'nama' => $nama];

        $cek = $db->prepare("SELECT id_alternatif FROM alternatif WHERE kode_alternatif = ? AND id_alternatif <> ? AND id_proyek = $pid");
        $cek->bind_param('si', $kode, $id);
        $cek->execute();
        $cek->store_result();

        if ($kode === '' || $nama === '') {
            $error = 'Kode dan nama wajib diisi.';
        } elseif ($cek->num_rows > 0) {
            $error = 'Kode sudah dipakai, gunakan kode lain.';
        } elseif ($id > 0) {
            $q = $db->prepare("UPDATE alternatif SET kode_alternatif = ?, nama = ? WHERE id_alternatif = ? AND id_proyek = $pid");
            $q->bind_param('ssi', $kode, $nama, $id);
            $q->execute();
        } else {
            $q = $db->prepare("INSERT INTO alternatif (kode_alternatif, nama, id_proyek) VALUES (?, ?, $pid)");
            $q->bind_param('ss', $kode, $nama);
            $q->execute();
        }
    }

    if ($error === '') {
        header("Location: $self");
        exit;
    }
}

$d = $db->query("SELECT MAX(CAST(SUBSTRING(kode_alternatif, 2) AS UNSIGNED)) AS maks FROM alternatif WHERE id_proyek = $pid")->fetch_assoc();
$saran = 'A' . ((int) $d['maks'] + 1);
$data  = $db->query("SELECT * FROM alternatif WHERE id_proyek = $pid ORDER BY id_alternatif");

include '../template/sidebar.php';
?>

<div class="w-full flex flex-col h-screen overflow-y-auto">
    <?php include '../template/navbar.php'; ?>

    <main class="w-full flex-grow p-6">
        <h1 class="text-3xl text-black pb-6 font-bold">Alternatif</h1>

        <div class="bg-white p-6 rounded-lg shadow-lg border">
            <div class="flex justify-end mb-4">
                <button type="button" onclick="bukaForm(0, '<?= $saran ?>', '')"
                    class="bg-blue-600 text-white px-4 py-2 rounded shadow hover:bg-blue-700 transition">
                    + Tambah Alternatif
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm border-collapse">
                    <thead>
                        <tr class="bg-blue-600 text-white">
                            <th class="py-3 px-4 text-left">No</th>
                            <th class="py-3 px-4 text-left">Kode Alternatif</th>
                            <th class="py-3 px-4 text-left">Nama Alternatif</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($data->num_rows === 0): ?>
                            <tr><td colspan="4" class="py-4 text-center text-gray-500">Belum ada data.</td></tr>
                        <?php endif; ?>
                        <?php $no = 1; while ($a = $data->fetch_assoc()): ?>
                            <tr class="border-b">
                                <td class="py-3 px-4"><?= $no++ ?></td>
                                <td class="py-3 px-4"><?= htmlspecialchars($a['kode_alternatif']) ?></td>
                                <td class="py-3 px-4"><?= htmlspecialchars($a['nama']) ?></td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <button type="button"
                                        data-id="<?= $a['id_alternatif'] ?>"
                                        data-kode="<?= htmlspecialchars($a['kode_alternatif'], ENT_QUOTES) ?>"
                                        data-nama="<?= htmlspecialchars($a['nama'], ENT_QUOTES) ?>"
                                        onclick="bukaForm(this.dataset.id, this.dataset.kode, this.dataset.nama)"
                                        class="bg-yellow-500 text-white px-3 py-1 rounded">Edit</button>
                                    <form method="post" class="inline"
                                        onsubmit="return confirm('Hapus alternatif ini? Penilaiannya ikut terhapus.')">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id" value="<?= $a['id_alternatif'] ?>">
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
            <?php if ($error): ?>
                <p id="pesan" class="mb-4 text-sm text-red-600"><?= $error ?></p>
            <?php endif; ?>

            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id" id="id">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="kode" class="block mb-2 text-sm font-bold">Kode Alternatif</label>
                    <input type="text" name="kode" id="kode" maxlength="20" required
                        class="w-full border border-gray-300 rounded px-3 py-2">
                </div>
                <div>
                    <label for="nama" class="block mb-2 text-sm font-bold">Nama Alternatif</label>
                    <input type="text" name="nama" id="nama" maxlength="50" required
                        class="w-full border border-gray-300 rounded px-3 py-2">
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

    function bukaForm(id, kode, nama) {
        document.getElementById('id').value = id;
        document.getElementById('kode').value = kode;
        document.getElementById('nama').value = nama;
        document.getElementById('judul').textContent = id > 0 ? 'Edit Alternatif' : 'Tambah Alternatif';
        const pesan = document.getElementById('pesan');
        if (pesan) pesan.hidden = true;
        modal.showModal();
    }

    <?php if ($error): ?>
    bukaForm(<?= $form['id'] ?>, <?= json_encode($form['kode'], JSON_HEX_TAG) ?>, <?= json_encode($form['nama'], JSON_HEX_TAG) ?>);
    document.getElementById('pesan').hidden = false;
    <?php endif; ?>
</script>