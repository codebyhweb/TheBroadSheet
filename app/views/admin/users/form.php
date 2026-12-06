<?php
$isEdit = !empty($user);
$action = $isEdit ? '/managedm/users/edit/' . htmlspecialchars($user['uuid']) : '/managedm/users/create';
$currentName = $isEdit ? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) : '';
?>
<div class="max-w-3xl space-y-4">

    <a href="/managedm/users" class="text-[12px] font-semibold text-muted hover:text-navy">&larr; All users</a>

    <form action="<?= $action ?>" method="POST" class="space-y-4">
        <?= csrf_field() ?>

        <div class="border border-divider bg-white p-4">
            <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Identity</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="display_name" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Display Name</label>
                    <input id="display_name" type="text" name="display_name" required value="<?= htmlspecialchars($currentName) ?>" placeholder="e.g. Ada Obi" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                </div>
                <div>
                    <label for="username" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Username</label>
                    <input id="username" type="text" name="username" required value="<?= htmlspecialchars((string)($user['username'] ?? '')) ?>" placeholder="e.g. ada.obi" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label for="email" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Email</label>
                    <input id="email" type="email" name="email" required value="<?= htmlspecialchars((string)($user['email'] ?? '')) ?>" placeholder="name@thedailymonitor.com.ng" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label for="bio" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Bio</label>
                    <textarea id="bio" name="bio" rows="2" placeholder="One line about this person, shown on their author page" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none"><?= htmlspecialchars((string)($user['bio'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>

        <div class="border border-divider bg-white p-4">
            <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Access</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="role" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Role</label>
                    <select id="role" name="role" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                        <?php foreach ($roles as $r): ?>
                        <option value="<?= htmlspecialchars($r['slug']) ?>" <?= ($user['role'] ?? 'writer') === $r['slug'] ? 'selected' : '' ?>><?= htmlspecialchars($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="password" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted"><?= $isEdit ? 'New Password (optional)' : 'Password' ?></label>
                    <div class="relative">
                        <input id="password" type="password" name="password" <?= $isEdit ? '' : 'required' ?> minlength="10" autocomplete="new-password" placeholder="At least 10 characters" class="w-full border border-divider py-2 pl-2.5 pr-10 text-[13px] focus:border-navy focus:outline-none">
                        <button type="button" data-toggle-password="password" class="absolute right-0 top-0 flex h-full w-9 items-center justify-center text-muted transition hover:text-navy" aria-label="Show password" aria-pressed="false">
                            <svg data-eye="off" viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"></path><circle cx="12" cy="12" r="2.8"></circle></svg>
                            <svg data-eye="on" viewBox="0 0 24 24" class="hidden h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"></path><circle cx="12" cy="12" r="2.8"></circle><path d="M3 3l18 18"></path></svg>
                        </button>
                    </div>
                    <p class="mt-1 text-[11px] text-muted">Minimum 10 characters.</p>
                </div>
            </div>

            <label class="mt-3 flex items-center gap-2 text-[13px] text-ink">
                <input type="checkbox" name="is_active" value="1" <?= (int)($user['status'] ?? 1) === 1 ? 'checked' : '' ?> class="h-4 w-4 accent-navy">
                Account active
            </label>
        </div>

        <button type="submit" class="bg-navy px-5 py-2.5 text-[11px] font-bold uppercase tracking-[0.1em] text-white transition hover:bg-gold-deep"><?= $isEdit ? 'Save Changes' : 'Create User' ?></button>
    </form>
</div>
