<?php
/**
 * 故宫博物院仿站 - 首页管理后台
 * 功能：增删改查 exhibits 表，控制首页展示内容
 * 需要登录才能访问
 */

session_start();
require_once 'connectSQL.php';

// 权限检查：未登录跳转登录页
if (!isset($_SESSION['user'])) {
    header('Location: login.php?redirect=admin.php');
    exit;
}

$loginUser = $_SESSION['user'];
$msg       = '';
$msgType   = '';

// ===================== 处理POST操作 =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 新增
    if ($action === 'add') {
        $title      = trim($_POST['title']      ?? '');
        $category   = trim($_POST['category']   ?? '藏品');
        $image      = trim($_POST['image']      ?? '');
        $summary    = trim($_POST['summary']    ?? '');
        $content    = trim($_POST['content']    ?? '');
        $isFeatured = isset($_POST['is_featured']) ? (int)$_POST['is_featured'] : 0;
        $sortOrder  = (int)($_POST['sort_order'] ?? 0);

        if ($title === '') {
            $msg = '标题不能为空！';
            $msgType = 'error';
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO exhibits (title, category, image, summary, content, is_featured, sort_order, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
            );
            $stmt->execute([$title, $category, $image, $summary, $content, $isFeatured, $sortOrder]);
            $msg = '新增成功！';
            $msgType = 'success';
        }
    }

    // 编辑
    elseif ($action === 'edit') {
        $id         = (int)($_POST['id'] ?? 0);
        $title      = trim($_POST['title']      ?? '');
        $category   = trim($_POST['category']   ?? '藏品');
        $image      = trim($_POST['image']      ?? '');
        $summary    = trim($_POST['summary']    ?? '');
        $content    = trim($_POST['content']    ?? '');
        $isFeatured = (int)($_POST['is_featured'] ?? 0);
        $sortOrder  = (int)($_POST['sort_order'] ?? 0);

        if ($id <= 0 || $title === '') {
            $msg = 'ID或标题无效！';
            $msgType = 'error';
        } else {
            $stmt = $pdo->prepare(
                "UPDATE exhibits SET title=?, category=?, image=?, summary=?, content=?, is_featured=?, sort_order=?, updated_at=NOW()
                 WHERE id=?"
            );
            $stmt->execute([$title, $category, $image, $summary, $content, $isFeatured, $sortOrder, $id]);
            $msg = '修改成功！';
            $msgType = 'success';
        }
    }

    // 删除
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM exhibits WHERE id = ?");
            $stmt->execute([$id]);
            $msg = '删除成功！';
            $msgType = 'success';
        }
    }

    // 切换推荐状态
    elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE exhibits SET is_featured = 1 - is_featured, updated_at=NOW() WHERE id = ?");
            $stmt->execute([$id]);
            $msg = '推荐状态已切换！';
            $msgType = 'success';
        }
    }

    // 操作后重定向防止重复提交
    $_SESSION['admin_msg']      = $msg;
    $_SESSION['admin_msgType']  = $msgType;
    header('Location: admin.php');
    exit;
}

// 读取操作消息
if (isset($_SESSION['admin_msg'])) {
    $msg     = $_SESSION['admin_msg'];
    $msgType = $_SESSION['admin_msgType'];
    unset($_SESSION['admin_msg'], $_SESSION['admin_msgType']);
}

// 查询所有记录（管理列表）
$stmtAll = $pdo->query("SELECT * FROM exhibits ORDER BY sort_order DESC, id DESC");
$allItems = $stmtAll->fetchAll();

// 如果是编辑请求，预加载数据
$editItem = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtEdit = $pdo->prepare("SELECT * FROM exhibits WHERE id = ?");
    $stmtEdit->execute([$editId]);
    $editItem = $stmtEdit->fetch();
}

