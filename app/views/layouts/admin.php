<?php
$adminUser = \core\Auth::user();
$adminName = $adminUser ? $adminUser->getDisplayName() : 'Guest';
$adminEmail = $adminUser ? (string)$adminUser->email : '';
$adminAvatar = $adminUser && !empty($adminUser->avatar) ? (string)$adminUser->avatar : '';
$adminInitials = '';
foreach (preg_split('/\s+/', trim($adminName)) ?: [] as $part) {
    if ($part !== '') {
        $adminInitials .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
    }
    if (mb_strlen($adminInitials, 'UTF-8') >= 2) {
        break;
    }
}
$adminInitials = $adminInitials ?: 'DM';
$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$navActive = static function (string $prefix) use ($current): bool {
    return $prefix === '/managedm/dashboard' ? $current === '/managedm/dashboard' : str_starts_with($current, $prefix);
};
$adminNav = [
    ['label' => 'Overview', 'href' => '/managedm/dashboard', 'perm' => null],
    ['label' => 'Analytics', 'perm' => 'analytics.view', 'children' => [
        ['label' => 'Dashboard', 'href' => '/managedm/analytics', 'perm' => 'analytics.view'],
        ['label' => 'Real-time', 'href' => '/managedm/analytics/realtime', 'perm' => 'analytics.view'],
        ['label' => 'Acquisition', 'href' => '/managedm/analytics/acquisition', 'perm' => 'analytics.view'],
        ['label' => 'Pages', 'href' => '/managedm/analytics/pages', 'perm' => 'analytics.view'],
        ['label' => 'Events', 'href' => '/managedm/analytics/events', 'perm' => 'analytics.view'],
        ['label' => 'Conversions', 'href' => '/managedm/analytics/conversions', 'perm' => 'analytics.view'],
        ['label' => 'Devices', 'href' => '/managedm/analytics/devices', 'perm' => 'analytics.view'],
        ['label' => 'Geography', 'href' => '/managedm/analytics/geo', 'perm' => 'analytics.view'],
        ['label' => 'Settings', 'href' => '/managedm/analytics/settings', 'perm' => 'analytics.configure'],
    ]],
    ['label' => 'Articles', 'href' => '/managedm/articles', 'perm' => 'articles.view'],
    ['label' => 'Content', 'perm' => null, 'children' => [
        ['label' => 'Categories', 'href' => '/managedm/categories', 'perm' => 'categories.view'],
        ['label' => 'Tags', 'href' => '/managedm/tags', 'perm' => 'tags.manage'],
        ['label' => 'Media', 'href' => '/managedm/media', 'perm' => 'media.view'],
    ]],
    ['label' => 'Homepage', 'perm' => null, 'children' => [
        ['label' => 'Curated Slots', 'href' => '/managedm/homepage', 'perm' => 'homepage.manage'],
        ['label' => 'Breaking News', 'href' => '/managedm/breaking', 'perm' => 'breaking.manage'],
    ]],
    ['label' => 'Audience', 'perm' => null, 'children' => [
        ['label' => 'Newsletter', 'href' => '/managedm/newsletter', 'perm' => 'newsletter.view'],
        ['label' => 'Contact Inbox', 'href' => '/managedm/contact', 'perm' => 'contact.view'],
    ]],
    ['label' => 'Settings', 'href' => '/managedm/settings', 'perm' => 'settings.manage'],
    ['label' => 'System', 'perm' => null, 'children' => [
        ['label' => 'Users', 'href' => '/managedm/users', 'perm' => 'users.view'],
        ['label' => 'Redirects', 'href' => '/managedm/redirects', 'perm' => 'redirects.manage'],
        ['label' => 'Audit Log', 'href' => '/managedm/audit', 'perm' => 'audit.view'],
    ]],
];

