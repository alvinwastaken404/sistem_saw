<?php
function app_base_url(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dashboardMarker = '/dashboard/';
    $markerPosition = strpos($scriptName, $dashboardMarker);

    return $markerPosition === false
        ? rtrim(dirname($scriptName), '/')
        : substr($scriptName, 0, $markerPosition);
}

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function csrf_token(): string
{
    start_app_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function valid_csrf_token($token): bool
{
    start_app_session();

    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf_token(): void
{
    if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }
}

function require_login(): void
{
    start_app_session();

    if (empty($_SESSION['user_id'])) {
        header('Location: ' . app_base_url() . '/index.php');
        exit;
    }
}

function proyek_aktif(mysqli $db): int
{
    start_app_session();
    $id = (int) ($_SESSION['id_proyek'] ?? 0);
    $p = $db->query("SELECT * FROM proyek WHERE id_proyek = $id")->fetch_assoc()
        ?: $db->query('SELECT * FROM proyek ORDER BY id_proyek DESC LIMIT 1')->fetch_assoc();
    if (!$p) {
        $db->query("INSERT INTO proyek (nama) VALUES ('Proyek 1')");
        $p = ['id_proyek' => $db->insert_id, 'nama' => 'Proyek 1'];
    }
    $_SESSION['nama_proyek'] = $p['nama'];
    return $_SESSION['id_proyek'] = (int) $p['id_proyek'];
}
