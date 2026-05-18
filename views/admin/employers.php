<?php $pageTitle = 'Employers — Admin — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
    <h1>🏢 Employer Verification</h1>
    <a href="<?= BASE_URL ?>/admin/dashboard" class="btn btn-outline">← Dashboard</a>
</div>

<?php if (empty($employers)): ?>
<div class="card" style="text-align:center;padding:2.5rem;color:var(--muted)">No employers registered yet.</div>
<?php else: ?>
<div class="table-wrap">
<table>
    <thead>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Company</th>
            <th>Industry</th>
            <th>Verified</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($employers as $emp): ?>
    <tr>
        <td><strong><?= e($emp['name']) ?></strong></td>
        <td style="color:var(--muted);font-size:.85rem"><?= e($emp['email']) ?></td>
        <td><?= e($emp['company_name']) ?></td>
        <td style="color:var(--muted)"><?= e($emp['industry']) ?></td>
        <td style="text-align:center">
            <?php if ($emp['verified']): ?>
                <span class="badge badge-active">✓ Verified</span>
            <?php else: ?>
                <span class="badge badge-closed">Unverified</span>
            <?php endif; ?>
        </td>
        <td>
            <form method="POST" action="<?= BASE_URL ?>/admin/employers" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="user_id"   value="<?= $emp['id'] ?>">
                <input type="hidden" name="action"    value="<?= $emp['verified']?'unverify':'verify' ?>">
                <button type="submit" class="btn btn-sm <?= $emp['verified']?'btn-danger':'btn-success' ?>">
                    <?= $emp['verified'] ? t('unverify_employer') : t('verify_employer') ?>
                </button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
