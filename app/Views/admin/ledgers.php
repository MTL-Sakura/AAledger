<section class="page-head">
    <div>
        <p class="eyebrow">Ledgers</p>
        <h1>账本列表</h1>
        <p class="muted">创建账本后，为每个参与人复制自己的专属链接。</p>
    </div>
    <a class="button primary" href="<?= e(path_to('/admin/ledgers/new')) ?>">新建账本</a>
</section>

<?php if (empty($ledgers)): ?>
    <div class="empty-state">
        <h2>还没有账本</h2>
        <p class="muted">先创建一个账本，添加参与人，然后把专属链接发给他们。</p>
        <a class="button primary" href="<?= e(path_to('/admin/ledgers/new')) ?>">创建第一个账本</a>
    </div>
<?php else: ?>
    <div class="ledger-list">
        <?php foreach ($ledgers as $ledger): ?>
            <article class="ledger-row">
                <div>
                    <h2><?= e($ledger['name']) ?></h2>
                    <p class="muted small">
                        <?= (int) $ledger['participant_count'] ?> 人参与 ·
                        <?= (int) $ledger['entry_count'] ?> 笔账目 ·
                        更新于 <?= e($ledger['updated_at']) ?>
                    </p>
                </div>
                <div class="row-actions">
                    <a class="button secondary" href="<?= e(path_to('/admin/ledgers/' . $ledger['id'])) ?>">打开</a>
                    <form method="post" action="<?= e(path_to('/admin/ledgers/' . $ledger['id'] . '/delete')) ?>" data-confirm="确定删除这个账本？相关参与人和账目都会删除。">
                        <?= csrf_field() ?>
                        <button type="submit" class="button danger">删除</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

