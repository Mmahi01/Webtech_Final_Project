<?php $pageTitle = 'Admin Dashboard — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="page-header"><h1>🛡 Admin Dashboard</h1></div>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-num"><?= number_format($stats['total_jobs']) ?></div>
        <div class="stat-label">Total Jobs</div>
    </div>
    <div class="stat-card">
        <div class="stat-num"><?= number_format($stats['total_apps']) ?></div>
        <div class="stat-label">Total Applications</div>
    </div>
    <div class="stat-card">
        <div class="stat-num"><?= count($categories) ?></div>
        <div class="stat-label">Categories</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem">
<div class="card" style="padding:1.5rem">
    <h2 style="margin-bottom:1rem;font-size:1.1rem">Applications by Category</h2>
    <table>
        <thead><tr><th>Category</th><th style="text-align:right">Applications</th></tr></thead>
        <tbody>
        <?php foreach ($stats['apps_by_cat'] as $row): ?>
            <tr>
                <td><?= e($row['name']) ?></td>
                <td style="text-align:right;font-weight:700;color:var(--accent)"><?= (int)$row['total'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="card" style="padding:1.5rem">
    <h2 style="margin-bottom:1rem;font-size:1.1rem">Admin Tools</h2>
    <div style="display:flex;flex-direction:column;gap:.8rem">
        <a href="<?= BASE_URL ?>/admin/categories" class="btn btn-outline">🏷 Manage Categories</a>
        <a href="<?= BASE_URL ?>/admin/jobs"       class="btn btn-outline">💼 Manage All Jobs</a>
        <a href="<?= BASE_URL ?>/admin/employers"  class="btn btn-outline">🏢 Verify Employers</a>
    </div>
</div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
