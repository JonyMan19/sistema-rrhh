<?php $flash = get_flash(); ?>
<?php if ($flash): ?>
  <div class="flash-alert flash-<?= h($flash['type']) ?>">
    <?= h($flash['message']) ?>
  </div>
<?php endif; ?>
