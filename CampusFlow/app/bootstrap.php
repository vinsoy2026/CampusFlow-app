<?php
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('CampusFlow is a local teaching demo.');
}
require_once __DIR__.'/database.php';
require_once __DIR__.'/QueueService.php';
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
session_name('campusflow_demo');
session_start(['cookie_httponly'=>true, 'cookie_samesite'=>'Lax']);
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
$_SESSION['token'] ??= bin2hex(random_bytes(24));
function h(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function tokenField(): string {
    return '<input type="hidden" name="token" value="'.h($_SESSION['token']).'">';
}
function redirectTo(string $target): never {
    header('Location: '.$target, true, 303);
    exit;
}
if ($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['token'], (string)($_POST['token'] ?? ''))) {
    http_response_code(403);
    exit('Session changed. Reload the original page and try again.');
}
set_exception_handler(function (Throwable $error) {
    error_log('CampusFlow: '.$error->getMessage());
    http_response_code(500);
    echo 'CampusFlow could not load. Check MySQL, import sql/campusflow.sql and verify app/database.php. See the Apache error log for details.';
});
$db = database();
$queue = new QueueService($db);
