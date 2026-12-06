<?php
$isEdit = !empty($item);
$action = $isEdit ? '/managedm/breaking/edit/' . (int)$item['id'] : '/managedm/breaking/create';
?>
<div class="max-w-3xl space-y-4">

    <a href="/managedm/breaking" class="text-[12px] font-semibold text-muted hover:text-navy">&larr; All alerts</a>

    <form action="<?= $action ?>" method="POST" class="space-y-4">
        <?= csrf_field() ?>

        <div class="border border-divider bg-white p-4">
            <label for="headline" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Ticker Headline</label>
            <input id="headline" type="text" name="headline" required maxlength="255" value="<?= htmlspecialchars((string)($item['headline'] ?? '')) ?>" placeholder="Short, urgent — under 90 characters is best" class="w-full border border-divider px-3 py-2.5 text-[14px] font-semibold text-navy focus:border-navy focus:outline-none">
            <p class="mt-1 text-[11px] text-muted">This is what readers see in the red bar. Keep it distinct from the article headline.</p>
        </div>

        <div class="border border-divider bg-white p-4">
            <label for="article_id" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Target Article</label>
            <select id="article_id" name="article_id" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                <option value="">Custom URL instead</option>
                <?php foreach ($articles as $a): ?>
                <option value="<?= (int)$a['id'] ?>" <?= (int)($item['article_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>><?= htmlspecialchars($a['title']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="target_url" class="mb-1.5 mt-3 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Or Custom URL</label>
            <input id="target_url" type="text" name="target_url" value="<?= htmlspecialchars((string)($item['target_url'] ?? '')) ?>" placeholder="/politics/some-page" class="w-full border border-divider px-3 py-2 text-[13px] focus:border-navy focus:outline-none">
            <p class="mt-1 text-[11px] text-muted">When an article is selected its live URL is used automatically.</p>
        </div>

        <div class="border border-divider bg-white p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label for="priority" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Priority</label>
                    <input id="priority" type="number" name="priority" value="<?= (int)($item['priority'] ?? 0) ?>" placeholder="0" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                </div>
                <div>
                    <label for="starts_at" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Starts</label>
                    <input id="starts_at" type="datetime-local" name="starts_at" placeholder="YYYY-MM-DD HH:MM" value="<?= !empty($item['starts_at']) ? date('Y-m-d\TH:i', strtotime($item['starts_at'])) : date('Y-m-d\TH:i') ?>" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                </div>
                <div>
                    <label for="expires_at" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Expires</label>
                    <input id="expires_at" type="datetime-local" name="expires_at" placeholder="No expiry" value="<?= !empty($item['expires_at']) ? date('Y-m-d\TH:i', strtotime($item['expires_at'])) : '' ?>" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                </div>
            </div>

            <label class="mt-3 flex items-center gap-2 text-[13px] text-ink">
                <input type="checkbox" name="is_active" value="1" <?= !empty($item['is_active']) || !$isEdit ? 'checked' : '' ?> class="h-4 w-4 accent-navy">
                Active
            </label>
        </div>

        <button type="submit" class="bg-navy px-5 py-2.5 text-[11px] font-bold uppercase tracking-[0.1em] text-white transition hover:bg-gold-deep">Save Alert</button>
    </form>
</div>