// 统计
$countAll      = count($allItems);
$countFeatured = count(array_filter($allItems, fn($r) => $r['is_featured'] == 1));
$stmtUsers = $pdo->query("SELECT COUNT(*) FROM users");
$countUsers = $stmtUsers->fetchColumn();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>首页管理 - 故宫博物院后台</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: "微软雅黑", sans-serif; background: #f0ebe0; color: #333; }
    .admin-header { background: #8B0000; color: #C8A951; padding: 0 30px; display: flex; align-items: center; justify-content: space-between; height: 56px; border-bottom: 3px solid #C8A951; }
    .admin-header .brand { font-size: 18px; letter-spacing: 3px; font-weight: bold; }
    .admin-header .user-info { font-size: 13px; display: flex; align-items: center; gap: 16px; }
    .admin-header .user-info a { color: #f5e6c8; text-decoration: none; }
    .admin-header .user-info a:hover { color: #C8A951; text-decoration: underline; }
    .layout { display: flex; min-height: calc(100vh - 56px); }
    .sidebar { width: 200px; background: #4a0000; color: #f5e6c8; flex-shrink: 0; }
    .sidebar h3 { padding: 18px 20px 10px; font-size: 12px; color: #C8A951; letter-spacing: 2px; }
    .sidebar ul { list-style: none; }
    .sidebar ul li a { display: block; padding: 12px 20px; color: #d9c5a0; text-decoration: none; font-size: 14px; transition: background 0.2s; border-left: 3px solid transparent; }
    .sidebar ul li a:hover, .sidebar ul li a.active { background: #6B0000; border-left-color: #C8A951; color: #C8A951; }
    .main { flex: 1; padding: 30px; }
    .stat-cards { display: flex; gap: 20px; margin-bottom: 30px; }
    .stat-card { background: #fff; border-radius: 4px; padding: 20px 24px; flex: 1; border-top: 3px solid #8B0000; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
    .stat-card h4 { font-size: 13px; color: #888; margin-bottom: 8px; }
    .stat-card .num { font-size: 32px; color: #8B0000; font-weight: bold; }
    .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
    .toolbar h2 { font-size: 18px; color: #8B0000; }
    .btn { display: inline-block; padding: 8px 20px; border-radius: 3px; font-size: 13px; cursor: pointer; border: none; text-decoration: none; font-family: inherit; transition: background 0.2s; }
    .btn-primary { background: #8B0000; color: #C8A951; }
    .btn-primary:hover { background: #6B0000; }
    .btn-sm { padding: 4px 12px; font-size: 12px; }
    .btn-danger { background: #c0392b; color: #fff; }
    .btn-danger:hover { background: #a93226; }
    .btn-warning { background: #e67e22; color: #fff; }
    .btn-success { background: #27ae60; color: #fff; }
    .btn-info { background: #2980b9; color: #fff; }
    .table-wrap { background: #fff; border-radius: 4px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); overflow: auto; margin-bottom: 30px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    table th { background: #f9f4ec; color: #555; padding: 12px 14px; text-align: left; font-weight: 600; border-bottom: 2px solid #e0d5c0; white-space: nowrap; }
    table td { padding: 10px 14px; border-bottom: 1px solid #f0ebe0; vertical-align: middle; }
    table tr:hover td { background: #fdf8f0; }
    .tag { display: inline-block; padding: 2px 8px; border-radius: 2px; font-size: 11px; }
    .tag-藏品 { background: #f0e8d0; color: #8B0000; }
    .tag-展览 { background: #d0e8f0; color: #1a5276; }
    .tag-文创 { background: #d0f0e0; color: #1e8449; }
    .tag-资讯 { background: #e8d0f0; color: #6c3483; }
    .featured-yes { color: #27ae60; font-weight: bold; }
    .featured-no { color: #bbb; }
    .actions { display: flex; gap: 6px; white-space: nowrap; }
    .alert { padding: 12px 16px; border-radius: 3px; font-size: 13px; margin-bottom: 20px; }
    .alert-success { background: #d5f5e3; border: 1px solid #abebc6; color: #1e8449; }
    .alert-error   { background: #fde8e8; border: 1px solid #f5c6c6; color: #8B0000; }
    /* 表单面板 */
    .form-panel { background: #fff; border: 1px solid #e0d5c0; border-top: 4px solid #8B0000; border-radius: 4px; padding: 28px; margin-bottom: 30px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
    .form-panel h3 { color: #8B0000; margin-bottom: 20px; font-size: 16px; border-bottom: 1px solid #e0d5c0; padding-bottom: 12px; }
    .form-group { margin-bottom: 16px; }
    .form-group label { display: block; font-size: 13px; color: #555; margin-bottom: 5px; }
    .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 8px 12px; border: 1px solid #ccc; border-radius: 3px; font-size: 13px; font-family: inherit; }
    .form-group textarea { height: 100px; resize: vertical; }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #8B0000; }
    .form-row { display: flex; gap: 16px; }
    .form-row .form-group { flex: 1; }
    .form-footer { display: flex; gap: 10px; }
    .title-truncate { max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block; }
  </style>
</head>
<body>

<div class="admin-header">
  <div class="brand">故宫博物院 · 后台管理</div>
  <div class="user-info">
    <span>欢迎，<strong><?= htmlspecialchars($loginUser['username']) ?></strong></span>
    <a href="index.php" target="_blank">查看前台</a>
    <a href="logout.php">退出登录</a>
  </div>
</div>

<div class="layout">
  <div class="sidebar">
    <h3>内容管理</h3>
    <ul>
      <li><a href="admin.php" class="active">首页管理</a></li>
    </ul>
    <h3>系统</h3>
    <ul>
      <li><a href="index.php">返回前台</a></li>
      <li><a href="logout.php">退出登录</a></li>
    </ul>
  </div>

  <div class="main">
    <!-- 统计卡片 -->
    <div class="stat-cards">
      <div class="stat-card"><h4>内容总数</h4><div class="num"><?= $countAll ?></div></div>
      <div class="stat-card"><h4>首页推荐</h4><div class="num"><?= $countFeatured ?></div></div>
      <div class="stat-card"><h4>注册用户</h4><div class="num"><?= $countUsers ?></div></div>
    </div>

    <!-- 操作消息 -->
    <?php if ($msg): ?>
      <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- 新增/编辑表单 -->
    <div class="form-panel">
      <h3><?= $editItem ? '编辑藏品/展览' : '新增藏品/展览' ?></h3>
      <form action="admin.php" method="POST">
        <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
        <?php if ($editItem): ?>
          <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">
        <?php endif; ?>
        <div class="form-group">
          <label>标题 *</label>
          <input type="text" name="title" value="<?= htmlspecialchars($editItem['title'] ?? '') ?>" placeholder="请输入标题" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>分类</label>
            <select name="category">
              <?php foreach (['藏品','展览','文创','资讯'] as $cat): ?>
                <option value="<?= $cat ?>" <?= ($editItem['category'] ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>首页推荐</label>
            <select name="is_featured">
              <option value="1" <?= ($editItem['is_featured'] ?? 1) == 1 ? 'selected' : '' ?>>是（推荐）</option>
              <option value="0" <?= ($editItem['is_featured'] ?? 1) == 0 ? 'selected' : '' ?>>否</option>
            </select>
          </div>
          <div class="form-group">
            <label>排序权重</label>
            <input type="number" name="sort_order" value="<?= (int)($editItem['sort_order'] ?? 0) ?>" min="0">
          </div>
        </div>
        <div class="form-group">
          <label>图片路径</label>
          <input type="text" name="image" value="<?= htmlspecialchars($editItem['image'] ?? '') ?>" placeholder="images/example.jpg">
        </div>
        <div class="form-group">
          <label>摘要（首页卡片显示）</label>
          <textarea name="summary" placeholder="简短描述..."><?= htmlspecialchars($editItem['summary'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label>详细内容（详情页展示，支持HTML）</label>
          <textarea name="content" style="height:140px;" placeholder="详细内容，可使用<p>、<ul>等HTML标签..."><?= htmlspecialchars($editItem['content'] ?? '') ?></textarea>
        </div>
        <div class="form-footer">
          <button type="submit" class="btn btn-primary"><?= $editItem ? '保存修改' : '+ 新增' ?></button>
          <?php if ($editItem): ?>
            <a href="admin.php" class="btn" style="background:#ccc;color:#333;">取消</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- 数据表格 -->
    <div class="toolbar">
      <h2>全部内容列表</h2>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>标题</th>
            <th>分类</th>
            <th>首页推荐</th>
            <th>排序</th>
            <th>更新时间</th>
            <th>操作</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($allItems)): ?>
            <tr><td colspan="7" style="text-align:center;color:#aaa;padding:30px;">暂无数据</td></tr>
          <?php else: ?>
          <?php foreach ($allItems as $row): ?>
          <tr>
            <td><?= (int)$row['id'] ?></td>
            <td><span class="title-truncate" title="<?= htmlspecialchars($row['title']) ?>"><?= htmlspecialchars($row['title']) ?></span></td>
            <td><span class="tag tag-<?= htmlspecialchars($row['category']) ?>"><?= htmlspecialchars($row['category']) ?></span></td>
            <td>
              <?php if ($row['is_featured']): ?>
                <span class="featured-yes">&#10003; 推荐</span>
              <?php else: ?>
                <span class="featured-no">&#8212; 不推荐</span>
              <?php endif; ?>
            </td>
            <td><?= (int)$row['sort_order'] ?></td>
            <td><?= date('Y-m-d', strtotime($row['updated_at'])) ?></td>
            <td class="actions">
              <a href="admin.php?edit=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning">编辑</a>
              <form method="POST" action="admin.php" style="display:inline">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                <button type="submit" class="btn btn-sm <?= $row['is_featured'] ? 'btn-info' : 'btn-success' ?>">
                  <?= $row['is_featured'] ? '取消推荐' : '设为推荐' ?>
                </button>
              </form>
              <form method="POST" action="admin.php" style="display:inline"
                    onsubmit="return confirm('确定删除「<?= addslashes(htmlspecialchars($row['title'])) ?>」吗？')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger">删除</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

</body>
</html>
