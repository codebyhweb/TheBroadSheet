<?php
$pending = is_array($pending ?? null) ? $pending : [];
$applied = is_array($applied ?? null) ? $applied : [];
$pendingCount = count($pending);
$appliedCount = count($applied);
$appliedMap = [];
foreach ($applied as $row) {
    $name = (string)($row['migration'] ?? '');
    if ($name === '') {
        continue;
    }
    $appliedMap[$name] = (string)($row['created_at'] ?? '');
}
$all = array_unique(array_merge(array_keys($appliedMap), $pending));
sort($all);
$firstRun = $applied[0]['created_at'] ?? '—';
?>
<main class="mx-auto w-full max-w-[1100px] px-4 py-10">
    <div class="mb-6">
        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-gold-deep">System</p>
        <h1 class="mt-1 font-serif text-2xl font-bold text-navy">Database Migrations</h1>
        <p class="mt-1 text-[12.5px] text-muted">Apply pending schema changes to this environment.</p>
    </div>

    <?php if (!empty($notice)): ?>
        <div class="mb-5 border-l-2 <?= ($notice['kind'] ?? '') === 'error' ? 'border-breaking bg-breaking/5' : 'border-success bg-success/5' ?> p-4">
            <p class="text-[12.5px] font-semibold <?= ($notice['kind'] ?? '') === 'error' ? 'text-breaking' : 'text-success' ?>">
                <?= htmlspecialchars((string)$notice['message']) ?>
            </p>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="border border-divider bg-white p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Pending</p>
            <p class="mt-2 text-[24px] font-bold leading-none <?= $pendingCount > 0 ? 'text-gold-deep' : 'text-ink' ?>"><?= $pendingCount ?></p>
            <p class="mt-1 text-[11px] text-muted">not yet applied</p>
        </div>
        <div class="border border-divider bg-white p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Applied</p>
            <p class="mt-2 text-[24px] font-bold leading-none text-ink"><?= $appliedCount ?></p>
            <p class="mt-1 text-[11px] text-muted">already in database</p>
        </div>
        <div class="border border-divider bg-white p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Status</p>
            <p class="mt-2 text-[15px] font-bold leading-tight <?= $pendingCount > 0 ? 'text-gold-deep' : 'text-success' ?>">
                <?= $pendingCount > 0 ? 'Changes waiting' : 'Up to date' ?>
            </p>
            <p class="mt-1 text-[11px] text-muted">schema state</p>
        </div>
        <div class="border border-divider bg-white p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Driver</p>
            <p class="mt-2 text-[15px] font-bold leading-tight text-ink">MySQL</p>
            <p class="mt-1 text-[11px] text-muted"><?= htmlspecialchars((string)$firstRun) ?> first run</p>
        </div>
    </div>

    <?php if ($pendingCount > 0): ?>
        <section class="mt-4 border border-l-2 border-divider border-l-gold bg-white p-4">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-[13px] font-bold text-ink"><?= $pendingCount ?> migration<?= $pendingCount === 1 ? '' : 's' ?> pending</h2>
                    <p class="mt-1 max-w-xl text-[11.5px] text-muted">Running these will alter the database schema. Always take a backup before migrating a production environment.</p>
                </div>
                <form method="post" action="/system/migrate"
                      onsubmit="return confirm('Apply <?= $pendingCount ?> pending migration(s)? This will modify the database schema.');">
                    <?= csrf_field() ?>
                    <button type="submit" class="bg-navy px-4 py-2 text-[12.5px] font-semibold text-white hover:bg-navy-deep">
                        Run migrations
                    </button>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <section class="mt-4 border border-divider bg-white">
        <div class="flex items-center justify-between border-b border-divider px-4 py-3">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Migration files</h2>
            <span class="text-[11px] text-muted"><?= count($all) ?> total</span>
        </div>
        <?php if (empty($all)): ?>
            <p class="px-4 py-14 text-center text-[12.5px] text-muted">No migration files found in <code>/migrations</code>.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-[12.5px]">
                    <thead class="border-b border-divider bg-paper text-[10px] uppercase tracking-[0.08em] text-muted">
                        <tr>
                            <th class="px-4 py-2 text-left font-bold">Migration</th>
                            <th class="px-4 py-2 text-left font-bold">Applied at</th>
                            <th class="px-4 py-2 text-right font-bold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-divider">
                        <?php foreach ($all as $file): ?>
                            <?php $isApplied = isset($appliedMap[$file]); ?>
                            <tr class="hover:bg-paper">
                                <td class="px-4 py-2.5 font-mono text-[11.5px] font-semibold text-ink"><?= htmlspecialchars($file) ?></td>
                                <td class="px-4 py-2.5 text-muted"><?= $isApplied ? htmlspecialchars((string)$appliedMap[$file]) : '—' ?></td>
                                <td class="px-4 py-2.5 text-right">
                                    <?php if ($isApplied): ?>
                                        <span class="border border-success/40 bg-success/10 px-2 py-0.5 text-[10.5px] font-bold uppercase tracking-wide text-success">Applied</span>
                                    <?php else: ?>
                                        <span class="border border-gold/50 bg-gold/10 px-2 py-0.5 text-[10.5px] font-bold uppercase tracking-wide text-gold-deep">Pending</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <p class="mt-3 text-[11px] text-muted">
        CLI equivalent: <code class="bg-paper px-1.5 py-0.5">php migrations.php</code>
    </p>
</main>
