<?php $pageTitle = 'Saved Jobs — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
    <h1>♥ Saved Jobs</h1>
    <a href="<?= BASE_URL ?>/jobs" class="btn btn-outline">Browse More</a>
</div>

<?php if (empty($saved)): ?>
<div class="card" style="text-align:center;padding:3rem;color:var(--muted)">
    <div style="font-size:3rem;margin-bottom:1rem">🔖</div>
    <p>You haven't saved any jobs yet. Click the ♡ icon on any job to save it.</p>
    <a href="<?= BASE_URL ?>/jobs" class="btn btn-primary" style="margin-top:1rem">Browse Jobs</a>
</div>
<?php else: ?>
<div class="jobs-grid">
<?php foreach ($saved as $job): ?>
<div class="job-card">
    <div class="job-card-top">
        <div class="company-logo-placeholder">🏢</div>
        <button class="btn-save saved"
                id="save-<?= $job['job_id'] ?>"
                onclick="unsave(<?= $job['job_id'] ?>, this)"
                title="Remove from saved">♥</button>
    </div>
    <h3><?= e($job['title']) ?></h3>
    <div class="company"><?= e($job['company_name']) ?></div>
    <div class="meta">
        <span>📍 <?= e($job['location']) ?></span>
        <span>🗓 <?= date('M j, Y', strtotime($job['deadline'])) ?></span>
        <span class="badge badge-active"><?= e($job['category_name']) ?></span>
    </div>
    <div class="actions">
        <a href="<?= BASE_URL ?>/jobs/<?= $job['job_id'] ?>" class="btn btn-primary btn-sm">View &amp; Apply</a>
        <?php if ($job['salary_range']): ?>
            <span style="color:var(--muted);font-size:.82rem">💰 <?= e($job['salary_range']) ?></span>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<script>
async function unsave(jobId, btn) {
    const res  = await fetch('<?= BASE_URL ?>/api/saved-jobs/toggle', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({job_id: jobId})
    });
    const data = await res.json();
    if (data.action === 'removed') {
        btn.closest('.job-card').remove();
        const grid = document.querySelector('.jobs-grid');
        if (grid && !grid.children.length) location.reload();
    }
}
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
