<div class="space-y-4">

    <form action="/managedm/audit" method="GET" class="flex flex-wrap items-end gap-2 border border-divider bg-white p-3">
        <div class="min-w-[180px] flex-1">
            <label for="action" class="mb-1 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Action</label>
            <input id="action" type="text" name="action" value="<?= htmlspecialchars((string)($filters['action'] ?? '')) ?>" placeholder="article.update" class="w-full border border-divider px-2.5 py-2 font-mono text-[12px] focus:border-navy focus:outline-none">
        </div>
        <div class="min-w-[160px] flex-1">
            <label for="target_type" class="mb-1 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Target</label>
            <select id="target_type" name="target_type" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                <option value="">All targets</option>
                <?php foreach (['article', 'category', 'tag', 'media', 'user', 'setting', 'breaking', 'redirect'] as $t): ?>
                <option value="<?= $t ?>" <?= ($filters['target_type'] ?? '') === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-navy px-4 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">Filter</button>
    </form>

    <div class="overflow-x-auto border border-divider bg-white">
        <table class="w-full min-w-[700px] text-left text-[13px]">
            <thead class="border-b border-divider bg-paper text-[10px] uppercase tracking-[0.1em] text-muted">
                <tr>
                    <th class="px-3 py-2.5 font-bold">When</th>
                    <th class="px-3 py-2.5 font-bold">Who</th>
                    <th class="px-3 py-2.5 font-bold">Action</th>
                    <th class="px-3 py-2.5 font-bold">Target</th>
                    <th class="px-3 py-2.5 font-bold">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-divider">
                <?php if (empty($logs)): ?>
                <tr><td colspan="5" class="px-3 py-8 text-center text-muted">No audit entries.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $l): ?>
                <tr class="align-top hover:bg-paper">
                    <td class="whitespace-nowrap px-3 py-2.5 text-[11px] text-muted"><?= date('j M Y H:i:s', strtotime($l['created_at'] ?? 'now')) ?></td>
                    <td class="px-3 py-2.5 text-[12px] text-navy"><?= htmlspecialchars(trim(((string)($l['first_name'] ?? '')) . ' ' . ((string)($l['last_name'] ?? ''))) ?: (string)($l['username'] ?? 'system')) ?></td>
                    <td class="px-3 py-2.5 font-mono text-[11px] text-slate"><?= htmlspecialchars($l['action']) ?></td>
                    <td class="px-3 py-2.5 text-[11px] text-muted"><?= htmlspecialchars((string)($l['target_type'] ?? '—')) ?><?= !empty($l['target_uuid']) ? ' · ' . htmlspecialchars(substr($l['target_uuid'], 0, 8)) : '' ?></td>
                    <td class="px-3 py-2.5 font-mono text-[11px] text-muted"><?= htmlspecialchars((string)($l['ip_address'] ?? '—')) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
