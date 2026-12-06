<?php
$pageTitle = $pageTitle ?? 'Page Not Found — The Daily Monitor';
$pageDescription = $pageDescription ?? 'The page you requested could not be found on The Daily Monitor.';
$statusCode = http_response_code() ?: 404;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDescription) ?>">
    <link rel="icon" type="image/svg+xml" href="/assets/brand/favicon.svg">
    <link rel="icon" type="image/x-icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/assets/brand/favicon-180.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400..700&family=Source+Sans+3:wght@400..700&display=swap">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: '#101D36',
                        'navy-deep': '#0A1324',
                        gold: '#D7B56D',
                        'gold-deep': '#A8822F',
                        paper: '#F5F6F8',
                        ink: '#202631',
                        muted: '#687180',
                        divider: '#E1E5EB',
                        slate: '#3C4A6B',
                        mist: '#C9D1DD',
                        link: '#1B4F9C',
                        breaking: '#C62828',
                    },
                    fontFamily: {
                        serif: ["'Source Serif 4'", 'Georgia', 'Times New Roman', 'serif'],
                        sans: ["'Source Sans 3'", 'system-ui', 'Segoe UI', 'sans-serif'],
                    },
                },
            },
        };
    </script>
</head>
<body class="flex min-h-screen items-center justify-center bg-paper px-4 py-16 font-sans text-ink antialiased">
    <div class="w-full max-w-xl border border-divider bg-white px-6 py-12 text-center sm:px-10">
        <img src="/assets/brand/tdm-symbol-navy.svg" alt="" class="mx-auto h-14 w-14">
        <span class="mt-4 block font-serif text-5xl font-bold leading-none text-gold"><?= (int)$statusCode ?></span>
        <h1 class="mt-2 font-serif text-2xl font-bold text-navy">Page Not Found</h1>
        <p class="mt-4 text-base leading-relaxed text-muted"><?= htmlspecialchars($pageDescription) ?></p>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
            <a href="/" class="bg-navy px-6 py-3 text-sm font-bold text-white transition hover:bg-gold-deep">Back to Homepage</a>
            <a href="/nigeria" class="bg-gold px-6 py-3 text-sm font-bold text-navy transition hover:bg-navy hover:text-white">Browse Nigeria Desk</a>
        </div>
    </div>
</body>
</html>
