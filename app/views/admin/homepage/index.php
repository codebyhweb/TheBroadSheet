<?php
$slotNames = ['lead' => 'Lead Story', 'supporting_1' => 'Supporting 1', 'supporting_2' => 'Supporting 2', 'supporting_3' => 'Supporting 3'];
$bySlot = [];
foreach ($slots as $slot) {
    $bySlot[$slot['slot_key']] = $slot;
}
?>
<div class="space-y-5">

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <?php foreach ($slotNames as $key => $label): ?>
        <?php $current = $bySlot[$key] ?? null; ?>
        <div class="border border-divider bg-white p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-muted"><?= $label ?></p>
                    <?php if ($current && !empty($current['title'])): ?>
                    <p class="mt-1 truncate text-[13px] font-semibold text-navy"><?= htmlspecialchars($current['title']) ?></p>
                    <p class="text-[11px] text-muted"><?= htmlspecialchars($current['category_name'] ?? '—') ?> &middot; <?= htmlspecialchars($current['status']) ?></p>
                    <?php else: ?>
                    <p class="mt-1 text-[13px] text-muted">Empty — falls back to the newest eligible story.</p>
                    <?php endif; ?>
                </div>
                <?php if ($current): ?>
                <form action="/managedm/homepage/<?= (int)$current['id'] ?>/clear" method="POST" data-confirm="Clear this slot?">
                    <?= csrf_field() ?>
                    <button type="submit" class="shrink-0 text-[11px] font-semibold text-breaking hover:underline">Clear</button>
                </form>
                <?php endif; ?>
            </div>

            <form action="/managedm/homepage" method="POST" class="mt-3 flex flex-col gap-2 sm:flex-row">
                <?= csrf_field() ?>
                <input type="hidden" name="slot_key" value="<?= $key ?>">
                <select name="article_id" required class="min-w-0 flex-1 border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                    <option value="">Choose article…</option>
                    <?php foreach ($articles as $a): ?>
                    <option value="<?= (int)$a['id'] ?>" <?= (int)($current['article_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>><?= htmlspecialchars($a['title']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="shrink-0 bg-navy px-4 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">Set</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>

    <p class="text-[11px] text-muted">Only published articles appear in the picker. If a curated story is later unpublished or archived, the position automatically falls back to the newest eligible article.</p>
</div>
