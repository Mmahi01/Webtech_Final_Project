<?php $pageTitle = 'My Jobs — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
    <h1>📋 <?= t('my_jobs') ?></h1>
    <a href="<?= BASE_URL ?>/employer/create" class="btn btn-primary">+ <?= t('nav_post_job') ?></a>
</div>

<?php if (empty($jobs)): ?>
<div class="card" style="text-align:center;padding:3rem;color:var(--muted)">
    <div style="font-size:3rem;margin-bottom:1rem">📭</div>
    <p>You haven't posted any jobs yet.</p>
    <a href="<?= BASE_URL ?>/employer/create" class="btn btn-primary" style="margin-top:1rem">Post Your First Job</a>
</div>
<?php else: ?>
<div class="table-wrap">
<table>
    <thead>
        <tr>
            <th>Title</th>
            <th>Category</th>
            <th>Type</th>
            <th>Deadline</th>
            <th>Views</th>
            <th>Applications</th>
            <th>Blind</th>
            <th>Status</th>
            <th><?= t('actions') ?></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($jobs as $job): ?>
        <tr>
            <td><strong><?= e($job['title']) ?></strong></td>
            <td style="color:var(--muted)"><?= e($job['category_name']) ?></td>
            <td>
                <?php $tc = strtolower(str_replace('-','',$job['job_type'])); ?>
                <span class="badge badge-<?= $tc ?>"><?= e($job['job_type']) ?></span>
            </td>
            <td style="font-size:.85rem">
                <?php
                $days = daysUntil($job['deadline']);
                $color = $days <= 3 ? 'var(--danger)' : ($days <= 7 ? 'var(--warn)' : 'var(--muted)');
                ?>
                <span style="color:<?= $color ?>"><?= date('M j, Y', strtotime($job['deadline'])) ?></span>
                <?php if ($days <= 3 && $job['status']==='active'): ?>
                    <br><span style="font-size:.72rem;color:var(--danger)">⚡ <?= $days ?>d left</span>
                <?php endif; ?>
            </td>
            <td style="text-align:center;color:var(--muted)"><?= number_format($job['view_count']??0) ?></td>
            <td style="text-align:center">
                <a href="<?= BASE_URL ?>/dashboard/employer?job_id=<?= $job['id'] ?>"
                   style="font-weight:700;color:var(--accent)">
                    <?= (int)$job['application_count'] ?>
                </a>
            </td>
            <td style="text-align:center">
                <?php if (!empty($job['blind_review'])): ?>
                    <span title="Blind review mode on" style="color:var(--accent2)">🎭</span>
                <?php else: ?>
                    <span style="color:var(--border)">—</span>
                <?php endif; ?>
            </td>
            <td>
                <span class="badge badge-<?= $job['status'] ?>"
                      id="status-badge-<?= $job['id'] ?>"
                      onclick="toggleStatus(<?= $job['id'] ?>, this)"
                      style="cursor:pointer" title="Click to toggle">
                    <?= ucfirst($job['status']) ?>
                </span>
            </td>
            <td>
                <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                    <a href="<?= BASE_URL ?>/employer/edit/<?= $job['id'] ?>" class="btn btn-sm btn-outline"><?= t('edit') ?></a>
                    <a href="<?= BASE_URL ?>/dashboard/employer?job_id=<?= $job['id'] ?>" class="btn btn-sm btn-outline">Apps</a>
                    <form method="POST" action="<?= BASE_URL ?>/employer/delete/<?= $job['id'] ?>"
                          onsubmit="return confirm('Delete this job?')">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <button type="submit" class="btn btn-sm btn-danger"><?= t('delete') ?></button>
                    </form>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<script>
async function toggleStatus(jobId, el) {
    try {
        const res  = await fetch(`<?= BASE_URL ?>/api/jobs/${jobId}/toggle`,
            {method:'POST', headers:{'X-CSRF-Token':'<?= csrfToken() ?>'}});
        const data = await res.json();
        if (data.status) {
            el.textContent = data.status.charAt(0).toUpperCase() + data.status.slice(1);
            el.className   = 'badge badge-' + data.status;
        }
    } catch(e) { alert('Network error'); }
}
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
