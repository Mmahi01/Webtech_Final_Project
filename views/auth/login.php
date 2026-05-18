<?php $pageTitle = 'Login — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="auth-wrap">
    <h1>Welcome back</h1>
    <p class="subtitle">Sign in to your TalentBridge account</p>

    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-error"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/login" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <div class="form-group">
            <label>Email address</label>
            <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>"
                   required autofocus autocomplete="username">
            <?php if (!empty($errors['email'])): ?>
                <div class="field-error"><?= e($errors['email']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required autocomplete="current-password">
            <?php if (!empty($errors['password'])): ?>
                <div class="field-error"><?= e($errors['password']) ?></div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:.5rem">
            Sign In
        </button>
    </form>

    <p style="text-align:center;margin-top:1.5rem;color:var(--muted);font-size:.9rem">
        No account? <a href="<?= BASE_URL ?>/register">Create one free</a>
    </p>
    <p style="text-align:center;margin-top:.5rem;color:var(--muted);font-size:.8rem">
        Admin: admin@jobportal.com / Admin@1234
    </p>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
