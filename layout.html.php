<?php
$current = static function (string $name) use ($menu): string {
    return $menu === $name ? ' aria-current="page"' : '';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> | Internet Joke Database</title>
    <link rel="stylesheet" href="<?= h(asset('assets/jokes.css')) ?>">
    <script src="<?= h(asset('assets/app.js')) ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>

<header class="site-header">
    <div class="wrap">
        <p class="eyebrow">COMP1842 · Web Programming 2</p>
        <h1><a href="<?= h(basePath()) ?>">Internet Joke Database</a></h1>
        <p class="tagline">A little laughter, every day.</p>
    </div>
</header>

<nav class="site-nav" aria-label="Main navigation">
    <div class="wrap nav-inner">
        <a href="<?= h(basePath()) ?>"<?= $current('home') ?>>Home</a>
        <a href="<?= h(url('joke', 'list')) ?>"<?= $current('list') ?>>Jokes List</a>
        <?php if ($user): ?>
            <a href="<?= h(url('joke', 'edit')) ?>"<?= $current('add') ?>>Add a new joke</a>
            <?php if ($isAdmin): ?>
                <a href="<?= h(url('admin', 'dashboard')) ?>" class="admin-link"<?= $current('admin') ?>>Admin</a>
            <?php endif; ?>
            <span class="account">Logged in as <strong><?= h($user['name']) ?></strong><?= $isAdmin ? ' <span class="badge">admin</span>' : '' ?></span>
            <form method="post" action="<?= h(url('login', 'logout')) ?>" class="inline">
                <?= csrfField() ?>
                <button type="submit" class="link-button">Log out</button>
            </form>
        <?php else: ?>
            <span class="account"></span>
            <a href="<?= h(url('author', 'registrationForm')) ?>"<?= $current('register') ?>>Register</a>
            <a href="<?= h(url('login', 'loginForm')) ?>"<?= $current('login') ?>>Log in</a>
        <?php endif; ?>
    </div>
</nav>

<main id="main" class="wrap">
    <?php if (!empty($flash)): ?>
        <p class="flash" role="status"><?= h($flash) ?></p>
    <?php endif; ?>
    <?= $output ?>
</main>

<footer class="site-footer">
    <div class="wrap">&copy; <?= date('Y') ?> Internet Joke Database · COMP1842 coursework</div>
</footer>
</body>
</html>
