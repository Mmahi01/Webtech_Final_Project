<?php $pageTitle = t('my_applications') . ' — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
    <h1>📬 <?= t('my_applications') ?></h1>
    <a href="<?= BASE_URL ?>/jobs" class="btn btn-outline">Browse More Jobs</a>
</div>

<!-- Success rate stats row -->
<?php
$total     = (int)($successRate['total']     ?? 0);
$responded = (int)($successRate['responded'] ?? 0);
$rate      = $total > 0 ? round(($responded / $total) * 100) : 0;
$shortlisted = count(array_filter($applications, fn($a) => $a['status'] === 'Shortlisted'));
$interviewed = count(array_filter($applications, fn($a) => $a['status'] === 'Interviewed'));
?>
<div class="stats-row" style="margin-bottom:2rem">
    <div class="stat-card">
        <div class="stat-num"><?= $total ?></div>
        <div class="stat-label">Total Applied</div>
    </div>
    <div class="stat-card">
        <div class="stat-num" style="color:var(--warn)"><?= $responded ?></div>
        <div class="stat-label"><?= t('success_rate') ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-num" style="color:var(--success)"><?= $shortlisted ?></div>
        <div class="stat-label">Shortlisted</div>
    </div>
    <div class="stat-card">
        <div class="stat-num" style="color:var(--accent2)"><?= $interviewed ?></div>
        <div class="stat-label">Interviews</div>
    </div>
    <div class="stat-card">
        <div class="rate-ring">
            <div class="rate-num"><?= $rate ?>%</div>
            <div class="rate-lbl"><?= t('success_rate') ?></div>
        </div>
    </div>
</div>

<!-- Response rate bar -->
<?php if ($total > 0): ?>
<div style="max-width:500px;margin-bottom:2rem">
    <div class="progress-label">
        <span>📈 Employer response rate</span>
        <span style="color:var(--success);font-weight:700"><?= $rate ?>%</span>
    </div>
    <div class="progress-bar">
        <div class="progress-fill" style="width:<?= $rate ?>%"></div>
    </div>
    <div style="font-size:.78rem;color:var(--muted);margin-top:.4rem">
        <?= $responded ?> of <?= $total ?> applications received a response
    </div>
</div>
<?php endif; ?>

<?php if (empty($applications)): ?>
<div class="card" style="text-align:center;padding:3rem;color:var(--muted)">
    <div style="font-size:3rem;margin-bottom:1rem">📭</div>
    <p>You haven't applied to any jobs yet.</p>
    <a href="<?= BASE_URL ?>/jobs" class="btn btn-primary" style="margin-top:1rem">Start Browsing</a>
</div>
<?php else: ?>
<div class="table-wrap">
<table>
    <thead>
        <tr>
            <th>Job Title</th>
            <th>Company</th>
            <th>Location</th>
            <th>Applied On</th>
            <th>Interview</th>
            <th>Status</th>
            <th>Resume</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($applications as $app): ?>
        <tr>
            <td><strong><?= e($app['job_title']) ?></strong></td>
            <td><?= e($app['company_name']) ?></td>
            <td style="color:var(--muted);font-size:.85rem"><?= e($app['location']) ?></td>
            <td style="color:var(--muted);font-size:.85rem"><?= date('M j, Y', strtotime($app['created_at'])) ?></td>
            <td>
                <?php if (!empty($app['interview_at'])): ?>
                    <span class="interview-badge">
                        📅 <?= date('M j, g:ia', strtotime($app['interview_at'])) ?>
                    </span>
                <?php else: ?>
                    <span style="color:var(--border)">—</span>
                <?php endif; ?>
            </td>
            <td>
                <?php $s = strtolower($app['status']); ?>
                <span class="badge badge-<?= $s ?>"><?= e($app['status']) ?></span>
            </td>
            <td>
                <?php if ($app['resume_path']): ?>
                    <a href="<?= UPLOAD_URL . e($app['resume_path']) ?>" target="_blank"
                       class="btn btn-sm btn-outline">📄</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
