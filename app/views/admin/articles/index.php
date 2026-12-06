<?php
$statusTone = [
    'published' => 'bg-success/10 text-success border-success/30',
    'draft' => 'bg-paper text-muted border-divider',
    'submitted' => 'bg-gold/20 text-gold-deep border-gold/40',
    'approved' => 'bg-link/10 text-link border-link/30',
    'scheduled' => 'bg-link/10 text-link border-link/30',
    'rejected' => 'bg-breaking/10 text-breaking border-breaking/30',
    'unpublished' => 'bg-paper text-muted border-divider',
    'archived' => 'bg-paper text-muted border-divider',
];
$query = static function (array $overrides) use ($filters): string {
    $params = array_filter(array_merge([
        'status' => $filters['status'],
        'category' => $filters['category'] ?: '',
        'q' => $filters['q'],
    ], $overrides), static fn($v) => $v !== '' && $v !== null);
    return '/managedm/articles' . ($params ? '?' . http_build_query($params) : '');
};
?>
<div class="space-y-4">

    <form action="/managedm/articles" method="GET" class="flex flex-wrap items-end gap-2 border border-divider bg-white p-3">
        <div class="min-w-[160px] flex-1">
            <label for="f-q" class="mb-1 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Search</label>
            <input id="f-q" type="search" name="q" value="<?= htmlspecialchars($filters['q']) ?>" placeholder="Headline or slug" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
        </div>
        <div>
            <label for="f-status" class="mb-1 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Status</label>
            <select id="f-status" name="status" class="border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                <option value="">All</option>
                <?php foreach ($statuses as $slug => $label): ?>
                <option value="<?= $slug ?>" <?= $filters['status'] === $slug ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="f-cat" class="mb-1 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Category</label>
            <select id="f-cat" name="category" class="border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                <option value="">All</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= (int)$filters['category'] === (int)$cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-navy px-4 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">Filter</button>
        <a href="/managedm/articles" class="px-3 py-2 text-[11px] font-semibold text-muted hover:text-navy">Reset</a>
    </form>

    <p class="text-[12px] text-muted"><?= (int)$total ?> article<?= $total === 1 ? '' : 's' ?></p>

    <div class="overflow-x-auto border border-divider bg-white">
        <table class="w-full min-w-[720px] text-left text-[13px]">
            <thead class="border-b border-divider bg-paper text-[10px] uppercase tracking-[0.1em] text-muted">
                <tr>
                    <th class="px-3 py-2.5 font-bold">Headline</th>
                    <th class="px-3 py-2.5 font-bold">Category</th>
                    <th class="px-3 py-2.5 font-bold">Author</th>
                    <th class="px-3 py-2.5 font-bold">Status</th>
                    <th class="px-3 py-2.5 font-bold">Updated</th>
                    <th class="px-3 py-2.5 text-right font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-divider">
                <?php if (empty($articles)): ?>
                <tr><td colspan="6" class="px-3 py-8 text-center text-muted">No articles match these filters.</td></tr>
                <?php endif; ?>
                <?php foreach ($articles as $a): ?>
                <tr class="hover:bg-paper">
                    <td class="max-w-[280px] px-3 py-2.5">
                        <a href="/managedm/articles/edit/<?= htmlspecialchars($a['uuid']) ?>" class="block truncate font-semibold text-navy hover:text-gold-deep"><?= htmlspecialchars($a['title']) ?></a>
                        <span class="text-[11px] text-muted">/<?= htmlspecialchars($a['slug']) ?></span>
                    </td>
                    <td class="px-3 py-2.5 text-muted"><?= htmlspecialchars($a['category_name'] ?? '—') ?></td>
                    <td class="px-3 py-2.5 text-muted"><?= htmlspecialchars(trim(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? '')) ?: ($a['username'] ?? '—')) ?></td>
                    <td class="px-3 py-2.5">
                        <span class="inline-block border px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] <?= $statusTone[$a['status']] ?? 'border-divider text-muted' ?>"><?= htmlspecialchars(\app\models\Taxonomy::statusLabel($a['status'])) ?></span>
                    </td>
                    <td class="whitespace-nowrap px-3 py-2.5 text-[11px] text-muted"><?= date('j M Y', strtotime($a['updated_at'] ?? 'now')) ?></td>
                    <td class="whitespace-nowrap px-3 py-2.5 text-right">
                        <a href="/managedm/articles/edit/<?= htmlspecialchars($a['uuid']) ?>" class="text-[11px] font-semibold text-link hover:text-navy">Edit</a>
                        <?php if ($a['status'] === 'published'): ?>
                        <a href="/article/<?= htmlspecialchars($a['uuid']) ?>" target="_blank" rel="noopener" class="ml-2 text-[11px] font-semibold text-muted hover:text-navy">View</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php
    $perPage = $perPage ?? 20;
    $shown = $shown ?? count($articles ?? []);
    $total = $total ?? (($page - 1) * $perPage + $shown);
    $buildUrl = $buildUrl ?? static fn(int $p): string => $query(['page' => $p]);
    require __DIR__ . '/../_pagination.php';
    ?>
</div>
