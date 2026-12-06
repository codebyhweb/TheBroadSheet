<?php
require __DIR__ . '/_range.php';
?>
<div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
    <?php foreach ([
        ['Device category', $devices, 'Device'],
        ['Browser', $browsers, 'Browser'],
        ['Operating system', $systems, 'Operating system'],
    ] as $block): ?>
        <section class="border border-divider bg-white p-4">
            <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted"><?= htmlspecialchars($block[0]) ?></h2>
            <?= $shareTable($block[1], $block[2]) ?>
        </section>
    <?php endforeach; ?>
</div>
