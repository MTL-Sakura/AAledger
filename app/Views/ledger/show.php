<?php
$canManage = $mode === 'admin';
$readonly = $mode === 'readonly';
$entriesByParticipant = [];
foreach ($participants as $participant) {
    $entriesByParticipant[(int) $participant['id']] = [];
}
foreach ($entries as $entry) {
    $entriesByParticipant[(int) $entry['participant_id']][] = $entry;
}
?>

<section class="ledger-hero">
    <div>
        <p class="eyebrow"><?= $canManage ? 'Admin Ledger' : ($readonly ? 'Read Only' : 'Participant Ledger') ?></p>
        <h1><?= e($ledger['name']) ?></h1>
        <?php if (!$canManage && !$readonly): ?>
            <p class="muted">你正在以 <strong><?= e($currentParticipant['name']) ?></strong> 的身份编辑，只能修改自己的账目。</p>
        <?php elseif ($readonly): ?>
            <p class="muted">只读查看，不能新增或修改账目。</p>
        <?php else: ?>
            <p class="muted">管理员可修改参与人名单、账本名称和所有账目。</p>
        <?php endif; ?>
    </div>
    <div class="stat-grid">
        <div class="stat">
            <span>总金额</span>
            <strong><?= e(money((int) $summary['total_cent'])) ?></strong>
        </div>
        <div class="stat">
            <span>人均</span>
            <strong><?= e(decimal_money((float) $summary['average_amount'])) ?></strong>
        </div>
        <div class="stat">
            <span>参与人</span>
            <strong><?= count($participants) ?></strong>
        </div>
    </div>
</section>

