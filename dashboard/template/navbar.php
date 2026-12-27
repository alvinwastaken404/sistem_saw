<div class="bg-blue-50 text-blue-800 px-6 py-2 text-sm">Proyek aktif: <b><?= htmlspecialchars($_SESSION['nama_proyek'] ?? '-') ?></b></div>
<!-- Desktop Header -->
        <header class="w-full items-center bg-white py-2 px-6 hidden sm:flex">
            <div class="w-1/2">
                <p class="text-sm font-semibold text-gray-500">Panel Admin</p>
            </div>
            <div x-data="{ isOpen: false }" class="relative w-1/2 flex justify-end">
                <button type="button" @click="isOpen = !isOpen" class="flex items-center rounded-lg px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-user-circle mr-2 text-blue-600"></i>
                    <?= htmlspecialchars($_SESSION['user_name'] ?? 'Pengguna', ENT_QUOTES, 'UTF-8') ?>
                    <i class="fas fa-chevron-down ml-2 text-xs"></i>
                </button>
                <div x-show="isOpen" @click.away="isOpen = false" class="absolute right-0 z-20 mt-12 w-48 rounded-lg bg-white py-2 shadow-lg">
                    <a href="<?= $dashboardBaseUrl ?>/user/user.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Kelola Pengguna</a>
                    <form method="post" action="<?= $appBaseUrl ?>/dashboard/logout.php">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" onclick="return confirm('Keluar dari sistem?')" class="block w-full px-4 py-2 text-left text-gray-700 hover:bg-gray-100">Logout</button>
                    </form>
                </div>
            </div>
        </header>


        <!-- Mobile Header & Nav -->
        <header x-data="{ isOpen: false }" class="w-full bg-sidebar py-5 px-6 sm:hidden">
            <div class="flex items-center justify-between">
                <a href="<?= $dashboardBaseUrl ?>/dashboard.php" class="text-white text-2xl font-semibold uppercase hover:text-gray-300 flex items-center gap-2">
                    <img src="<?= $appBaseUrl ?>/src/logo.png" alt="Logo" class="w-8 h-8 object-contain">
                    <span>Simple Additive Weighting</span>
                </a>
                <button @click="isOpen = !isOpen" class="text-white text-3xl focus:outline-none">
                    <i x-show="!isOpen" class="fas fa-bars"></i>
                    <i x-show="isOpen" class="fas fa-times"></i>
                </button>
            </div>

            <!-- Dropdown Nav -->
            <nav :class="isOpen ? 'flex': 'hidden'" class="flex flex-col pt-4">
                <a href="<?= $dashboardBaseUrl ?>/dashboard.php" class="flex items-center active-nav-link text-white py-2 pl-4 nav-item">
                    <i class="fas fa-tachometer-alt mr-3"></i>
                    Dashboard
                </a>
                <a href="<?= $dashboardBaseUrl ?>/alternatif/alternatif.php" class="flex items-center text-white opacity-90 hover:opacity-100 py-2 pl-4 nav-item">
                    <i class="fas fa-newspaper mr-3"></i>
                    Alternatif
                </a>
                <a href="<?= $dashboardBaseUrl ?>/kriteria/kriteria.php" class="flex items-center text-white opacity-90 hover:opacity-100 py-2 pl-4 nav-item">
                    <i class="fas fa-tasks mr-3"></i>
                    Kriteria
                </a>
                <a href="<?= $dashboardBaseUrl ?>/sub-kriteria/sub-kriteria.php" class="flex items-center text-white opacity-90 hover:opacity-100 py-2 pl-4 nav-item">
                    <i class="fas fa-list mr-3"></i>
                    Sub Kriteria
                </a>
                <a href="<?= $dashboardBaseUrl ?>/penilaian/penilaian.php" class="flex items-center text-white opacity-90 hover:opacity-100 py-2 pl-4 nav-item">
                    <i class="fas fa-calendar mr-3"></i>
                    Penilaian
                </a>
                <a href="<?= $dashboardBaseUrl ?>/impor/impor.php" class="flex items-center text-white py-2 pl-4 nav-item"><i class="fas fa-upload mr-3"></i>Kirim Data</a>
                <a href="<?= $dashboardBaseUrl ?>/perhitungan/perhitungan.php" class="flex items-center text-white opacity-90 hover:opacity-100 py-2 pl-4 nav-item">
                    <i class="fas fa-cog mr-3"></i>
                    Perhitungan
                </a>
                <a href="<?= $dashboardBaseUrl ?>/hasil/hasil_akhir.php" class="flex items-center text-white opacity-90 hover:opacity-100 py-2 pl-4 nav-item">
                    <i class="fas fa-cog mr-3"></i>
                    Hasil Perhitungan
                </a>
                <a href="<?= $dashboardBaseUrl ?>/user/user.php" class="flex items-center text-white opacity-90 hover:opacity-100 py-2 pl-4 nav-item">
                    <i class="fas fa-users mr-3"></i>
                    Pengguna
                </a>
                <form method="post" action="<?= $appBaseUrl ?>/dashboard/logout.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" onclick="return confirm('Keluar dari sistem?')" class="flex w-full items-center py-2 pl-4 text-left text-white opacity-90 hover:opacity-100 nav-item">
                        <i class="fas fa-sign-out-alt mr-3"></i>Logout
                    </button>
                </form>
            </nav>
        </header>