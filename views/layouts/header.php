<!DOCTYPE html>
<html lang="<?= $_SESSION['lang'] ?? 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'TalentBridge') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="brand" href="<?= BASE_URL ?>"><span class="brand-icon">⬡</span> TalentBridge</a>
    <div class="nav-links">
        <?php if (!empty($_SESSION['user_id'])): ?>
            <?php if ($_SESSION['role'] === 'employer'): ?>
                <a href="<?= BASE_URL ?>/employer/dashboard"><?= t('my_jobs') ?></a>
                <a href="<?= BASE_URL ?>/employer/create"><?= t('nav_post_job') ?></a>
                <a href="<?= BASE_URL ?>/dashboard/employer"><?= t('applications_tab') ?></a>
            <?php elseif ($_SESSION['role'] === 'seeker'): ?>
                <a href="<?= BASE_URL ?>/jobs"><?= t('nav_browse') ?></a>
                <a href="<?= BASE_URL ?>/saved-jobs"><?= t('nav_saved') ?></a>
                <a href="<?= BASE_URL ?>/my-applications"><?= t('nav_applications') ?></a>
            <?php elseif ($_SESSION['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin/dashboard"><?= t('nav_admin') ?></a>
                <a href="<?= BASE_URL ?>/admin/categories">Categories</a>
                <a href="<?= BASE_URL ?>/admin/jobs">All Jobs</a>
                <a href="<?= BASE_URL ?>/admin/employers">Employers</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/profile"><?= t('nav_profile') ?></a>
            <a href="<?= BASE_URL ?>/logout" class="btn-nav-logout"><?= t('nav_logout') ?></a>
            <span class="nav-name">👤 <?= e($_SESSION['name']) ?></span>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/login"><?= t('nav_login') ?></a>
            <a href="<?= BASE_URL ?>/register" class="btn-nav-primary"><?= t('nav_register') ?></a>
        <?php endif; ?>
        <div class="lang-toggle">
            <a href="<?= BASE_URL ?>/lang/en" class="<?= (($_SESSION['lang']??'en')==='en')?'active':'' ?>">EN</a>
            <span style="color:var(--border)">|</span>
            <a href="<?= BASE_URL ?>/lang/bn" class="<?= (($_SESSION['lang']??'')==='bn')?'active':'' ?>">বাং</a>
        </div>
    </div>
</nav>
<div class="container">
<?php foreach (['success','error','info'] as $type): $msg = getFlash($type); if ($msg): ?>
<div class="alert alert-<?= $type ?>"><?= e($msg) ?></div>
<?php endif; endforeach; ?>
