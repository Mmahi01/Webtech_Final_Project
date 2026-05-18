<?php $pageTitle = t('browse_jobs') . ' — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
    <h1>🔍 <?= t('browse_jobs') ?></h1>
    <span style="color:var(--muted)" id="job-count"><?= count($jobs) ?> <?= t('found_jobs') ?></span>
</div>

<div class="search-bar">
    <input type="text" id="search-input" placeholder="<?= t('search_placeholder') ?>" value="<?= e($filters['q']??'') ?>">
</div>
<div class="filters">
    <select id="filter-category">
        <option value=""><?= t('all_categories') ?></option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= ($filters['category_id']??0)==$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select id="filter-type">
        <option value=""><?= t('all_types') ?></option>
        <option value="Full-time"  <?= ($filters['type']??'')==='Full-time' ?'selected':'' ?>>Full-time</option>
        <option value="Part-time"  <?= ($filters['type']??'')==='Part-time' ?'selected':'' ?>>Part-time</option>
        <option value="Remote"     <?= ($filters['type']??'')==='Remote'    ?'selected':'' ?>>Remote</option>
    </select>
    <input type="text" id="filter-location" placeholder="<?= t('location_ph') ?>" style="max-width:160px" value="<?= e($filters['location']??'') ?>">
    <input type="text" id="filter-salary" placeholder="<?= t('salary_ph') ?>" style="max-width:160px" value="<?= e($filters['salary']??'') ?>">
    <button class="btn btn-outline btn-sm" onclick="clearFilters()">✕ Clear</button>
</div>
<div class="sort-bar">
    <span>Sort:</span>
    <select id="sort-select">
        <option value="newest"   <?= ($filters['sort']??'newest')==='newest'  ?'selected':'' ?>><?= t('sort_newest') ?></option>
        <option value="deadline" <?= ($filters['sort']??'')==='deadline'       ?'selected':'' ?>><?= t('sort_deadline') ?></option>
        <option value="salary"   <?= ($filters['sort']??'')==='salary'         ?'selected':'' ?>><?= t('sort_salary') ?></option>
    </select>
</div>

<div class="jobs-grid" id="jobs-container">
<?php foreach ($jobs as $job):
    $typeClass = strtolower(str_replace('-','',$job['job_type']));
    $saved     = in_array($job['id'], $savedIds);
    $match     = $job['match_score'];
    $appCount  = (int)($job['applicant_count']??0);
    $compColor = competitionColor($appCount);
?>
<div class="job-card">
    <div class="job-card-top">
        <?php if ($job['company_logo']): ?>
            <img src="<?= UPLOAD_URL.e($job['company_logo']) ?>" class="company-logo" alt="Logo">
        <?php else: ?><div class="company-logo-placeholder">🏢</div><?php endif; ?>
        <button class="btn-save <?= $saved?'saved':'' ?>" onclick="toggleSave(this,<?= $job['id'] ?>)"><?= $saved?'♥':'♡' ?></button>
    </div>
    <h3><?= e($job['title']) ?></h3>
    <div class="company"><?= e($job['company_name']) ?><?= !empty($job['verified']) ? ' <span class="verified-badge" title="Verified Employer">✓ Verified</span>' : '' ?></div>

    <?php if ($match > 0): ?>
    <div class="match-bar-wrap">
        <div class="match-label"><span>🎯 <?= t('match_score') ?></span>
            <span style="color:<?= $match>=70?'#22c55e':($match>=40?'#f59e0b':'#ef4444') ?>;font-weight:700"><?= $match ?>%</span>
        </div>
        <div class="match-bar"><div class="match-fill" style="width:<?= $match ?>%;background:<?= $match>=70?'#22c55e':($match>=40?'#f59e0b':'#ef4444') ?>"></div></div>
    </div>
    <?php endif; ?>

    <div class="meta">
        <span>📍 <?= e($job['location']?:'—') ?></span>
        <?php if ($job['closing_soon']): ?>
            <span class="badge badge-closed closing-soon">⚡ <?= $job['days_left'] ?>d left</span>
        <?php else: ?>
            <span>🗓 <?= date('M j, Y', strtotime($job['deadline'])) ?></span>
        <?php endif; ?>
        <span class="badge badge-<?= $typeClass ?>"><?= e($job['job_type']) ?></span>
    </div>
    <div style="font-size:.78rem;color:var(--muted);margin:.3rem 0">
        <span class="competition-dot" style="background:<?= $compColor ?>"></span>
        <?= $appCount ?> <?= t('applicants') ?> · <?= competitionLabel($appCount) ?>
    </div>
    <?php if ($job['salary_range']): ?>
        <div style="font-size:.78rem;color:#22c55e">💰 <?= e($job['salary_range']) ?></div>
    <?php else: ?>
        <div style="font-size:.78rem;color:var(--muted)"><?= t('salary_undisclosed') ?></div>
    <?php endif; ?>
    <div class="actions" style="margin-top:.7rem">
        <a href="<?= BASE_URL ?>/jobs/<?= $job['id'] ?>" class="btn btn-primary btn-sm"><?= t('view_apply') ?></a>
    </div>
