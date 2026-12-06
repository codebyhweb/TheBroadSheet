<?php
require __DIR__ . '/_range.php';
?>
<div class="grid grid-cols-1 gap-4 xl:grid-cols-[1fr_1.2fr]">
    <section class="border border-divider bg-white p-4">
        <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Event summary</h2>
        <?php if (empty($summary)): ?>
            <p class="py-10 text-center text-[12px] text-muted">No events recorded for this period.</p>
        <?php else: ?>
            <table class="w-full text-[12.5px]">
                <thead class="border-b border-divider text-[10px] uppercase tracking-[0.08em] text-muted">
                    <tr>
                        <th class="py-2 text-left font-bold">Event</th>
                        <th class="py-2 text-right font-bold">Count</th>
                        <th class="py-2 text-right font-bold">Users</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-divider">
                    <?php foreach ($summary as $e): ?>
                        <tr>
                            <td class="max-w-0 truncate py-2 pr-3">
                                <span class="font-semibold text-ink"><?= htmlspecialchars($e['event_name']) ?></span>
                                <?php if ($e['event_category'] !== ''): ?>
                                    <span class="ml-1.5 bg-paper px-1.5 py-0.5 text-[10px] uppercase tracking-wide text-muted"><?= htmlspecialchars($e['event_category']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="py-2 text-right font-semibold text-ink"><?= number_format((int)$e['total']) ?></td>
                            <td class="py-2 text-right text-muted"><?= number_format((int)$e['users']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="border border-divider bg-white">
        <div class="border-b border-divider px-4 py-3">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Recent events</h2>
        </div>
        <?php if (empty($recent)): ?>
            <p class="px-4 py-14 text-center text-[12px] text-muted">Nothing yet.</p>
        <?php else: ?>
            <ul class="max-h-[560px] divide-y divide-divider overflow-y-auto">
                <?php foreach ($recent as $e): ?>
                    <li class="px-4 py-2.5">
                        <div class="flex items-baseline justify-between gap-3">
                            <span class="truncate text-[12.5px] font-semibold text-ink"><?= htmlspecialchars($e['event_name']) ?></span>
                            <span class="shrink-0 text-[11px] text-muted"><?= htmlspecialchars($e['when_label']) ?></span>
                        </div>
                        <p class="mt-0.5 truncate text-[11px] text-muted">
                            <?= htmlspecialchars($e['page_path']) ?>
                            <?php if (!empty($e['params'])):
                                $pairs = [];
                                $decoded = json_decode((string)$e['params'], true);
                                if (is_array($decoded)) {
                                    foreach (array_slice($decoded, 0, 4) as $k => $v) {
                                        $pairs[] = $k . '=' . (is_scalar($v) ? (string)$v : '…');
                                    }
                                }
                                echo '· ' . htmlspecialchars(implode(', ', $pairs));
                            endif; ?>
                        </p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
