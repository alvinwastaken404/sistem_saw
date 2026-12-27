<?php
require_once dirname(__DIR__) . '/auth.php';
require_login();
require_once dirname(__DIR__, 2) . '/config.php';

$db = $conn ?? $koneksi ?? null;
if (!$db instanceof mysqli) {
    die('Koneksi mysqli tidak ditemukan. Cek config.php.');
}
$pid = proyek_aktif($db);

$kriteria = $db->query("SELECT * FROM kriteria WHERE id_proyek = $pid ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
$error = '';

// SIMPAN NILAI
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_alt = (int) ($_POST['id_alternatif'] ?? 0);
    $pilih  = $_POST['sub'] ?? [];

    $db->begin_transaction();
    $hapus = $db->prepare("DELETE FROM penilaian WHERE id_alternatif = ?");
    $hapus->bind_param('i', $id_alt);
    $hapus->execute();

    // Sub kriteria harus milik kriteria yang sesuai
    $simpan = $db->prepare("INSERT INTO penilaian (id_alternatif, id_kriteria, id_sub_kriteria)
        SELECT ?, id_kriteria, id_sub_kriteria FROM sub_kriteria
        WHERE id_sub_kriteria = ? AND id_kriteria = ?");

    foreach ($kriteria as $k) {
        $id_k = (int) $k['id_kriteria'];
        $id_s = (int) ($pilih[$id_k] ?? 0);
        $simpan->bind_param('iii', $id_alt, $id_s, $id_k);
        $simpan->execute();
        if ($simpan->affected_rows < 1) {
            $error = 'Semua kriteria wajib dipilih.';
        }
    }

    if ($error === '') {
        $db->commit();
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
    $db->rollback();
}

$alternatif = $db->query("SELECT * FROM alternatif WHERE id_proyek = $pid ORDER BY id_alternatif")->fetch_all(MYSQLI_ASSOC);
$subs = $db->query("SELECT * FROM sub_kriteria WHERE id_kriteria IN (SELECT id_kriteria FROM kriteria WHERE id_proyek = $pid) ORDER BY nilai DESC")->fetch_all(MYSQLI_ASSOC);

$nilai = [];
$q = $db->query("SELECT p.id_alternatif, p.id_kriteria, s.id_sub_kriteria, s.nama
    FROM penilaian p JOIN sub_kriteria s ON s.id_sub_kriteria = p.id_sub_kriteria");
while ($r = $q->fetch_assoc()) {
    $nilai[$r['id_alternatif']][$r['id_kriteria']] = $r;
}

include '../template/sidebar.php';
?>

<div class="w-full flex flex-col h-screen overflow-y-auto">
    <?php include '../template/navbar.php'; ?>

    <main class="w-full flex-grow p-6">
        <h1 class="text-3xl text-black pb-6 font-bold">Data Penilaian</h1>

        <div class="bg-white p-6 rounded-lg shadow-lg border">
            <?php if ($error): ?>
                <p class="mb-4 p-3 rounded bg-red-100 text-red-800"><?= $error ?></p>
            <?php endif; ?>

            <div class="overflow-x-auto">
                <table class="w-full text-sm border-collapse">
                    <thead>
                        <tr class="bg-blue-600 text-white">
                            <th class="py-3 px-4 text-left">No</th>
                            <th class="py-3 px-4 text-left">Nama Alternatif</th>
                            <?php foreach ($kriteria as $k): ?>
                                <th class="py-3 px-4 text-left"><?= htmlspecialchars($k['kode_kriteria']) ?></th>
                            <?php endforeach; ?>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$alternatif): ?>
                            <tr><td colspan="<?= count($kriteria) + 3 ?>" class="py-4 text-center text-gray-500">Belum ada data alternatif.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($alternatif as $i => $a):
                            $milik = $nilai[$a['id_alternatif']] ?? [];
                            $pilihan = [];
                            foreach ($milik as $id_k => $n) {
                                $pilihan[$id_k] = $n['id_sub_kriteria'];
                            }
                            $isi = ['id' => $a['id_alternatif'], 'nama' => $a['nama'], 'pilih' => $pilihan];
                        ?>
                            <tr class="border-b">
                                <td class="py-3 px-4"><?= $i + 1 ?></td>
                                <td class="py-3 px-4"><?= htmlspecialchars($a['nama']) ?></td>
                                <?php foreach ($kriteria as $k): ?>
                                    <td class="py-3 px-4"><?= htmlspecialchars($milik[$k['id_kriteria']]['nama'] ?? '-') ?></td>
                                <?php endforeach; ?>
                                <td class="py-3 px-4 text-center">
                                    <button type="button"
                                        data-isi="<?= htmlspecialchars(json_encode($isi), ENT_QUOTES) ?>"
                                        onclick="bukaForm(JSON.parse(this.dataset.isi))"
                                        class="bg-blue-600 text-white px-3 py-1 rounded">
                                        <?= $milik ? 'Edit Nilai' : 'Input Nilai' ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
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
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
            <input type="hidden" name="id_alternatif" id="id_alternatif">
            <?php foreach ($kriteria as $k): ?>
                <div>
                    <label class="block mb-2 text-sm font-bold"><?= htmlspecialchars($k['kode_kriteria'] . ' - ' . $k['nama_kriteria']) ?></label>
                    <select name="sub[<?= $k['id_kriteria'] ?>]" data-k="<?= $k['id_kriteria'] ?>" required
                        class="w-full border border-gray-300 rounded px-3 py-2">
                        <option value="">Pilih nilai</option>
                        <?php foreach ($subs as $s): if ($s['id_kriteria'] != $k['id_kriteria']) continue; ?>
                            <option value="<?= $s['id_sub_kriteria'] ?>"><?= htmlspecialchars($s['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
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
        document.getElementById('judul').textContent = 'Penilaian ' + isi.nama;
        document.getElementById('id_alternatif').value = isi.id;
        modal.querySelectorAll('select').forEach(s => s.value = isi.pilih[s.dataset.k] ?? '');
        modal.showModal();
    }
</script>