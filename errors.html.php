<?php
if ($errors === []) {
    return;
}
?>
<div class="error-summary" id="error-summary" role="alert" tabindex="-1" aria-labelledby="error-summary-title">
    <h3 id="error-summary-title">There is a problem</h3>
    <ul>
        <?php foreach ($errors as $field => $message): ?>
            <li><?php if (is_string($field)): ?><a href="#<?= h($field) ?>"><?= h($message) ?></a><?php else: ?><?= h($message) ?><?php endif; ?></li>
        <?php endforeach; ?>
    </ul>
</div>