</div>
<?php endforeach; ?>
</div>
<div id="no-results" style="display:none;text-align:center;padding:3rem;color:var(--muted)">
    <div style="font-size:3rem">🔎</div><p><?= t('no_jobs') ?></p>
</div>

<script>
const BASE='<?= BASE_URL ?>'; let debounce;
function getFilters(){return{q:document.getElementById('search-input').value.trim(),category_id:document.getElementById('filter-category').value,type:document.getElementById('filter-type').value,location:document.getElementById('filter-location').value.trim(),salary:document.getElementById('filter-salary').value.trim(),sort:document.getElementById('sort-select').value};}
function clearFilters(){['search-input','filter-location','filter-salary'].forEach(id=>document.getElementById(id).value='');['filter-category','filter-type'].forEach(id=>document.getElementById(id).value='');document.getElementById('sort-select').value='newest';fetchJobs();}
async function fetchJobs(){const f=getFilters();const p=new URLSearchParams(Object.fromEntries(Object.entries(f).filter(([,v])=>v)));const res=await fetch(`${BASE}/api/jobs?${p}`);const data=await res.json();renderJobs(data.jobs||[]);}
function renderJobs(jobs){const grid=document.getElementById('jobs-container');const none=document.getElementById('no-results');document.getElementById('job-count').textContent=`${jobs.length} <?= t('found_jobs') ?>`;if(!jobs.length){grid.innerHTML='';none.style.display='block';return;}none.style.display='none';const savedIds=<?= json_encode($savedIds) ?>;grid.innerHTML=jobs.map(job=>{const saved=savedIds.includes(job.id);const tCls=(job.job_type||'').toLowerCase().replace('-','');const dl=new Date(job.deadline).toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'});const days=Math.ceil((new Date(job.deadline)-new Date())/86400000);const closing=days<=3&&days>=0;const cnt=parseInt(job.applicant_count)||0;const cc=cnt<5?'#22c55e':(cnt<20?'#f59e0b':'#ef4444');const verifiedBadge=job.verified?'<span class=\"verified-badge\" title=\"Verified Employer\">✓ Verified</span>':'';
        const logo=job.company_logo?`<img src="<?= UPLOAD_URL ?>${job.company_logo}" class="company-logo" alt="">`:`<div class="company-logo-placeholder">🏢</div>`;const sal=job.salary_range?`<div style="font-size:.78rem;color:#22c55e">💰 ${job.salary_range}</div>`:`<div style="font-size:.78rem;color:var(--muted)"><?= t('salary_undisclosed') ?></div>`;const dl_html=closing?`<span class="badge badge-closed closing-soon">⚡ ${days}d left</span>`:`<span>🗓 ${dl}</span>`;return`<div class="job-card"><div class="job-card-top">${logo}<button class="btn-save ${saved?'saved':''}" onclick="toggleSave(this,${job.id})">${saved?'♥':'♡'}</button></div><h3>${job.title}</h3><div class="company">${job.company_name}${verifiedBadge}</div><div class="meta"><span>📍 ${job.location||'—'}</span>${dl_html}<span class="badge badge-${tCls}">${job.job_type}</span></div><div style="font-size:.78rem;color:var(--muted);margin:.3rem 0"><span class="competition-dot" style="background:${cc}"></span>${cnt} <?= t('applicants') ?></div>${sal}<div class="actions" style="margin-top:.7rem"><a href="${BASE}/jobs/${job.id}" class="btn btn-primary btn-sm"><?= t('view_apply') ?></a></div></div>`;}).join('');}
['search-input','filter-location','filter-salary'].forEach(id=>document.getElementById(id).addEventListener('input',()=>{clearTimeout(debounce);debounce=setTimeout(fetchJobs,350);}));
['filter-category','filter-type','sort-select'].forEach(id=>document.getElementById(id).addEventListener('change',fetchJobs));
async function toggleSave(btn,jobId){const res=await fetch(`${BASE}/api/saved-jobs/toggle`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({job_id:jobId})});const data=await res.json();if(data.action==='saved'){btn.classList.add('saved');btn.textContent='♥';}if(data.action==='removed'){btn.classList.remove('saved');btn.textContent='♡';}}
document.querySelectorAll('.match-fill').forEach(el=>{const w=el.style.width;el.style.width='0';setTimeout(()=>el.style.width=w,200);});
</script>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
