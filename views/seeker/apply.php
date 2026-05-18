<?php $pageTitle = 'Apply — ' . e($job['title']); ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>
<div style="max-width:680px">
<div class="page-header">
    <h1>📨 <?= t('cover_letter') ?></h1>
    <a href="<?= BASE_URL ?>/jobs/<?= $job['id'] ?>" class="btn btn-outline"><?= t('back') ?></a>
</div>
<div class="card" style="padding:1.2rem;margin-bottom:1.5rem;border-color:var(--accent2)">
    <strong><?= e($job['title']) ?></strong> at <?= e($job['company_name']) ?>
    <span style="color:var(--muted);margin-left:.8rem">📍 <?= e($job['location']) ?></span>
</div>
<div class="card" style="padding:2rem">
<form method="POST" action="<?= BASE_URL ?>/apply/<?= $job['id'] ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <!-- Quick Apply banner -->
    <?php if (!empty($seekerProfile['default_cover_letter']) || isset($_GET['quick'])): ?>
    <div style="background:rgba(79,142,247,.1);border:1px solid var(--accent);border-radius:8px;padding:1rem;margin-bottom:1.2rem">
        <label style="display:flex;align-items:center;gap:.8rem;cursor:pointer;color:var(--text)">
            <input type="checkbox" name="quick_apply" id="quick-apply-chk" <?= isset($_GET['quick'])?'checked':'' ?>>
            <div>
                <strong><?= t('quick_apply_btn') ?></strong>
                <div style="font-size:.82rem;color:var(--muted);margin-top:.2rem">Uses your saved default cover letter</div>
            </div>
        </label>
    </div>
    <?php endif; ?>

    <div class="form-group" id="cover-letter-group">
        <label><?= t('cover_letter') ?> *</label>
        <textarea name="cover_letter" id="cover-letter-ta" rows="8"
                  placeholder="Tell the employer why you're a great fit…" required><?= e($coverLetter??'') ?></textarea>
        <?php if (!empty($errors['cover_letter'])): ?>
            <div class="field-error"><?= e($errors['cover_letter']) ?></div>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label>Resume</label>
        <?php if ($user['file_path']): ?>
        <div style="background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:1rem;margin-bottom:.8rem">
            <label style="display:flex;align-items:center;gap:.8rem;cursor:pointer;color:var(--text)">
                <input type="radio" name="resume_choice" value="profile" checked>
                <span>✅ Use my profile resume
                    <a href="<?= UPLOAD_URL.e($user['file_path']) ?>" target="_blank" style="font-size:.82rem">(view PDF)</a>
                </span>
            </label>
        </div>
        <div style="background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:1rem">
            <label style="display:flex;align-items:center;gap:.8rem;cursor:pointer;color:var(--text);margin-bottom:.6rem">
                <input type="radio" name="resume_choice" value="new">
                📤 Upload a different resume
            </label>
            <input type="file" name="resume" id="resume-file" accept=".pdf" disabled>
        </div>
        <?php else: ?>
        <input type="file" name="resume" accept=".pdf">
        <?php endif; ?>
        <?php if (!empty($errors['resume'])): ?><div class="field-error"><?= e($errors['resume']) ?></div><?php endif; ?>
    </div>

    <div style="display:flex;gap:1rem">
        <button type="submit" class="btn btn-primary"><?= t('submit_application') ?></button>
        <a href="<?= BASE_URL ?>/jobs/<?= $job['id'] ?>" class="btn btn-outline"><?= t('cancel') ?></a>
    </div>
</form>
</div>
</div>
<script>
const qChk = document.getElementById('quick-apply-chk');
const ta   = document.getElementById('cover-letter-ta');
const grp  = document.getElementById('cover-letter-group');
const dflt = <?= json_encode($seekerProfile['default_cover_letter'] ?? '') ?>;

function applyQuickState() {
    if (!qChk) return;
    if (qChk.checked) {
        ta.value    = dflt;
        ta.disabled = true;
        grp.style.opacity = '.5';
    } else {
        ta.disabled = false;
        grp.style.opacity = '1';
        if (ta.value === dflt) ta.value = '';
    }
}
if (qChk) { qChk.addEventListener('change', applyQuickState); applyQuickState(); }

// Resume radio
document.querySelectorAll('input[name="resume_choice"]').forEach(r => {
    r.addEventListener('change', () => {
        const fi = document.getElementById('resume-file');
        if (fi) fi.disabled = r.value !== 'new';
    });
});
</script>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
