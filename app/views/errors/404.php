<?php if (!empty($message)): ?><?php endif; ?>
<div class="mx-auto max-w-2xl px-4 py-16 sm:px-6">
    <div class="border border-divider bg-white px-8 py-12 text-center">
        <img src="/assets/brand/tdm-symbol-navy.svg" alt="" class="mx-auto h-14 w-14">
        <span class="mt-4 block font-serif text-5xl font-bold leading-none text-gold">404</span>
        <h1 class="mt-2 font-serif text-2xl font-bold text-navy">Story Not Found</h1>
        <p class="mt-4 text-base leading-relaxed text-muted">
            <?= htmlspecialchars($message ?? 'The article or dispatch you are looking for may have been moved, updated, or does not exist.') ?>
        </p>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
            <a href="/" class="bg-navy px-6 py-3 text-sm font-bold text-white transition hover:bg-gold-deep">Back to Homepage</a>
            <a href="/nigeria" class="bg-gold px-6 py-3 text-sm font-bold text-navy transition hover:bg-navy hover:text-white">Browse Nigeria Desk</a>
        </div>
    </div>
</div>
