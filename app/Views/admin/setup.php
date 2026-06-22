<section class="auth-panel">
    <div>
        <p class="eyebrow">First Run</p>
        <h1>初始化管理员</h1>
        <p class="muted">此页面只在没有管理员账号时可用。创建成功后会自动关闭。</p>
    </div>

    <form class="form-stack" method="post" action="<?= e(path_to('/admin/setup')) ?>">
        <?= csrf_field() ?>
        <label>
            <span>初始化令牌</span>
            <input type="password" name="setup_token" autocomplete="off" required>
        </label>
        <label>
            <span>管理员账号</span>
            <input type="text" name="username" autocomplete="username" required>
        </label>
        <label>
            <span>管理员密码</span>
            <input type="password" name="password" autocomplete="new-password" required>
        </label>
        <label>
            <span>确认密码</span>
            <input type="password" name="password_confirmation" autocomplete="new-password" required>
        </label>
        <button type="submit" class="button primary">创建管理员</button>
    </form>
</section>

