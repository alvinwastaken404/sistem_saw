<?php
require_once dirname(__DIR__) . '/auth.php';
require_login();
require_once dirname(__DIR__, 2) . '/config.php';

$db = $conn ?? $koneksi ?? null;
if (!$db instanceof mysqli) {
    die('Koneksi mysqli tidak ditemukan. Cek config.php.');
}

$self = $_SERVER['PHP_SELF'];
$error = '';
$form = ['id' => 0, 'nama' => '', 'username' => '', 'alamat' => '', 'jabatan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();

    $action = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'hapus') {
        if ($id === (int) $_SESSION['user_id']) {
            $error = 'Akun yang sedang digunakan tidak dapat dihapus.';
        } else {
            $stmt = $db->prepare('DELETE FROM `user` WHERE id_user = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
        }
    } else {
        $nama = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $jabatan = trim($_POST['jabatan'] ?? '');
        $password = $_POST['password'] ?? '';
        $form = ['id' => $id, 'nama' => $nama, 'username' => $username, 'alamat' => $alamat, 'jabatan' => $jabatan];

        if ($nama === '' || $username === '' || $alamat === '' || $jabatan === '') {
            $error = 'Nama, username, alamat, dan jabatan wajib diisi.';
        } elseif ($id === 0 && strlen($password) < 8) {
            $error = 'Kata sandi untuk akun baru minimal 8 karakter.';
        } elseif ($password !== '' && strlen($password) < 8) {
            $error = 'Kata sandi minimal 8 karakter.';
        } else {
            $check = $db->prepare('SELECT id_user FROM `user` WHERE username = ? AND id_user <> ?');
            $check->bind_param('si', $username, $id);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $error = 'Username sudah digunakan. Pilih username lain.';
            } elseif ($id > 0 && $password !== '') {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare('UPDATE `user` SET nama = ?, username = ?, alamat = ?, jabatan = ?, password_hash = ? WHERE id_user = ?');
                $stmt->bind_param('sssssi', $nama, $username, $alamat, $jabatan, $passwordHash, $id);
                $stmt->execute();
            } elseif ($id > 0) {
                $stmt = $db->prepare('UPDATE `user` SET nama = ?, username = ?, alamat = ?, jabatan = ? WHERE id_user = ?');
                $stmt->bind_param('ssssi', $nama, $username, $alamat, $jabatan, $id);
                $stmt->execute();
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare('INSERT INTO `user` (nama, username, alamat, jabatan, password_hash) VALUES (?, ?, ?, ?, ?)');
                $stmt->bind_param('sssss', $nama, $username, $alamat, $jabatan, $passwordHash);
                $stmt->execute();
            }
        }
    }

    if ($error === '') {
        header('Location: ' . $self);
        exit;
    }
}

$data = $db->query('SELECT id_user, nama, username, alamat, jabatan FROM `user` ORDER BY id_user');
$token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
include '../template/sidebar.php';
?>

