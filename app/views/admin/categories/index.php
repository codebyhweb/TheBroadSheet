<?php
$canManage = \core\Access::can('categories.manage');
?>
<div class="space-y-4">

    <div class="overflow-x-auto border border-divider bg-white">
        <table class="w-full min-w-[760px] text-left text-[13px]">
            <thead class="border-b border-divider bg-paper text-[10px] uppercase tracking-[0.1em] text-muted">
                <tr>
                    <th class="px-3 py-2.5 font-bold">Category</th>
                    <th class="px-3 py-2.5 font-bold">Slug</th>
                    <th class="px-3 py-2.5 font-bold">Parent</th>
                    <th class="px-3 py-2.5 font-bold">Order</th>
                    <th class="px-3 py-2.5 font-bold">Articles</th>
                    <th class="px-3 py-2.5 font-bold">Status</th>
                    <th class="px-3 py-2.5 text-right font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-divider">
                <?php if (empty($categories)): ?>
                <tr><td colspan="7" class="px-3 py-8 text-center text-muted">No categories yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($categories as $cat): ?>
                <tr class="hover:bg-paper">
                    <td class="px-3 py-2.5 font-semibold text-navy"><?= htmlspecialchars($cat['name']) ?></td>
                    <td class="px-3 py-2.5 font-mono text-[12px] text-muted">/<?= htmlspecialchars($cat['slug']) ?></td>
                    <td class="px-3 py-2.5 text-muted"><?= htmlspecialchars($cat['parent_name'] ?? '—') ?></td>
                    <td class="px-3 py-2.5 text-muted"><?= (int)$cat['display_order'] ?></td>
                    <td class="px-3 py-2.5 text-muted"><?= (int)$cat['article_count'] ?></td>
                    <td class="px-3 py-2.5">
                        <span class="inline-block border px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] <?= $cat['status'] === 'active' ? 'border-success/30 bg-success/10 text-success' : 'border-divider bg-paper text-muted' ?>"><?= htmlspecialchars($cat['status']) ?></span>
                    </td>
                    <td class="whitespace-nowrap px-3 py-2.5 text-right">
                        <?php if ($canManage): ?>
                        <button type="button" data-edit-cat="<?= htmlspecialchars(json_encode([
                            'id' => (int)$cat['id'],
                            'name' => $cat['name'],
                            'slug' => $cat['slug'],
                            'description' => (string)($cat['description'] ?? ''),
                            'parent_id' => (int)($cat['parent_id'] ?? 0),
                            'display_order' => (int)$cat['display_order'],
                            'status' => $cat['status'],
                            'image_url' => (string)($cat['image_url'] ?? ''),
                            'seo_title' => (string)($cat['seo_title'] ?? ''),
                            'seo_description' => (string)($cat['seo_description'] ?? ''),
                        ]), ENT_QUOTES) ?>" class="text-[11px] font-semibold text-link hover:text-navy">Edit</button>
                        <?php if ((int)$cat['article_count'] === 0 && $cat['status'] === 'active'): ?>
                        <form action="/managedm/categories/<?= (int)$cat['id'] ?>/delete" method="POST" class="ml-2 inline" data-confirm="Deactivate this category?">
                            <?= csrf_field() ?>
                            <button type="submit" class="text-[11px] font-semibold text-breaking hover:underline">Deactivate</button>
                        </form>
                        <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="cat-modal-form" class="hidden">
    <form action="/managedm/categories/create" method="POST" data-modal-form data-success="Category saved.">
        <?= csrf_field() ?>
        <input type="hidden" name="slug" value="">

        <label for="mc-name" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Name</label>
        <input id="mc-name" type="text" name="name" required placeholder="e.g. Business & Economy" class="w-full border border-divider px-3 py-2 text-[14px] font-semibold text-navy focus:border-navy focus:outline-none">

        <label for="mc-description" class="mb-1.5 mt-3 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Description</label>
        <textarea id="mc-description" name="description" rows="2" placeholder="Short description shown on the category page" class="w-full border border-divider px-3 py-2 text-[13px] focus:border-navy focus:outline-none"></textarea>

        <div class="mt-3 grid grid-cols-2 gap-2">
            <div>
                <label for="mc-parent" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Parent</label>
                <select id="mc-parent" name="parent_id" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                    <option value="">None</option>
                    <?php foreach ($parents as $p): ?>
                    <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="mc-order" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Order</label>
                <input id="mc-order" type="number" name="display_order" value="0" placeholder="0" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
            </div>
        </div>

        <label for="mc-status" class="mb-1.5 mt-3 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Status</label>
        <select id="mc-status" name="status" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>

        <input type="hidden" name="image_url" value="">
        <input type="hidden" name="seo_title" value="">
        <input type="hidden" name="seo_description" value="">

        <div class="mt-4 flex items-center justify-end gap-2 border-t border-divider pt-3">
            <button type="button" data-close class="border border-divider px-3 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-muted transition hover:border-navy hover:text-navy">Cancel</button>
            <button type="submit" class="bg-navy px-4 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">Save</button>
        </div>
    </form>
</div>

<script>
    (function () {
        function openFor(data) {
            var backdrop = window.openModal({
                title: data ? 'Edit Category' : 'New Category',
                sourceId: 'cat-modal-form',
                width: 'max-w-lg',
            });
            if (!backdrop) return;

            var form = backdrop.querySelector('form');
            if (!form) return;

            function set(sel, val) {
                var el = form.querySelector(sel);
                if (el) el.value = val;
            }

            if (data) {
                form.action = '/managedm/categories/edit/' + data.id;
                form.setAttribute('data-success', 'Category updated.');
                set('#mc-name', data.name);
                set('#mc-description', data.description);
                set('#mc-parent', data.parent_id || '');
                set('#mc-order', data.display_order);
                set('#mc-status', data.status);
                set('input[name="slug"]', data.slug);
                set('input[name="image_url"]', data.image_url);
                set('input[name="seo_title"]', data.seo_title);
                set('input[name="seo_description"]', data.seo_description);
            } else {
                form.action = '/managedm/categories/create';
                form.setAttribute('data-success', 'Category created.');
                form.reset();
                set('input[name="slug"]', '');
            }
        }

        document.querySelectorAll('[data-edit-cat]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                try {
                    openFor(JSON.parse(btn.getAttribute('data-edit-cat')));
                } catch (e) {}
            });
        });

        var addBtn = document.querySelector('[data-modal-add-cat]');
        if (addBtn) addBtn.addEventListener('click', function () { openFor(null); });
    })();
</script>
