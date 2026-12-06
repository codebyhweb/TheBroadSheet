<div class="space-y-4">

    <form action="/managedm/redirects" method="POST" class="flex flex-wrap items-end gap-2 border border-divider bg-white p-3">
        <?= csrf_field() ?>
        <div class="min-w-[180px] flex-1">
            <label for="source_path" class="mb-1 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">From Path</label>
            <input id="source_path" type="text" name="source_path" required placeholder="/old-url" class="w-full border border-divider px-2.5 py-2 font-mono text-[12px] focus:border-navy focus:outline-none">
        </div>
        <div class="min-w-[180px] flex-1">
            <label for="target_path" class="mb-1 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">To Path</label>
            <input id="target_path" type="text" name="target_path" required placeholder="/politics/new-url" class="w-full border border-divider px-2.5 py-2 font-mono text-[12px] focus:border-navy focus:outline-none">
        </div>
        <button type="submit" class="bg-navy px-4 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">Add</button>
    </form>

    <div class="overflow-x-auto border border-divider bg-white">
        <table class="w-full min-w-[620px] text-left text-[13px]">
            <thead class="border-b border-divider bg-paper text-[10px] uppercase tracking-[0.1em] text-muted">
                <tr>
                    <th class="px-3 py-2.5 font-bold">From</th>
                    <th class="px-3 py-2.5 font-bold">To</th>
                    <th class="px-3 py-2.5 font-bold">Code</th>
                    <th class="px-3 py-2.5 font-bold">Hits</th>
                    <th class="px-3 py-2.5 text-right font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-divider">
                <?php if (empty($redirects)): ?>
                <tr><td colspan="5" class="px-3 py-8 text-center text-muted">No redirects configured.</td></tr>
                <?php endif; ?>
                <?php foreach ($redirects as $r): ?>
                <tr class="hover:bg-paper">
                    <td class="px-3 py-2.5 font-mono text-[12px] text-navy"><?= htmlspecialchars($r['source_path']) ?></td>
                    <td class="px-3 py-2.5 font-mono text-[12px] text-muted"><?= htmlspecialchars($r['target_path']) ?></td>
                    <td class="px-3 py-2.5 text-muted"><?= (int)$r['status_code'] ?></td>
                    <td class="px-3 py-2.5 text-muted"><?= (int)$r['hits'] ?></td>
                    <td class="px-3 py-2.5 text-right">
                        <form action="/managedm/redirects/<?= (int)$r['id'] ?>/delete" method="POST" data-confirm="Delete this redirect?">
                            <?= csrf_field() ?>
                            <button type="submit" class="text-[11px] font-semibold text-breaking hover:underline">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="text-[11px] text-muted">Auto-generated whenever a published article's URL changes. Run <code class="bg-paper px-1">php cli/sync-redirects.php</code> to reconcile paths after bulk edits.</p>

    <?php require __DIR__ . '/../_pagination.php'; ?>
</div>
