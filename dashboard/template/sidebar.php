
<?php
require_once __DIR__ . '/../auth.php';
require_login();

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$dashboardMarker = '/dashboard/';
$dashboardMarkerPosition = strpos($scriptName, $dashboardMarker);
$dashboardBase = $dashboardMarkerPosition === false
    ? rtrim(dirname($scriptName), '/')
    : substr($scriptName, 0, $dashboardMarkerPosition + strlen('/dashboard'));
$dashboardBaseUrl = htmlspecialchars($dashboardBase, ENT_QUOTES, 'UTF-8');
$appBaseUrl = htmlspecialchars(
    $dashboardMarkerPosition === false
        ? rtrim(dirname($scriptName), '/')
        : substr($scriptName, 0, $dashboardMarkerPosition),
    ENT_QUOTES,
    'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistem Pendukung Keputusan SAW</title>
    <meta name="author" content="Converted">
    <!-- Tailwind -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css?family=Karla:400,700&display=swap');
        .font-family-karla { font-family: Karla, sans-serif; }
        .bg-sidebar { background: #3d68ff; }
        .cta-btn { color: #3d68ff; }
        .upgrade-btn { background: #1947ee; }
        .upgrade-btn:hover { background: #0038fd; }
        .active-nav-link { background: #1947ee; }
        .nav-item:hover { background: #1947ee; }
        .account-link:hover { background: #3d68ff; }
        /* small customizations */
        .card-number { font-size: 1.875rem; font-weight: 700; }
    </style>
    <!-- Font Awesome -->
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/js/all.min.js"></script>
    <!-- AlpineJS -->
    <script defer src="https://cdn.jsdelivr.net/gh/alpinejs/alpine@v2.x.x/dist/alpine.min.js"></script>
    <!-- ChartJS (2.9.3 like template) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.9.3/Chart.min.js"></script>
</head>
<body class="bg-gray-100 font-family-karla flex">



<!-- Sidebar Keuangan RT (Tailwind Version) -->
<aside class="relative bg-sidebar h-screen w-64 hidden sm:block shadow-xl">
    <div class="p-6">
        <a href="<?= $dashboardBaseUrl ?>/dashboard.php" class="text-white text-2xl font-semibold uppercase hover:text-gray-300 flex items-center gap-2">
            <img src="<?= $appBaseUrl ?>/src/logo.png" alt="Logo" class="w-8 h-8 object-contain">
            <span>Simple Additive Weighting</span>
        </a>
    </div>

    <nav class="text-white text-base font-semibold pt-3">

        <!-- Dashboard -->
        <a href="<?= $dashboardBaseUrl ?>/dashboard.php"
           class="flex items-center text-white opacity-90 hover:opacity-100 py-4 pl-6 nav-item">
            <i class="fas fa-home mr-3"></i>
            Dashboard
        </a>

        <!-- Pemasukan -->
        <a href="<?= $dashboardBaseUrl ?>/alternatif/alternatif.php"
           class="flex items-center text-white opacity-90 hover:opacity-100 py-4 pl-6 nav-item">
            <i class="fas fa-plus mr-3"></i>
            Alternatif
        </a>

        <!-- Pengeluaran -->
        <a href="<?= $dashboardBaseUrl ?>/kriteria/kriteria.php"
           class="flex items-center text-white opacity-90 hover:opacity-100 py-4 pl-6 nav-item">
            <i class="fas fa-minus mr-3"></i>
            Kriteria
        </a>

        <!-- Pengeluaran -->
        <a href="<?= $dashboardBaseUrl ?>/sub-kriteria/sub-kriteria.php"
           class="flex items-center text-white opacity-90 hover:opacity-100 py-4 pl-6 nav-item">
            <i class="fas fa-minus mr-3"></i>
            Sub Kriteria
        </a>
        <!-- Saldo Kas -->
        <a href="<?= $dashboardBaseUrl ?>/penilaian/penilaian.php"
           class="flex items-center text-white opacity-90 hover:opacity-100 py-4 pl-6 nav-item">
            <i class="fas fa-table mr-3"></i>
            Penilaian
        </a>
        <a href="<?= $dashboardBaseUrl ?>/impor/impor.php"
           class="flex items-center text-white opacity-90 hover:opacity-100 py-4 pl-6 nav-item">
            <i class="fas fa-upload mr-3"></i>
            Kirim Data
        </a>
        <!-- Perhitungan -->
        <a href="<?= $dashboardBaseUrl ?>/perhitungan/perhitungan.php"
           class="flex items-center text-white opacity-90 hover:opacity-100 py-4 pl-6 nav-item">
            <i class="fas fa-calculator mr-3"></i>
            Perhitungan
        </a>
        <!-- Hasil Perhitungan -->
        <a href="<?= $dashboardBaseUrl ?>/hasil/hasil_akhir.php"
           class="flex items-center text-white opacity-90 hover:opacity-100 py-4 pl-6 nav-item">
            <i class="fas fa-chart-bar mr-3"></i>
            Hasil Akhir
        </a>
        <a href="<?= $dashboardBaseUrl ?>/user/user.php"
           class="flex items-center text-white opacity-90 hover:opacity-100 py-4 pl-6 nav-item">
            <i class="fas fa-users mr-3"></i>
            Pengguna
        </a>

    </nav>

    <!-- Logout -->
    <form method="post" action="<?= $appBaseUrl ?>/dashboard/logout.php" class="absolute bottom-0 w-full">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" class="w-full upgrade-btn active-nav-link flex items-center justify-center py-4 text-white" onclick="return confirm('Keluar dari sistem?')">
            <i class="fas fa-sign-out-alt mr-3"></i>Logout
        </button>
    </form>
</aside>
