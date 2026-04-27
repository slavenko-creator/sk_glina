<?php
$class = match ($status) {
    'published' => 'status-published',
    'archived'  => 'status-archived',
    default     => 'status-draft'
};
?>
<span class="status-badge <?= $class ?>">
    <?= htmlspecialchars($status) ?>
</span>
