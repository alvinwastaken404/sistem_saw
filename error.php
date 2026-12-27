<?php
// Penangan error global: detail masuk log, pengguna melihat pesan ramah
ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    $pesan = $e instanceof mysqli_sql_exception
        ? 'Database bermasalah. Pastikan MySQL berjalan dan sistem_pendukung.sql sudah diimpor.'
        : 'Permintaan tidak dapat diproses. Silakan coba lagi.';
    echo '<div style="max-width:480px;margin:60px auto;padding:24px;border:1px solid #fca5a5;border-radius:8px;background:#fef2f2;color:#991b1b;font-family:sans-serif">'
        . '<b>Terjadi kesalahan</b><p>' . $pesan . '</p><a href="javascript:history.back()">Kembali</a></div>';
});
