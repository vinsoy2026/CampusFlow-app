<?php
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)) exit;
require __DIR__.'/../app/database.php';
try {
    $db = database();
    $rows = $db->query('SELECT name, minutes_each FROM offices ORDER BY id');
    foreach ($rows as $office) {
        echo htmlspecialchars($office['name']).' : '.(int)$office['minutes_each'].' min<br>';
    }
} catch (PDOException $error) {
    echo 'Check the database import and local connection settings.';
}
