<div class="space-y-4">

    <form action="/managedm/users" method="GET" class="flex flex-wrap items-end gap-2 border border-divider bg-white p-3">
        <div class="min-w-[200px] flex-1">
            <label for="q" class="mb-1 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Search</label>
            <input id="q" type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Name, email or username" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
        </div>
        <div class="min-w-[140px]">
            <label for="role" class="mb-1 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Role</label>
            <select id="role" name="role" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                <option value="">All roles</option>
                <?php foreach (['admin', 'editor', 'writer'] as $r): ?>
                <option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-navy px-4 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">Filter</button>
    </form>

    <div class="overflow-x-auto border border-divider bg-white">
        <table class="w-full min-w-[720px] text-left text-[13px]">
            <thead class="border-b border-divider bg-paper text-[10px] uppercase tracking-[0.1em] text-muted">
                <tr>
                    <th class="px-3 py-2.5 font-bold">User</th>
                    <th class="px-3 py-2.5 font-bold">Role</th>
                    <th class="px-3 py-2.5 font-bold">Status</th>
                    <th class="px-3 py-2.5 font-bold">Updated</th>
                    <th class="px-3 py-2.5 text-right font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-divider">
                <?php if (empty($users)): ?>
                <tr><td colspan="5" class="px-3 py-8 text-center text-muted">No users match this filter.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $u): ?>
                <tr class="hover:bg-paper">
                    <td class="px-3 py-2.5">
                        <p class="font-semibold text-navy"><?= htmlspecialchars(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: $u['username']) ?></p>
                        <p class="text-[11px] text-muted"><?= htmlspecialchars($u['email']) ?></p>
                    </td>
                    <td class="px-3 py-2.5">
                        <span class="inline-block border border-divider bg-paper px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] text-slate"><?= htmlspecialchars((string)($u['role_slug'] ?? 'writer')) ?></span>
                    </td>
                    <td class="px-3 py-2.5">
                        <?php if ((int)$u['status'] === 1): ?>
                        <span class="inline-block border border-success/30 bg-success/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] text-success">Active</span>
                        <?php else: ?>
                        <span class="inline-block border border-divider bg-paper px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] text-muted">Disabled</span>
                        <?php endif; ?>
                    </td>
                    <td class="whitespace-nowrap px-3 py-2.5 text-[11px] text-muted"><?= !empty($u['updated_at']) ? date('j M Y H:i', strtotime($u['updated_at'])) : 'Never' ?></td>
                    <td class="whitespace-nowrap px-3 py-2.5 text-right">
                        <a href="/managedm/users/edit/<?= htmlspecialchars($u['uuid']) ?>" class="text-[11px] font-semibold text-link hover:text-navy">Edit</a>
                        <form action="/managedm/users/<?= htmlspecialchars($u['uuid']) ?>/toggle" method="POST" class="ml-2 inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="text-[11px] font-semibold text-muted hover:text-navy"><?= (int)$u['status'] === 1 ? 'Disable' : 'Enable' ?></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
