<div class="space-y-4">

    <form action="/managedm/media" method="GET" class="flex flex-wrap items-end gap-2 border border-divider bg-white p-3">
        <div class="min-w-[200px] flex-1">
            <label for="mq" class="mb-1 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Search assets</label>
            <input id="mq" type="search" name="q" value="<?= htmlspecialchars($term) ?>" placeholder="Filename, alt text, caption or credit" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
        </div>
        <button type="submit" class="bg-navy px-4 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">Search</button>
    </form>

    <?php if (empty($assets)): ?>
    <div class="border border-divider bg-white p-10 text-center">
        <p class="font-semibold text-navy">No media found</p>
        <p class="mt-1 text-[13px] text-muted">Uploads appear here once images are added through the publisher.</p>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <?php foreach ($assets as $m): ?>
        <a href="/managedm/media/edit/<?= (int)$m['id'] ?>" class="group border border-divider bg-white transition hover:border-navy">
            <div class="aspect-video w-full overflow-hidden bg-paper">
                <img src="<?= htmlspecialchars($m['file_url']) ?>" alt="<?= htmlspecialchars((string)($m['alt_text'] ?? '')) ?>" class="h-full w-full object-cover transition group-hover:scale-105" loading="lazy" decoding="async">
            </div>
            <div class="px-2.5 py-2">
                <p class="truncate text-[12px] font-semibold text-navy"><?= htmlspecialchars((string)$m['filename']) ?></p>
                <p class="text-[11px] text-muted"><?= (int)$m['width'] ?> × <?= (int)$m['height'] ?></p>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <p class="text-[11px] text-muted">Uploads accept JPG, PNG, GIF, WEBP and AVIF up to 10MB and between 400×225 and 8000×8000 pixels.</p>

    <?php require __DIR__ . '/../_pagination.php'; ?>
</div>
