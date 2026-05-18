<?php
$pageTitle = t('profile_title') . ' — TalentBridge';
$pct = profileCompleteness($user, ($role==='employer'?$employerProfile:$seekerProfile), $role);
$pctColor = $pct >= 80 ? '#22c55e' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<!-- Profile completeness progress bar -->
<div class="progress-wrap">
    <div class="progress-label">
        <span>
            <?php if ($pct < 100): ?>
                ⚠️ <?= t('profile_incomplete') ?> — complete your profile to unlock all features
            <?php else: ?>
                ✅ <?= t('profile_complete') ?>
            <?php endif; ?>
        </span>
        <span style="color:<?= $pctColor ?>;font-weight:700"><?= $pct ?>%</span>
    </div>
    <div class="progress-bar">
        <div class="progress-fill" style="width:<?= $pct ?>%;background:linear-gradient(90deg,<?= $pctColor ?>,<?= $pctColor ?>aa)"></div>
    </div>
    <?php if ($pct < 100): ?>
    <div style="font-size:.78rem;color:var(--muted);margin-top:.4rem">
        Fill in all fields below to reach 100%
    </div>
    <?php endif; ?>
</div>

<div class="page-header">
    <h1><?= $role==='employer' ? '🏢 '.t('profile_title') : '🧑‍💼 '.t('profile_title') ?></h1>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;max-width:960px">

