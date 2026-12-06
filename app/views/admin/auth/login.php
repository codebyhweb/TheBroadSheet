<div class="bg-white px-6 py-7 shadow-2xl sm:px-8">
    <h1 class="font-serif text-xl font-bold text-navy">Sign in</h1>
    <p class="mt-1 text-[13px] text-muted">Authorised newsroom staff only.</p>

    <?php if (!empty($inactive)): ?>
    <div class="mt-4 border-l-4 border-breaking bg-paper px-3 py-2" role="alert">
        <p class="text-[13px] text-ink">Your session ended because the account is deactivated.</p>
    </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <div class="mt-4 border-l-4 border-breaking bg-paper px-3 py-2" role="alert">
        <p class="text-[13px] text-ink"><?= htmlspecialchars($error) ?></p>
    </div>
    <?php endif; ?>

    <form action="/managedm/login" method="POST" class="mt-5 flex flex-col gap-4">
        <?= csrf_field() ?>
        <?= honeypot_field() ?>
        <input type="hidden" name="next" value="<?= htmlspecialchars((string)($next ?? '')) ?>">

        <div>
            <label for="login-email" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.1em] text-navy">Email</label>
            <input id="login-email" type="email" name="email" required autocomplete="username" autofocus
                   placeholder="name@thedailymonitor.com.ng"
                   value="<?= htmlspecialchars((string)($_POST['email'] ?? '')) ?>"
                   class="w-full border border-divider bg-white px-3 py-2.5 text-sm text-ink focus:border-navy focus:outline-none">
        </div>

        <div>
            <label for="login-password" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.1em] text-navy">Password</label>
            <div class="relative">
                <input id="login-password" type="password" name="password" required autocomplete="current-password"
                       placeholder="Your password"
                       class="w-full border border-divider bg-white py-2.5 pl-3 pr-11 text-sm text-ink focus:border-navy focus:outline-none">
                <button type="button" data-toggle-password="login-password" class="absolute right-0 top-0 flex h-full w-10 items-center justify-center text-muted transition hover:text-navy" aria-label="Show password" aria-pressed="false">
                    <svg data-eye="off" viewBox="0 0 24 24" class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"></path><circle cx="12" cy="12" r="2.8"></circle></svg>
                    <svg data-eye="on" viewBox="0 0 24 24" class="hidden h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"></path><circle cx="12" cy="12" r="2.8"></circle><path d="M3 3l18 18"></path></svg>
                </button>
            </div>
        </div>

        <button type="submit" class="mt-1 w-full bg-navy px-4 py-3 text-[11px] font-bold uppercase tracking-[0.12em] text-white transition hover:bg-gold-deep disabled:cursor-not-allowed disabled:opacity-70">Sign in</button>
    </form>

    <p class="mt-4 text-[11px] leading-relaxed text-muted">Sessions expire after inactivity. Five failed attempts lock sign-in for 15 minutes.</p>
</div>
