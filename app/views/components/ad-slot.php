<?php
require_once __DIR__ . '/ads.php';

$adSlotIn = $adSlot ?? 'leaderboard';
$adLabelIn = $adLabel ?? null;
$adTypeIn = $adType ?? null;
$adCreativeIn = $adCreative ?? null;

$adSpecs = ad_formats();
$adFormat = $adSpecs[$adSlotIn] ?? $adSpecs['leaderboard'];
$adRegistry = ad_creatives();

if (!in_array($adTypeIn, ['image', 'code'], true)) {
    $adTypeIn = ad_setting('ad_type_' . $adSlotIn, 'image');
}
if (!in_array($adTypeIn, ['image', 'code'], true)) {
    $adTypeIn = 'image';
}

$adPick = null;
if (is_string($adCreativeIn) && isset($adRegistry[$adCreativeIn])) {
    $adPick = $adCreativeIn;
} else {
    foreach ($adRegistry as $adCandidate => $adMeta) {
        if ($adMeta['slot'] === $adSlotIn && $adMeta['type'] === $adTypeIn) {
            $adPick = $adCandidate;
            break;
        }
    }
}

$adFile = $adPick !== null ? __DIR__ . '/ad-creatives/' . $adPick . '.php' : '';
$adAllowed = ad_enabled('ads_enabled', true) && ad_enabled('ad_slot_' . $adSlotIn, true);
$adLabelOut = $adLabelIn ?? ad_setting('ads_label_text', 'Advertisement');

$adSizeSlot = $adRegistry[$adPick]['slot'] ?? $adSlotIn;
$adFormat = $adSpecs[$adSizeSlot] ?? $adSpecs['leaderboard'];
$adBoxStyle = 'width:100%;max-width:' . $adFormat['w'] . 'px;height:' . $adFormat['h'] . 'px;';
?>
<div class="flex flex-col items-center gap-1.5 border-y border-divider py-4" aria-label="Advertisement" data-ad-slot="<?= htmlspecialchars($adSlotIn) ?>" data-ad-type="<?= htmlspecialchars($adTypeIn) ?>" data-ad-creative="<?= htmlspecialchars((string)$adPick) ?>">
    <span class="text-[10px] font-semibold uppercase tracking-[0.14em] text-muted"><?= htmlspecialchars($adLabelOut) ?></span>
    <?php if ($adAllowed && $adFile !== '' && file_exists($adFile)): ?>
        <div style="<?= $adBoxStyle ?>" class="overflow-hidden"><?php require $adFile; ?></div>
    <?php else: ?>
        <div class="flex items-center justify-center border border-dashed border-divider <?= $adFormat['class'] ?> text-[13px] text-muted"><?= $adFormat['note'] ?></div>
    <?php endif; ?>
</div>


