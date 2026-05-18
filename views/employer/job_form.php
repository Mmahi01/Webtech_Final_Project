<?php $isEdit = isset($job); ?>
<?php $pageTitle = ($isEdit?'Edit Job':'Post New Job') . ' — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
    <h1><?= $isEdit ? '✏️ Edit Job' : '📝 Post New Job' ?></h1>
    <a href="<?= BASE_URL ?>/employer/dashboard" class="btn btn-outline"><?= t('back') ?></a>
</div>

<div style="max-width:700px">
<div class="card" style="padding:2rem">
<?php if (!empty($errors['db'])): ?>
    <div class="alert alert-error"><?= e($errors['db']) ?></div>
<?php endif; ?>
<form method="POST" action="<?= $isEdit ? BASE_URL.'/employer/edit/'.$job['id'] : BASE_URL.'/employer/create' ?>">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div class="form-row">
        <div class="form-group">
            <label>Job Title *</label>
            <input type="text" name="title" value="<?= e($old['title']??'') ?>" required placeholder="e.g. Senior PHP Developer">
            <?php if (!empty($errors['title'])): ?><div class="field-error"><?= e($errors['title']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
            <label>Category *</label>
            <select name="category_id" required>
                <option value="">Select…</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= ($old['category_id']??'')==$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['category_id'])): ?><div class="field-error"><?= e($errors['category_id']) ?></div><?php endif; ?>
        </div>
    </div>

    <div class="form-group">
        <label>Job Description *</label>
        <textarea name="description" rows="6" required><?= e($old['description']??'') ?></textarea>
        <?php if (!empty($errors['description'])): ?><div class="field-error"><?= e($errors['description']) ?></div><?php endif; ?>
    </div>

    <div class="form-group">
        <label>Requirements</label>
        <textarea name="requirements" rows="4" placeholder="• 3+ years PHP&#10;• MySQL proficiency…"><?= e($old['requirements']??'') ?></textarea>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>Salary Range</label>
            <input type="text" name="salary_range" value="<?= e($old['salary_range']??'') ?>" placeholder="e.g. $3,000–$5,000/month">
        </div>
        <div class="form-group">
            <label>Location</label>
            <input type="text" name="location" value="<?= e($old['location']??'') ?>" placeholder="e.g. Remote, Dhaka">
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>Job Type *</label>
            <div class="radio-group" style="margin-top:.5rem">
                <?php foreach(['Full-time','Part-time','Remote'] as $type): ?>
                <label>
                    <input type="radio" name="job_type" value="<?= $type ?>"
                        <?= (($old['job_type']??'Full-time')===$type)?'checked':'' ?>>
                    <?= $type ?>
                </label>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($errors['job_type'])): ?><div class="field-error"><?= e($errors['job_type']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
            <label>Application Deadline *</label>
            <input type="date" name="deadline" value="<?= e($old['deadline']??'') ?>" min="<?= date('Y-m-d') ?>" required>
            <?php if (!empty($errors['deadline'])): ?><div class="field-error"><?= e($errors['deadline']) ?></div><?php endif; ?>
        </div>
    </div>

    <!-- Blind review toggle -->
    <div class="form-group">
        <div style="background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:1rem">
            <label style="display:flex;align-items:flex-start;gap:.8rem;cursor:pointer;color:var(--text)">
                <input type="checkbox" name="blind_review" value="1"
                       <?= !empty($old['blind_review'])?'checked':'' ?> style="margin-top:.2rem;flex-shrink:0">
                <div>
                    <div style="font-weight:600">🎭 <?= t('blind_review') ?></div>
                    <div style="color:var(--muted);font-size:.82rem;margin-top:.2rem">
                        Hide applicant names and emails during initial review to reduce unconscious bias.
                        Applicants appear as "Applicant #1, #2…" until shortlisted.
                    </div>
                </div>
            </label>
        </div>
    </div>

    <div style="display:flex;gap:1rem;margin-top:.5rem">
        <button type="submit" class="btn btn-primary"><?= $isEdit ? t('save_changes') : 'Post Job' ?></button>
        <a href="<?= BASE_URL ?>/employer/dashboard" class="btn btn-outline"><?= t('cancel') ?></a>
    </div>
</form>
</div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
