<?php $pageTitle = 'My Dashboard — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>
<div class="page-header">
    <h1>🧑‍💼 My Dashboard</h1>
    <a href="<?= BASE_URL ?>/jobs" class="btn btn-primary">Browse Jobs</a>
</div>
<?php
$total     = (int)($successRate['total']     ?? 0);
$responded = (int)($successRate['responded'] ?? 0);
$rate      = $total > 0 ? round(($responded / $total) * 100) : 0;
?>
<div class="stats-row">
    <div class="stat-card"><div class="stat-num"><?= count($applications) ?></div><div class="stat-label">Applications</div></div>
    <div class="stat-card"><div class="stat-num"><?= count(array_filter($applications,fn($a)=>$a['status']==='Shortlisted')) ?></div><div class="stat-label">Shortlisted</div></div>
    <div class="stat-card"><div class="stat-num"><?= count(array_filter($applications,fn($a)=>$a['status']==='Interviewed')) ?></div><div class="stat-label">Interviews</div></div>
    <div class="stat-card"><div class="stat-num"><?= count($saved) ?></div><div class="stat-label">Saved Jobs</div></div>
    <div class="stat-card"><div class="rate-ring"><div class="rate-num"><?= $rate ?>%</div><div class="rate-lbl"><?= t('success_rate') ?></div></div></div>
</div>
<?php if ($total > 0): ?>
<div style="max-width:400px;margin-bottom:1.5rem">
    <div class="progress-label"><span>📈 Employer response rate</span><span style="color:var(--success);font-weight:700"><?= $rate ?>%</span></div>
    <div class="progress-bar"><div class="progress-fill" style="width:<?= $rate ?>%"></div></div>
</div>
<?php endif; ?>
<div class="tabs">
    <div class="tab active" onclick="showTab('applications',this)"><?= t('applications_tab') ?></div>
    <div class="tab" onclick="showTab('saved',this)">Saved Jobs</div>
</div>
<div id="tab-applications">
<?php if (empty($applications)): ?>
<div class="card" style="text-align:center;padding:2.5rem;color:var(--muted)"><p>No applications yet. <a href="<?= BASE_URL ?>/jobs">Browse jobs →</a></p></div>
<?php else: ?>
<div class="table-wrap"><table>
    <thead><tr><th>Job</th><th>Company</th><th>Applied</th><th>Interview</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($applications as $app): ?>
    <tr>
        <td><strong><?= e($app['job_title']) ?></strong></td>
        <td><?= e($app['company_name']) ?></td>
        <td style="color:var(--muted)"><?= date('M j, Y', strtotime($app['created_at'])) ?></td>
        <td><?= !empty($app['interview_at']) ? '<span class="interview-badge">📅 '.date('M j g:ia',strtotime($app['interview_at'])).'</span>' : '<span style="color:var(--border)">—</span>' ?></td>
        <td><span class="badge badge-<?= strtolower($app['status']) ?>"><?= e($app['status']) ?></span></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>
</div>
<div id="tab-saved" style="display:none">
<?php if (empty($saved)): ?>
<div class="card" style="text-align:center;padding:2.5rem;color:var(--muted)"><p>No saved jobs. Click ♡ on any job card to bookmark it.</p></div>
<?php else: ?>
<div class="jobs-grid">
<?php foreach ($saved as $job): ?>
<div class="job-card">
    <div class="company-logo-placeholder">🏢</div>
    <h3><?= e($job['title']) ?></h3>
    <div class="company"><?= e($job['company_name']) ?></div>
    <div class="meta"><span>📍 <?= e($job['location']) ?></span><span class="badge badge-active"><?= e($job['category_name']) ?></span></div>
    <div class="actions"><a href="<?= BASE_URL ?>/jobs/<?= $job['job_id'] ?>" class="btn btn-primary btn-sm">View</a></div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<script>
function showTab(name,el){document.querySelectorAll('[id^="tab-"]').forEach(t=>t.style.display='none');document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));document.getElementById('tab-'+name).style.display='block';el.classList.add('active');}
document.querySelectorAll('.progress-fill').forEach(el=>{const w=el.style.width;el.style.width='0';setTimeout(()=>el.style.width=w,300);});
</script>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