$navGroupActive = static function (array $children) use ($navActive): bool {
    foreach ($children as $child) {
        if ($navActive($child['href'])) {
            return true;
        }
    }
    return false;
};
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($adminTitle ?? 'Newsroom Admin') ?> — The Daily Monitor</title>
    <link rel="icon" href="/assets/brand/favicon.svg" type="image/svg+xml">
    <link rel="icon" type="image/x-icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/assets/brand/favicon-180.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600;700&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: '#101D36', 'navy-deep': '#0A1324', gold: '#D7B56D', 'gold-deep': '#A8822F',
                        paper: '#F5F6F8', ink: '#202631', muted: '#687180', divider: '#E1E5EB',
                        slate: '#3C4A6B', mist: '#C9D1DD', link: '#1B4F9C', breaking: '#C62828', success: '#2E7D32',
                    },
                    fontFamily: {
                        serif: ["'Source Serif 4'", 'Georgia', 'serif'],
                        sans: ["'Source Sans 3'", 'system-ui', 'Segoe UI', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <style>
        #admin-sidebar nav { scrollbar-width: thin; scrollbar-color: rgba(201, 209, 221, .35) transparent; }
        #admin-sidebar nav::-webkit-scrollbar { width: 6px; }
        #admin-sidebar nav::-webkit-scrollbar-track { background: transparent; }
        #admin-sidebar nav::-webkit-scrollbar-thumb { background: rgba(201, 209, 221, .3); border-radius: 3px; }
        #admin-sidebar nav::-webkit-scrollbar-thumb:hover { background: rgba(201, 209, 221, .55); }
        #admin-sidebar nav::-webkit-scrollbar-button { display: none; height: 0; width: 0; }
        main { scrollbar-width: thin; scrollbar-color: rgba(104, 113, 128, .3) transparent; }
        main::-webkit-scrollbar { width: 8px; }
        main::-webkit-scrollbar-track { background: transparent; }
        main::-webkit-scrollbar-thumb { background: rgba(104, 113, 128, .25); border-radius: 4px; }
        main::-webkit-scrollbar-thumb:hover { background: rgba(104, 113, 128, .45); }
    </style>
</head>
<body class="h-screen overflow-hidden bg-paper font-sans text-ink antialiased">
<div class="flex h-screen">

    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-[240px] -translate-x-full flex-col bg-navy-deep transition-transform duration-200 lg:static lg:h-screen lg:shrink-0 lg:translate-x-0">
        <div class="flex items-center justify-between border-b border-slate/40 px-4 py-4">
            <a href="/managedm/dashboard" class="flex flex-col">
                <span class="font-serif text-[15px] font-bold tracking-tight text-white">The Daily Monitor</span>
                <span class="text-[10px] font-semibold uppercase tracking-[0.16em] text-gold">Newsroom CMS</span>
            </a>
            <button type="button" id="admin-sidebar-close" class="flex h-8 w-8 items-center justify-center text-slate transition hover:text-white lg:hidden" aria-label="Close menu">
                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"></path></svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto py-3" aria-label="Admin navigation">
            <?php foreach ($adminNav as $item): ?>
                <?php if (!empty($item['children'])): ?>
                    <?php
                    $visibleChildren = [];
                    foreach ($item['children'] as $child) {
                        if ($child['perm'] === null || \core\Access::can($child['perm'])) {
                            $visibleChildren[] = $child;
                        }
                    }
                    if (empty($visibleChildren)) {
                        continue;
                    }
                    $groupOpen = $navGroupActive($visibleChildren);
                    ?>
                    <details class="group" <?= $groupOpen ? 'open' : '' ?>>
                        <summary class="flex cursor-pointer list-none items-center gap-2 border-l-[3px] px-4 py-2.5 text-[13px] font-semibold transition <?= $groupOpen ? 'border-gold/60 text-white' : 'border-transparent text-mist hover:bg-white/5 hover:text-white' ?>">
                            <span class="flex-1"><?= htmlspecialchars($item['label']) ?></span>
                            <svg viewBox="0 0 24 24" class="h-3.5 w-3.5 shrink-0 text-mist/60 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 9l6 6 6-6"></path></svg>
                        </summary>
                        <div class="pb-1">
                            <?php foreach ($visibleChildren as $child): ?>
                            <a href="<?= $child['href'] ?>" class="flex items-center border-l-[3px] py-2 pl-9 pr-4 text-[12.5px] transition <?= $navActive($child['href']) ? 'border-gold bg-white/5 font-semibold text-white' : 'border-transparent text-mist/75 hover:bg-white/5 hover:text-white' ?>">
                                <?= htmlspecialchars($child['label']) ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php else: ?>
                    <?php if ($item['perm'] !== null && !\core\Access::can($item['perm'])) { continue; } ?>
                    <a href="<?= $item['href'] ?>" class="flex items-center border-l-[3px] px-4 py-2.5 text-[13px] font-semibold transition <?= $navActive($item['href']) ? 'border-gold bg-white/5 text-white' : 'border-transparent text-mist hover:bg-white/5 hover:text-white' ?>">
                        <?= htmlspecialchars($item['label']) ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="border-t border-slate/40 px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-gold text-[11px] font-bold text-navy-deep">
                    <?php if ($adminAvatar !== ''): ?>
                    <img src="<?= htmlspecialchars($adminAvatar) ?>" alt="" class="h-full w-full object-cover">
                    <?php else: ?>
                    <?= htmlspecialchars($adminInitials) ?>
                    <?php endif; ?>
                </span>
                <div class="min-w-0 flex-1">
                    <div class="truncate text-[12px] font-semibold text-white"><?= htmlspecialchars($adminName) ?></div>
                    <div class="truncate text-[10px] text-slate"><?= htmlspecialchars($adminEmail) ?></div>
                </div>
            </div>
            <div class="mt-2.5 flex items-center gap-3 text-[11px]">
                <a href="/" target="_blank" rel="noopener" class="text-slate hover:text-gold">View site</a>
                <form action="/managedm/logout" method="POST" class="inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="text-slate hover:text-breaking">Sign out</button>
                </form>
            </div>
        </div>
    </aside>

    <div id="admin-overlay" class="fixed inset-0 z-30 hidden bg-navy/60 lg:hidden"></div>

    <div class="flex h-screen min-w-0 flex-1 flex-col overflow-hidden">

        <header class="z-20 flex shrink-0 items-center gap-2 border-b border-divider bg-white px-4 py-2.5 sm:px-6">
            <button type="button" id="admin-sidebar-open" class="flex h-9 w-9 shrink-0 items-center justify-center text-navy transition hover:text-gold-deep lg:hidden" aria-label="Open menu">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
            </button>

            <span class="min-w-0 flex-1 truncate text-[11px] font-bold uppercase tracking-[0.12em] text-muted lg:flex-none lg:text-[12px]">The Daily Monitor</span>
            <span class="hidden text-[11px] text-muted sm:inline">Newsroom CMS</span>

            <div class="ml-auto flex shrink-0 items-center gap-2">
                <div class="relative" id="admin-user-menu">
                    <button type="button" id="admin-user-toggle" class="flex items-center gap-2 rounded-full border border-divider py-1 pl-1 pr-2 text-left transition hover:border-navy" aria-haspopup="true" aria-expanded="false" aria-controls="admin-user-panel">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded-full bg-navy text-[10px] font-bold text-white">
                            <?php if ($adminAvatar !== ''): ?>
                            <img src="<?= htmlspecialchars($adminAvatar) ?>" alt="" class="h-full w-full object-cover">
                            <?php else: ?>
                            <?= htmlspecialchars($adminInitials) ?>
                            <?php endif; ?>
                        </span>
                        <span class="hidden max-w-[110px] truncate text-[12px] font-semibold text-navy md:inline"><?= htmlspecialchars($adminName) ?></span>
                        <svg viewBox="0 0 24 24" class="h-3.5 w-3.5 shrink-0 text-muted" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 9l6 6 6-6"></path></svg>
                    </button>

                    <div id="admin-user-panel" class="absolute right-0 mt-2 hidden w-56 border border-divider bg-white shadow-lg">
                        <div class="border-b border-divider px-3 py-2.5">
                            <p class="truncate text-[12px] font-semibold text-navy"><?= htmlspecialchars($adminName) ?></p>
                            <p class="truncate text-[11px] text-muted"><?= htmlspecialchars($adminEmail) ?></p>
                        </div>
                        <a href="/managedm/users/edit/<?= htmlspecialchars((string)($adminUser->uuid ?? '')) ?>" class="block px-3 py-2 text-[12px] font-semibold text-ink transition hover:bg-paper">My profile</a>
                        <a href="/" target="_blank" rel="noopener" class="block px-3 py-2 text-[12px] font-semibold text-ink transition hover:bg-paper">View site</a>
                        <form action="/managedm/logout" method="POST" class="border-t border-divider">
                            <?= csrf_field() ?>
                            <button type="submit" class="block w-full px-3 py-2.5 text-left text-[12px] font-semibold text-breaking transition hover:bg-paper">Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="min-h-0 flex-1 overflow-y-auto p-5">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="font-serif text-xl font-bold leading-tight text-navy sm:text-2xl"><?= htmlspecialchars($adminTitle ?? 'Overview') ?></h1>
                    <?php if (!empty($adminSubtitle)): ?>
                    <p class="mt-1 text-[12px] text-muted"><?= htmlspecialchars($adminSubtitle) ?></p>
                    <?php endif; ?>
                </div>
                <?php if (!empty($adminAction)): ?>
                <div class="shrink-0"><?= $adminAction ?></div>
                <?php endif; ?>
            </div>

            {{content}}
        </main>
    </div>
</div>

<div id="toast-region" class="pointer-events-none fixed right-3 top-3 z-[80] flex w-[calc(100%-1.5rem)] max-w-[340px] flex-col gap-2 sm:right-4 sm:top-4" aria-live="polite" aria-atomic="true"></div>

<?php if (!empty($flash)): ?>
<script>
    window.__flash = <?= json_encode(['message' => (string)$flash['message'], 'kind' => ($flash['kind'] ?? '') === 'error' ? 'error' : 'success'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<?php endif; ?>

<div id="modal-root"></div>

<script>
    (function () {
        var sidebar = document.getElementById('admin-sidebar');
        var overlay = document.getElementById('admin-overlay');
        var openBtn = document.getElementById('admin-sidebar-open');
        var closeBtn = document.getElementById('admin-sidebar-close');

        function open() {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
        }
        function close() {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
        }

        if (openBtn) openBtn.addEventListener('click', open);
        if (closeBtn) closeBtn.addEventListener('click', close);
        if (overlay) overlay.addEventListener('click', close);

        var toggle = document.getElementById('admin-user-toggle');
        var panel = document.getElementById('admin-user-panel');
        var menu = document.getElementById('admin-user-menu');

        function closeMenu() {
            if (!panel) return;
            panel.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
        }

        if (toggle && panel) {
            toggle.addEventListener('click', function (e) {
                e.stopPropagation();
                var hidden = panel.classList.toggle('hidden');
                toggle.setAttribute('aria-expanded', hidden ? 'false' : 'true');
            });
            document.addEventListener('click', function (e) {
                if (menu && !menu.contains(e.target)) closeMenu();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeMenu();
            });
        }

        document.querySelectorAll('[data-confirm]').forEach(function (el) {
            el.addEventListener('submit', function (e) {
                if (!confirm(el.getAttribute('data-confirm'))) e.preventDefault();
            });
        });

        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-toggle-password'));
                if (!input) return;
                var showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
                btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
                var off = btn.querySelector('[data-eye="off"]');
                var on = btn.querySelector('[data-eye="on"]');
                if (off) off.classList.toggle('hidden', !showing);
                if (on) on.classList.toggle('hidden', showing);
                input.focus();
            });
        });

        var spinner = '<svg class="ml-2 inline h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="3"></circle><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path></svg>';

        function lockButton(btn) {
            if (!btn || btn.dataset.busy === '1') return false;
            if (btn.disabled) return false;
            btn.dataset.busy = '1';
            btn.dataset.label = btn.innerHTML;
            btn.disabled = true;
            btn.classList.add('pointer-events-none', 'opacity-70', 'cursor-not-allowed');
            btn.innerHTML = (btn.dataset.label || '') + spinner;
            return true;
        }

        function unlockButton(btn) {
            if (!btn || btn.dataset.busy !== '1') return;
            btn.disabled = false;
            btn.innerHTML = btn.dataset.label || btn.innerHTML;
            btn.classList.remove('pointer-events-none', 'opacity-70', 'cursor-not-allowed');
            delete btn.dataset.busy;
        }

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (e.defaultPrevented) return;
            var btn = form.querySelector('button[type="submit"]:not([data-modal-form] button)');
            if (!btn) {
                btn = document.activeElement && document.activeElement.tagName === 'BUTTON' ? document.activeElement : null;
            }
            if (lockButton(btn)) {
                setTimeout(function () { unlockButton(btn); }, 12000);
            }
        }, true);

        window.addEventListener('pageshow', function (e) {
            if (e.persisted) {
                document.querySelectorAll('button[data-busy="1"]').forEach(unlockButton);
            }
        });
    })();
