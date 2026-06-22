<?php
$pageTitle = $title ?? 'AA 记账';
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(path_to('/assets/app.css')) ?>">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="<?= e(path_to('/')) ?>">AA 记账</a>
        <nav class="topnav">
            <?php if (is_admin_logged_in()): ?>
                <a href="<?= e(path_to('/admin/ledgers')) ?>">账本</a>
                <form method="post" action="<?= e(path_to('/admin/logout')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="link-button">退出</button>
                </form>
            <?php else: ?>
                <a href="<?= e(path_to('/admin/login')) ?>">管理员登录</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="shell">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>

        <?= $content ?>
    </main>

    <script src="<?= e(path_to('/assets/app.js')) ?>" defer></script>
</body>
</html>

