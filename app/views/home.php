<?php
require_once __DIR__ . '/components/media.php';

$leadHref = !empty($leadStory) ? '/' . $leadStory['category_slug'] . '/' . $leadStory['slug'] : '/';
$leadAuthor = !empty($leadStory) ? (trim(($leadStory['first_name'] ?? '') . ' ' . ($leadStory['last_name'] ?? '')) ?: $leadStory['username']) : '';
$categorySections = $categorySections ?? [];
$trending = $trendingStories ?? [];
$latest = $latestArticles ?? [];
$supporting = $supportingStories ?? [];

$ago = static function (?string $datetime): string {
    if (empty($datetime)) {
        return 'Just now';
    }
    $diff = time() - strtotime($datetime);
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $m = (int)floor($diff / 60);
        return $m . ' min ago';
    }
    if ($diff < 86400) {
        $h = (int)floor($diff / 3600);
        return $h . ($h === 1 ? ' hour ago' : ' hours ago');
    }
    if ($diff < 604800) {
        $d = (int)floor($diff / 86400);
        return $d . ($d === 1 ? ' day ago' : ' days ago');
    }
    return date('j M Y', strtotime($datetime));
};

$typeBadge = static function (array $article): ?array {
    return \app\models\Taxonomy::badge($article['content_type'] ?? 'standard');
};

$opinionArticles = [];
$otherSections = [];
foreach ($categorySections as $section) {
    if ($section['slug'] === 'opinion') {
        $opinionArticles = $section['articles'];
    } else {
        $otherSections[] = $section;
    }
}
if (empty($opinionArticles)) {
    $opinionArticles = array_slice($latest, 0, 3);
}

