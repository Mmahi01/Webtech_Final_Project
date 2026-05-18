<?php $pageTitle = e($job['title']) . ' — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div style="max-width:960px">
<div style="margin-bottom:1.5rem"><a href="<?= BASE_URL ?>/jobs" class="btn btn-outline btn-sm">← <?= t('back') ?></a></div>

<div class="card" style="padding:2rem;margin-bottom:1.5rem">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem">
        <div>
            <h1 style="font-size:1.6rem;margin-bottom:.4rem"><?= e($job['title']) ?></h1>
            <div style="color:var(--muted)">
                <?= e($job['company_name']) ?>
                <?php if (!empty($job['verified'])): ?><span class="verified-badge" title="Verified Employer">✓ Verified</span><?php endif; ?>
                · <?= e($job['industry']) ?>
            </div>
            <?php if ($employerRating > 0): ?>
                <div class="rating-display" style="margin-top:.4rem">
                    <?= str_repeat('★', round($employerRating)) ?><?= str_repeat('☆', 5-round($employerRating)) ?>
                    <span style="color:var(--muted);font-size:.82rem">(<?= $employerRating ?>)</span>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($job['company_logo']): ?>
            <img src="<?= UPLOAD_URL.e($job['company_logo']) ?>" alt="Logo" style="width:64px;height:64px;object-fit:cover;border-radius:10px;border:1px solid var(--border)">
        <?php endif; ?>
    </div>

    <div style="display:flex;gap:.7rem;flex-wrap:wrap;margin-top:1.2rem">
        <span class="badge badge-<?= strtolower(str_replace('-','',$job['job_type'])) ?>"><?= e($job['job_type']) ?></span>
        <span class="badge badge-active"><?= e($job['category_name']) ?></span>
        <?php if ($job['location']): ?><span style="color:var(--muted);font-size:.85rem">📍 <?= e($job['location']) ?></span><?php endif; ?>
        <?php if ($job['salary_range']): ?><span style="color:#22c55e;font-size:.85rem">💰 <?= e($job['salary_range']) ?></span><?php endif; ?>
        <span style="color:var(--muted);font-size:.85rem">🗓 <?= date('M j, Y', strtotime($job['deadline'])) ?></span>
        <span style="color:var(--muted);font-size:.85rem">👁 <?= number_format($job['view_count']) ?> views</span>
    </div>

    <!-- Match score -->
    <?php if ($matchScore > 0): ?>
    <div class="match-bar-wrap" style="margin-top:1rem;max-width:300px">
        <div class="match-label">
            <span>🎯 Your skill match</span>
            <span style="color:<?= $matchScore>=70?'#22c55e':($matchScore>=40?'#f59e0b':'#ef4444') ?>;font-weight:700"><?= $matchScore ?>%</span>
        </div>
        <div class="match-bar"><div class="match-fill" style="width:<?= $matchScore ?>%;background:<?= $matchScore>=70?'#22c55e':($matchScore>=40?'#f59e0b':'#ef4444') ?>"></div></div>
    </div>
    <?php endif; ?>

    <!-- Skill gaps -->
    <?php if (!empty($gaps)): ?>
    <div style="margin-top:.8rem">
        <div style="font-size:.82rem;color:var(--muted);margin-bottom:.4rem">
            ⚠️ Skills missing from your profile — click to add:
        </div>
        <div class="gap-chips">
            <?php foreach ($gaps as $gap): ?>
                <span class="gap-chip" onclick="addSkill('<?= e(addslashes($gap)) ?>')"><?= e($gap) ?> +</span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div style="margin-top:1.5rem;display:flex;gap:.8rem;align-items:center;flex-wrap:wrap">
        <?php if ($applied): ?>
            <span class="btn btn-success" style="pointer-events:none">✓ <?= t('already_applied') ?></span>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/apply/<?= $job['id'] ?>" class="btn btn-primary"><?= t('apply_now') ?></a>
            <?php if (!empty($seekerProfile['default_cover_letter'])): ?>
                <a href="<?= BASE_URL ?>/apply/<?= $job['id'] ?>?quick=1" class="btn btn-quick"><?= t('quick_apply') ?></a>
            <?php endif; ?>
        <?php endif; ?>
        <button class="btn-save <?= $isSaved?'saved':'' ?>" id="save-btn" onclick="toggleSave(<?= $job['id'] ?>)" style="font-size:1.2rem;padding:.5rem .9rem">
            <?= $isSaved?'♥':'♡' ?>
        </button>
        <span style="color:var(--muted);font-size:.85rem" id="save-label"><?= $isSaved?t('saved'):t('save_job') ?></span>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem">
