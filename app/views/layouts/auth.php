<?php
$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($adminTitle ?? 'Newsroom Login') ?> — The Daily Monitor</title>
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
</head>
<body class="flex min-h-full items-center justify-center bg-navy-deep px-4 py-10 font-sans antialiased">
    <div class="w-full max-w-[400px]">
        <div class="mb-8 text-center">
            <img src="/assets/brand/tdm-logo-horizontal-reverse.svg" alt="The Daily Monitor" class="mx-auto h-9 w-auto">
            <p class="mt-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-gold">Newsroom CMS</p>
        </div>
        {{content}}
        <p class="mt-6 text-center text-[11px] text-slate">
            <a href="/" class="hover:text-mist">&larr; Back to the website</a>
        </p>
    </div>

<script>
    (function () {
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

        document.addEventListener('submit', function (e) {
            var form = e.target;
            var btn = form.querySelector('button[type="submit"]');
            if (!btn || btn.dataset.busy === '1' || btn.disabled) return;
            btn.dataset.busy = '1';
            btn.dataset.label = btn.innerHTML;
            btn.disabled = true;
            btn.classList.add('pointer-events-none', 'opacity-70', 'cursor-not-allowed');
            btn.innerHTML = btn.dataset.label + spinner;
        }, true);

        window.addEventListener('pageshow', function (e) {
            if (!e.persisted) return;
            document.querySelectorAll('button[data-busy="1"]').forEach(function (btn) {
                btn.disabled = false;
                btn.innerHTML = btn.dataset.label || btn.innerHTML;
                btn.classList.remove('pointer-events-none', 'opacity-70', 'cursor-not-allowed');
                delete btn.dataset.busy;
            });
        });
    })();
</script>
</body>
</html>
