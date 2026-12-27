<?php
require_once __DIR__ . '/dashboard/auth.php';
require_once __DIR__ . '/config.php';
start_app_session();

$db = $conn ?? $koneksi ?? null;
if (!$db instanceof mysqli) {
    die('Koneksi mysqli tidak ditemukan. Cek config.php.');
}

$hasUsernameColumn = $db->query("SHOW COLUMNS FROM `user` LIKE 'username'")->num_rows > 0;
$hasPasswordColumn = $db->query("SHOW COLUMNS FROM `user` LIKE 'password_hash'")->num_rows > 0;
$schemaReady = $hasUsernameColumn && $hasPasswordColumn;

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . app_base_url() . '/dashboard/dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();

    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!$schemaReady) {
        $error = 'Database belum disiapkan untuk login. Jalankan migrasi database terlebih dahulu.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan kata sandi wajib diisi.';
    } else {
        $stmt = $db->prepare('SELECT id_user, nama, password_hash FROM `user` WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && !empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id_user'];
            $_SESSION['user_name'] = $user['nama'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: ' . app_base_url() . '/dashboard/dashboard.php');
            exit;
        }

        $error = 'Username atau kata sandi tidak sesuai.';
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
    <title>Masuk | Sistem Pendukung Keputusan SAW</title>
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
                    <h1 class="text-3xl font-bold leading-tight md:text-4xl">Simple Additive Weighting</h1>
                    <p class="mt-4 max-w-sm text-blue-100">Kelola alternatif, kriteria, dan hasil perhitungan dalam satu panel yang mudah digunakan.</p>
                </div>
                <div class="relative mt-12 flex items-center text-sm text-blue-100">
                    <span class="mr-3 h-1 w-10 rounded bg-yellow-400"></span>
                    Ponpes Hamalatul Quran
                </div>
            </section>

            <section class="flex items-center p-8 md:p-12">
                <div class="w-full max-w-md mx-auto">
                    <p class="text-sm font-bold uppercase tracking-wider text-blue-600">Selamat datang</p>
                    <h2 class="mt-2 text-3xl font-bold text-gray-800">Masuk ke akun Anda</h2>
                    <p class="mt-2 text-gray-500">Masukkan username dan kata sandi untuk melanjutkan.</p>

                    <?php if (!$schemaReady): ?>
                        <div class="mt-6 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-4 text-sm text-yellow-900" role="alert">
                            <p class="font-bold"><i class="fas fa-exclamation-triangle mr-2"></i>Database belum siap untuk login.</p>
                            <p class="mt-2">Buka phpMyAdmin, pilih database <code>sistem_pendukung</code>, lalu jalankan isi file <code>migrations/add-user-login.sql</code>.</p>
                            <p class="mt-2">Setelah itu, tambahkan username dan password hash pada akun pengguna yang akan digunakan untuk masuk.</p>
                        </div>
                    <?php elseif ($error !== ''): ?>
                        <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                            <i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php elseif (($_GET['logout'] ?? '') === 'success'): ?>
                        <div class="mt-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700" role="status">
                            Anda berhasil keluar dari sistem.
                        </div>
                    <?php elseif (($_GET['registered'] ?? '') === 'success'): ?>
                        <div class="mt-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700" role="status">
                            Registrasi berhasil. Silakan masuk dengan akun baru Anda.
                        </div>
                    <?php endif; ?>

                    <?php if ($schemaReady): ?>
                    <form method="post" class="mt-6 space-y-5">
                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                        <div>
                            <label for="username" class="mb-2 block text-sm font-bold text-gray-700">Username</label>
                            <div class="relative">
                                <i class="fas fa-user absolute left-3 top-3 text-gray-400"></i>
                                <input id="username" name="username" type="text" required autocomplete="username"
                                    value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                                    class="w-full rounded-lg border border-gray-300 py-3 pl-10 pr-4 text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            </div>
                        </div>
                        <div>
                            <label for="password" class="mb-2 block text-sm font-bold text-gray-700">Kata sandi</label>
                            <div class="relative">
                                <i class="fas fa-lock absolute left-3 top-3 text-gray-400"></i>
                                <input id="password" name="password" type="password" required autocomplete="current-password"
                                    class="w-full rounded-lg border border-gray-300 py-3 pl-10 pr-4 text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            </div>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-3 font-bold text-white shadow transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-2">
                            Masuk <i class="fas fa-arrow-right ml-2"></i>
                        </button>
                    </form>
                    <p class="mt-6 text-center text-sm text-gray-500">
                        Belum punya akun?
                        <a href="<?= $baseUrl ?>/register.php" class="font-bold text-blue-600 hover:text-blue-700">Daftar sekarang</a>
                    </p>
                    <?php endif; ?>
                    <p class="mt-8 text-center text-xs text-gray-400">© <?= date('Y') ?> Sistem Pendukung Keputusan SAW</p>
                </div>
            </section>
        </div>
    </main>
</body>
</html>