</script>

<script>
    (function () {
        var region = document.getElementById('toast-region');

        function dismiss(el) {
            if (!el || el.dataset.leaving === '1') return;
            el.dataset.leaving = '1';
            el.style.transition = 'opacity .18s, transform .18s';
            el.style.opacity = '0';
            el.style.transform = 'translateX(12px)';
            setTimeout(function () { el.remove(); }, 200);
        }

        window.showToast = function (message, kind) {
            if (!region || !message) return;
            kind = kind === 'error' ? 'error' : 'success';
            var tone = kind === 'error'
                ? 'border-l-breaking text-breaking'
                : 'border-l-success text-success';
            var icon = kind === 'error'
                ? '<svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v5M12 16h.01"></path></svg>'
                : '<svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"></circle><path d="M8 12.5l2.5 2.5L16 9.5"></path></svg>';

            var el = document.createElement('div');
            el.className = 'pointer-events-auto flex items-start gap-2.5 border border-divider border-l-4 bg-white px-3.5 py-3 shadow-lg ' + tone;
            el.setAttribute('role', 'alert');
            el.style.opacity = '0';
            el.style.transform = 'translateX(16px)';
            el.innerHTML = icon + '<p class="min-w-0 flex-1 text-[12.5px] font-semibold leading-snug text-ink">' + message.replace(/</g, '&lt;') + '</p>' +
                '<button type="button" class="shrink-0 text-muted transition hover:text-navy" aria-label="Dismiss">' +
                '<svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"></path></svg></button>';
            el.querySelector('button').addEventListener('click', function () { dismiss(el); });

            region.appendChild(el);
            requestAnimationFrame(function () {
                el.style.transition = 'opacity .2s, transform .2s';
                el.style.opacity = '1';
                el.style.transform = 'translateX(0)';
            });

            setTimeout(function () { dismiss(el); }, 5000);
        };

        if (window.__flash) {
            window.showToast(window.__flash.message, window.__flash.kind);
            try {
                var url = new URL(window.location.href);
                url.searchParams.delete('flash');
                window.history.replaceState({}, '', url.pathname + (url.search ? url.search : ''));
            } catch (e) {}
        }
    })();