<!-- Profile form -->
<div>
<div class="card" style="padding:2rem">
    <h2 style="margin-bottom:1.5rem;font-size:1.2rem">
        <?= $role==='employer' ? 'Company Details' : 'Professional Details' ?>
    </h2>
    <form method="POST" action="<?= BASE_URL ?>/profile" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <?php if ($role === 'employer'): ?>
            <div class="form-group">
                <label>Company Name *</label>
                <input type="text" name="company_name" value="<?= e($employerProfile['company_name']??'') ?>" required>
                <?php if (!empty($errors['company_name'])): ?><div class="field-error"><?= e($errors['company_name']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Industry *</label>
                <select name="industry" required>
                    <option value="">Select industry…</option>
                    <?php foreach(['Technology','Finance','Healthcare','Education','Retail','Manufacturing','Media','Consulting','Other'] as $ind): ?>
                        <option value="<?= e($ind) ?>" <?= ($employerProfile['industry']??'')===$ind?'selected':'' ?>><?= e($ind) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['industry'])): ?><div class="field-error"><?= e($errors['industry']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="4"><?= e($employerProfile['description']??'') ?></textarea>
            </div>
            <div class="form-group">
                <label>Website URL</label>
                <input type="url" name="website" value="<?= e($employerProfile['website']??'') ?>" placeholder="https://…">
            </div>
            <div class="form-group">
                <label>Company Logo (PNG/JPG, max 2MB)</label>
                <?php if ($user['file_path']): ?>
                    <img src="<?= UPLOAD_URL.e($user['file_path']) ?>" alt="Logo"
                         style="height:50px;margin-bottom:.5rem;display:block;border-radius:6px">
                <?php endif; ?>
                <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp">
                <?php if (!empty($errors['logo'])): ?><div class="field-error"><?= e($errors['logo']) ?></div><?php endif; ?>
            </div>
            <?php if (!empty($employerProfile['verified'])): ?>
                <div style="color:var(--accent);font-size:.9rem;margin-bottom:1rem">✓ Verified Employer</div>
            <?php endif; ?>

        <?php elseif ($role === 'seeker'): ?>
            <div class="form-group">
                <label>Headline * <span style="color:var(--muted);font-weight:400">(e.g. "Junior PHP Developer")</span></label>
                <input type="text" name="headline" value="<?= e($seekerProfile['headline']??'') ?>" required>
                <?php if (!empty($errors['headline'])): ?><div class="field-error"><?= e($errors['headline']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Skills <span style="color:var(--muted);font-weight:400">(comma-separated)</span></label>
                <input type="text" name="skills" id="skills-input"
                       value="<?= e($seekerProfile['skills']??'') ?>"
                       placeholder="PHP, MySQL, JavaScript, Laravel…">
                <div id="skill-tags" style="display:flex;flex-wrap:wrap;gap:.4rem;margin-top:.5rem"></div>
            </div>
            <div class="form-group">
                <label>Years of Experience</label>
                <input type="number" name="years_experience" min="0" max="50"
                       value="<?= (int)($seekerProfile['years_experience']??0) ?>">
            </div>
            <div class="form-group">
                <label><?= t('default_cover') ?>
                    <span style="color:var(--muted);font-weight:400;font-size:.8rem"> — used for Quick Apply</span>
                </label>
                <textarea name="default_cover_letter" rows="5"
                          placeholder="<?= t('default_cover_ph') ?>"><?= e($seekerProfile['default_cover_letter']??'') ?></textarea>
            </div>
            <div class="form-group">
                <label>Resume PDF (max 2MB)</label>
                <?php if ($user['file_path']): ?>
                    <a href="<?= UPLOAD_URL.e($user['file_path']) ?>" target="_blank"
                       class="btn btn-sm btn-outline" style="margin-bottom:.5rem">📄 View Current Resume</a><br>
                <?php endif; ?>
                <input type="file" name="resume" accept=".pdf">
                <?php if (!empty($errors['resume'])): ?><div class="field-error"><?= e($errors['resume']) ?></div><?php endif; ?>
            </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary"><?= t('save_profile') ?></button>
    </form>
</div>
</div>

<!-- Right column: password + account info -->
<div>
<div class="card" style="padding:2rem">
    <h2 style="margin-bottom:1.5rem;font-size:1.2rem">Change Password</h2>
    <form method="POST" action="<?= BASE_URL ?>/profile">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
            <label>Current Password</label>
            <input type="password" name="current_password">
            <?php if (!empty($errors['current_password'])): ?><div class="field-error"><?= e($errors['current_password']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
            <label>New Password (min 8 chars)</label>
            <input type="password" name="new_password">
            <?php if (!empty($errors['new_password'])): ?><div class="field-error"><?= e($errors['new_password']) ?></div><?php endif; ?>
        </div>
        <button type="submit" class="btn btn-outline">Update Password</button>
    </form>
</div>

<div class="card" style="padding:1.5rem">
    <h3 style="margin-bottom:1rem;font-size:1rem;color:var(--muted)">Account Info</h3>
    <p><strong>Name:</strong> <?= e($user['name']) ?></p>
    <p style="margin-top:.5rem"><strong>Email:</strong> <?= e($user['email']) ?></p>
    <p style="margin-top:.5rem"><strong>Role:</strong> <span class="badge badge-active"><?= e($user['role']) ?></span></p>
    <p style="margin-top:.5rem"><strong>Member since:</strong> <?= date('M j, Y', strtotime($user['created_at'])) ?></p>
    <!-- Completeness breakdown -->
    <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--border)">
        <div style="font-size:.82rem;color:var(--muted);margin-bottom:.5rem">Profile completeness: <?= $pct ?>%</div>
        <div class="progress-bar" style="height:6px">
            <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $pctColor ?>"></div>
        </div>
    </div>
</div>
</div>

</div><!-- /grid -->

<script>
// Skill tags preview
const input = document.getElementById('skills-input');
const tags  = document.getElementById('skill-tags');
if (input && tags) {
    function renderTags() {
        const skills = input.value.split(',').map(s=>s.trim()).filter(Boolean);
        tags.innerHTML = skills.map(s =>
            `<span style="background:var(--surface2);border:1px solid var(--border);border-radius:20px;padding:.15rem .6rem;font-size:.78rem;color:var(--accent)">${s}</span>`
        ).join('');
    }
    input.addEventListener('input', renderTags);
    renderTags();
}

// Pre-fill skill from job detail gap chip
const urlParams = new URLSearchParams(window.location.search);
const addSkill  = urlParams.get('add_skill');
if (addSkill && input) {
    const current = input.value.trim();
    const skills  = current ? current.split(',').map(s=>s.trim()) : [];
    if (!skills.map(s=>s.toLowerCase()).includes(addSkill.toLowerCase())) {
        skills.push(addSkill);
        input.value = skills.join(', ');
        renderTags();
        input.scrollIntoView({behavior:'smooth'});
        input.style.borderColor = 'var(--success)';
    }
}

// Animate progress bar
document.querySelectorAll('.progress-fill').forEach(el => {
    const w = el.style.width; el.style.width = '0';
    setTimeout(() => el.style.width = w, 300);
});
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
