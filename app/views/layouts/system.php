<?php
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($pageTitle ?? 'Database Migrations') ?> — The Daily Monitor</title>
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
<body class="min-h-full bg-paper font-sans text-ink antialiased">
    <header class="border-b border-divider bg-white">
        <div class="mx-auto flex w-full max-w-[1100px] items-center justify-between px-4 py-3">
            <a href="/managedm/dashboard" class="flex items-center gap-2">
                <img src="/assets/brand/favicon.svg" alt="" class="h-6 w-6">
                <span class="font-serif text-[15px] font-bold text-navy">The Daily Monitor</span>
            </a>
            <a href="/managedm/dashboard" class="text-[11.5px] font-semibold text-link hover:text-navy">&larr; Back to dashboard</a>
        </div>
    </header>

    {{content}}

    <footer class="mx-auto w-full max-w-[1100px] px-4 pb-8">
        <p class="text-[11px] text-muted">Temporary utility page. Remove this route once production migrations are complete.</p>
    </footer>
</body>
</html>
