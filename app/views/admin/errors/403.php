<div class="bg-white px-6 py-8 text-center shadow-2xl">
    <p class="font-serif text-4xl font-bold text-gold-deep">403</p>
    <h1 class="mt-2 font-serif text-lg font-bold text-navy">Access denied</h1>
    <p class="mt-2 text-[13px] text-muted"><?= htmlspecialchars($message ?? 'You do not have permission to view this page.') ?></p>
    <a href="/managedm/dashboard" class="mt-5 inline-block bg-navy px-5 py-2.5 text-[11px] font-bold uppercase tracking-[0.1em] text-white transition hover:bg-gold-deep">Back to dashboard</a>
</div>
