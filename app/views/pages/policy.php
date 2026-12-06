<?php
$policyBody = $policyBody ?? '';
$policyDescription = $policyDescription ?? '';
?>
<div class="mx-auto max-w-[1240px] px-4 pb-14 pt-8 sm:px-6 lg:px-8">

    <header class="mb-8 border-b-2 border-navy pb-4">
        <span class="text-xs font-bold uppercase tracking-widest text-gold-deep">Governance &amp; Standards</span>
        <h1 class="mt-1 font-serif text-2xl font-bold leading-tight text-navy"><?= htmlspecialchars($title) ?></h1>
        <?php if ($policyDescription !== ''): ?>
        <p class="mt-2 max-w-3xl text-sm leading-relaxed text-muted"><?= htmlspecialchars($policyDescription) ?></p>
        <?php endif; ?>
    </header>

    <div class="max-w-3xl text-[1.02rem] leading-relaxed text-ink [&_a]:font-semibold [&_a]:text-link [&_a:hover]:text-navy [&_h2]:mb-3 [&_h2]:mt-8 [&_h2]:font-serif [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-navy [&_h2:first-child]:mt-0 [&_li]:mb-2 [&_li]:ml-5 [&_li]:list-disc [&_p]:mb-5 [&_ul]:mb-5">
        <?= \core\Sanitizer::html($policyBody) ?>
    </div>

    <div class="mt-10"><?php $adSlot = 'leaderboard'; require __DIR__ . '/../components/ad-slot.php'; ?></div>

</div>
