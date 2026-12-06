<div class="space-y-4">

    <div class="grid grid-cols-3 gap-3">
        <div class="border border-divider bg-white px-4 py-3">
            <div class="text-[10px] font-bold uppercase tracking-[0.12em] text-muted">Total</div>
            <div class="mt-1 font-serif text-2xl font-bold text-navy"><?= number_format($stats['total']) ?></div>
        </div>
        <div class="border border-divider bg-white px-4 py-3">
            <div class="text-[10px] font-bold uppercase tracking-[0.12em] text-muted">Subscribed</div>
            <div class="mt-1 font-serif text-2xl font-bold text-success"><?= number_format($stats['subscribed']) ?></div>
        </div>
        <div class="border border-divider bg-white px-4 py-3">
            <div class="text-[10px] font-bold uppercase tracking-[0.12em] text-muted">Unsubscribed</div>
            <div class="mt-1 font-serif text-2xl font-bold text-muted"><?= number_format($stats['unsubscribed']) ?></div>
        </div>
    </div>

    <?php if (\core\Access::can('newsletter.view')): ?>
    <a href="/managedm/newsletter/export" class="inline-block border border-navy px-4 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-navy transition hover:bg-navy hover:text-white">Export CSV</a>
    <?php endif; ?>

    <div class="overflow-x-auto border border-divider bg-white">
        <table class="w-full min-w-[560px] text-left text-[13px]">
            <thead class="border-b border-divider bg-paper text-[10px] uppercase tracking-[0.1em] text-muted">
                <tr>
                    <th class="px-3 py-2.5 font-bold">Email</th>
                    <th class="px-3 py-2.5 font-bold">Name</th>
                    <th class="px-3 py-2.5 font-bold">Status</th>
                    <th class="px-3 py-2.5 font-bold">Joined</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-divider">
                <?php if (empty($subscribers)): ?>
                <tr><td colspan="4" class="px-3 py-8 text-center text-muted">No subscribers yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($subscribers as $s): ?>
                <tr class="hover:bg-paper">
                    <td class="px-3 py-2.5 font-semibold text-navy"><?= htmlspecialchars($s['email']) ?></td>
                    <td class="px-3 py-2.5 text-muted"><?= htmlspecialchars((string)($s['name'] ?? '—')) ?></td>
                    <td class="px-3 py-2.5">
                        <span class="inline-block border px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] <?= $s['status'] === 'subscribed' ? 'border-success/30 bg-success/10 text-success' : 'border-divider bg-paper text-muted' ?>"><?= htmlspecialchars($s['status']) ?></span>
                    </td>
                    <td class="whitespace-nowrap px-3 py-2.5 text-[11px] text-muted"><?= date('j M Y', strtotime($s['created_at'] ?? 'now')) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php require __DIR__ . '/../_pagination.php'; ?>
</div>