<?php if ($canManage): ?>
    <section class="admin-grid">
        <div class="panel">
            <h2>账本设置</h2>
            <form class="inline-form" method="post" action="<?= e(path_to('/admin/ledgers/' . $ledger['id'] . '/update')) ?>">
                <?= csrf_field() ?>
                <input type="text" name="name" value="<?= e($ledger['name']) ?>" maxlength="120" required>
                <button type="submit" class="button secondary">保存名称</button>
            </form>
        </div>

        <div class="panel">
            <h2>添加参与人</h2>
            <form class="inline-form" method="post" action="<?= e(path_to('/admin/ledgers/' . $ledger['id'] . '/participants/add')) ?>">
                <?= csrf_field() ?>
                <input type="text" name="name" placeholder="姓名" maxlength="80" required>
                <button type="submit" class="button secondary">添加</button>
            </form>
        </div>
    </section>

    <section class="panel">
        <div class="section-title">
            <h2>参与人专属链接</h2>
            <p class="muted small">复制给对应的人。重新生成链接后，旧链接会失效。</p>
        </div>
        <div class="link-list">
            <?php foreach ($participants as $participant): ?>
                <?php $participantId = (int) $participant['id']; ?>
                <div class="link-row">
                    <form class="participant-name-form" method="post" action="<?= e(path_to('/admin/participants/' . $participantId . '/update')) ?>">
                        <?= csrf_field() ?>
                        <input type="text" name="name" value="<?= e($participant['name']) ?>" maxlength="80" required>
                        <button type="submit" class="icon-button" title="保存姓名">✓</button>
                    </form>
                    <input class="share-link" value="<?= e($participantLinks[$participantId]) ?>" readonly>
                    <button type="button" class="button secondary" data-copy="<?= e($participantLinks[$participantId]) ?>">复制</button>
                    <form method="post" action="<?= e(path_to('/admin/participants/' . $participantId . '/regenerate')) ?>" data-confirm="确定重新生成链接？旧链接会立即失效。">
                        <?= csrf_field() ?>
                        <button type="submit" class="button secondary">重置链接</button>
                    </form>
                    <form method="post" action="<?= e(path_to('/admin/participants/' . $participantId . '/delete')) ?>" data-confirm="确定删除这个参与人？相关账目也会删除。">
                        <?= csrf_field() ?>
                        <button type="submit" class="button danger">删除</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="board-wrap">
    <div class="board">
        <?php foreach ($participants as $participant): ?>
            <?php
            $participantId = (int) $participant['id'];
            $person = $summary['people'][$participantId];
            $canEditThis = $canManage || ((int) ($editableParticipantId ?? 0) === $participantId);
            ?>
            <article class="person-column" id="p-<?= $participantId ?>">
                <header class="person-head">
                    <div>
                        <h2><?= e($participant['name']) ?></h2>
                        <p class="muted small">合计 <?= e(money((int) $person['total_cent'])) ?></p>
                    </div>
                    <span class="balance-pill <?= e($person['status']) ?>">
                        <?php if ($person['balance_cent'] > 0): ?>
                            应收 <?= e(money((int) $person['balance_cent'])) ?>
                        <?php elseif ($person['balance_cent'] < 0): ?>
                            应付 <?= e(money(abs((int) $person['balance_cent']))) ?>
                        <?php else: ?>
                            已平衡
                        <?php endif; ?>
                    </span>
                </header>

                <?php if ($canEditThis): ?>
                    <form class="entry-form" method="post" action="<?= e($canManage ? path_to('/admin/ledgers/' . $ledger['id'] . '/entries/add') : path_to('/l/' . $ledger['share_token'] . '/p/' . $currentParticipant['edit_token'] . '/entries/add')) ?>">
                        <?= csrf_field() ?>
                        <?php if ($canManage): ?>
                            <input type="hidden" name="participant_id" value="<?= $participantId ?>">
                        <?php endif; ?>
                        <input type="text" name="content" placeholder="内容" maxlength="160" required>
                        <div class="entry-form-row">
                            <select name="type" aria-label="类型">
                                <option value="expense">支出</option>
                                <option value="income">收入</option>
                            </select>
                            <input type="text" name="amount" inputmode="decimal" placeholder="金额" required>
                            <button type="submit" class="button primary compact">+</button>
                        </div>
                    </form>
                <?php endif; ?>

                <div class="entry-list">
                    <?php if (empty($entriesByParticipant[$participantId])): ?>
                        <p class="muted small blank">暂无账目</p>
                    <?php endif; ?>

                    <?php foreach ($entriesByParticipant[$participantId] as $entry): ?>
                        <?php
                        $entryId = (int) $entry['id'];
                        $netCent = $entry['type'] === 'expense' ? (int) $entry['amount_cent'] : -(int) $entry['amount_cent'];
                        ?>
                        <?php if ($canEditThis): ?>
                            <details class="entry-card">
                                <summary>
                                    <span>
                                        <strong><?= e($entry['content']) ?></strong>
                                        <small><?= e($entry['created_at']) ?></small>
                                    </span>
                                    <span class="entry-amount <?= $entry['type'] === 'expense' ? 'expense' : 'income' ?>">
                                        <?= $entry['type'] === 'expense' ? '+' : '-' ?><?= e(money(abs($netCent))) ?>
                                    </span>
                                </summary>
                                <form class="edit-entry-form" method="post" action="<?= e($canManage ? path_to('/admin/entries/' . $entryId . '/update') : path_to('/l/' . $ledger['share_token'] . '/p/' . $currentParticipant['edit_token'] . '/entries/' . $entryId . '/update')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="text" name="content" value="<?= e($entry['content']) ?>" maxlength="160" required>
                                    <select name="type">
                                        <option value="expense" <?= $entry['type'] === 'expense' ? 'selected' : '' ?>>支出</option>
                                        <option value="income" <?= $entry['type'] === 'income' ? 'selected' : '' ?>>收入</option>
                                    </select>
                                    <input type="text" name="amount" inputmode="decimal" value="<?= e(number_format(((int) $entry['amount_cent']) / 100, 2, '.', '')) ?>" required>
                                    <button type="submit" class="button secondary compact">保存</button>
                                </form>
                                <form method="post" action="<?= e($canManage ? path_to('/admin/entries/' . $entryId . '/delete') : path_to('/l/' . $ledger['share_token'] . '/p/' . $currentParticipant['edit_token'] . '/entries/' . $entryId . '/delete')) ?>" data-confirm="确定删除这笔账目？">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="button danger compact full">删除</button>
                                </form>
                            </details>
                        <?php else: ?>
                            <div class="entry-card readonly-entry">
                                <div class="entry-summary">
                                    <span>
                                        <strong><?= e($entry['content']) ?></strong>
                                        <small><?= e($entry['created_at']) ?></small>
                                    </span>
                                    <span class="entry-amount <?= $entry['type'] === 'expense' ? 'expense' : 'income' ?>">
                                        <?= $entry['type'] === 'expense' ? '+' : '-' ?><?= e(money(abs($netCent))) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="settlement panel">
    <div class="section-title">
        <h2>最终结算</h2>
        <p class="muted small">系统按“分”精确分摊，最后一分钱会自动落到前面的参与人上。</p>
    </div>

    <?php if (empty($summary['transfers'])): ?>
        <div class="settlement-empty">当前无需转账。</div>
    <?php else: ?>
        <div class="transfer-list">
            <?php foreach ($summary['transfers'] as $transfer): ?>
                <div class="transfer-row">
                    <span><?= e($transfer['from_name']) ?></span>
                    <span class="arrow">→</span>
                    <span><?= e($transfer['to_name']) ?></span>
                    <strong><?= e(money((int) $transfer['amount_cent'])) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
