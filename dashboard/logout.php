<?php
require_once __DIR__ . '/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

require_csrf_token();

$_SESSION = [];
session_destroy();

header('Location: ' . app_base_url() . '/index.php?logout=success');
exit;
