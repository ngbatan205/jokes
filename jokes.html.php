<?php
$filtered = $search !== '' || $categoryId !== null;
?>
<div class="section-head">
    <div>
        <h2>Jokes</h2>
        <p><?= h($totalJokes) ?> <?= $filtered ? 'jokes match your search.' : 'jokes have been submitted to the Internet Joke Database.' ?></p>
    </div>

    <form method="get" action="<?= h(url('joke', 'list')) ?>" class="search" role="search">
        <?= routeFields('joke', 'list') ?>
        <div>
            <label for="search">Search jokes</label>
            <input type="search" id="search" name="search" maxlength="100" value="<?= h($search) ?>">
        </div>
        <div>
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= h($category['id']) ?>"<?= (int) $category['id'] === $categoryId ? ' selected' : '' ?>><?= h($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Search</button>
        <?php if ($filtered): ?>
            <a href="<?= h(url('joke', 'list')) ?>">Clear</a>
        <?php endif; ?>
    </form>
</div>

<?php if ($jokes === []): ?>
    <p>No jokes found.</p>
<?php endif; ?>

<?php foreach ($jokes as $joke): ?>
    <?php $isOwner = $userId !== null && $userId === $joke['authorid']; ?>
    <blockquote class="joke">
        <?php if ($joke['category'] !== null): ?>
            <a class="tag" href="<?= h(url('joke', 'list', ['category' => $joke['categoryid']])) ?>"><?= h($joke['category']) ?></a>
        <?php endif; ?>
        <p><?= nl2br(h($joke['joketext'])) ?></p>
        <footer>
            (by <a href="mailto:<?= h($joke['email']) ?>"><?= h($joke['name']) ?></a>
            on <time datetime="<?= h($joke['jokedate']) ?>"><?= h(date('jS F Y', strtotime((string) $joke['jokedate']))) ?></time>)
        </footer>

        <?php if ($isOwner || $isAdmin): ?>
            <div class="actions">
                <?php if ($isOwner): ?>
                    <a href="<?= h(url('joke', 'edit', ['id' => $joke['id']])) ?>">Edit</a>
                <?php endif; ?>
                <form method="post" action="<?= h(url('joke', 'delete')) ?>" class="inline"
                      data-confirm="Delete this joke?">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= h($joke['id']) ?>">
                    <button type="submit" class="danger"><?= $isOwner ? 'Delete' : 'Remove (admin)' ?></button>
                </form>
            </div>
        <?php endif; ?>
    </blockquote>
<?php endforeach; ?>

<?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Pages">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="<?= h(url('joke', 'list', ['search' => $search, 'category' => $categoryId, 'page' => $i])) ?>" <?= $i === $currentPage ? 'aria-current="page"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
