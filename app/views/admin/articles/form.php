<?php
$isEdit = !empty($article);
$val = static function (string $key, string $default = '') use ($article) {
    return htmlspecialchars((string)($article[$key] ?? $default));
};
$action = $isEdit ? '/managedm/articles/edit/' . htmlspecialchars($article['uuid']) : '/managedm/articles/create';
?>
<div class="space-y-5">

    <div class="flex flex-wrap items-center gap-3">
        <a href="/managedm/articles" class="text-[12px] font-semibold text-muted hover:text-navy">&larr; All articles</a>
        <?php if ($isEdit && $article['status'] === 'published'): ?>
        <a href="/article/<?= htmlspecialchars($article['uuid']) ?>" target="_blank" rel="noopener" class="text-[12px] font-semibold text-link hover:text-navy">View live &rarr;</a>
        <?php endif; ?>
    </div>

    <form action="<?= $action ?>" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 items-start gap-5 lg:grid-cols-12">
        <?= csrf_field() ?>

        <div class="space-y-4 lg:col-span-7 xl:col-span-8">

            <div class="border border-divider bg-white p-4">
                <label for="title" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Headline</label>
                <input id="title" type="text" name="title" required value="<?= $val('title') ?>" placeholder="Headline — say what happened, in plain words"
                       class="w-full border border-divider px-3 py-2.5 font-serif text-lg font-semibold text-navy focus:border-navy focus:outline-none">

                <div class="mt-3">
                    <label for="excerpt" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Standfirst / Summary</label>
                    <textarea id="excerpt" name="excerpt" rows="2" placeholder="One or two sentences that summarise the story for cards and search results" class="w-full border border-divider px-3 py-2 text-[13px] focus:border-navy focus:outline-none"><?= htmlspecialchars((string)($article['excerpt'] ?? '')) ?></textarea>
                </div>
            </div>

            <div class="border border-divider bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-divider px-3 py-2">
                    <label class="block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Article Body</label>
                    <div class="flex items-center gap-2">
                        <span id="editor-words" class="text-[10px] font-semibold text-muted">0 words</span>
                        <button type="button" id="editor-toggle-html" class="border border-divider px-2 py-1 text-[10px] font-bold uppercase tracking-[0.06em] text-muted transition hover:border-navy hover:text-navy">HTML</button>
                    </div>
                </div>

                <div id="editor-toolbar" class="flex flex-wrap items-center gap-0.5 border-b border-divider bg-paper px-2 py-1.5">
                    <button type="button" data-cmd="undo" title="Undo" class="ed-btn">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7v6h6"></path><path d="M3 13a9 9 0 1 0 3-7.7L3 8"></path></svg>
                    </button>
                    <button type="button" data-cmd="redo" title="Redo" class="ed-btn">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 7v6h-6"></path><path d="M21 13a9 9 0 1 1-3-7.7L21 8"></path></svg>
                    </button>
                    <span class="ed-sep"></span>
                    <button type="button" data-block="h2" title="Heading 2" class="ed-btn text-[12px] font-bold">H2</button>
                    <button type="button" data-block="h3" title="Heading 3" class="ed-btn text-[12px] font-bold">H3</button>
                    <button type="button" data-block="h4" title="Heading 4" class="ed-btn text-[12px] font-bold">H4</button>
                    <button type="button" data-block="p" title="Paragraph" class="ed-btn text-[12px] font-semibold">P</button>
                    <span class="ed-sep"></span>
                    <button type="button" data-cmd="bold" title="Bold" class="ed-btn font-bold">B</button>
                    <button type="button" data-cmd="italic" title="Italic" class="ed-btn italic font-serif">I</button>
                    <button type="button" data-cmd="underline" title="Underline" class="ed-btn underline">U</button>
                    <button type="button" data-cmd="strikeThrough" title="Strikethrough" class="ed-btn line-through">S</button>
                    <span class="ed-sep"></span>
                    <button type="button" data-cmd="insertUnorderedList" title="Bulleted list" class="ed-btn">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"></path></svg>
                    </button>
                    <button type="button" data-cmd="insertOrderedList" title="Numbered list" class="ed-btn">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 6h11M10 12h11M10 18h11M4 6h1v4M4 10h2M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"></path></svg>
                    </button>
                    <button type="button" data-cmd="formatBlock" data-value="blockquote" title="Quote" class="ed-btn">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="currentColor"><path d="M7 7h4v4a4 4 0 0 1-4 4H5v-2h2a2 2 0 0 0 2-2H7V7zm8 0h4v4a4 4 0 0 1-4 4h-2v-2h2a2 2 0 0 0 2-2h-2V7z"></path></svg>
                    </button>
                    <span class="ed-sep"></span>
                    <button type="button" data-cmd="justifyLeft" title="Align left" class="ed-btn">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M3 12h12M3 18h15"></path></svg>
                    </button>
                    <button type="button" data-cmd="justifyCenter" title="Align centre" class="ed-btn">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M6 12h12M4 18h16"></path></svg>
                    </button>
                    <span class="ed-sep"></span>
                    <button type="button" id="ed-link" title="Insert link" class="ed-btn">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"></path><path d="M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"></path></svg>
                    </button>
                    <button type="button" id="ed-image" title="Insert image" class="ed-btn">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="3" width="18" height="18" rx="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><path d="M21 15l-5-5L5 21"></path></svg>
                    </button>
                    <button type="button" data-cmd="insertHorizontalRule" title="Divider" class="ed-btn">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 12h18"></path></svg>
                    </button>
                    <span class="ed-sep"></span>
                    <button type="button" id="ed-clear" title="Clear formatting" class="ed-btn">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M10 11l-4 9M14 11l2 9M9 7l1-3h4l1 3"></path></svg>
                    </button>
                </div>

                <div id="editor-surface" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Article body"
                     class="prose-editor min-h-[420px] w-full px-4 py-4 font-serif text-[16px] leading-[1.75] text-ink focus:outline-none"><?= (string)($article['body'] ?? '') ?></div>

                <textarea id="body-html" name="body" class="hidden h-[420px] w-full border-0 px-3 py-2 font-mono text-[12.5px] leading-relaxed focus:outline-none"><?= htmlspecialchars((string)($article['body'] ?? '')) ?></textarea>

                <div class="border-t border-divider bg-paper px-3 py-1.5 text-[10px] text-muted">Scripts and unsafe tags are stripped on save. Paste from Word or Google Docs keeps basic formatting.</div>
            </div>

            <?php if ($isEdit && !empty($revisions)): ?>
            <div class="border border-divider bg-white p-4">
                <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Revision History</h2>
                <ul class="divide-y divide-divider">
                    <?php foreach ($revisions as $rev): ?>
                    <li class="flex items-center gap-3 py-2">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[12px] font-semibold text-navy"><?= htmlspecialchars($rev['title']) ?></p>
                            <p class="text-[11px] text-muted"><?= htmlspecialchars((string)$rev['change_summary']) ?> &middot; <?= date('j M Y H:i', strtotime($rev['created_at'])) ?></p>
                        </div>
                        <?php if (\core\Access::can('articles.revisions')): ?>
                        <button type="submit" formaction="/managedm/articles/<?= htmlspecialchars($article['uuid']) ?>/revision/<?= (int)$rev['id'] ?>/restore" formmethod="post" formnovalidate data-confirm="Restore this revision? The current version will be saved first." class="border border-divider px-2.5 py-1 text-[11px] font-semibold text-muted transition hover:border-navy hover:text-navy">Restore</button>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>

        <div class="space-y-4 lg:col-span-5 xl:col-span-4 lg:sticky lg:top-[64px] lg:max-h-[calc(100vh-80px)] lg:overflow-y-auto lg:pr-1">

            <button type="submit" class="w-full bg-navy px-4 py-3 text-[11px] font-bold uppercase tracking-[0.12em] text-white transition hover:bg-gold-deep">Save Article</button>

            <div class="border border-divider bg-white p-4">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Featured Image</h2>
                    <button type="button" id="feat-pick" class="text-[10px] font-bold uppercase tracking-[0.06em] text-link hover:text-navy">Library</button>
                </div>

                <input type="hidden" id="featured_image_id" name="featured_image_id" value="<?= (int)($article['featured_image_id'] ?? 0) ?>">
                <input type="hidden" id="featured_image_url" name="featured_image_url" value="<?= htmlspecialchars((string)($article['featured_image_url'] ?? '')) ?>">

                <div id="feat-preview" class="mb-3 <?= !empty($article['featured_image_url']) ? '' : 'hidden' ?>">
                    <div class="aspect-video w-full overflow-hidden border border-divider bg-paper">
                        <img id="feat-img" src="<?= htmlspecialchars((string)($article['featured_image_url'] ?? '')) ?>" alt="" class="h-full w-full object-cover">
                    </div>
                    <button type="button" id="feat-remove" class="mt-2 text-[10.5px] font-semibold text-breaking hover:underline">Remove image</button>
                </div>

                <label for="feat-upload" class="flex cursor-pointer items-center justify-center border border-dashed border-mist bg-paper px-3 py-5 text-center transition hover:border-navy">
                    <span class="text-[11px] font-semibold text-muted">Upload / replace image<br><span class="text-[10px] font-normal">JPG, PNG, WEBP or AVIF · max 10MB</span></span>
                    <input id="feat-upload" type="file" accept="image/jpeg,image/png,image/gif,image/webp,image/avif" class="hidden">
                </label>
                <p id="feat-status" class="mt-2 hidden text-[10.5px] font-semibold text-muted"></p>

                <div class="mt-3 border-t border-divider pt-2">
                    <input id="feat-url" type="url" placeholder="…or paste an image URL" class="w-full border border-divider px-2 py-1.5 text-[11.5px] focus:border-navy focus:outline-none">
                </div>
            </div>

            <div class="border border-divider bg-white p-4">
                <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Publishing</h2>

                <label for="status" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Status</label>
                <select id="status" name="status" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                    <?php foreach ($statuses as $slug => $label): ?>
                    <option value="<?= $slug ?>" <?= ($article['status'] ?? 'draft') === $slug ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select>

                <div class="mt-3 grid grid-cols-1 gap-2">
                    <div>
                        <label for="published_at" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Publish Date<?= $isEdit ? '' : ' (leave blank for now)' ?></label>
                        <input id="published_at" type="datetime-local" name="published_at" placeholder="YYYY-MM-DD HH:MM"
                               value="<?= !empty($article['published_at']) ? date('Y-m-d\TH:i', strtotime($article['published_at'])) : '' ?>"
                               class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                    </div>
                    <div>
                        <label for="scheduled_at" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Schedule For</label>
                        <input id="scheduled_at" type="datetime-local" name="scheduled_at" placeholder="YYYY-MM-DD HH:MM"
                               value="<?= !empty($article['scheduled_at']) ? date('Y-m-d\TH:i', strtotime($article['scheduled_at'])) : '' ?>"
                               class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="border border-divider bg-white p-4">
                <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Taxonomy</h2>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="min-w-0">
                        <label for="primary_category_id" class="mb-1.5 block truncate text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Primary Category</label>
                        <select id="primary_category_id" name="primary_category_id" required class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                            <option value="">Select&hellip;</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>" <?= (int)($article['primary_category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label for="content_type" class="mb-1.5 block truncate text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Content Type</label>
                        <select id="content_type" name="content_type" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                            <?php foreach ($contentTypes as $slug => $label): ?>
                            <?php $typeSelected = $isEdit ? ($article['content_type'] ?? 'standard') === $slug : $slug === 'standard'; ?>
                            <option value="<?= $slug ?>" <?= $typeSelected ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-1.5 mt-3 flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Additional Categories</span>
                    <span id="extra-count" class="text-[10px] font-semibold text-muted"><?= count($selectedCategoryIds) ?> selected</span>
                </div>
                <div class="max-h-[220px] overflow-y-auto border border-divider">
                    <?php foreach ($categories as $cat): ?>
                    <label class="flex cursor-pointer items-center gap-2 border-b border-divider px-2.5 py-1.5 text-[13px] text-ink transition last:border-b-0 hover:bg-paper">
                        <input type="checkbox" name="extra_categories[]" value="<?= (int)$cat['id'] ?>" <?= in_array((int)$cat['id'], $selectedCategoryIds, true) ? 'checked' : '' ?> class="extra-cat h-3.5 w-3.5 shrink-0 accent-navy">
                        <span class="truncate"><?= htmlspecialchars($cat['name']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>

                <label for="tags" class="mb-1.5 mt-3 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Tags (comma separated)</label>
                <input id="tags" type="text" name="tags" value="<?= htmlspecialchars(implode(', ', $articleTags)) ?>" placeholder="elections, economy" list="tag-suggestions" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                <datalist id="tag-suggestions">
                    <?php foreach ($tagList as $tagName): ?><option value="<?= htmlspecialchars($tagName) ?>"></option><?php endforeach; ?>
                </datalist>
            </div>

            <div class="border border-divider bg-white p-4">
                <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Flags</h2>
                <label class="flex items-center gap-2 text-[13px] text-ink"><input type="checkbox" name="is_featured" value="1" <?= !empty($article['is_featured']) ? 'checked' : '' ?> class="h-4 w-4 accent-navy"> Featured</label>
                <label class="mt-2 flex items-center gap-2 text-[13px] text-ink"><input type="checkbox" name="is_breaking" value="1" <?= !empty($article['is_breaking']) ? 'checked' : '' ?> class="h-4 w-4 accent-navy"> Breaking</label>
                <label class="mt-2 flex items-center gap-2 text-[13px] text-ink"><input type="checkbox" name="is_sponsored" value="1" <?= !empty($article['is_sponsored']) ? 'checked' : '' ?> class="h-4 w-4 accent-navy"> Sponsored</label>

                <label for="sponsored_by" class="mb-1.5 mt-3 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Sponsored By</label>
                <input id="sponsored_by" type="text" name="sponsored_by" value="<?= $val('sponsored_by') ?>" placeholder="Sponsor or advertiser name" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
            </div>

            <div class="border border-divider bg-white p-4">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Search Preview</h2>
                    <span class="text-[10px] text-muted">Auto-generated</span>
                </div>
                <div class="border border-divider bg-paper px-3 py-2.5">
                    <p id="seo-preview-title" class="truncate text-[13px] font-semibold text-link"><?= $val('title') ?: 'Article headline' ?></p>
                    <p id="seo-preview-url" class="truncate text-[11px] text-success">thedailymonitor.com.ng/&hellip;</p>
                    <p id="seo-preview-desc" class="mt-1 line-clamp-2 text-[11.5px] leading-snug text-muted"><?= htmlspecialchars((string)($article['seo_description'] ?? 'The standfirst, or the opening sentence of the story, appears here.')) ?></p>
                </div>

                <h2 class="mb-3 mt-4 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Transparency</h2>
                <label for="source_name" class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Source / Attribution</label>
                <input id="source_name" type="text" name="source_name" value="<?= $val('source_name') ?>" placeholder="Agency or origin" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">
                <input type="url" name="source_url" value="<?= $val('source_url') ?>" placeholder="https://" class="mt-2 w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none">

                <label for="correction_note" class="mb-1.5 mt-3 block text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Correction Note</label>
                <textarea id="correction_note" name="correction_note" rows="2" placeholder="What was wrong and what was corrected — shown publicly when set" class="w-full border border-divider px-2.5 py-2 text-[13px] focus:border-navy focus:outline-none"><?= htmlspecialchars((string)($article['correction_note'] ?? '')) ?></textarea>
            </div>

            <button type="submit" class="w-full bg-navy px-4 py-3 text-[11px] font-bold uppercase tracking-[0.12em] text-white transition hover:bg-gold-deep">Save Article</button>

            <?php if ($isEdit): ?>
            <div class="space-y-2 border border-divider bg-white p-4">
                <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Danger Zone</h2>
                <?php if (\core\Access::can('articles.publish')): ?>
                <div class="flex gap-2">
                    <select name="quick_status" class="flex-1 border border-divider px-2 py-1.5 text-[12px] focus:border-navy focus:outline-none">
                        <?php foreach ($statuses as $slug => $label): ?><option value="<?= $slug ?>"><?= htmlspecialchars($label) ?></option><?php endforeach; ?>
                    </select>
                    <button type="submit" formaction="/managedm/articles/<?= htmlspecialchars($article['uuid']) ?>/status" formmethod="post" formnovalidate class="border border-navy px-3 py-1.5 text-[11px] font-bold uppercase text-navy transition hover:bg-navy hover:text-white">Set</button>
                </div>
                <?php endif; ?>
                <?php if (\core\Access::can('articles.delete')): ?>
                <button type="submit" formaction="/managedm/articles/<?= htmlspecialchars($article['uuid']) ?>/archive" formmethod="post" formnovalidate data-confirm="Archive this article? It will be hidden from the site." class="w-full border border-breaking px-3 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-breaking transition hover:bg-breaking hover:text-white">Archive Article</button>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </form>
</div>

<div id="feat-modal" class="fixed inset-0 z-50 hidden bg-navy/60 p-4">
    <div class="mx-auto mt-10 flex max-h-[80vh] w-full max-w-4xl flex-col border border-divider bg-white">
        <div class="flex items-center justify-between border-b border-divider px-4 py-3">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Media Library</h2>
            <button type="button" id="feat-modal-close" class="text-[11px] font-semibold text-muted hover:text-navy">Close</button>
        </div>
        <div class="overflow-y-auto p-4">
            <div id="feat-grid" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"></div>
            <p id="feat-empty" class="hidden py-10 text-center text-[12px] text-muted">No images in the library yet. Upload one instead.</p>
        </div>
    </div>
</div>

<style>
    .ed-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        height: 28px;
        padding: 0 5px;
        border: 1px solid transparent;
        border-radius: 2px;
        color: #3C4A6B;
        transition: background-color .12s, border-color .12s, color .12s;
    }
    .ed-btn:hover { background: #fff; border-color: #E1E5EB; color: #101D36; }
    .ed-btn.is-active { background: #101D36; border-color: #101D36; color: #fff; }
    .ed-sep { width: 1px; height: 18px; margin: 0 4px; background: #E1E5EB; }
    .prose-editor h2 { font-size: 20px; font-weight: 700; line-height: 1.3; margin: 1.1em 0 .5em; color: #101D36; }
    .prose-editor h3 { font-size: 17px; font-weight: 700; line-height: 1.35; margin: 1.1em 0 .5em; color: #101D36; }
    .prose-editor h4 { font-size: 15px; font-weight: 700; line-height: 1.4; margin: 1em 0 .45em; color: #101D36; }
    .prose-editor p { margin: 0 0 .95em; }
    .prose-editor blockquote { margin: 1.1em 0; padding: 2px 0 2px 14px; border-left: 3px solid #D7B56D; color: #3C4A6B; font-style: italic; }
    .prose-editor ul, .prose-editor ol { margin: 0 0 .95em; padding-left: 1.4em; }
    .prose-editor ul { list-style: disc; }
    .prose-editor ol { list-style: decimal; }
    .prose-editor li { margin: 0 0 .3em; }
    .prose-editor a { color: #1B4F9C; text-decoration: underline; }
    .prose-editor img { max-width: 100%; height: auto; margin: .6em 0; display: block; }
    .prose-editor table { max-width: 100%; }
    .prose-editor iframe { max-width: 100%; }
    .prose-editor hr { border: 0; border-top: 1px solid #E1E5EB; margin: 1.4em 0; }
    .prose-editor:empty::before { content: attr(data-placeholder); color: #687180; font-style: italic; }
</style>

<script>
    (function () {
        var surface = document.getElementById('editor-surface');
        var htmlBox = document.getElementById('body-html');
        var toolbar = document.getElementById('editor-toolbar');
        var counter = document.getElementById('editor-words');
        var toggleBtn = document.getElementById('editor-toggle-html');
        var form = surface ? surface.closest('form') : null;
        var htmlMode = false;

        if (!surface || !htmlBox || !form) return;

        surface.setAttribute('data-placeholder', 'Write the story…');

        function clean(html) {
            var box = document.createElement('div');
            box.innerHTML = html;
            box.querySelectorAll('[style]').forEach(function (el) {
                el.removeAttribute('style');
            });
            box.querySelectorAll('font').forEach(function (el) {
                var span = document.createElement('span');
                span.innerHTML = el.innerHTML;
                el.replaceWith(span);
            });
            box.querySelectorAll('b').forEach(function (el) {
                var s = document.createElement('strong');
                s.innerHTML = el.innerHTML;
                el.replaceWith(s);
            });
            box.querySelectorAll('i').forEach(function (el) {
                var e = document.createElement('em');
                e.innerHTML = el.innerHTML;
                el.replaceWith(e);
            });
            box.querySelectorAll('div').forEach(function (el) {
                if (!el.querySelector('div')) {
                    var p = document.createElement('p');
                    p.innerHTML = el.innerHTML;
                    el.replaceWith(p);
                }
            });
            box.querySelectorAll('span').forEach(function (el) {
                if (!el.attributes.length) el.replaceWith.apply(el, Array.from(el.childNodes));
            });
            return box.innerHTML;
        }

        function syncToInput() {
            htmlBox.value = clean(surface.innerHTML).trim();
        }

        function updateCount() {
            if (!counter) return;
            var text = (htmlMode ? htmlBox.value.replace(/<[^>]*>/g, ' ') : surface.innerText) || '';
            var words = text.trim().split(/\s+/).filter(function (w) { return w.length > 0; });
            counter.textContent = words.length + (words.length === 1 ? ' word' : ' words');
        }

        function exec(cmd, value) {
            surface.focus();
            document.execCommand(cmd, false, value || null);
            syncToInput();
            updateCount();
            refreshStates();
        }

        function refreshStates() {
            if (!toolbar) return;
            toolbar.querySelectorAll('[data-cmd]').forEach(function (btn) {
                var cmd = btn.getAttribute('data-cmd');
                if (['bold', 'italic', 'underline', 'strikeThrough', 'insertUnorderedList', 'insertOrderedList', 'justifyLeft', 'justifyCenter'].indexOf(cmd) === -1) return;
                try {
                    btn.classList.toggle('is-active', document.queryCommandState(cmd));
                } catch (e) {}
            });
        }

        if (toolbar) {
            toolbar.addEventListener('mousedown', function (e) {
                if (e.target.closest('button')) e.preventDefault();
            });

            toolbar.addEventListener('click', function (e) {
                var btn = e.target.closest('button');
                if (!btn) return;
                var block = btn.getAttribute('data-block');
                if (block) {
                    exec('formatBlock', '<' + block + '>');
                    return;
                }
                var cmd = btn.getAttribute('data-cmd');
                if (cmd) exec(cmd, btn.getAttribute('data-value'));
            });
        }

        var linkBtn = document.getElementById('ed-link');
        if (linkBtn) {
            linkBtn.addEventListener('click', function () {
                var url = prompt('Link URL (https://…)');
                if (!url) return;
                if (!/^(https?:|mailto:|tel:|\/)/i.test(url)) url = 'https://' + url;
                exec('createLink', url);
            });
        }

        var imgBtn = document.getElementById('ed-image');
        if (imgBtn) {
            imgBtn.addEventListener('click', function () {
                var url = prompt('Image URL (https://…)');
                if (!url) return;
                exec('insertImage', url);
            });
        }

        var clearBtn = document.getElementById('ed-clear');
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                exec('removeFormat');
                exec('formatBlock', '<p>');
            });
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                htmlMode = !htmlMode;
                if (htmlMode) {
                    htmlBox.value = surface.innerHTML.trim();
                    surface.classList.add('hidden');
                    htmlBox.classList.remove('hidden');
                    toggleBtn.textContent = 'Visual';
                    toggleBtn.classList.add('text-navy', 'border-navy');
                    htmlBox.focus();
                } else {
                    surface.innerHTML = htmlBox.value;
                    htmlBox.classList.add('hidden');
                    surface.classList.remove('hidden');
                    toggleBtn.textContent = 'HTML';
                    toggleBtn.classList.remove('text-navy', 'border-navy');
                }
                updateCount();
            });
        }

        surface.addEventListener('input', function () {
            syncToInput();
            updateCount();
        });
        surface.addEventListener('keyup', refreshStates);
        surface.addEventListener('mouseup', refreshStates);

        surface.addEventListener('paste', function (e) {
            var data = e.clipboardData || window.clipboardData;
            if (!data) return;
            var html = data.getData('text/html');
            if (html) {
                e.preventDefault();
                document.execCommand('insertHTML', false, html);
                syncToInput();
                updateCount();
            }
        });

        htmlBox.addEventListener('input', function () {
            updateCount();
        });

        form.addEventListener('submit', function () {
            syncToInput();
        });

        updateCount();

        var extraBoxes = document.querySelectorAll('.extra-cat');
        var extraCount = document.getElementById('extra-count');
        function refreshExtraCount() {
            if (!extraCount) return;
            var n = 0;
            extraBoxes.forEach(function (b) { if (b.checked) n++; });
            extraCount.textContent = n + ' selected';
        }
        extraBoxes.forEach(function (b) { b.addEventListener('change', refreshExtraCount); });
        refreshExtraCount();

        var titleInput = document.getElementById('title');
        var excerptInput = document.getElementById('excerpt');
        var pvTitle = document.getElementById('seo-preview-title');
        var pvDesc = document.getElementById('seo-preview-desc');

        function updateSeoPreview() {
            if (pvTitle && titleInput) {
                pvTitle.textContent = titleInput.value.trim() || 'Article headline';
            }
            if (pvDesc) {
                var src = (excerptInput && excerptInput.value.trim()) || (htmlBox.value || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
                if (src.length > 160) {
                    src = src.slice(0, 157).replace(/\s+\S*$/, '').replace(/[\s,.;:-]+$/, '') + '…';
                }
                pvDesc.textContent = src || 'The standfirst, or the opening sentence of the story, appears here.';
            }
        }

        if (titleInput) titleInput.addEventListener('input', updateSeoPreview);
        if (excerptInput) excerptInput.addEventListener('input', updateSeoPreview);
        if (surface) surface.addEventListener('input', updateSeoPreview);
        updateSeoPreview();
    })();

    (function () {
        var idField = document.getElementById('featured_image_id');
        var urlField = document.getElementById('featured_image_url');
        var preview = document.getElementById('feat-preview');
        var img = document.getElementById('feat-img');
        var status = document.getElementById('feat-status');
        var fileInput = document.getElementById('feat-upload');
        var urlInput = document.getElementById('feat-url');
        var removeBtn = document.getElementById('feat-remove');
        var pickBtn = document.getElementById('feat-pick');
        var modal = document.getElementById('feat-modal');
        var grid = document.getElementById('feat-grid');
        var empty = document.getElementById('feat-empty');
        var closeBtn = document.getElementById('feat-modal-close');
        var token = document.querySelector('input[name="_token"]');

        if (!idField || !urlField || !preview || !img) return;

        function show(url, id) {
            urlField.value = url || '';
            idField.value = id || 0;
            if (url) {
                img.src = url;
                preview.classList.remove('hidden');
            } else {
                img.removeAttribute('src');
                preview.classList.add('hidden');
            }
        }

        function say(text, error) {
            if (!status) return;
            status.textContent = text;
            status.classList.remove('hidden');
            status.classList.toggle('text-breaking', !!error);
            status.classList.toggle('text-muted', !error);
        }

        if (fileInput) {
            fileInput.addEventListener('change', function () {
                var file = fileInput.files && fileInput.files[0];
                if (!file) return;
                say('Uploading…', false);
                var fd = new FormData();
                fd.append('_token', token ? token.value : '');
                fd.append('image', file);
                fetch('/managedm/media/upload', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Upload failed (' + r.status + ').' }; }); })
                    .then(function (data) {
                        if (!data.ok) { say(data.error || 'Upload failed.', true); return; }
                        show(data.url, data.id);
                        say('Image attached.', false);
                    })
                    .catch(function () { say('Upload failed. Check your connection.', true); });
                fileInput.value = '';
            });
        }

        if (urlInput) {
            urlInput.addEventListener('change', function () {
                var v = urlInput.value.trim();
                if (v) show(v, 0);
            });
        }

        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                show('', 0);
                if (status) status.classList.add('hidden');
                if (urlInput) urlInput.value = '';
            });
        }

        function renderGrid(items) {
            grid.innerHTML = '';
            if (!items.length) { empty.classList.remove('hidden'); return; }
            empty.classList.add('hidden');
            items.forEach(function (m) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'group border border-divider bg-white text-left transition hover:border-navy';
                btn.innerHTML = '<span class="block aspect-video w-full overflow-hidden bg-paper">' +
                    '<img src="' + m.file_url + '" alt="" class="h-full w-full object-cover" loading="lazy"></span>' +
                    '<span class="block truncate px-2 py-1.5 text-[11px] font-semibold text-navy"></span>';
                btn.querySelector('span:last-child').textContent = m.filename || 'image';
                btn.addEventListener('click', function () {
                    show(m.file_url, m.id);
                    modal.classList.add('hidden');
                    say('Image attached.', false);
                });
                grid.appendChild(btn);
            });
        }

        if (pickBtn && modal) {
            pickBtn.addEventListener('click', function () {
                modal.classList.remove('hidden');
                grid.innerHTML = '<p class="col-span-full py-8 text-center text-[12px] text-muted">Loading…</p>';
                fetch('/managedm/media/list', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.json(); })
                    .then(function (data) { renderGrid(data.items || []); })
                    .catch(function () { renderGrid([]); });
            });
        }

        if (closeBtn) closeBtn.addEventListener('click', function () { modal.classList.add('hidden'); });
        if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) modal.classList.add('hidden'); });
    })();
</script>
