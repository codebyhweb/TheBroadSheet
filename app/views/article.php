<?php
require_once __DIR__ . '/components/media.php';
$authorName = trim(($article['first_name'] ?? '') . ' ' . ($article['last_name'] ?? '')) ?: $article['username'];
$shareUrl = urlencode('https://thedailymonitor.com.ng/' . $article['category_slug'] . '/' . $article['slug']);
$heroSrc = media_image_url($article['featured_image_url'] ?? null, 1200);
$heroSrcset = media_srcset($article['featured_image_url'] ?? null);
?>
<div class="mx-auto max-w-7xl px-4 pb-14 pt-8 sm:px-6 lg:px-8">

    <div class="grid grid-cols-1 gap-10 lg:grid-cols-4">

        <article class="min-w-0 lg:col-span-3">

            <nav aria-label="Breadcrumb" class="mb-4 text-xs text-muted">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><a href="/" class="font-semibold text-navy hover:text-gold-deep">Home</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="/<?= htmlspecialchars($article['category_slug']) ?>" class="font-semibold text-navy hover:text-gold-deep"><?= htmlspecialchars($article['category_name']) ?></a></li>
                </ol>
            </nav>

            <div class="mb-4 flex flex-wrap items-center gap-2">
                <a href="/<?= htmlspecialchars($article['category_slug']) ?>" class="inline-block bg-navy px-2.5 py-1 text-[11px] font-bold uppercase leading-none tracking-[0.1em] text-white transition hover:bg-gold-deep"><?= htmlspecialchars($article['category_name']) ?></a>
                <?php $typeBadge = \app\models\Taxonomy::badge($article['content_type'] ?? 'standard'); ?>
                <?php if ($typeBadge): ?>
                <span class="inline-block border-[1.5px] px-2.5 py-1 text-[11px] font-bold uppercase leading-none tracking-[0.1em] <?= $typeBadge['class'] ?>"><?= htmlspecialchars($typeBadge['label']) ?></span>
                <?php endif; ?>
                <?php if (!empty($article['is_sponsored'])): ?>
                <span class="inline-block bg-gold px-2.5 py-1 text-[11px] font-extrabold uppercase leading-none tracking-[0.1em] text-navy">Sponsored Report</span>
                <?php endif; ?>
            </div>

            <h1 class="mb-6 font-serif text-xl font-bold leading-[1.22] tracking-[-0.01em] text-navy sm:text-[22px] md:text-2xl"><?= htmlspecialchars($article['title']) ?></h1>

            <?php if (!empty($article['featured_image_url'])): ?>
            <figure class="mb-7 overflow-hidden border border-divider">
                <img src="<?= htmlspecialchars($heroSrc) ?>"
                     <?= $heroSrcset !== '' ? 'srcset="' . htmlspecialchars($heroSrcset) . '" sizes="(max-width: 1024px) 100vw, 900px"' : '' ?>
                     alt="<?= htmlspecialchars($article['featured_image_alt'] ?? $article['title']) ?>"
                     class="max-h-[480px] w-full object-cover"
                     width="1200" height="675"
                     fetchpriority="high" decoding="async">
                <figcaption class="border-t border-divider bg-paper px-3 py-2 text-xs text-muted">
                    <?php if (!empty($article['featured_image_caption'])): ?>
                    <?= htmlspecialchars($article['featured_image_caption']) ?> &mdash; <?= htmlspecialchars($article['featured_image_credit'] ?? 'The Daily Monitor') ?>
                    <?php else: ?>
                    Photo: <?= htmlspecialchars($article['featured_image_credit'] ?? 'The Daily Monitor') ?>
                    <?php endif; ?>
                </figcaption>
            </figure>
            <?php endif; ?>

            <div class="article-body-content prose-tdm text-[1.05rem] leading-relaxed text-ink space-y-5 [&_a]:font-semibold [&_a]:text-link [&_a:hover]:text-navy [&_blockquote]:border-l-[3px] [&_blockquote]:border-gold [&_blockquote]:pl-4 [&_blockquote]:font-serif [&_blockquote]:text-xl [&_h2]:font-serif [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-navy [&_h3]:font-serif [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-navy [&_img]:w-full [&_img]:rounded-sm [&_li]:ml-5 [&_li]:list-disc [&_ul]:space-y-2">
                <?= \core\Sanitizer::html($article['body'] ?? '') ?>
            </div>

            <div class="my-8"><?php $adSlot = 'in-article'; require __DIR__ . '/components/ad-slot.php'; ?></div>

            <div class="mt-10 border-t-2 border-navy pt-5">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px] text-muted">
                    <span>By <a href="/author/<?= htmlspecialchars($article['username']) ?>" rel="author" class="font-semibold text-navy hover:text-gold-deep"><?= htmlspecialchars($authorName) ?></a></span>
                    <time datetime="<?= date('c', strtotime($article['published_at'] ?? 'now')) ?>"><?= date('F j, Y', strtotime($article['published_at'] ?? 'now')) ?></time>
                    <?php
                    $publishedTs = strtotime($article['published_at'] ?? 'now');
                    $updatedTs = !empty($article['updated_at']) ? strtotime($article['updated_at']) : 0;
                    $hasMaterialUpdate = $updatedTs > 0 && ($updatedTs - $publishedTs) > 300;
                    ?>
                    <?php if ($hasMaterialUpdate): ?>
                    <span aria-hidden="true">&middot;</span>
                    <time datetime="<?= date('c', $updatedTs) ?>">Updated <?= date('j M Y, g:i a', $updatedTs) ?></time>
                    <?php endif; ?>
                    <span aria-hidden="true">&middot;</span>
                    <span><?= (int)($article['reading_time_minutes'] ?? 3) ?> min read</span>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <strong class="mr-1 text-[11px] font-bold uppercase tracking-[0.12em] text-navy">Share</strong>
                    <a href="https://twitter.com/intent/tweet?text=<?= urlencode($article['title']) ?>&amp;url=<?= $shareUrl ?>" target="_blank" rel="noopener nofollow" aria-label="Share on X (Twitter)" title="Share on X" class="flex h-9 w-9 items-center justify-center border border-divider bg-white text-navy transition hover:border-navy hover:bg-navy hover:text-white">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path d="M17.5 3h3.1l-6.8 7.8L21.8 21h-6.2l-4.9-6.3L5.1 21H2l7.3-8.3L2.4 3h6.4l4.4 5.8L17.5 3zm-1.1 16.1h1.7L7.7 4.8H5.9l10.5 14.3z"/></svg>
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrl ?>" target="_blank" rel="noopener nofollow" aria-label="Share on Facebook" title="Share on Facebook" class="flex h-9 w-9 items-center justify-center border border-divider bg-white text-navy transition hover:border-navy hover:bg-navy hover:text-white">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.4-4 4.1v2.1H7.5v3h2.7V21h3.3z"/></svg>
                    </a>
                    <a href="https://api.whatsapp.com/send?text=<?= urlencode($article['title'] . ' ' . 'https://thedailymonitor.com.ng/' . $article['category_slug'] . '/' . $article['slug']) ?>" target="_blank" rel="noopener nofollow" aria-label="Share on WhatsApp" title="Share on WhatsApp" class="flex h-9 w-9 items-center justify-center border border-divider bg-white text-navy transition hover:border-navy hover:bg-navy hover:text-white">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 1.8a8.2 8.2 0 0 1 0 16.4 8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 0 1 12 3.8zm-3 4.3c-.2 0-.5.1-.7.3-.2.3-.8.8-.8 2s.8 2.3 1 2.5c.1.2 1.6 2.5 4 3.4 2 .8 2.4.6 2.8.6.4 0 1.4-.6 1.6-1.1.2-.6.2-1 .1-1.1l-.6-.4-1.5-.7c-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1-.2-.1-.9-.3-1.7-1.1-.7-.6-1.1-1.3-1.2-1.5-.1-.2 0-.4.1-.5l.4-.5c.1-.2.2-.3.3-.5v-.4l-.7-1.6c-.2-.4-.4-.4-.5-.4h-.4z"/></svg>
                    </a>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $shareUrl ?>" target="_blank" rel="noopener nofollow" aria-label="Share on LinkedIn" title="Share on LinkedIn" class="flex h-9 w-9 items-center justify-center border border-divider bg-white text-navy transition hover:border-navy hover:bg-navy hover:text-white">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9h4v12H3V9zm7 0h3.8v1.7h.1c.5-1 1.8-2 3.7-2 4 0 4.7 2.5 4.7 5.7V21h-4v-5.6c0-1.3 0-3-1.9-3s-2.1 1.4-2.1 2.9V21h-4V9z"/></svg>
                    </a>
                    <a href="https://t.me/share/url?url=<?= $shareUrl ?>&amp;text=<?= urlencode($article['title']) ?>" target="_blank" rel="noopener nofollow" aria-label="Share on Telegram" title="Share on Telegram" class="flex h-9 w-9 items-center justify-center border border-divider bg-white text-navy transition hover:border-navy hover:bg-navy hover:text-white">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path d="M21.9 4.3 2.9 11.6c-1 .4-1 1.3-.2 1.6l4.8 1.5 1.8 5.5c.2.6.4.8 1.1.4l2.6-1.9 4.9 3.6c.9.5 1.5.2 1.7-.8l3.1-14.6c.3-1.2-.5-1.8-1.4-1.4zM8.7 14.1l9.3-5.9-7.7 6.9-.3 3-1.3-4z"/></svg>
                    </a>
                    <a href="mailto:?subject=<?= urlencode($article['title']) ?>&amp;body=<?= urlencode($article['title'] . ' — https://thedailymonitor.com.ng/' . $article['category_slug'] . '/' . $article['slug']) ?>" aria-label="Share by email" title="Share by email" class="flex h-9 w-9 items-center justify-center border border-divider bg-white text-navy transition hover:border-navy hover:bg-navy hover:text-white">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2"></rect><path d="M3 6.5l9 6 9-6"></path></svg>
                    </a>
                    <button type="button" id="copy-link" data-url="https://thedailymonitor.com.ng/<?= htmlspecialchars($article['category_slug']) ?>/<?= htmlspecialchars($article['slug']) ?>" aria-label="Copy link to this article" title="Copy link" class="flex h-9 w-9 items-center justify-center border border-divider bg-white text-navy transition hover:border-navy hover:bg-navy hover:text-white">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"></rect><path d="M15 5.5A2.5 2.5 0 0 0 12.5 3h-7A2.5 2.5 0 0 0 3 5.5v7A2.5 2.5 0 0 0 5.5 15"></path></svg>
                    </button>
                    <span id="copy-link-status" class="text-[12px] font-semibold text-success" role="status" aria-live="polite"></span>
                </div>
            </div>

        </article>

        <aside class="space-y-6">
            <div class="border border-divider bg-white p-5">
                <h3 class="mb-3 border-b-2 border-navy pb-2 font-serif text-base font-bold text-navy">About the Author</h3>
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-navy font-serif text-lg font-semibold text-white"><?= htmlspecialchars(mb_strtoupper(mb_substr($authorName, 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
                    <div class="min-w-0">
                        <a href="/author/<?= htmlspecialchars($article['username']) ?>" class="block truncate font-semibold text-navy hover:text-gold-deep"><?= htmlspecialchars($authorName) ?></a>
                        <span class="text-[12px] text-muted"><?= htmlspecialchars($article['category_name']) ?> Desk</span>
                    </div>
                </div>
                <?php if (!empty($article['author_bio'])): ?>
                <p class="mt-3 text-[13px] leading-relaxed text-muted"><?= htmlspecialchars($article['author_bio']) ?></p>
                <?php endif; ?>
                <?php if (!empty($authorStories)): ?>
                <ul class="mt-3 space-y-2 border-t border-divider pt-3">
                    <?php foreach (array_slice($authorStories, 0, 3) as $auth): ?>
                    <li><a href="/<?= htmlspecialchars($auth['category_slug']) ?>/<?= htmlspecialchars($auth['slug']) ?>" class="text-[13px] font-semibold leading-snug text-ink hover:text-navy"><?= htmlspecialchars($auth['title']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>

            <div><?php $adSlot = 'mpu'; require __DIR__ . '/components/ad-slot.php'; ?></div>

            <?php if (!empty($mostRead)): ?>
            <div class="border border-divider bg-white p-5">
                <h3 class="mb-3 flex items-center gap-2 border-b-2 border-navy pb-2 font-serif text-base font-bold text-navy">Most Read</h3>
                <ol class="space-y-3">
                    <?php foreach ($mostRead as $i => $mr): ?>
                    <li class="flex gap-3 border-b border-divider pb-3 last:border-b-0 last:pb-0">
                        <span class="font-serif text-lg leading-none text-gold [font-variant-numeric:tabular-nums]"><?= $i + 1 ?></span>
                        <a href="/<?= htmlspecialchars($mr['category_slug']) ?>/<?= htmlspecialchars($mr['slug']) ?>" class="font-serif text-[14px] font-semibold leading-[1.3] text-navy hover:underline"><?= htmlspecialchars($mr['title']) ?></a>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <?php endif; ?>

            <?php if (!empty($relatedArticles)): ?>
            <div class="border border-divider bg-white p-5">
                <h3 class="mb-4 border-b-2 border-navy pb-2 font-serif text-base font-bold text-navy">Related Coverage</h3>
                <div class="space-y-4">
                    <?php foreach ($relatedArticles as $rel): ?>
                    <div>
                        <a href="/<?= htmlspecialchars($rel['category_slug']) ?>" class="text-[10px] font-bold uppercase tracking-[0.12em] text-navy hover:text-gold-deep"><?= htmlspecialchars($rel['category_name']) ?></a>
                        <h4 class="mt-1 font-serif text-[14px] font-semibold leading-snug">
                            <a href="/<?= htmlspecialchars($rel['category_slug']) ?>/<?= htmlspecialchars($rel['slug']) ?>" class="text-ink hover:text-navy"><?= htmlspecialchars($rel['title']) ?></a>
                        </h4>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="border border-divider bg-white p-5">
                <h3 class="mb-3 border-b-2 border-navy pb-2 font-serif text-base font-bold text-navy">The Daily Briefing</h3>
                <p class="text-[13px] leading-relaxed text-muted">Get the day's essential headlines and analysis in your inbox each morning.</p>
                <form action="/newsletter/subscribe" method="POST" class="mt-3 flex flex-col gap-2">
                    <input type="email" name="email" placeholder="Your email address" required class="w-full border border-divider px-3 py-2 text-sm text-ink placeholder:text-muted focus:border-navy focus:outline-none">
                    <button type="submit" class="w-full bg-navy px-4 py-2.5 text-[11px] font-bold uppercase tracking-[0.1em] text-white transition hover:bg-gold-deep">Subscribe</button>
                </form>
            </div>
        </aside>

    </div>

    <div class="my-10"><?php $adSlot = 'leaderboard'; require __DIR__ . '/components/ad-slot.php'; ?></div>

    <?php if (!empty($moreFromSection)): ?>
    <section class="mb-10">
        <div class="mb-4 flex items-center gap-3">
            <span class="h-[3px] w-8 bg-gold"></span>
            <h2 class="text-[14px] font-bold uppercase tracking-[0.14em] text-navy">More from <?= htmlspecialchars($article['category_name']) ?></h2>
            <span class="h-px flex-1 bg-divider"></span>
            <a href="/<?= htmlspecialchars($article['category_slug']) ?>" class="text-sm font-semibold text-link hover:text-navy">View all &rarr;</a>
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach (array_slice($moreFromSection, 0, 4) as $more): ?>
            <a href="/<?= htmlspecialchars($more['category_slug']) ?>/<?= htmlspecialchars($more['slug']) ?>" class="group flex flex-col gap-2 border border-divider bg-white transition hover:border-navy">
                <?php if (!empty($more['featured_image_url'])): ?>
                <div class="aspect-video w-full overflow-hidden bg-paper">
                    <img src="<?= htmlspecialchars(media_image_url($more['featured_image_url'], 400)) ?>" alt="<?= htmlspecialchars($more['featured_image_alt'] ?? $more['title']) ?>" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" width="400" height="225" loading="lazy" decoding="async">
                </div>
                <?php endif; ?>
                <div class="flex flex-1 flex-col gap-1.5 px-3.5 pb-3.5 <?= empty($more['featured_image_url']) ? 'pt-3.5' : '' ?>">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-navy"><?= htmlspecialchars($more['category_name']) ?></span>
                    <h3 class="font-serif text-[15px] font-semibold leading-[1.3] text-navy group-hover:underline"><?= htmlspecialchars($more['title']) ?></h3>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <div class="my-10"><?php $adSlot = 'billboard'; require __DIR__ . '/components/ad-slot.php'; ?></div>

    <?php if (!empty($article['tags'])): ?>
    <div class="mb-8 flex flex-wrap items-center gap-2 border-t border-divider pt-5">
        <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-navy">Topics</span>
        <?php foreach ($article['tags'] as $tagName): ?>
        <a href="/tag/<?= urlencode(strtolower(str_replace(' ', '-', $tagName))) ?>" class="border border-divider px-2.5 py-1 text-[12px] font-semibold text-ink transition hover:border-navy hover:text-navy"><?= htmlspecialchars($tagName) ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <nav class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2" aria-label="Article navigation">
        <?php if (!empty($prevArticle)): ?>
        <a href="/<?= htmlspecialchars($prevArticle['category_slug']) ?>/<?= htmlspecialchars($prevArticle['slug']) ?>" class="group flex flex-col gap-1 border border-divider bg-white p-4 transition hover:border-navy">
            <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted">&larr; Previous</span>
            <span class="font-serif text-[15px] font-semibold leading-snug text-navy group-hover:underline"><?= htmlspecialchars($prevArticle['title']) ?></span>
        </a>
        <?php else: ?>
        <div></div>
        <?php endif; ?>
        <?php if (!empty($nextArticle)): ?>
        <a href="/<?= htmlspecialchars($nextArticle['category_slug']) ?>/<?= htmlspecialchars($nextArticle['slug']) ?>" class="group flex flex-col gap-1 border border-divider bg-white p-4 text-right transition hover:border-navy">
            <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted">Next &rarr;</span>
            <span class="font-serif text-[15px] font-semibold leading-snug text-navy group-hover:underline"><?= htmlspecialchars($nextArticle['title']) ?></span>
        </a>
        <?php endif; ?>
    </nav>
</div>
<script>
    (function () {
        var btn = document.getElementById('copy-link');
        var status = document.getElementById('copy-link-status');
        if (!btn) return;

        function flash(message) {
            if (!status) return;
            status.textContent = message;
            setTimeout(function () { status.textContent = ''; }, 2200);
        }

        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-url');
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(function () { flash('Link copied'); }, function () { fallback(url); });
            } else {
                fallback(url);
            }
        });

        function fallback(url) {
            var input = document.createElement('textarea');
            input.value = url;
            input.setAttribute('readonly', '');
            input.style.position = 'fixed';
            input.style.opacity = '0';
            document.body.appendChild(input);
            input.select();
            try {
                document.execCommand('copy');
                flash('Link copied');
            } catch (e) {
                flash('Copy failed');
            }
            document.body.removeChild(input);
        }
    })();
</script>