$entSports = $entertainmentSports ?? [];
?>
<?php
$rowTwo = $moreTiles ?? [];
?>
<div class="mx-auto max-w-[1240px] px-4 pb-16 pt-7 sm:px-6 lg:px-8">

    <section class="flex flex-wrap gap-8" aria-label="Top Stories">

        <?php if (!empty($leadStory)): ?>
        <a href="<?= htmlspecialchars($leadHref) ?>" class="group flex min-w-0 flex-[2_1_520px] flex-col gap-3.5">
            <div class="flex flex-wrap items-center gap-2">
                <?php if ($badge = $typeBadge($leadStory)): ?>
                <span class="border-[1.5px] px-1.5 py-1 text-[11px] font-bold uppercase leading-none tracking-[0.12em] <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
                <?php endif; ?>
                <span class="text-[11px] font-bold uppercase leading-none tracking-[0.12em] text-navy"><?= htmlspecialchars($leadStory['category_name']) ?></span>
            </div>
            <h1 class="font-serif text-xl font-semibold leading-[1.15] tracking-[-0.01em] text-navy md:text-[28px] lg:text-[32px]">
                <span class="bg-gradient-to-r from-navy to-navy bg-[length:0%_2px] bg-left-bottom bg-no-repeat transition-[background-size] duration-300 group-hover:bg-[length:100%_2px]"><?= htmlspecialchars($leadStory['title']) ?></span>
            </h1>
            <?php if (!empty($leadStory['featured_image_url'])): ?>
            <?php $leadSrcset = media_srcset($leadStory['featured_image_url']); ?>
            <div class="aspect-video w-full overflow-hidden bg-paper">
                <img src="<?= htmlspecialchars(media_image_url($leadStory['featured_image_url'], 1200)) ?>"
                     <?= $leadSrcset !== '' ? 'srcset="' . htmlspecialchars($leadSrcset) . '" sizes="(max-width: 1024px) 100vw, 720px"' : '' ?>
                     alt="<?= htmlspecialchars($leadStory['featured_image_alt'] ?? $leadStory['title']) ?>"
                     class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]" width="1200" height="675" fetchpriority="high" decoding="async">
            </div>
            <?php endif; ?>
            <span class="text-[13px] text-muted"><b class="font-semibold text-ink"><?= htmlspecialchars($leadAuthor) ?></b> &middot; <?= $ago($leadStory['published_at'] ?? null) ?> &middot; <?= (int)($leadStory['reading_time_minutes'] ?? 3) ?> min read</span>
        </a>
        <?php else: ?>
        <div class="min-w-0 flex-[2_1_520px] border border-divider bg-white p-10 text-center">
            <h2 class="font-serif text-2xl font-semibold text-navy">No lead story selected</h2>
            <p class="mt-1 text-sm text-muted">Eligible stories will appear here.</p>
        </div>
        <?php endif; ?>

        <div class="flex min-w-0 flex-[1_1_280px] flex-col gap-5">
            <?php foreach ($supporting as $item): ?>
            <a href="/<?= htmlspecialchars($item['category_slug']) ?>/<?= htmlspecialchars($item['slug']) ?>" class="group flex flex-col gap-2 border-b border-divider pb-5">
                <?php if (!empty($item['featured_image_url'])): ?>
                <div class="aspect-video w-full overflow-hidden bg-paper">
                    <img src="<?= htmlspecialchars(media_image_url($item['featured_image_url'], 640)) ?>" alt="<?= htmlspecialchars($item['featured_image_alt'] ?? $item['title']) ?>" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]" width="640" height="360" loading="lazy" decoding="async">
                </div>
                <?php endif; ?>
                <div class="flex flex-wrap items-center gap-2">
                    <?php if ($badge = $typeBadge($item)): ?>
                    <span class="border-[1.5px] px-1.5 py-1 text-[11px] font-bold uppercase leading-none tracking-[0.12em] <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
                    <?php endif; ?>
                    <span class="text-[11px] font-bold uppercase leading-none tracking-[0.12em] text-navy"><?= htmlspecialchars($item['category_name']) ?></span>
                </div>
                <h3 class="font-serif text-xl font-semibold leading-[1.25] text-navy"><span class="bg-gradient-to-r from-navy to-navy bg-[length:0%_2px] bg-left-bottom bg-no-repeat transition-[background-size] duration-300 group-hover:bg-[length:100%_2px]"><?= htmlspecialchars($item['title']) ?></span></h3>
                <span class="text-[13px] text-muted"><?= $ago($item['published_at'] ?? null) ?></span>
            </a>
            <?php endforeach; ?>
        </div>

        <aside class="flex min-w-0 flex-[1_1_240px] flex-col" aria-label="Latest news">
            <div class="flex items-center pb-3">
                <span class="h-[3px] w-8 bg-gold"></span>
                <span class="h-px flex-1 bg-divider"></span>
            </div>
            <h2 class="mb-1.5 text-sm font-bold uppercase leading-none tracking-[0.14em] text-navy">Latest</h2>
            <?php foreach (array_slice($latest, 0, 7) as $item): ?>
            <a href="/<?= htmlspecialchars($item['category_slug']) ?>/<?= htmlspecialchars($item['slug']) ?>" class="grid grid-cols-[62px_1fr] gap-2.5 border-b border-divider py-3">
                <span class="text-[12px] font-semibold leading-snug text-muted [font-variant-numeric:tabular-nums]"><?= $ago($item['published_at'] ?? null) ?></span>
                <span class="font-serif text-[15px] font-semibold leading-[1.35] text-navy hover:underline"><?= htmlspecialchars($item['title']) ?></span>
            </a>
            <?php endforeach; ?>
        </aside>
    </section>

    <?php $sectionIndex = 0; ?>
    <?php foreach (array_slice($otherSections, 0, 2) as $section): ?>
    <?php
    $sectionArticles = $section['articles'] ?? [];
    $leadIndex = 0;
    foreach ($sectionArticles as $i => $candidate) {
        if (!empty($candidate['featured_image_url'])) { $leadIndex = $i; break; }
    }
    $sectionLead = $sectionArticles[$leadIndex] ?? null;
    $remaining = $sectionArticles;
    if ($sectionLead !== null) { unset($remaining[$leadIndex]); }
    $sectionItems = array_slice(array_values($remaining), 0, 5);
    $sectionInline = array_slice($sectionItems, 0, 2);
    $sectionSide = array_slice($sectionItems, 2, 3);
    ?>
    <section class="mb-14 flex flex-col gap-5">
        <div class="flex flex-col gap-3">
            <div class="flex items-center">
                <span class="h-[3px] w-8 bg-gold"></span>
                <span class="h-px flex-1 bg-divider"></span>
            </div>
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="text-[15px] font-bold uppercase leading-none tracking-[0.14em] text-navy"><?= htmlspecialchars($section['name']) ?></h2>
                <a href="/<?= htmlspecialchars($section['slug']) ?>" class="text-sm font-semibold text-link hover:text-navy">More <?= htmlspecialchars($section['name']) ?> &rarr;</a>
            </div>
        </div>
        <div class="flex flex-wrap gap-7">
            <div class="flex min-w-0 flex-[2_1_420px] flex-col gap-6">
            <?php if ($sectionLead): ?>
            <a href="/<?= htmlspecialchars($sectionLead['category_slug']) ?>/<?= htmlspecialchars($sectionLead['slug']) ?>" class="group flex min-w-0 flex-wrap gap-5">
                <?php if (!empty($sectionLead['featured_image_url'])): ?>
                <div class="aspect-[3/2] min-w-0 flex-[1_1_260px] overflow-hidden bg-paper">
                    <img src="<?= htmlspecialchars(media_image_url($sectionLead['featured_image_url'], 800)) ?>" alt="<?= htmlspecialchars($sectionLead['featured_image_alt'] ?? $sectionLead['title']) ?>" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]" width="800" height="533" loading="lazy" decoding="async">
                </div>
                <?php endif; ?>
                <div class="flex min-w-0 flex-[1_1_220px] flex-col gap-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <?php if ($badge = $typeBadge($sectionLead)): ?>
                        <span class="border-[1.5px] px-1.5 py-1 text-[11px] font-bold uppercase leading-none tracking-[0.12em] <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
                        <?php endif; ?>
                        <span class="text-[11px] font-bold uppercase leading-none tracking-[0.12em] text-navy"><?= htmlspecialchars($sectionLead['category_name']) ?></span>
                    </div>
                    <h3 class="font-serif text-[20px] font-semibold leading-[1.2] text-navy group-hover:underline group-hover:decoration-2 group-hover:underline-offset-4"><?= htmlspecialchars($sectionLead['title']) ?></h3>
                    <?php
                    $leadBlurb = trim(strip_tags($sectionLead['excerpt'] ?? ''));
                    if ($leadBlurb === '') {
                        $leadBlurb = mb_substr(trim(strip_tags($sectionLead['body'] ?? '')), 0, 165);
                    }
                    ?>
                    <?php if ($leadBlurb !== ''): ?>
                    <p class="text-[14px] leading-[1.55] text-muted"><?= htmlspecialchars(mb_strlen($leadBlurb) > 170 ? mb_substr($leadBlurb, 0, 167) . '…' : $leadBlurb) ?></p>
                    <?php endif; ?>
                    <span class="text-[13px] text-muted"><?= htmlspecialchars(trim(($sectionLead['first_name'] ?? '') . ' ' . ($sectionLead['last_name'] ?? '')) ?: $sectionLead['username']) ?> &middot; <?= $ago($sectionLead['published_at'] ?? null) ?></span>
                </div>
            </a>
            <?php endif; ?>
            <?php if (!empty($sectionInline)): ?>
            <div class="flex flex-wrap gap-x-6 gap-y-3 border-t border-divider pt-4">
                <?php foreach ($sectionInline as $item): ?>
                <a href="/<?= htmlspecialchars($item['category_slug']) ?>/<?= htmlspecialchars($item['slug']) ?>" class="group flex min-w-0 flex-[1_1_240px] items-start gap-2.5">
                    <?php if (!empty($item['featured_image_url'])): ?>
                    <div class="w-[56px] shrink-0 overflow-hidden bg-paper">
                        <img src="<?= htmlspecialchars(media_image_url($item['featured_image_url'], 120)) ?>" alt="<?= htmlspecialchars($item['featured_image_alt'] ?? $item['title']) ?>" class="h-[42px] w-full object-cover" width="56" height="42" loading="lazy" decoding="async">
                    </div>
                    <?php endif; ?>
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <h4 class="font-serif text-[15px] font-semibold leading-[1.25] text-navy group-hover:underline group-hover:decoration-2 group-hover:underline-offset-4"><?= htmlspecialchars($item['title']) ?></h4>
                        <span class="text-[12px] text-muted"><?= $ago($item['published_at'] ?? null) ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            </div>
            <div class="flex min-w-0 flex-[1_1_280px] flex-col gap-2">
                <?php foreach ($sectionSide as $item): ?>
                <a href="/<?= htmlspecialchars($item['category_slug']) ?>/<?= htmlspecialchars($item['slug']) ?>" class="flex min-w-0 flex-1 items-center gap-3 border border-divider p-3 transition hover:border-navy">
                    <?php if (!empty($item['featured_image_url'])): ?>
                    <div class="w-[72px] shrink-0 self-center overflow-hidden bg-paper">
                        <img src="<?= htmlspecialchars(media_image_url($item['featured_image_url'], 160)) ?>" alt="<?= htmlspecialchars($item['featured_image_alt'] ?? $item['title']) ?>" class="h-[54px] w-full object-cover" width="72" height="54" loading="lazy" decoding="async">
                    </div>
                    <?php endif; ?>
                    <div class="flex min-w-0 flex-1 flex-col justify-center gap-1.5">
                        <?php if ($badge = $typeBadge($item)): ?>
                        <span class="w-fit border-[1.5px] px-1.5 py-1 text-[10px] font-bold uppercase leading-none tracking-[0.12em] <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
                        <?php endif; ?>
                        <h4 class="font-serif text-[15px] font-semibold leading-[1.25] text-navy hover:underline"><?= htmlspecialchars($item['title']) ?></h4>
                        <span class="text-[12px] text-muted"><?= $ago($item['published_at'] ?? null) ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endforeach; ?>

    <section class="-mx-4 flex flex-col gap-5 bg-paper px-4 py-9 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
        <div class="flex items-baseline justify-between gap-3">
            <h2 class="text-[15px] font-bold uppercase leading-none tracking-[0.14em] text-navy">Opinion &amp; Analysis</h2>
            <a href="/opinion" class="text-sm font-semibold text-link hover:text-navy">More opinion &rarr;</a>
        </div>
        <div class="grid grid-cols-1 gap-7 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach (array_slice($opinionArticles, 0, 3) as $item): ?>
            <a href="/<?= htmlspecialchars($item['category_slug']) ?>/<?= htmlspecialchars($item['slug']) ?>" class="group flex flex-col gap-3.5">
                <div class="flex items-center gap-3">
                    <span class="flex h-[52px] w-[52px] shrink-0 items-center justify-center rounded-full bg-navy font-serif text-lg font-semibold text-white ring-[3px] ring-paper"><?= htmlspecialchars(strtoupper(substr(trim(($item['first_name'] ?? '') . ' ' . ($item['last_name'] ?? '')) ?: $item['username'], 0, 1))) ?></span>
                    <span class="flex flex-col gap-0.5">
                        <b class="text-[15px] font-semibold leading-tight text-navy"><?= htmlspecialchars(trim(($item['first_name'] ?? '') . ' ' . ($item['last_name'] ?? '')) ?: $item['username']) ?></b>
                        <span class="text-[13px] text-muted">Opinion &middot; <?= $ago($item['published_at'] ?? null) ?></span>
                    </span>
                </div>
                <h3 class="font-serif text-lg font-normal italic leading-[1.25] text-navy group-hover:underline group-hover:decoration-2 group-hover:underline-offset-4"><?= htmlspecialchars($item['title']) ?></h3>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="mt-14 flex flex-wrap gap-10">
        <div class="flex min-w-0 flex-[2_1_460px] flex-col gap-4">
            <div class="flex items-center">
                <span class="h-[3px] w-8 bg-gold"></span>
                <span class="h-px flex-1 bg-divider"></span>
            </div>
            <h2 class="text-[15px] font-bold uppercase leading-none tracking-[0.14em] text-navy">Entertainment &amp; Sports</h2>
            <div class="grid grid-cols-2 gap-6 md:grid-cols-4">
                <?php foreach ($entSports as $item): ?>
                <a href="/<?= htmlspecialchars($item['category_slug']) ?>/<?= htmlspecialchars($item['slug']) ?>" class="group flex flex-col gap-2">
                    <?php if (!empty($item['featured_image_url'])): ?>
                    <div class="aspect-[4/3] w-full overflow-hidden bg-paper">
                        <img src="<?= htmlspecialchars(media_image_url($item['featured_image_url'], 400)) ?>" alt="<?= htmlspecialchars($item['featured_image_alt'] ?? $item['title']) ?>" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.04]" width="400" height="300" loading="lazy" decoding="async">
                    </div>
                    <?php endif; ?>
                    <span class="text-[11px] font-bold uppercase leading-none tracking-[0.12em] text-navy"><?= htmlspecialchars($item['category_name']) ?></span>
                    <h3 class="font-serif text-base font-semibold leading-[1.28] text-navy hover:underline"><?= htmlspecialchars($item['title']) ?></h3>
                </a>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($rowTwo)): ?>
            <div class="mt-8 flex items-center">
                <span class="h-[3px] w-8 bg-gold"></span>
                <span class="h-px flex-1 bg-divider"></span>
            </div>
            <h2 class="text-[15px] font-bold uppercase leading-none tracking-[0.14em] text-navy"><?= htmlspecialchars($moreTilesTitle ?? 'More Sections') ?></h2>
            <div class="grid grid-cols-2 gap-6 md:grid-cols-4">
                <?php foreach ($rowTwo as $item): ?>
                <a href="/<?= htmlspecialchars($item['category_slug']) ?>/<?= htmlspecialchars($item['slug']) ?>" class="group flex flex-col gap-2">
                    <?php if (!empty($item['featured_image_url'])): ?>
                    <div class="aspect-[4/3] w-full overflow-hidden bg-paper">
                        <img src="<?= htmlspecialchars(media_image_url($item['featured_image_url'], 400)) ?>" alt="<?= htmlspecialchars($item['featured_image_alt'] ?? $item['title']) ?>" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.04]" width="400" height="300" loading="lazy" decoding="async">
                    </div>
                    <?php endif; ?>
                    <span class="text-[11px] font-bold uppercase leading-none tracking-[0.12em] text-navy"><?= htmlspecialchars($item['category_name']) ?></span>
                    <h3 class="font-serif text-base font-semibold leading-[1.28] text-navy hover:underline"><?= htmlspecialchars($item['title']) ?></h3>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <aside class="flex min-w-0 flex-[1_1_280px] flex-col gap-4" aria-label="Trending">
            <div class="flex items-center">
                <span class="h-[3px] w-8 bg-gold"></span>
                <span class="h-px flex-1 bg-divider"></span>
            </div>
            <h2 class="text-[15px] font-bold uppercase leading-none tracking-[0.14em] text-navy">Trending</h2>
            <?php if (!empty($trending)): ?>
            <ol class="flex flex-col">
                <?php foreach (array_slice($trending, 0, 5) as $i => $item): ?>
                <li class="grid grid-cols-[36px_1fr] gap-2.5 border-b border-divider py-3">
                    <span class="font-serif text-[28px] leading-none text-gold [font-variant-numeric:tabular-nums]"><?= $i + 1 ?></span>
                    <a href="/<?= htmlspecialchars($item['category_slug']) ?>/<?= htmlspecialchars($item['slug']) ?>" class="font-serif text-base font-semibold leading-[1.32] text-navy hover:underline"><?= htmlspecialchars($item['title']) ?></a>
                </li>
                <?php endforeach; ?>
            </ol>
            <?php else: ?>
            <p class="border-y border-divider py-6 text-sm leading-relaxed text-muted">Trending builds from genuine reader activity. Stories appear here once readers start spending time with them.</p>
            <?php endif; ?>
            <div class="pt-2"><?php $adSlot = 'mpu'; require __DIR__ . '/components/ad-slot.php'; ?></div>
        </aside>
    </section>

    <section class="mt-14 bg-navy px-6 py-10 sm:px-10" aria-label="Newsletter signup">
        <div class="mx-auto flex max-w-3xl flex-col items-center gap-4 text-center">
            <span class="h-[3px] w-10 bg-gold"></span>
            <h2 class="font-serif text-xl font-bold text-white sm:text-2xl">The Daily Briefing</h2>
            <p class="max-w-xl text-sm leading-relaxed text-mist">The day's essential headlines and analysis, delivered to your inbox every morning. Free, and you can unsubscribe at any time.</p>
            <form action="/newsletter/subscribe" method="POST" class="mt-2 flex w-full max-w-md flex-col gap-2 sm:flex-row">
                <?= csrf_field() ?>
                <?= honeypot_field() ?>
                <label for="home-newsletter-email" class="sr-only">Email address</label>
                <input id="home-newsletter-email" type="email" name="email" required autocomplete="email" placeholder="Your email address" class="w-full border border-slate bg-navy-deep px-4 py-3 text-sm text-white placeholder:text-slate focus:border-gold focus:outline-none">
                <button type="submit" class="shrink-0 bg-gold px-6 py-3 text-[11px] font-bold uppercase tracking-[0.1em] text-navy transition hover:bg-white">Subscribe</button>
            </form>
            <p class="text-[11px] text-slate">By subscribing you agree to our <a href="/privacy-policy" class="underline decoration-1 underline-offset-2 hover:text-white">Privacy Policy</a>.</p>
        </div>
    </section>

    <div class="mt-14"><?php $adSlot = 'billboard'; require __DIR__ . '/components/ad-slot.php'; ?></div>

</div>
