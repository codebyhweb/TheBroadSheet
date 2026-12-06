<div class="space-y-4">

    <div class="overflow-x-auto border border-divider bg-white">
        <table class="w-full min-w-[560px] text-left text-[13px]">
            <thead class="border-b border-divider bg-paper text-[10px] uppercase tracking-[0.1em] text-muted">
                <tr>
                    <th class="px-3 py-2.5 font-bold">Tag</th>
                    <th class="px-3 py-2.5 font-bold">Slug</th>
                    <th class="px-3 py-2.5 font-bold">Used</th>
                    <th class="px-3 py-2.5 text-right font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-divider">
                <?php if (empty($tags)): ?>
                <tr><td colspan="4" class="px-3 py-8 text-center text-muted">No tags yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($tags as $tag): ?>
                <tr class="hover:bg-paper">
                    <td class="px-3 py-2">
                        <form action="/managedm/tags/<?= (int)$tag['id'] ?>/rename" method="POST" class="flex items-center gap-2">
                            <?= csrf_field() ?>
                            <input type="text" name="name" value="<?= htmlspecialchars($tag['name']) ?>" placeholder="Tag name" class="w-44 border border-transparent bg-transparent px-1 py-0.5 text-[13px] font-semibold text-navy focus:border-divider focus:bg-white focus:outline-none">
                        </form>
                    </td>
                    <td class="px-3 py-2 font-mono text-[12px] text-muted">/tag/<?= htmlspecialchars($tag['slug']) ?></td>
                    <td class="px-3 py-2 text-muted"><?= (int)$tag['usage_count'] ?></td>
                    <td class="whitespace-nowrap px-3 py-2 text-right">
                        <a href="/tag/<?= htmlspecialchars($tag['slug']) ?>" target="_blank" rel="noopener" class="text-[11px] font-semibold text-muted hover:text-navy">View</a>
                        <form action="/managedm/tags/<?= (int)$tag['id'] ?>/delete" method="POST" class="ml-2 inline" data-confirm="Delete this tag and remove it from all articles?">
                            <?= csrf_field() ?>
                            <button type="submit" class="text-[11px] font-semibold text-breaking hover:underline">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php require __DIR__ . '/../_pagination.php'; ?>
</div>

<div id="tag-modal-form" class="hidden">
    <form action="/managedm/tags" method="POST" data-modal-form data-success="Tag created.">
        <?= csrf_field() ?>
        <label for="mt-name" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Tag Name</label>
        <input id="mt-name" type="text" name="name" required placeholder="e.g. elections" class="w-full border border-divider px-3 py-2 text-[14px] focus:border-navy focus:outline-none">
        <p class="mt-1.5 text-[11px] text-muted">The slug is generated from the name. Duplicates are rejected.</p>

        <div class="mt-4 flex items-center justify-end gap-2 border-t border-divider pt-3">
            <button type="button" data-close class="border border-divider px-3 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-muted transition hover:border-navy hover:text-navy">Cancel</button>
            <button type="submit" class="bg-navy px-4 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">Create Tag</button>
        </div>
    </form>
</div>

<script>
    (function () {
        var btn = document.querySelector('[data-modal-add-tag]');
        if (btn) {
            btn.addEventListener('click', function () {
                window.openModal({ title: 'New Tag', sourceId: 'tag-modal-form', width: 'max-w-md' });
            });
        }
    })();
</script>
