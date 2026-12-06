<?php
$now = time();
?>
<div class="space-y-4">

    <div class="overflow-x-auto border border-divider bg-white">
        <table class="w-full min-w-[800px] text-left text-[13px]">
            <thead class="border-b border-divider bg-paper text-[10px] uppercase tracking-[0.1em] text-muted">
                <tr>
                    <th class="px-3 py-2.5 font-bold">Headline</th>
                    <th class="px-3 py-2.5 font-bold">Priority</th>
                    <th class="px-3 py-2.5 font-bold">Window</th>
                    <th class="px-3 py-2.5 font-bold">State</th>
                    <th class="px-3 py-2.5 text-right font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-divider">
                <?php if (empty($items)): ?>
                <tr><td colspan="5" class="px-3 py-8 text-center text-muted">No breaking alerts. The ticker is hidden on the site.</td></tr>
                <?php endif; ?>
                <?php foreach ($items as $it): ?>
                <?php
                $expired = !empty($it['expires_at']) && strtotime($it['expires_at']) < $now;
                $notStarted = !empty($it['starts_at']) && strtotime($it['starts_at']) > $now;
                $live = (int)$it['is_active'] === 1 && !$expired && !$notStarted;
                ?>
                <tr class="hover:bg-paper">
                    <td class="max-w-[320px] px-3 py-2.5">
                        <p class="truncate font-semibold text-navy"><?= htmlspecialchars($it['headline']) ?></p>
                        <p class="truncate text-[11px] text-muted"><?= htmlspecialchars($it['target_url'] ?? '—') ?></p>
                    </td>
                    <td class="px-3 py-2.5 text-muted"><?= (int)$it['priority'] ?></td>
                    <td class="whitespace-nowrap px-3 py-2.5 text-[11px] text-muted">
                        <?= date('j M H:i', strtotime($it['starts_at'])) ?><br>
                        <?= $it['expires_at'] ? date('j M H:i', strtotime($it['expires_at'])) : 'no expiry' ?>
                    </td>
                    <td class="px-3 py-2.5">
                        <?php if ($live): ?>
                        <span class="inline-block border border-breaking/30 bg-breaking/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] text-breaking">Live</span>
                        <?php elseif ($expired): ?>
                        <span class="inline-block border border-divider bg-paper px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] text-muted">Expired</span>
                        <?php elseif ($notStarted): ?>
                        <span class="inline-block border border-link/30 bg-link/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] text-link">Scheduled</span>
                        <?php else: ?>
                        <span class="inline-block border border-divider bg-paper px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] text-muted">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="whitespace-nowrap px-3 py-2.5 text-right">
                        <a href="/managedm/breaking/edit/<?= (int)$it['id'] ?>" class="text-[11px] font-semibold text-link hover:text-navy">Edit</a>
                        <form action="/managedm/breaking/<?= (int)$it['id'] ?>/toggle" method="POST" class="ml-2 inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="text-[11px] font-semibold text-muted hover:text-navy"><?= (int)$it['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                        <form action="/managedm/breaking/<?= (int)$it['id'] ?>/delete" method="POST" class="ml-2 inline" data-confirm="Remove this alert? The linked article is not deleted.">
                            <?= csrf_field() ?>
                            <button type="submit" class="text-[11px] font-semibold text-breaking hover:underline">Remove</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="text-[11px] text-muted">Ordering rule: highest priority first, then newest. Expired alerts, inactive alerts and alerts pointing at unpublished articles never appear in the ticker.</p>
</div>
