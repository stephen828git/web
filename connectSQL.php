<?php
/**
 * 数据库连接配置（PDO）
 * 故宫博物院仿站项目
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'dpm_db');
define('DB_USER', 'root');
define('DB_PASS', '');          // 修改为你的MySQL密码
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // 生产环境不要输出详细错误信息
    die('<p style="color:red;font-family:sans-serif;">数据库连接失败：' . htmlspecialchars($e->getMessage()) . '<br>请检查 connectSQL.php 中的数据库配置。</p>');
}
