<section class="page-head">
    <div>
        <p class="eyebrow">New Ledger</p>
        <h1>新建账本</h1>
        <p class="muted">参与人创建后会自动生成专属编辑链接。</p>
    </div>
</section>

<section class="panel narrow">
    <form class="form-stack" method="post" action="<?= e(path_to('/admin/ledgers/new')) ?>">
        <?= csrf_field() ?>
        <label>
            <span>账本名称</span>
            <input type="text" name="name" placeholder="例如：日本旅行 AA" maxlength="120" required>
        </label>
        <label>
            <span>参与人姓名</span>
            <textarea name="participants" rows="7" placeholder="每行一个名字，例如：&#10;张三&#10;李四&#10;王五" required></textarea>
        </label>
        <button type="submit" class="button primary">创建账本</button>
    </form>
</section>

