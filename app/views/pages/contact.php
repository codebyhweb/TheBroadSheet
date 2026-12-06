<div class="mx-auto max-w-[1240px] px-4 pb-14 pt-8 sm:px-6 lg:px-8">

    <header class="mb-8 border-b-2 border-navy pb-4">
        <span class="text-xs font-bold uppercase tracking-widest text-gold-deep">Newsroom Communications</span>
        <h1 class="mt-1 font-serif text-2xl font-bold leading-tight text-navy">Contact &amp; Secure News Tips</h1>
        <p class="mt-2 text-lg text-muted">Connect with our editors, submit investigative leads, or make advertising inquiries.</p>
    </header>

    <?php if (!empty($_GET['sent'])): ?>
    <div class="mb-8 border-l-4 border-success bg-paper p-4" role="status">
        <strong class="text-navy">Message received.</strong>
        <p class="mt-1 text-sm text-muted">Thank you — our newsroom team will respond within two working days.</p>
    </div>
    <?php endif; ?>

    <?php if (!empty($flash)): ?>
    <div class="mb-8 border-l-4 <?= ($flash['kind'] ?? '') === 'error' ? 'border-breaking' : 'border-success' ?> bg-paper p-4" role="alert">
        <p class="text-sm text-ink"><?= htmlspecialchars($flash['message']) ?></p>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 gap-8 md:grid-cols-2">

        <div class="max-w-xl">
            <h2 class="mb-5 font-serif text-2xl font-bold text-navy">Send a Message</h2>

            <form action="/contact/submit" method="POST" class="flex flex-col gap-5">
                <?= csrf_field() ?>
                <?= honeypot_field() ?>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-navy">Inquiry Type</label>
                    <select name="type" class="w-full border border-divider bg-white px-3 py-2.5 text-sm text-ink focus:border-navy focus:outline-none">
                        <option value="news_tip">Confidential News Tip</option>
                        <option value="correction">Correction Request</option>
                        <option value="advertising">Commercial / Advertising</option>
                        <option value="general">General Editorial Inquiry</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-navy">Your Full Name</label>
                    <input type="text" name="name" required class="w-full border border-divider bg-white px-3 py-2.5 text-sm text-ink focus:border-navy focus:outline-none">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-navy">Email Address</label>
                    <input type="email" name="email" required class="w-full border border-divider bg-white px-3 py-2.5 text-sm text-ink focus:border-navy focus:outline-none">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-navy">Subject</label>
                    <input type="text" name="subject" required class="w-full border border-divider bg-white px-3 py-2.5 text-sm text-ink focus:border-navy focus:outline-none">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-navy">Message / Details</label>
                    <textarea name="message" rows="5" required class="w-full border border-divider bg-white px-3 py-2.5 font-sans text-sm text-ink focus:border-navy focus:outline-none"></textarea>
                </div>

                <button type="submit" class="bg-navy px-4 py-3 text-sm font-bold uppercase tracking-wider text-white transition hover:bg-gold-deep">Submit Inquiry</button>
            </form>
        </div>

        <div class="space-y-8">
            <div>
                <h3 class="mb-4 border-b-2 border-navy pb-2 font-serif text-xl font-bold text-navy">Newsroom Desks</h3>

                <div class="mb-5">
                    <strong class="text-sm text-navy">Investigative News Tips:</strong>
                    <p class="mt-1 text-sm text-muted"><a href="mailto:tips@thedailymonitor.com.ng" class="font-semibold text-gold-deep hover:text-navy">tips@thedailymonitor.com.ng</a></p>
                </div>

                <div class="mb-5">
                    <strong class="text-sm text-navy">Corrections &amp; Fact-Checking:</strong>
                    <p class="mt-1 text-sm text-muted"><a href="mailto:corrections@thedailymonitor.com.ng" class="font-semibold text-gold-deep hover:text-navy">corrections@thedailymonitor.com.ng</a></p>
                </div>

                <div class="mb-5">
                    <strong class="text-sm text-navy">Commercial &amp; Advertising:</strong>
                    <p class="mt-1 text-sm text-muted"><a href="mailto:advertise@thedailymonitor.com.ng" class="font-semibold text-gold-deep hover:text-navy">advertise@thedailymonitor.com.ng</a></p>
                </div>

                <div>
                    <strong class="text-sm text-navy">General Inquiries:</strong>
                    <p class="mt-1 text-sm text-muted"><a href="mailto:contact@thedailymonitor.com.ng" class="font-semibold text-gold-deep hover:text-navy">contact@thedailymonitor.com.ng</a></p>
                </div>
            </div>

            <div id="newsletter" class="border-t border-divider pt-8">
                <h3 class="mb-1 border-b-2 border-gold pb-2 font-serif text-xl font-bold text-navy">The Daily Briefing</h3>
                <p class="mt-3 text-sm leading-relaxed text-muted">Get the day's essential headlines and analysis delivered to your inbox each morning. Free, and you can unsubscribe at any time.</p>
                <?php if (($_GET['newsletter'] ?? '') === 'ok'): ?>
                <p class="mt-3 border-l-4 border-success bg-paper p-3 text-sm text-ink" role="status"><strong>You're subscribed.</strong> Look out for the next Daily Briefing.</p>
                <?php elseif (($_GET['newsletter'] ?? '') === 'invalid'): ?>
                <p class="mt-3 border-l-4 border-breaking bg-paper p-3 text-sm text-ink" role="alert">Please enter a valid email address.</p>
                <?php elseif (($_GET['newsletter'] ?? '') === 'error'): ?>
                <p class="mt-3 border-l-4 border-breaking bg-paper p-3 text-sm text-ink" role="alert">We could not complete your subscription. Please try again shortly.</p>
                <?php endif; ?>
                <form action="/newsletter/subscribe" method="POST" class="mt-4 flex flex-col gap-3">
                    <?= csrf_field() ?>
                    <?= honeypot_field() ?>
                    <div>
                        <label for="newsletter-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-navy">First Name <span class="font-normal text-muted">(optional)</span></label>
                        <input id="newsletter-name" type="text" name="name" autocomplete="given-name" class="w-full border border-divider bg-white px-3 py-2.5 text-sm text-ink placeholder:text-muted focus:border-navy focus:outline-none">
                    </div>
                    <div>
                        <label for="newsletter-email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-navy">Email Address</label>
                        <input id="newsletter-email" type="email" name="email" required autocomplete="email" placeholder="you@example.com" class="w-full border border-divider bg-white px-3 py-2.5 text-sm text-ink placeholder:text-muted focus:border-navy focus:outline-none">
                    </div>
                    <label class="flex items-start gap-2 text-[12px] leading-relaxed text-muted">
                        <input type="checkbox" name="consent" value="1" required class="mt-0.5 h-4 w-4 shrink-0 accent-navy">
                        <span>I agree to receive The Daily Briefing and accept the <a href="/privacy-policy" class="font-semibold text-link hover:text-navy">Privacy Policy</a>.</span>
                    </label>
                    <button type="submit" class="w-full bg-gold px-4 py-3 text-[11px] font-bold uppercase tracking-[0.1em] text-navy transition hover:bg-navy hover:text-white">Subscribe to The Daily Briefing</button>
                </form>
            </div>

            <div class="bg-navy p-6 text-white">
                <h4 class="text-sm font-bold uppercase tracking-wider text-gold">Whistleblower Protection</h4>
                <p class="mt-2 text-sm leading-relaxed text-mist">
                    The Daily Monitor protects the confidentiality of legitimate sources to the fullest extent permitted by journalistic ethics and law.
                </p>
            </div>
        </div>

    </div>

</div>
