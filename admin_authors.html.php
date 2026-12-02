<?php
?>
<?= loadTemplate('partials/admin_nav.html.php', ['active' => 'authors']) ?>

<div class="section-head">
    <div>
        <h2>Authors</h2>
        <p><?= h($total) ?> accounts</p>
    </div>
    <form method="get" action="<?= h(url('author', 'list')) ?>" class="search" role="search">
        <?= routeFields('author', 'list') ?>
        <div>
            <label for="search">Search by email</label>
            <input type="search" id="search" name="search" maxlength="100" value="<?= h($search) ?>">
        </div>
        <button type="submit">Search</button>
    </form>
</div>

<div class="table-wrap">
    <table>
        <caption class="visually-hidden">Author accounts</caption>
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">Email</th>
                <th scope="col">Jokes</th>
                <th scope="col">Role</th>
                <th scope="col">Status</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($authors as $author): ?>
            <?php $isSelf = $author['id'] === $adminId; ?>
            <tr>
                <td><?= h($author['name']) ?><?= $isSelf ? ' <span class="badge">you</span>' : '' ?></td>
                <td><?= h($author['email']) ?></td>
                <td><?= h($author['jokes']) ?></td>
                <td><?= h($author['role']) ?></td>
                <td>
                    <?php if ($author['is_banned']): ?>
                        <span class="badge badge-danger">Blocked</span>
                    <?php elseif (!$author['has_password']): ?>
                        <span class="badge" title="Sample author imported without a password">No login</span>
                    <?php elseif (!$author['is_verified']): ?>
                        <span class="badge" title="Has not opened the confirmation email yet">Unconfirmed</span>
                    <?php else: ?>
                        <span class="badge badge-ok">Active</span>
                    <?php endif; ?>
                </td>
                <td class="row-actions">
                    <a href="<?= h(url('author', 'edit', ['id' => $author['id']])) ?>">Edit</a>
                    <?php if (!$isSelf): ?>
                        <form method="post" action="<?= h(url('author', 'ban')) ?>" class="inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= h($author['id']) ?>">
                            <button type="submit" class="small"><?= $author['is_banned'] ? 'Unblock' : 'Block' ?></button>
                        </form>
                        <form method="post" action="<?= h(url('author', 'delete')) ?>" class="inline"
                              data-confirm="Delete this author and all of their jokes?">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= h($author['id']) ?>">
                            <button type="submit" class="danger small">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Pages">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="<?= h(url('author', 'list', ['search' => $search, 'page' => $i])) ?>" <?= $i === $currentPage ? 'aria-current="page"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