<div>
    <div class="card" style="padding:2rem">
        <h2 style="margin-bottom:1rem;font-size:1.1rem">Job Description</h2>
        <div style="line-height:1.8;white-space:pre-wrap"><?= e($job['description']) ?></div>
    </div>
    <?php if ($job['requirements']): ?>
    <div class="card" style="padding:2rem">
        <h2 style="margin-bottom:1rem;font-size:1.1rem">Requirements</h2>
        <div style="line-height:1.8;white-space:pre-wrap"><?= e($job['requirements']) ?></div>
    </div>
    <?php endif; ?>

    <!-- Similar Jobs -->
    <?php if (!empty($similarJobs)): ?>
    <div class="card" style="padding:1.5rem">
        <h3 style="margin-bottom:1rem;font-size:1rem;color:var(--muted)"><?= t('similar_jobs') ?></h3>
        <?php foreach ($similarJobs as $sj): ?>
        <a href="<?= BASE_URL ?>/jobs/<?= $sj['id'] ?>" class="similar-card">
            <div class="similar-card-info">
                <div class="similar-card-title"><?= e($sj['title']) ?></div>
                <div class="similar-card-company"><?= e($sj['company_name']) ?> · <?= e($sj['category_name']) ?></div>
                <div style="font-size:.75rem;color:var(--muted);margin-top:.3rem">
                    <?= (int)$sj['applicant_count'] ?> <?= t('applicants') ?> · 🗓 <?= date('M j', strtotime($sj['deadline'])) ?>
                </div>
            </div>
            <span style="color:var(--accent);font-size:1.2rem;align-self:center">→</span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<div>
    <!-- Company info -->
    <div class="card employer-card" style="padding:1.5rem">
        <h3 style="margin-bottom:.8rem;font-size:1rem">About the Company</h3>
        <p style="font-weight:600"><?= e($job['company_name']) ?></p>
        <p style="color:var(--muted);font-size:.85rem;margin-top:.3rem"><?= e($job['industry']) ?></p>
        <?php if ($job['company_desc']): ?>
            <p style="margin-top:.8rem;font-size:.88rem;line-height:1.6"><?= e($job['company_desc']) ?></p>
        <?php endif; ?>
        <?php if ($job['website']): ?>
            <a href="<?= e($job['website']) ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-top:1rem">🌐 Website</a>
        <?php endif; ?>

        <!-- Employer rating form -->
        <?php if ($applied): ?>
        <div style="margin-top:1.2rem;border-top:1px solid var(--border);padding-top:1rem">
            <div style="font-size:.85rem;color:var(--muted);margin-bottom:.5rem"><?= t('rate_employer') ?></div>
            <div class="stars" id="star-row">
                <?php for ($i=1;$i<=5;$i++): ?>
                    <span class="star" data-v="<?= $i ?>" onclick="submitRating(<?= $job['employer_id'] ?>, <?= $i ?>)">★</span>
                <?php endfor; ?>
            </div>
            <div id="rating-thanks" style="display:none;color:var(--success);font-size:.82rem;margin-top:.4rem">Thanks for your feedback!</div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Resume PDF preview -->
    <?php if ($applied && $user['file_path']): ?>
    <div class="card" style="padding:1.2rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.8rem">
            <h3 style="font-size:.95rem;margin:0">📄 Your Resume</h3>
            <a href="<?= UPLOAD_URL.e($user['file_path']) ?>" target="_blank" class="btn btn-outline btn-sm">Download</a>
        </div>
        <div id="pdf-toggle">
            <button class="btn btn-outline btn-sm" onclick="togglePDF()">👁 <?= t('pdf_preview') ?></button>
        </div>
        <div id="pdf-wrap" class="pdf-embed-wrap" style="display:none">
            <iframe src="<?= UPLOAD_URL.e($user['file_path']) ?>#toolbar=0" title="Resume Preview"></iframe>
        </div>
    </div>
    <?php endif; ?>
</div>
</div>
</div>

<script>
function togglePDF(){const w=document.getElementById('pdf-wrap');w.style.display=w.style.display==='none'?'block':'none';}
async function toggleSave(jobId){const btn=document.getElementById('save-btn');const lbl=document.getElementById('save-label');const res=await fetch('<?= BASE_URL ?>/api/saved-jobs/toggle',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({job_id:jobId})});const data=await res.json();if(data.action==='saved'){btn.classList.add('saved');btn.textContent='♥';lbl.textContent='<?= t('saved') ?>';}if(data.action==='removed'){btn.classList.remove('saved');btn.textContent='♡';lbl.textContent='<?= t('save_job') ?>';}}
async function submitRating(employerId, rating){const res=await fetch('<?= BASE_URL ?>/api/rating',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({employer_id:employerId,rating})});document.querySelectorAll('.star').forEach((s,i)=>s.style.color=i<rating?'#f59e0b':'var(--border)');document.getElementById('rating-thanks').style.display='block';}
function addSkill(skill){if(confirm('Add "'+skill+'" to your profile skills?'))window.location='<?= BASE_URL ?>/profile?add_skill='+encodeURIComponent(skill);}
// Animate match bar
document.querySelectorAll('.match-fill').forEach(el=>{const w=el.style.width;el.style.width='0';setTimeout(()=>el.style.width=w,300);});
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
