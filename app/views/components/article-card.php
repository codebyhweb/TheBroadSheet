<?php
require_once __DIR__ . '/media.php';
$href = '/' . $article['category_slug'] . '/' . $article['slug'];
$authorName = trim(($article['first_name'] ?? '') . ' ' . ($article['last_name'] ?? '')) ?: ($article['username'] ?? 'Staff Writer');
$showImage = $showImage ?? true;
$titleClass = $titleClass ?? 'text-lg';
$imageClass = $imageClass ?? 'aspect-video';
$rawImage = $article['featured_image_url'] ?? null;
$imgSrc = media_image_url($rawImage, 640);
$imgSrcset = media_srcset($rawImage);
?>
<article class="group flex flex-col overflow-hidden border border-divider bg-white transition hover:-translate-y-0.5 hover:shadow-lg">
    <?php if ($showImage && $rawImage): ?>
    <a href="<?= htmlspecialchars($href) ?>" class="block <?= $imageClass ?> w-full overflow-hidden bg-paper">
        <img src="<?= htmlspecialchars($imgSrc) ?>" <?= $imgSrcset !== '' ? 'srcset="' . htmlspecialchars($imgSrcset) . '" sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"' : '' ?> alt="<?= htmlspecialchars($article['featured_image_alt'] ?? $article['title']) ?>" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy" decoding="async" width="640" height="360">
    </a>
    <?php endif; ?>
    <div class="flex flex-1 flex-col p-5">
        <div class="mb-2 flex flex-wrap items-center gap-2 text-xs">
            <?php if (!empty($article['category_name'])): ?>
            <a href="/<?= htmlspecialchars($article['category_slug']) ?>" class="font-bold uppercase tracking-wider text-navy hover:text-gold-deep"><?= htmlspecialchars($article['category_name']) ?></a>
            <?php endif; ?>
            <span class="text-muted">• <?= date('M j, Y', strtotime($article['published_at'] ?? 'now')) ?></span>
            <?php if (!empty($article['reading_time_minutes'])): ?>
            <span class="text-muted">• <?= (int)$article['reading_time_minutes'] ?> min read</span>
            <?php endif; ?>
        </div>
        <h3 class="font-serif <?= $titleClass ?> font-bold leading-snug text-ink">
            <a href="<?= htmlspecialchars($href) ?>" class="transition hover:text-navy"><?= htmlspecialchars($article['title']) ?></a>
        </h3>
        <div class="mt-4 flex items-center justify-between border-t border-divider pt-3 text-xs">
            <span class="truncate font-semibold text-navy">By <?= htmlspecialchars($authorName) ?></span>
            <?php if (!empty($article['uuid'])): ?>
            <a href="/article/<?= htmlspecialchars($article['uuid']) ?>" rel="bookmark" class="shrink-0 font-semibold text-gold-deep hover:text-navy" title="Permanent identifier">UUID</a>
            <?php endif; ?>
        </div>
    </div>
</article>
