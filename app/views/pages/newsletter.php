<?php
$notice = $notice ?? null;
?>
<div class="mx-auto max-w-[1240px] px-4 pb-16 pt-8 sm:px-6 lg:px-8">

    <header class="mb-8 border-b-2 border-navy pb-4">
        <span class="text-xs font-bold uppercase tracking-widest text-gold-deep">The Daily Briefing</span>
        <h1 class="mt-1 font-serif text-2xl font-bold leading-tight text-navy sm:text-3xl">Start your morning clearly informed</h1>
        <p class="mt-2 max-w-2xl text-lg text-muted">The essential headlines and deep-dive analysis from The Daily Monitor newsroom, delivered every weekday morning. Free, and you can unsubscribe at any time.</p>
    </header>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">

        <div class="lg:col-span-7">
            <?php if (!empty($notice)): ?>
            <div class="mb-5 border-l-4 <?= $notice[1] === 'error' ? 'border-breaking bg-breaking/5' : 'border-success bg-success/5' ?> px-4 py-3">
                <p class="text-[13px] font-semibold <?= $notice[1] === 'error' ? 'text-breaking' : 'text-success' ?>"><?= htmlspecialchars($notice[0]) ?></p>
            </div>
            <?php endif; ?>

            <div class="border border-divider bg-paper p-6">
                <h2 class="font-serif text-xl font-bold text-navy">Subscribe to The Daily Briefing</h2>
                <p class="mt-1 text-[13px] text-muted">One email each weekday morning. No noise, no paywall.</p>

                <form action="/newsletter/subscribe" method="POST" class="mt-4 space-y-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_to" value="/newsletter">

                    <div class="hidden" aria-hidden="true">
                        <label>Leave this field empty
                            <input type="text" name="website" tabindex="-1" autocomplete="off">
                        </label>
                    </div>

                    <div>
                        <label for="nl-name" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">First name <span class="font-normal normal-case tracking-normal">(optional)</span></label>
                        <input id="nl-name" type="text" name="name" maxlength="150" placeholder="Ada" class="w-full border border-divider bg-white px-3 py-2.5 text-[14px] focus:border-navy focus:outline-none">
                    </div>

                    <div>
                        <label for="nl-email" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Email address</label>
                        <input id="nl-email" type="email" name="email" required placeholder="you@example.com" class="w-full border border-divider bg-white px-3 py-2.5 text-[14px] focus:border-navy focus:outline-none">
                    </div>

                    <button type="submit" class="w-full bg-navy px-4 py-3 text-[11px] font-bold uppercase tracking-[0.12em] text-white transition hover:bg-gold-deep">Subscribe free</button>

                    <p class="text-[11px] leading-relaxed text-muted">By subscribing you agree to our <a href="/privacy-policy" class="font-semibold text-link hover:text-navy">Privacy Policy</a>. We never sell your details.</p>
                </form>
            </div>
        </div>

        <aside class="lg:col-span-5">
            <div class="border border-divider bg-white p-5">
                <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">What you get</h2>
                <ul class="mt-3 space-y-3 text-[13.5px] leading-relaxed text-ink">
                    <li class="flex gap-2.5"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 bg-gold"></span><span><strong class="text-navy">The five stories that matter.</strong> A concise edit of the day's most consequential reporting.</span></li>
                    <li class="flex gap-2.5"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 bg-gold"></span><span><strong class="text-navy">Analysis, not aggregation.</strong> Context from reporters who follow the beat daily.</span></li>
                    <li class="flex gap-2.5"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 bg-gold"></span><span><strong class="text-navy">Corrections in the open.</strong> Every fix we make is disclosed, never quietly edited.</span></li>
                    <li class="flex gap-2.5"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 bg-gold"></span><span><strong class="text-navy">No spam.</strong> One email a day, unsubscribe in a single click.</span></li>
                </ul>
            </div>

            <div class="mt-4 border-l-4 border-gold bg-paper p-5">
                <p class="text-[13px] leading-relaxed text-ink">Have a tip the briefing should cover? <a href="/contact" class="font-semibold text-link hover:text-navy">Send it to the newsroom</a> — confidential by default.</p>
            </div>
        </aside>
    </div>
</div>
