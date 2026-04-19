<?php

define('DB_HOST', '127.0.1.28');
define('DB_NAME', 'bidvault');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', '3306');

define('SITE_NAME', 'BidVault');
define('SITE_URL',  '');          

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST, DB_PORT, DB_NAME
    );
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ]);
} catch (PDOException $e) {
    
    die('<div style="font-family:sans-serif;color:#ef4444;padding:2rem;">
         <h2>Ошибка подключения к базе данных</h2>
         <p>' . htmlspecialchars($e->getMessage()) . '</p>
         <p>Проверьте настройки в <code>config/db.php</code></p>
         </div>');
}

