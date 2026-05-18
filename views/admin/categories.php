<?php $pageTitle = 'Categories — Admin — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
    <h1>🏷 Job Categories</h1>
    <a href="<?= BASE_URL ?>/admin/dashboard" class="btn btn-outline">← Dashboard</a>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem">

<!-- Create / Edit form -->
<div class="card" style="padding:1.8rem">
    <h2 style="margin-bottom:1.2rem;font-size:1.1rem">
        <?= $editCat ? '✏️ Edit Category' : '+ New Category' ?>
    </h2>
    <form method="POST" action="<?= BASE_URL ?>/admin/categories">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="cat_action" value="<?= $editCat ? 'update' : 'create' ?>">
        <?php if ($editCat): ?>
            <input type="hidden" name="id" value="<?= $editCat['id'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label>Category Name *</label>
            <input type="text" name="name"
                   value="<?= e($editCat['name'] ?? '') ?>" required autofocus>
            <?php if (!empty($errors['name'])): ?>
                <div class="field-error"><?= e($errors['name']) ?></div>
            <?php endif; ?>
        </div>

        <div style="display:flex;gap:.8rem">
            <button type="submit" class="btn btn-primary">
                <?= $editCat ? 'Save Changes' : 'Create Category' ?>
            </button>
            <?php if ($editCat): ?>
                <a href="<?= BASE_URL ?>/admin/categories" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Category list -->
<div>
<div class="card" style="padding:1.5rem">
    <h2 style="margin-bottom:1rem;font-size:1.1rem">All Categories</h2>
    <?php if (empty($categories)): ?>
        <p style="color:var(--muted)">No categories yet.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr><th>#</th><th>Name</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($categories as $cat): ?>
            <tr>
                <td style="color:var(--muted)"><?= $cat['id'] ?></td>
                <td><strong><?= e($cat['name']) ?></strong></td>
                <td>
                    <div style="display:flex;gap:.5rem">
                        <a href="<?= BASE_URL ?>/admin/categories?edit=<?= $cat['id'] ?>"
                           class="btn btn-sm btn-outline">Edit</a>
                        <form method="POST" action="<?= BASE_URL ?>/admin/categories"
                              onsubmit="return confirm('Delete category \'<?= e(addslashes($cat['name'])) ?>\'?')">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="cat_action" value="delete">
                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
</div>

</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
