<?php $pageTitle = 'Register — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="auth-wrap" style="max-width:560px">
    <h1>Create an account</h1>
    <p class="subtitle">Join as an employer or a job seeker</p>

    <form method="POST" action="<?= BASE_URL ?>/register" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <div class="form-group">
            <label>Role</label>
            <div class="radio-group">
                <label>
                    <input type="radio" name="role" value="employer"
                        <?= (($old['role'] ?? '') === 'employer') ? 'checked' : '' ?>>
                    🏢 Employer
                </label>
                <label>
                    <input type="radio" name="role" value="seeker"
                        <?= (($old['role'] ?? 'seeker') === 'seeker') ? 'checked' : '' ?>>
                    🧑‍💼 Job Seeker
                </label>
            </div>
            <?php if (!empty($errors['role'])): ?>
                <div class="field-error"><?= e($errors['role']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" value="<?= e($old['name'] ?? '') ?>" required>
                <?php if (!empty($errors['name'])): ?>
                    <div class="field-error"><?= e($errors['name']) ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>Email address</label>
                <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required>
                <?php if (!empty($errors['email'])): ?>
                    <div class="field-error"><?= e($errors['email']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Password (min 8 chars)</label>
                <input type="password" name="password" required>
                <?php if (!empty($errors['password'])): ?>
                    <div class="field-error"><?= e($errors['password']) ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm" required>
                <?php if (!empty($errors['confirm'])): ?>
                    <div class="field-error"><?= e($errors['confirm']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label id="file-label">Company Logo (PNG/JPG/WebP, max 2MB)</label>
            <input type="file" name="file" id="file-input" accept=".jpg,.jpeg,.png,.webp,.pdf">
            <?php if (!empty($errors['file'])): ?>
                <div class="field-error"><?= e($errors['file']) ?></div>
            <?php endif; ?>
            <div style="color:var(--muted);font-size:.8rem;margin-top:.3rem" id="file-hint">
                Employers: company logo &nbsp;|&nbsp; Seekers: resume PDF
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">
            Create Account
        </button>
    </form>

    <p style="text-align:center;margin-top:1.5rem;color:var(--muted);font-size:.9rem">
        Already have an account? <a href="<?= BASE_URL ?>/login">Sign in</a>
    </p>
</div>

<script>
document.querySelectorAll('input[name="role"]').forEach(r => {
    r.addEventListener('change', () => {
        const lbl  = document.getElementById('file-label');
        const inp  = document.getElementById('file-input');
        const hint = document.getElementById('file-hint');
        if (r.value === 'employer') {
            lbl.textContent  = 'Company Logo (PNG/JPG/WebP, max 2MB) — optional';
            inp.accept       = '.jpg,.jpeg,.png,.webp';
            hint.textContent = 'Upload your company logo';
        } else {
            lbl.textContent  = 'Resume PDF (max 2MB) — optional';
            inp.accept       = '.pdf';
            hint.textContent = 'Upload your resume now or later from your profile';
        }
    });
});
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
