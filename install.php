<?php
/**
 * 故宫博物院仿站 - 一键安装脚本
 * 自动创建数据库、数据表、插入示例数据
 * 安装完成后请删除此文件
 */

session_start();

// ========== 配置区 ==========
$db_host    = 'localhost';
$db_user    = 'root';
$db_pass    = '';           // 如果你的MySQL有密码，改这里
$db_name    = 'dpm_db';
$db_charset = 'utf8mb4';
// ============================

$step    = $_GET['step'] ?? '1';
$message = '';
$success = false;

// 如果提交了自定义配置
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === '2') {
    $db_host = trim($_POST['db_host'] ?? 'localhost');
    $db_user = trim($_POST['db_user'] ?? 'root');
    $db_pass = trim($_POST['db_pass'] ?? '');
    $db_name = trim($_POST['db_name'] ?? 'dpm_db');

    try {
        // 1. 先连接MySQL（不指定数据库）
        $pdo = new PDO("mysql:host=$db_host;charset=$db_charset", $db_user, $db_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        // 2. 创建数据库
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$db_name`");

        // 3. 创建用户表
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `users` (
                `id`         INT(11) NOT NULL AUTO_INCREMENT,
                `username`   VARCHAR(50)  NOT NULL UNIQUE COMMENT '用户名',
                `password`   VARCHAR(255) NOT NULL        COMMENT '密码（md5）',
                `email`      VARCHAR(100) NOT NULL DEFAULT '' COMMENT '邮箱',
                `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '注册时间',
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表'
        ");

        // 4. 创建藏品表
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `exhibits` (
                `id`          INT(11)      NOT NULL AUTO_INCREMENT,
                `title`       VARCHAR(200) NOT NULL            COMMENT '标题',
                `category`    VARCHAR(50)  NOT NULL DEFAULT '藏品' COMMENT '分类',
                `image`       VARCHAR(255) NOT NULL DEFAULT '' COMMENT '图片路径',
                `summary`     TEXT                             COMMENT '摘要',
                `content`     LONGTEXT                         COMMENT '详细内容',
                `is_featured` TINYINT(1)   NOT NULL DEFAULT 1  COMMENT '是否首页推荐',
                `sort_order`  INT(11)      NOT NULL DEFAULT 0  COMMENT '排序权重',
                `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='藏品展览表'
        ");

        // 5. 插入默认管理员（如果不存在）
        $check = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($check == 0) {
            $pdo->exec("INSERT INTO `users` (`username`, `password`, `email`, `created_at`) VALUES ('admin', MD5('admin123'), 'admin@dpm.org.cn', NOW())");
        }

        // 6. 插入示例数据（如果为空）
        $checkEx = $pdo->query("SELECT COUNT(*) FROM exhibits")->fetchColumn();
        if ($checkEx == 0) {
            $pdo->exec("
                INSERT INTO `exhibits` (`title`, `category`, `image`, `summary`, `content`, `is_featured`, `sort_order`) VALUES
                ('清乾隆款珐琅彩芙蓉山雉图碗', '藏品', '', '此碗为清乾隆年间御窑厂烧制，以珐琅彩绘芙蓉花与山雉，色彩富丽堂皇。', '<p>清乾隆款珐琅彩芙蓉山雉图碗，高6.8厘米，口径16.4厘米。珐琅彩瓷器是清代宫廷专用瓷器，工艺复杂。</p>', 1, 100),
                ('《清明上河图》（院藏摹本）', '藏品', '', '北宋张择端所绘描绘汴京繁华景象，是中国十大传世名画之一。', '<p>此图描绘了北宋都城汴京清明时节的繁华景象。</p>', 1, 90),
                ('紫禁城建成600年特展', '展览', '', '2020年紫禁城迎来建成600年。故宫博物院举办系列纪念展览。', '<p>展览分为三个单元，展出文物逾千件。</p>', 1, 80),
                ('宋汝窑天青釉弦纹樽', '藏品', '', '汝窑为宋代五大名窑之首，天青色釉温润如玉。', '<p>樽直口，深腹，平底，通体施天青色釉。</p>', 1, 70),
                ('故宫文创——\"朕知道了\"胶带', '文创', '', '故宫文创以宫廷文化为灵感，将历史元素融入现代生活用品。', '<p>故宫文创自2013年起快速发展。</p>', 1, 60),
                ('明永乐款青花海水龙纹天球瓶', '藏品', '', '永乐青花以苏麻离青料绘制，发色浓艳深沉。', '<p>瓶直口，长颈，球形腹，圈足。</p>', 1, 50)
            ");
        }

        // 7. 更新 connectSQL.php 配置
        $configContent = "<?php\n";
        $configContent .= "/**\n * 数据库连接配置（PDO）\n * 故宫博物院仿站项目\n */\n\n";
        $configContent .= "define('DB_HOST', " . var_export($db_host, true) . ");\n";
        $configContent .= "define('DB_NAME', " . var_export($db_name, true) . ");\n";
        $configContent .= "define('DB_USER', " . var_export($db_user, true) . ");\n";
        $configContent .= "define('DB_PASS', " . var_export($db_pass, true) . ");\n";
        $configContent .= "define('DB_CHARSET', 'utf8mb4');\n\n";
        $configContent .= "try {\n";
        $configContent .= "    \$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;\n";
        $configContent .= "    \$options = [\n";
        $configContent .= "        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,\n";
        $configContent .= "        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,\n";
        $configContent .= "        PDO::ATTR_EMULATE_PREPARES   => false,\n";
        $configContent .= "    ];\n";
        $configContent .= "    \$pdo = new PDO(\$dsn, DB_USER, DB_PASS, \$options);\n";
        $configContent .= "} catch (PDOException \$e) {\n";
        $configContent .= "    die('<p style=\"color:red;font-family:sans-serif;\">数据库连接失败：' . htmlspecialchars(\$e->getMessage()) . '<br>请检查 connectSQL.php 中的数据库配置，或重新运行 <a href=\"install.php\">install.php</a> 安装。</p>');\n";
        $configContent .= "}\n";
        file_put_contents(__DIR__ . '/connectSQL.php', $configContent);

        $success = true;
        $message = '✅ 安装成功！数据库和数据表已创建，示例数据已导入。';
        $step = '3';

    } catch (PDOException $e) {
        $message = '❌ 数据库连接失败：' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>安装向导 - 故宫博物院仿站</title>
  <style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family: "Microsoft YaHei", sans-serif; background: #f5f0e8; min-height:100vh; display:flex; align-items:center; justify-content:center; }
    .installer { background:#fff; width:520px; border-top:5px solid #8B0000; border-radius:6px; box-shadow:0 10px 40px rgba(0,0,0,0.12); overflow:hidden; }
    .installer-header { background:#8B0000; color:#C8A951; padding:30px; text-align:center; }
    .installer-header h1 { font-size:22px; letter-spacing:3px; margin-bottom:8px; }
    .installer-header p { font-size:13px; color:#f5e6c8; }
    .installer-body { padding:35px; }
    .step-indicator { display:flex; justify-content:center; gap:8px; margin-bottom:30px; }
    .step-dot { width:10px; height:10px; border-radius:50%; background:#ddd; }
    .step-dot.active { background:#8B0000; }
    .step-dot.done { background:#27ae60; }
    .form-group { margin-bottom:20px; }
    .form-group label { display:block; font-size:14px; color:#555; margin-bottom:6px; font-weight:500; }
    .form-group input { width:100%; padding:10px 14px; border:1px solid #ccc; border-radius:4px; font-size:14px; }
    .form-group input:focus { outline:none; border-color:#8B0000; }
    .form-group .hint { font-size:12px; color:#999; margin-top:4px; }
    .btn { display:inline-block; padding:12px 30px; background:#8B0000; color:#C8A951; border:none; border-radius:4px; font-size:15px; cursor:pointer; letter-spacing:2px; text-decoration:none; transition:background .2s; }
    .btn:hover { background:#6B0000; }
    .btn-green { background:#27ae60; color:#fff; }
    .btn-green:hover { background:#219a52; }
    .msg { padding:14px; border-radius:4px; font-size:14px; margin-bottom:20px; line-height:1.6; }
    .msg-error { background:#fde8e8; border:1px solid #f5c6c6; color:#c0392b; }
    .msg-success { background:#d5f5e3; border:1px solid #abebc6; color:#1e8449; }
    .info-box { background:#f9f6f0; border:1px solid #e0d5c0; padding:16px; border-radius:4px; margin-bottom:20px; font-size:13px; line-height:2; }
    .info-box strong { color:#8B0000; }
    .center { text-align:center; }
    h2 { color:#8B0000; margin-bottom:20px; font-size:18px; }
  </style>
</head>
<body>
<div class="installer">
  <div class="installer-header">
    <h1>故宫博物院仿站</h1>
    <p>一键安装向导</p>
  </div>
  <div class="installer-body">
    <div class="step-indicator">
      <div class="step-dot <?= $step >= 1 ? ($step > 1 ? 'done' : 'active') : '' ?>"></div>
      <div class="step-dot <?= $step >= 2 ? ($step > 2 ? 'done' : 'active') : '' ?>"></div>
      <div class="step-dot <?= $step >= 3 ? 'active' : '' ?>"></div>
    </div>

    <?php if ($step === '1'): ?>
      <h2>📋 安装前检查</h2>
      <div class="info-box">
        <strong>运行环境要求：</strong><br>
        ✅ PHP 7.4 或更高版本<br>
        ✅ MySQL 5.7 或更高版本<br>
        ✅ PHP PDO 扩展已启用<br>
        ✅ PHP GD 扩展已启用（验证码需要）<br><br>
        <strong>推荐工具：</strong>phpStudy（小皮面板）/ XAMPP / WampServer
      </div>
      <div class="center">
        <a href="install.php?step=2" class="btn">开始安装 →</a>
      </div>

    <?php elseif ($step === '2'): ?>
      <h2>🔧 数据库配置</h2>
      <?php if ($message): ?>
        <div class="msg msg-error"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>
      <form method="POST" action="install.php?step=2">
        <div class="form-group">
          <label>MySQL 主机地址</label>
          <input type="text" name="db_host" value="localhost">
          <div class="hint">一般不用改，保持 localhost 即可</div>
        </div>
        <div class="form-group">
          <label>MySQL 用户名</label>
          <input type="text" name="db_user" value="root">
        </div>
        <div class="form-group">
          <label>MySQL 密码</label>
          <input type="text" name="db_pass" value="" placeholder="如果没有密码就留空">
          <div class="hint">phpStudy 默认密码为 root，XAMPP 默认为空</div>
        </div>
        <div class="form-group">
          <label>数据库名称</label>
          <input type="text" name="db_name" value="dpm_db">
          <div class="hint">会自动创建，不用手动建</div>
        </div>
        <div class="center">
          <button type="submit" class="btn">🚀 执行安装</button>
        </div>
      </form>

    <?php elseif ($step === '3'): ?>
      <h2>🎉 安装完成</h2>
      <div class="msg msg-success"><?= $message ?></div>
      <div class="info-box">
        <strong>默认管理员账号：</strong><br>
        用户名：<strong>admin</strong><br>
        密码：<strong>admin123</strong><br><br>
        <strong>提示：</strong>安装成功后建议删除本文件（install.php），避免被重复执行。
      </div>
      <div class="center">
        <a href="index.php" class="btn btn-green">🏠 进入首页</a>
        &nbsp;&nbsp;
        <a href="login.php" class="btn">🔐 去登录</a>
      </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
