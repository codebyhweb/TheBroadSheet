<?php $canEdit = \core\Access::can('media.upload'); ?>
<div class="space-y-4">

    <a href="/managedm/media" class="text-[12px] font-semibold text-muted hover:text-navy">&larr; Media library</a>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

        <div class="lg:col-span-2">
            <div class="border border-divider bg-white p-3">
                <img src="<?= htmlspecialchars($asset['file_url']) ?>" alt="<?= htmlspecialchars((string)($asset['alt_text'] ?? '')) ?>" class="w-full object-contain">
            </div>
            <dl class="mt-3 grid grid-cols-2 gap-2 border border-divider bg-white p-3 text-[12px] sm:grid-cols-4">
                <div><dt class="text-muted">Dimensions</dt><dd class="font-semibold text-navy"><?= (int)$asset['width'] ?> × <?= (int)$asset['height'] ?></dd></div>
                <div><dt class="text-muted">Type</dt><dd class="font-semibold text-navy"><?= htmlspecialchars((string)$asset['file_type']) ?></dd></div>
                <div><dt class="text-muted">Size</dt><dd class="font-semibold text-navy"><?= number_format(((int)$asset['file_size']) / 1024, 0) ?> KB</dd></div>
                <div><dt class="text-muted">Uploaded</dt><dd class="font-semibold text-navy"><?= date('j M Y', strtotime($asset['created_at'] ?? 'now')) ?></dd></div>
            </dl>
        </div>

        <div class="space-y-4">
            <form action="/managedm/media/edit/<?= (int)$asset['id'] ?>" method="POST" class="border border-divider bg-white p-4">
                <?= csrf_field() ?>
                <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Metadata</h2>

                <label for="alt_text" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Alt Text</label>
                <input id="alt_text" type="text" name="alt_text" value="<?= htmlspecialchars((string)($asset['alt_text'] ?? '')) ?>" placeholder="Describe the image for screen readers" <?= $canEdit ? '' : 'disabled' ?> class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none disabled:bg-paper">

                <label for="caption" class="mb-1.5 mt-3 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Caption</label>
                <textarea id="caption" name="caption" rows="2" placeholder="Caption shown beneath the image" <?= $canEdit ? '' : 'disabled' ?> class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none disabled:bg-paper"><?= htmlspecialchars((string)($asset['caption'] ?? '')) ?></textarea>

                <label for="credit" class="mb-1.5 mt-3 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Credit</label>
                <input id="credit" type="text" name="credit" value="<?= htmlspecialchars((string)($asset['credit'] ?? '')) ?>" placeholder="Photographer or agency" <?= $canEdit ? '' : 'disabled' ?> class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none disabled:bg-paper">

                <label for="source_url" class="mb-1.5 mt-3 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Source / Licence URL</label>
                <input id="source_url" type="url" name="source_url" value="<?= htmlspecialchars((string)($asset['source_url'] ?? '')) ?>" placeholder="https://" <?= $canEdit ? '' : 'disabled' ?> class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none disabled:bg-paper">

                <?php if ($canEdit): ?>
                <button type="submit" class="mt-4 w-full bg-navy px-4 py-2.5 text-[11px] font-bold uppercase tracking-[0.1em] text-white transition hover:bg-gold-deep">Save Metadata</button>
                <?php endif; ?>
            </form>

            <div class="border border-divider bg-white p-4">
                <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Used In (<?= count($usages) ?>)</h2>
                <?php if (empty($usages)): ?>
                <p class="text-[12px] text-muted">Not attached to any article yet.</p>
                <?php else: ?>
                <ul class="divide-y divide-divider">
                    <?php foreach ($usages as $u): ?>
                    <li class="py-2">
                        <a href="/managedm/articles/edit/<?= htmlspecialchars($u['uuid']) ?>" class="block truncate text-[12px] font-semibold text-navy hover:text-gold-deep"><?= htmlspecialchars($u['title']) ?></a>
                        <span class="text-[11px] text-muted"><?= htmlspecialchars($u['category_name'] ?? '—') ?> &middot; <?= htmlspecialchars($u['status']) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
