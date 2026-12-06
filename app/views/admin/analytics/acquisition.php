<?php
require __DIR__ . '/_range.php';
?>
<div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
    <section class="border border-divider bg-white p-4">
        <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Source</h2>
        <?= $shareTable($sources, 'Source') ?>
    </section>
    <section class="border border-divider bg-white p-4">
        <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Medium</h2>
        <?= $shareTable($mediums, 'Medium') ?>
    </section>
    <section class="border border-divider bg-white p-4">
        <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Campaigns</h2>
        <?= $shareTable($campaigns, 'Campaign') ?>
    </section>
    <section class="border border-divider bg-white p-4">
        <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Landing pages</h2>
        <?= $shareTable($landing, 'Landing page') ?>
    </section>
</div>
