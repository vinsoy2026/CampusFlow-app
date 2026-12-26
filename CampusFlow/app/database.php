<?php
// Defaults for a fresh, local XAMPP installation. Keep overrides out of Git.
function database(): PDO {
    $settings = [
        'host' => '127.0.0.1', 'port' => 3306, 'name' => 'campusflow_demo',
        'user' => 'root', 'password' => ''
    ];
    if (is_file(__DIR__.'/local.php')) {
        $settings = array_replace($settings, require __DIR__.'/local.php');
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $settings['host'], $settings['port'], $settings['name']);
    $db = new PDO($dsn, $settings['user'], $settings['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    $db->exec("SET time_zone = '+08:00'");
    return $db;
}
