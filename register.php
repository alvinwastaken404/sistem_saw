<?php
require_once __DIR__ . '/dashboard/auth.php';
require_once __DIR__ . '/config.php';
start_app_session();

$db = $conn ?? $koneksi ?? null;
if (!$db instanceof mysqli) {
    die('Koneksi mysqli tidak ditemukan. Cek config.php.');
}

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . app_base_url() . '/dashboard/dashboard.php');
    exit;
}

$hasUsernameColumn = $db->query("SHOW COLUMNS FROM `user` LIKE 'username'")->num_rows > 0;
$hasPasswordColumn = $db->query("SHOW COLUMNS FROM `user` LIKE 'password_hash'")->num_rows > 0;
$schemaReady = $hasUsernameColumn && $hasPasswordColumn;
$error = '';
$form = ['nama' => '', 'username' => '', 'alamat' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();

    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';
    $form = ['nama' => $nama, 'username' => $username, 'alamat' => $alamat];

    if (!$schemaReady) {
        $error = 'Database belum disiapkan untuk registrasi. Jalankan migrasi database terlebih dahulu.';
    } elseif ($nama === '' || $username === '' || $alamat === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (strlen($nama) > 100 || strlen($alamat) > 100) {
        $error = 'Nama dan alamat maksimal 100 karakter.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        $error = 'Username harus 3-50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Kata sandi harus terdiri dari 8-72 byte.';
    } elseif ($password !== $passwordConfirmation) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $db->prepare('INSERT INTO `user` (nama, username, password_hash, alamat, jabatan) VALUES (?, ?, ?, ?, ?)');
            $jabatan = 'Pengguna';
            $stmt->bind_param('sssss', $nama, $username, $passwordHash, $alamat, $jabatan);
            $stmt->execute();

            header('Location: ' . app_base_url() . '/index.php?registered=success');
            exit;
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1062) {
                $error = 'Username sudah digunakan. Pilih username lain.';
            } else {
                throw $exception;
            }
        }
    }
}

$baseUrl = htmlspecialchars(app_base_url(), ENT_QUOTES, 'UTF-8');
$token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar | Sistem Pendukung Keputusan SAW</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css?family=Karla:400,700&display=swap');
        body { font-family: Karla, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gray-100">
    <main class="min-h-screen flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-5xl overflow-hidden rounded-2xl bg-white shadow-xl md:grid md:grid-cols-2">
            <section class="relative flex flex-col justify-between overflow-hidden bg-blue-700 p-8 text-white md:p-12">
                <div class="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-blue-600 opacity-60"></div>
                <div class="relative">
                    <img src="<?= $baseUrl ?>/src/logo.png" alt="Logo" class="mb-8 h-16 w-16 rounded-xl bg-white p-2 object-contain">
                    <p class="mb-3 text-sm font-bold uppercase tracking-widest text-yellow-300">Sistem Pendukung Keputusan</p>
                    <h1 class="text-3xl font-bold leading-tight md:text-4xl">Buat Akun SAW</h1>
                    <p class="mt-4 max-w-sm text-blue-100">Daftar untuk mulai mengelola alternatif, kriteria, dan penilaian.</p>
                </div>
                <div class="relative mt-12 flex items-center text-sm text-blue-100">
                    <span class="mr-3 h-1 w-10 rounded bg-yellow-400"></span>
                    Ponpes Hamalatul Quran
                </div>
            </section>

            <section class="flex items-center p-8 md:p-12">
                <div class="w-full max-w-md mx-auto">
                    <p class="text-sm font-bold uppercase tracking-wider text-blue-600">Registrasi</p>
                    <h2 class="mt-2 text-3xl font-bold text-gray-800">Buat akun baru</h2>
                    <p class="mt-2 text-gray-500">Lengkapi data di bawah untuk mendaftar.</p>

                    <?php if (!$schemaReady): ?>
                        <div class="mt-6 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-4 text-sm text-yellow-900" role="alert">
                            <p class="font-bold"><i class="fas fa-exclamation-triangle mr-2"></i>Database belum siap untuk registrasi.</p>
                            <p class="mt-2">Jalankan isi file <code>migrations/add-user-login.sql</code> pada database <code>sistem_pendukung</code>.</p>
                        </div>
                    <?php else: ?>
                        <?php if ($error !== ''): ?>
                            <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                                <i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" class="mt-6 space-y-4">
                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                            <div>
                                <label for="nama" class="mb-2 block text-sm font-bold text-gray-700">Nama lengkap</label>
                                <input id="nama" name="nama" type="text" maxlength="100" required autocomplete="name"
                                    value="<?= htmlspecialchars($form['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-3 text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            </div>
                            <div>
                                <label for="username" class="mb-2 block text-sm font-bold text-gray-700">Username</label>
                                <input id="username" name="username" type="text" minlength="3" maxlength="50" required autocomplete="username"
                                    pattern="[A-Za-z0-9_.-]{3,50}" title="3-50 karakter: huruf, angka, titik, garis bawah, atau tanda hubung"
                                    value="<?= htmlspecialchars($form['username'], ENT_QUOTES, 'UTF-8') ?>"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-3 text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                                <p class="mt-1 text-xs text-gray-500">3-50 karakter: huruf, angka, titik, _ atau -.</p>
                            </div>
                            <div>
                                <label for="alamat" class="mb-2 block text-sm font-bold text-gray-700">Alamat</label>
                                <input id="alamat" name="alamat" type="text" maxlength="100" required autocomplete="street-address"
                                    value="<?= htmlspecialchars($form['alamat'], ENT_QUOTES, 'UTF-8') ?>"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-3 text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            </div>
                            <div>
                                <label for="password" class="mb-2 block text-sm font-bold text-gray-700">Kata sandi</label>
                                <input id="password" name="password" type="password" minlength="8" maxlength="72" required autocomplete="new-password"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-3 text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                                <p class="mt-1 text-xs text-gray-500">Gunakan 8-72 karakter.</p>
                            </div>
                            <div>
                                <label for="password_confirmation" class="mb-2 block text-sm font-bold text-gray-700">Konfirmasi kata sandi</label>
                                <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" required autocomplete="new-password"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-3 text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            </div>
                            <p class="rounded-lg bg-blue-50 px-4 py-3 text-sm text-blue-800">
                                <i class="fas fa-info-circle mr-1"></i> Jabatan akun baru diatur ke “Pengguna”. Anda dapat mengubahnya langsung pada tabel database.
                            </p>
                            <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-3 font-bold text-white shadow transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-2">
                                Daftar <i class="fas fa-user-plus ml-2"></i>
                            </button>
                        </form>
                    <?php endif; ?>

                    <p class="mt-6 text-center text-sm text-gray-500">
                        Sudah punya akun?
                        <a href="<?= $baseUrl ?>/index.php" class="font-bold text-blue-600 hover:text-blue-700">Masuk</a>
                    </p>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
