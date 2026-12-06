<?php
$esc = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$current = $values ?? [];
$activeFields = $fields[$activeGroup] ?? [];
?>
<div class="space-y-5">

    <?php if (!empty($flash)): ?>
    <div class="border-l-2 <?= ($flash['kind'] ?? '') === 'error' ? 'border-breaking bg-breaking/5' : 'border-success bg-success/5' ?> px-4 py-3">
        <p class="text-[12.5px] font-semibold <?= ($flash['kind'] ?? '') === 'error' ? 'text-breaking' : 'text-success' ?>"><?= $esc($flash['message'] ?? '') ?></p>
    </div>
    <?php endif; ?>

    <div class="flex flex-wrap items-center gap-2 border-b border-divider">
        <?php foreach ($groups as $slug => $group): ?>
        <a href="/managedm/settings?group=<?= $esc($slug) ?>"
           class="-mb-px border-b-2 px-3 py-2.5 text-[12px] font-bold uppercase tracking-[0.06em] transition <?= $slug === $activeGroup ? 'border-navy text-navy' : 'border-transparent text-muted hover:text-navy' ?>">
            <?= $esc($group['label']) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <form action="/managedm/settings" method="POST" class="border border-divider bg-white">
        <?= csrf_field() ?>
        <input type="hidden" name="group" value="<?= $esc($activeGroup) ?>">

        <div class="border-b border-divider px-4 py-3">
            <h2 class="text-[13px] font-bold text-ink"><?= $esc($groups[$activeGroup]['label'] ?? '') ?></h2>
            <p class="mt-0.5 text-[11.5px] text-muted"><?= $esc($groups[$activeGroup]['description'] ?? '') ?></p>
        </div>

        <div class="space-y-4 px-4 py-4">
            <?php foreach ($activeFields as $key => $meta): ?>
                <?php $value = (string)($current[$key] ?? ''); ?>
                <?php $fieldId = 'set-' . $esc($key); ?>

                <?php if ($meta['type'] === 'toggle'): ?>
                    <label class="flex cursor-pointer items-start gap-3 border border-divider px-3 py-2.5 transition hover:bg-paper">
                        <input type="checkbox" id="<?= $fieldId ?>" name="<?= $esc($key) ?>" value="1" <?= $value === '1' ? 'checked' : '' ?> class="mt-0.5 h-4 w-4 shrink-0 accent-navy">
                        <span>
                            <span class="block text-[13px] font-semibold text-ink"><?= $esc($meta['label']) ?></span>
                            <span class="block text-[11.5px] text-muted">Toggle this feature across the public site.</span>
                        </span>
                    </label>

                <?php elseif ($meta['type'] === 'color'): ?>
                    <div>
                        <label for="<?= $fieldId ?>" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted"><?= $esc($meta['label']) ?></label>
                        <div class="flex items-center gap-2">
                            <input type="color" id="<?= $fieldId ?>-picker" value="<?= $esc($value !== '' ? $value : '#101D36') ?>" class="h-9 w-12 shrink-0 cursor-pointer border border-divider bg-white p-0.5">
                            <input type="text" id="<?= $fieldId ?>" name="<?= $esc($key) ?>" value="<?= $esc($value) ?>" placeholder="#101D36" data-color-for="<?= $fieldId ?>-picker" class="w-full border border-divider px-2.5 py-2 font-mono text-[12.5px] focus:border-navy focus:outline-none">
                        </div>
                    </div>

                <?php elseif ($meta['type'] === 'textarea'): ?>
                    <div>
                        <label for="<?= $fieldId ?>" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted"><?= $esc($meta['label']) ?></label>
                        <textarea id="<?= $fieldId ?>" name="<?= $esc($key) ?>" rows="3" class="w-full border border-divider px-3 py-2 text-[13px] focus:border-navy focus:outline-none"><?= $esc($value) ?></textarea>
                    </div>

                <?php elseif ($meta['type'] === 'select'): ?>
                    <div>
                        <label for="<?= $fieldId ?>" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted"><?= $esc($meta['label']) ?></label>
                        <select id="<?= $fieldId ?>" name="<?= $esc($key) ?>" class="w-full border border-divider px-3 py-2 text-[13px] focus:border-navy focus:outline-none">
                            <?php foreach (($meta['options'] ?? []) as $optionValue => $optionLabel): ?>
                            <option value="<?= $esc($optionValue) ?>" <?= $value === (string)$optionValue ? 'selected' : '' ?>><?= $esc($optionLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                <?php elseif ($meta['type'] === 'code'): ?>
                    <div>
                        <label for="<?= $fieldId ?>" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted"><?= $esc($meta['label']) ?></label>
                        <textarea id="<?= $fieldId ?>" name="<?= $esc($key) ?>" rows="5" spellcheck="false" placeholder="&lt;script async src=&quot;...&quot;&gt;&lt;/script&gt;" class="w-full border border-divider bg-paper px-3 py-2 font-mono text-[12px] leading-relaxed focus:border-navy focus:outline-none"><?= $esc($value) ?></textarea>
                        <p class="mt-1 text-[11px] text-muted">Paste the network's snippet. Leave empty to serve the built-in creative instead.</p>
                    </div>

                <?php else: ?>
                    <div>
                        <label for="<?= $fieldId ?>" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted"><?= $esc($meta['label']) ?></label>
                        <input type="<?= $esc($meta['type']) ?>" id="<?= $fieldId ?>" name="<?= $esc($key) ?>" value="<?= $esc($value) ?>" class="w-full border border-divider px-3 py-2 text-[13px] focus:border-navy focus:outline-none">
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <div class="border-t border-divider bg-paper px-4 py-3">
            <button type="submit" class="bg-navy px-4 py-2 text-[11px] font-bold uppercase tracking-[0.1em] text-white transition hover:bg-gold-deep">Save <?= $esc($groups[$activeGroup]['label'] ?? '') ?></button>
        </div>
    </form>
</div>

<script>
    (function () {
        document.querySelectorAll('[data-color-for]').forEach(function (textInput) {
            var picker = document.getElementById(textInput.getAttribute('data-color-for'));
            if (!picker) return;
            picker.addEventListener('input', function () { textInput.value = picker.value; });
            textInput.addEventListener('input', function () {
                if (/^#[0-9a-fA-F]{6}$/.test(textInput.value)) picker.value = textInput.value;
            });
        });
    })();
</script>
