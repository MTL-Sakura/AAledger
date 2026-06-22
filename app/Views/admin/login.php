<section class="auth-panel">
    <div>
        <p class="eyebrow">Admin</p>
        <h1>管理员登录</h1>
        <p class="muted">登录后可以创建账本、管理参与人和复制专属链接。</p>
    </div>

    <form class="form-stack" method="post" action="<?= e(path_to('/admin/login')) ?>">
        <?= csrf_field() ?>
        <label>
            <span>账号</span>
            <input type="text" name="username" autocomplete="username" required>
        </label>
        <label>
            <span>密码</span>
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button type="submit" class="button primary">登录</button>
    </form>

    <?php if (!empty($needsSetup)): ?>
        <p class="muted small">还没有管理员账号，请先进入 <a href="<?= e(path_to('/admin/setup')) ?>">初始化管理员</a>。</p>
    <?php endif; ?>
</section>

