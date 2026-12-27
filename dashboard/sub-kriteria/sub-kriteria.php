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
$form  = ['id' => 0, 'id_kriteria' => '', 'nama' => '', 'nilai' => ''];

// TAMBAH, UBAH, HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int) ($_POST['id'] ?? 0);

    if ($aksi === 'hapus') {
        $q = $db->prepare("DELETE FROM sub_kriteria WHERE id_sub_kriteria = ?");
        $q->bind_param('i', $id);
        $q->execute();
    } else {
        $id_kriteria = (int) ($_POST['id_kriteria'] ?? 0);
        $nama  = trim($_POST['nama'] ?? '');
        $nilai = (float) ($_POST['nilai'] ?? 0);
        $form  = ['id' => $id, 'id_kriteria' => $id_kriteria, 'nama' => $nama, 'nilai' => $nilai];

        // Nilai tidak boleh kembar pada kriteria yang sama
        $cek = $db->prepare("SELECT id_sub_kriteria FROM sub_kriteria WHERE id_kriteria = ? AND nilai = ? AND id_sub_kriteria <> ?");
        $cek->bind_param('idi', $id_kriteria, $nilai, $id);
        $cek->execute();
        $cek->store_result();

        if ($id_kriteria <= 0 || $nama === '' || $nilai <= 0) {
            $error = 'Semua kolom wajib diisi, nilai harus lebih dari 0.';
        } elseif ($cek->num_rows > 0) {
            $error = 'Nilai tersebut sudah ada pada kriteria ini.';
        } elseif ($id > 0) {
            $q = $db->prepare("UPDATE sub_kriteria SET id_kriteria = ?, nama = ?, nilai = ? WHERE id_sub_kriteria = ?");
            $q->bind_param('isdi', $id_kriteria, $nama, $nilai, $id);
            $q->execute();
        } else {
            $q = $db->prepare("INSERT INTO sub_kriteria (id_kriteria, nama, nilai) VALUES (?, ?, ?)");
            $q->bind_param('isd', $id_kriteria, $nama, $nilai);
            $q->execute();
        }
    }

    if ($error === '') {
        header("Location: $self");
        exit;
    }
}

// AMBIL DATA
$kriteria = $db->query("SELECT id_kriteria, kode_kriteria, nama_kriteria FROM kriteria WHERE id_proyek = $pid ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);

$sub = [];
$q = $db->query("SELECT * FROM sub_kriteria WHERE id_kriteria IN (SELECT id_kriteria FROM kriteria WHERE id_proyek = $pid) ORDER BY nilai DESC");
while ($r = $q->fetch_assoc()) {
    $sub[$r['id_kriteria']][] = $r;
}

$label = [];
foreach ($kriteria as $k) {
    $label[$k['id_kriteria']] = $k['nama_kriteria'] . ' (' . $k['kode_kriteria'] . ')';
}

include '../template/sidebar.php';
?>

<div class="w-full flex flex-col h-screen overflow-y-auto">
    <?php include '../template/navbar.php'; ?>

    <main class="w-full flex-grow p-6">
        <h1 class="text-3xl text-black pb-6 font-bold">Sub Kriteria</h1>

        <?php if (!$kriteria): ?>
            <p class="p-4 rounded bg-yellow-100 text-yellow-800">Tambahkan data kriteria terlebih dahulu.</p>
        <?php endif; ?>

        <!-- SATU TABEL UNTUK SETIAP KRITERIA -->
        <?php foreach ($kriteria as $k):
            $idk = (int) $k['id_kriteria'];
        ?>
            <div class="bg-white rounded-lg shadow-lg border mb-6">
                <div class="flex justify-between items-center px-6 py-4 border-b bg-gray-50">
                    <h2 class="font-bold text-blue-600"><?= htmlspecialchars($label[$idk]) ?></h2>
                    <button type="button" onclick="bukaForm({id: 0, id_kriteria: <?= $idk ?>})"
                        class="bg-green-600 text-white px-3 py-2 rounded shadow hover:bg-green-700">
                        + Tambah Data
                    </button>
                </div>

                <div class="p-6 overflow-x-auto">
                    <table class="w-full text-sm border-collapse">
                        <thead>
                            <tr class="bg-blue-600 text-white">
                                <th class="py-3 px-4 text-left w-16">No</th>
                                <th class="py-3 px-4 text-left">Nama Sub Kriteria</th>
                                <th class="py-3 px-4 text-center w-32">Nilai</th>
                                <th class="py-3 px-4 text-center w-40">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($sub[$idk])): ?>
                                <tr><td colspan="4" class="py-4 text-center text-gray-500">Belum ada data.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($sub[$idk] ?? [] as $i => $s):
                                $isi = [
                                    'id'          => $s['id_sub_kriteria'],
                                    'id_kriteria' => $idk,
                                    'nama'        => $s['nama'],
                                    'nilai'       => $s['nilai'],
                                ];
                            ?>
                                <tr class="border-b">
                                    <td class="py-3 px-4"><?= $i + 1 ?></td>
                                    <td class="py-3 px-4"><?= htmlspecialchars($s['nama']) ?></td>
                                    <td class="py-3 px-4 text-center"><?= (float) $s['nilai'] ?></td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <button type="button"
                                            data-isi="<?= htmlspecialchars(json_encode($isi), ENT_QUOTES) ?>"
                                            onclick="bukaForm(JSON.parse(this.dataset.isi))"
                                            class="bg-yellow-500 text-white px-3 py-1 rounded">Edit</button>
                                        <form method="post" class="inline"
                                            onsubmit="return confirm('Hapus sub kriteria ini? Penilaian yang memakainya ikut terhapus.')">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= $s['id_sub_kriteria'] ?>">
                                            <button type="submit" class="bg-red-600 text-white px-3 py-1 rounded">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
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
            <input type="hidden" name="id_kriteria" id="id_kriteria">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="nama" class="block mb-2 text-sm font-bold">Nama Sub Kriteria</label>
                    <input type="text" name="nama" id="nama" maxlength="50" required
                        class="w-full border border-gray-300 rounded px-3 py-2">
                </div>
                <div>
                    <label for="nilai" class="block mb-2 text-sm font-bold">Nilai</label>
                    <input type="number" name="nilai" id="nilai" min="0.0001" step="any" required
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
    const label = <?= json_encode($label, JSON_HEX_TAG) ?>;

    function bukaForm(isi) {
        for (const kolom of ['id', 'id_kriteria', 'nama', 'nilai']) {
            document.getElementById(kolom).value = isi[kolom] ?? '';
        }
        document.getElementById('judul').textContent =
            (isi.id > 0 ? 'Edit ' : 'Tambah ') + (label[isi.id_kriteria] ?? '');
        document.getElementById('pesan').hidden = true;
        modal.showModal();
    }

    <?php if ($error): ?>
    bukaForm(<?= json_encode($form, JSON_HEX_TAG) ?>);
    document.getElementById('pesan').hidden = false;
    <?php endif; ?>
</script>