<div class="w-full flex flex-col h-screen overflow-y-auto">
    <?php include '../template/navbar.php'; ?>

    <main class="w-full flex-grow p-6">
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-sm font-bold uppercase tracking-wider text-blue-600">Manajemen</p>
                <h1 class="mt-1 text-3xl font-bold text-gray-800">Data Pengguna</h1>
                <p class="mt-2 text-gray-500">Kelola akun yang dapat masuk ke sistem.</p>
            </div>
            <button type="button" onclick="bukaForm()"
                class="rounded-lg bg-blue-600 px-4 py-2 font-bold text-white shadow transition hover:bg-blue-700">
                <i class="fas fa-user-plus mr-2"></i>Tambah Pengguna
            </button>
        </div>

        <section class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
            <?php if ($error !== ''): ?>
                <div class="m-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-blue-600 text-left text-white">
                            <th class="whitespace-nowrap px-4 py-3">No</th>
                            <th class="whitespace-nowrap px-4 py-3">Nama</th>
                            <th class="whitespace-nowrap px-4 py-3">Username</th>
                            <th class="whitespace-nowrap px-4 py-3">Alamat</th>
                            <th class="whitespace-nowrap px-4 py-3">Jabatan</th>
                            <th class="whitespace-nowrap px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($data->num_rows === 0): ?>
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Belum ada data pengguna.</td></tr>
                        <?php endif; ?>
                        <?php $no = 1; while ($user = $data->fetch_assoc()): ?>
                            <tr class="border-b last:border-0 hover:bg-gray-50">
                                <td class="px-4 py-3 text-gray-500"><?= $no++ ?></td>
                                <td class="px-4 py-3 font-semibold text-gray-800"><?= htmlspecialchars($user['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3">
                                    <?php if ($user['username']): ?>
                                        <span class="rounded-full bg-blue-50 px-3 py-1 text-blue-700"><?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php else: ?>
                                        <span class="text-gray-400">Belum diatur</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars($user['alamat'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars($user['jabatan'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <button type="button"
                                        data-user="<?= htmlspecialchars(json_encode($user, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>"
                                        onclick="bukaForm(JSON.parse(this.dataset.user))"
                                        class="rounded bg-yellow-500 px-3 py-1 font-semibold text-white hover:bg-yellow-600">Edit</button>
                                    <?php if ((int) $user['id_user'] !== (int) $_SESSION['user_id']): ?>
                                        <form method="post" class="inline" onsubmit="return confirm('Hapus pengguna ini?')">
                                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int) $user['id_user'] ?>">
                                            <button type="submit" class="rounded bg-red-600 px-3 py-1 font-semibold text-white hover:bg-red-700">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<dialog id="userModal" class="m-auto w-11/12 max-w-xl rounded-xl p-0 shadow-2xl">
    <form method="post">
        <div class="flex items-center justify-between border-b px-6 py-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-blue-600">Akun sistem</p>
                <h2 id="modalTitle" class="mt-1 text-xl font-bold text-gray-800"></h2>
            </div>
            <button type="button" onclick="userModal.close()" aria-label="Tutup" class="text-2xl text-gray-500 hover:text-gray-800">&times;</button>
        </div>
        <div class="space-y-4 p-6">
            <input type="hidden" name="csrf_token" value="<?= $token ?>">
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id" id="userId" value="<?= (int) $form['id'] ?>">
            <div>
                <label for="nama" class="mb-1 block text-sm font-bold text-gray-700">Nama</label>
                <input id="nama" name="nama" type="text" maxlength="100" required value="<?= htmlspecialchars($form['nama'], ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none">
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="username" class="mb-1 block text-sm font-bold text-gray-700">Username</label>
                    <input id="username" name="username" type="text" maxlength="50" required value="<?= htmlspecialchars($form['username'], ENT_QUOTES, 'UTF-8') ?>"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none">
                </div>
                <div>
                    <label for="password" class="mb-1 block text-sm font-bold text-gray-700">Kata sandi</label>
                    <input id="password" name="password" type="password" minlength="8" autocomplete="new-password"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none">
                    <p class="mt-1 text-xs text-gray-500">Minimal 8 karakter. Kosongkan saat edit jika tidak ingin mengubah.</p>
                </div>
            </div>
            <div>
                <label for="alamat" class="mb-1 block text-sm font-bold text-gray-700">Alamat</label>
                <input id="alamat" name="alamat" type="text" maxlength="100" required value="<?= htmlspecialchars($form['alamat'], ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none">
            </div>
            <div>
                <label for="jabatan" class="mb-1 block text-sm font-bold text-gray-700">Jabatan</label>
                <input id="jabatan" name="jabatan" type="text" maxlength="50" required value="<?= htmlspecialchars($form['jabatan'], ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none">
            </div>
        </div>
        <div class="flex justify-end gap-3 border-t bg-gray-50 px-6 py-4">
            <button type="button" onclick="userModal.close()" class="rounded-lg border px-4 py-2 text-gray-700 hover:bg-gray-100">Batal</button>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 font-bold text-white hover:bg-blue-700">Simpan Pengguna</button>
        </div>
    </form>
</dialog>

<script>
    const userModal = document.getElementById('userModal');

    function bukaForm(user) {
        const record = user || {id: 0, nama: '', username: '', alamat: '', jabatan: ''};
        document.getElementById('userId').value = record.id_user || record.id || 0;
        document.getElementById('nama').value = record.nama || '';
        document.getElementById('username').value = record.username || '';
        document.getElementById('alamat').value = record.alamat || '';
        document.getElementById('jabatan').value = record.jabatan || '';
        document.getElementById('password').value = '';
        document.getElementById('modalTitle').textContent = record.id_user || record.id ? 'Edit Pengguna' : 'Tambah Pengguna';
        userModal.showModal();
    }

    <?php if ($error !== ''): ?>
    window.addEventListener('DOMContentLoaded', function () {
        userModal.showModal();
    });
    <?php endif; ?>
</script>
