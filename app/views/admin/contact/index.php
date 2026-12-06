<?php
$canManage = \core\Access::can('contact.manage');
$tabs = ['' => 'All', 'unread' => 'Unread', 'read' => 'Read', 'archived' => 'Archived'];
?>
<div class="space-y-4">

    <div class="flex flex-wrap gap-1 border-b border-divider">
        <?php foreach ($tabs as $key => $label): ?>
        <a href="/managedm/contact<?= $key !== '' ? '?status=' . $key : '' ?>" class="border-b-2 px-3 py-2 text-[12px] font-bold uppercase tracking-[0.08em] <?= $status === $key ? 'border-navy text-navy' : 'border-transparent text-muted hover:text-navy' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($messages)): ?>
    <div class="border border-divider bg-white p-10 text-center">
        <p class="font-semibold text-navy">Inbox empty</p>
        <p class="mt-1 text-[13px] text-muted">Messages sent through the public contact form appear here.</p>
    </div>
    <?php endif; ?>

    <div class="space-y-3">
        <?php foreach ($messages as $m): ?>
        <details class="border border-divider bg-white">
            <summary class="flex cursor-pointer flex-wrap items-center gap-3 px-4 py-3 hover:bg-paper">
                <span class="inline-block border px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] <?= $m['status'] === 'unread' ? 'border-breaking/30 bg-breaking/10 text-breaking' : 'border-divider bg-paper text-muted' ?>"><?= htmlspecialchars($m['type']) ?></span>
                <span class="min-w-0 flex-1 truncate text-[13px] font-semibold text-navy"><?= htmlspecialchars($m['subject']) ?></span>
                <span class="shrink-0 text-[11px] text-muted"><?= htmlspecialchars($m['name']) ?> &middot; <?= date('j M Y H:i', strtotime($m['created_at'] ?? 'now')) ?></span>
            </summary>
            <div class="border-t border-divider px-4 py-3">
                <p class="text-[11px] text-muted"><?= htmlspecialchars($m['email']) ?><?= !empty($m['phone']) ? ' · ' . htmlspecialchars($m['phone']) : '' ?></p>
                <p class="mt-2 whitespace-pre-line text-[13px] leading-relaxed text-ink"><?= htmlspecialchars($m['message']) ?></p>
                <?php if ($canManage): ?>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <?php foreach (['read' => 'Mark read', 'unread' => 'Mark unread', 'archived' => 'Archive'] as $s => $label): ?>
                    <?php if ($m['status'] !== $s): ?>
                    <form action="/managedm/contact/<?= (int)$m['id'] ?>/status" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="<?= $s ?>">
                        <button type="submit" class="border border-divider px-3 py-1.5 text-[11px] font-semibold text-muted transition hover:border-navy hover:text-navy"><?= $label ?></button>
                    </form>
                    <?php endif; ?>
                    <?php endforeach; ?>
                    <a href="mailto:<?= htmlspecialchars($m['email']) ?>?subject=Re: <?= rawurlencode($m['subject']) ?>" class="border border-navy px-3 py-1.5 text-[11px] font-semibold text-navy transition hover:bg-navy hover:text-white">Reply by email</a>
                </div>
                <?php endif; ?>
            </div>
        </details>
        <?php endforeach; ?>
    </div>

    <?php require __DIR__ . '/../_pagination.php'; ?>
</div>
