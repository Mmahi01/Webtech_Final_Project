<?php $pageTitle = 'All Jobs — Admin — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
    <h1>💼 All Job Listings</h1>
    <a href="<?= BASE_URL ?>/admin/dashboard" class="btn btn-outline">← Dashboard</a>
</div>

<!-- Filters -->
<form method="GET" action="<?= BASE_URL ?>/admin/jobs">
    <div class="filters" style="margin-bottom:1.5rem">
        <select name="category_id">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= ($_GET['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status">
            <option value="">All Statuses</option>
            <option value="active" <?= ($_GET['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="closed" <?= ($_GET['status'] ?? '') === 'closed' ? 'selected' : '' ?>>Closed</option>
        </select>
        <button type="submit" class="btn btn-outline btn-sm">Filter</button>
        <a href="<?= BASE_URL ?>/admin/jobs" class="btn btn-ghost btn-sm">✕ Clear</a>
    </div>
</form>

<?php if (empty($jobs)): ?>
<div class="card" style="text-align:center;padding:2.5rem;color:var(--muted)">
    <p>No jobs match the current filters.</p>
</div>
<?php else: ?>
<div class="table-wrap">
<table>
    <thead>
        <tr>
            <th>Title</th>
            <th>Company</th>
            <th>Category</th>
            <th>Apps</th>
            <th>Status</th>
            <th>Posted</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($jobs as $job): ?>
        <tr>
            <td><strong><?= e($job['title']) ?></strong></td>
            <td>
                <?= e($job['company_name']) ?>
                <?php if (!empty($job['verified'])): ?><span class="verified-badge" title="Verified Employer">✓</span><?php endif; ?>
            </td>
            <td><?= e($job['category_name']) ?></td>
            <td style="text-align:center;font-weight:700;color:var(--accent)"><?= (int)$job['application_count'] ?></td>
            <td><span class="badge badge-<?= $job['status'] ?>"><?= ucfirst($job['status']) ?></span></td>
            <td style="color:var(--muted);font-size:.85rem"><?= date('M j, Y', strtotime($job['created_at'])) ?></td>
            <td>
                <?php if ($job['status'] !== 'closed'): ?>
                <form method="POST" action="<?= BASE_URL ?>/admin/jobs"
                      onsubmit="return confirm('Close this job listing?')">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="soft_delete_id" value="<?= $job['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Close</button>
                </form>
                <?php else: ?>
                    <span style="color:var(--muted);font-size:.8rem">Closed</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