</script>

<script>
    (function () {
        var root = document.getElementById('modal-root');

        window.openModal = function (opts) {
            if (!root) return;
            var width = opts.width || 'max-w-lg';
            var backdrop = document.createElement('div');
            backdrop.className = 'fixed inset-0 z-[90] flex items-start justify-center overflow-y-auto bg-navy/60 p-4 sm:items-center';
            backdrop.innerHTML =
                '<div class="my-auto w-full ' + width + ' border border-divider bg-white shadow-2xl" role="dialog" aria-modal="true">' +
                    '<div class="flex items-center justify-between border-b border-divider px-4 py-3">' +
                        '<h2 class="font-serif text-[15px] font-bold text-navy">' + (opts.title || '') + '</h2>' +
                        '<button type="button" data-close class="text-muted transition hover:text-navy" aria-label="Close">' +
                            '<svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"></path></svg>' +
                        '</button>' +
                    '</div>' +
                    '<div data-body class="px-4 py-4"></div>' +
                '</div>';

            root.appendChild(backdrop);
            var panel = backdrop.firstElementChild;
            var body = panel.querySelector('[data-body]');

            if (opts.html) {
                body.innerHTML = opts.html;
            } else if (opts.sourceId) {
                var src = document.getElementById(opts.sourceId);
                if (src) {
                    var clone = src.content ? src.content.cloneNode(true) : src.cloneNode(true);
                    var strip = [clone].concat(Array.prototype.slice.call(clone.querySelectorAll ? clone.querySelectorAll('[class]') : []));
                    strip.forEach(function (el) {
                        if (el.classList) el.classList.remove('hidden');
                    });
                    if (clone.nodeType === 1) clone.removeAttribute('hidden');
                    body.appendChild(clone);
                }
            }

            function close() {
                document.removeEventListener('keydown', onKey);
                backdrop.remove();
            }
            function onKey(e) { if (e.key === 'Escape') close(); }

            backdrop.addEventListener('click', function (e) {
                if (e.target === backdrop || e.target.closest('[data-close]')) close();
            });
            document.addEventListener('keydown', onKey);

            var focusable = body.querySelector('input, select, textarea, button');
            if (focusable) setTimeout(function () { focusable.focus(); }, 60);

            backdrop.__close = close;
            return backdrop;
        };

        document.addEventListener('click', function (e) {
            var trigger = e.target.closest('[data-modal-open]');
            if (!trigger) return;
            e.preventDefault();
            openModal({
                title: trigger.getAttribute('data-modal-title') || 'Edit',
                sourceId: trigger.getAttribute('data-modal-open'),
                width: trigger.getAttribute('data-modal-width') || 'max-w-lg',
            });
        });

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form.matches('[data-modal-form]')) return;
            e.preventDefault();
            var backdrop = form.closest('#modal-root > div');
            var token = form.querySelector('input[name="_token"]');
            fetch(form.action, {
                method: 'POST',
                body: new URLSearchParams(new FormData(form)),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                redirect: 'manual',
            }).then(function () {
                if (backdrop && backdrop.__close) backdrop.__close();
                sessionStorage.setItem('__reload_toast', JSON.stringify({ message: form.getAttribute('data-success') || 'Saved.', kind: 'success' }));
                window.location.reload();
            }).catch(function () {
                if (backdrop && backdrop.__close) backdrop.__close();
                window.location.reload();
            });
        });

        var pending = sessionStorage.getItem('__reload_toast');
        if (pending && window.showToast && !window.__flash) {
            sessionStorage.removeItem('__reload_toast');
            try { var t = JSON.parse(pending); window.showToast(t.message, t.kind); } catch (e) {}
        }
        sessionStorage.removeItem('__reload_toast');
    })();
</script>
</body>
</html>
