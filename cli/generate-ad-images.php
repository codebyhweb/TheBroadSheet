<?php

$root = dirname(__DIR__);
$dir = $root . '/public/assets/ads';
if (!is_dir($dir)) {
    $dir = $root . '/assets/ads';
}
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}

$navy = '#101D36';
$navyDeep = '#0A1324';
$gold = '#D7B56D';
$goldDeep = '#A8822F';
$paper = '#F5F6F8';
$mist = '#C9D1DD';
$muted = '#687180';
$divider = '#E1E5EB';
$serif = "font-family='Source Serif 4, Georgia, serif'";
$sans = "font-family='Source Sans 3, Segoe UI, sans-serif'";

$svgs = [];

$svgs['morning-brief-728x90.svg'] = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="728" height="90" viewBox="0 0 728 90" role="img" aria-label="The Daily Monitor — The Morning Brief">
  <rect width="728" height="90" fill="$navy"/>
  <rect x="0" y="0" width="5" height="90" fill="$gold"/>
  <text x="26" y="33" $sans font-size="10" font-weight="700" letter-spacing="2.6" fill="$gold">THE DAILY MONITOR</text>
  <text x="26" y="58" $serif font-size="22" font-weight="700" fill="#FFFFFF">The Morning Brief — verified news, no noise.</text>
  <text x="26" y="78" $sans font-size="12" fill="$mist">Top stories from Nigeria and the world, in your inbox by 7am.</text>
  <rect x="580" y="28" width="122" height="34" fill="$gold"/>
  <text x="641" y="50" $sans font-size="10.5" font-weight="700" letter-spacing="1.2" fill="$navy" text-anchor="middle">SUBSCRIBE FREE</text>
</svg>
SVG;

$svgs['morning-brief-970x90.svg'] = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="970" height="90" viewBox="0 0 970 90" role="img" aria-label="The Daily Monitor — The Morning Brief">
  <rect width="970" height="90" fill="$navy"/>
  <rect x="0" y="0" width="6" height="90" fill="$gold"/>
  <text x="34" y="34" $sans font-size="11" font-weight="700" letter-spacing="3" fill="$gold">THE DAILY MONITOR</text>
  <text x="34" y="62" $serif font-size="26" font-weight="700" fill="#FFFFFF">The Morning Brief — verified news, no noise.</text>
  <text x="34" y="81" $sans font-size="13" fill="$mist">Top stories from Nigeria and the world, in your inbox by 7am.</text>
  <rect x="790" y="27" width="150" height="38" fill="$gold"/>
  <text x="865" y="51" $sans font-size="12" font-weight="700" letter-spacing="1.4" fill="$navy" text-anchor="middle">SUBSCRIBE FREE</text>
</svg>
SVG;

$svgs['morning-brief-300x250.svg'] = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="300" height="250" viewBox="0 0 300 250" role="img" aria-label="The Daily Monitor — Newsroom Briefing">
  <rect width="300" height="250" fill="$paper"/>
  <rect x="0" y="0" width="300" height="6" fill="$gold"/>
  <text x="22" y="42" $sans font-size="10" font-weight="700" letter-spacing="2.4" fill="$goldDeep">NEWSROOM BRIEFING</text>
  <text x="22" y="82" $serif font-size="24" font-weight="700" fill="$navy">Understand the</text>
  <text x="22" y="110" $serif font-size="24" font-weight="700" fill="$navy">story behind</text>
  <text x="22" y="138" $serif font-size="24" font-weight="700" fill="$navy">the headline.</text>
  <text x="22" y="166" $sans font-size="12" fill="$muted">Investigations, explainers and</text>
  <text x="22" y="184" $sans font-size="12" fill="$muted">the news that matters.</text>
  <rect x="22" y="200" width="256" height="34" fill="$navy"/>
  <text x="150" y="222" $sans font-size="11" font-weight="700" letter-spacing="1.6" fill="#FFFFFF" text-anchor="middle">JOIN FREE</text>
</svg>
SVG;

$svgs['hweb-billboard-970x250.svg'] = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="970" height="250" viewBox="0 0 970 250" role="img" aria-label="H-Web Technologies Limited">
  <rect width="970" height="250" fill="$navyDeep"/>
  <circle cx="880" cy="40" r="150" fill="$navy"/>
  <circle cx="930" cy="220" r="110" fill="#122444"/>
  <rect x="0" y="0" width="970" height="5" fill="$gold"/>
  <text x="46" y="58" $sans font-size="11" font-weight="700" letter-spacing="3.2" fill="$gold">H-WEB TECHNOLOGIES LIMITED</text>
  <text x="46" y="108" $serif font-size="38" font-weight="700" fill="#FFFFFF">Websites, software and apps</text>
  <text x="46" y="152" $serif font-size="38" font-weight="700" fill="#FFFFFF">built to <tspan fill="$gold">convert</tspan>.</text>
  <text x="46" y="186" $sans font-size="14" fill="$mist">Web development · Software · Mobile apps · Branding</text>
  <text x="46" y="212" $sans font-size="12" fill="#8FA0BC">Nigerian digital agency · 6+ years · 50+ projects · RC 8805827</text>
  <rect x="700" y="150" width="224" height="48" fill="$gold"/>
  <text x="812" y="180" $sans font-size="12" font-weight="700" letter-spacing="1.6" fill="$navy" text-anchor="middle">START A PROJECT</text>
  <text x="812" y="222" $sans font-size="12" font-weight="600" fill="$mist" text-anchor="middle">hwebtechnologies.com</text>
</svg>
SVG;

$svgs['hweb-336x250.svg'] = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="336" height="250" viewBox="0 0 336 250" role="img" aria-label="H-Web Technologies">
  <rect width="336" height="250" fill="#FFFFFF"/>
  <rect x="0" y="0" width="336" height="5" fill="$gold"/>
  <rect x="0.5" y="0.5" width="335" height="249" fill="none" stroke="$divider"/>
  <text x="22" y="40" $sans font-size="10" font-weight="700" letter-spacing="2.4" fill="$goldDeep">H-WEB TECHNOLOGIES</text>
  <text x="22" y="78" $serif font-size="23" font-weight="700" fill="$navy">Your business</text>
  <text x="22" y="106" $serif font-size="23" font-weight="700" fill="$navy">deserves a</text>
  <text x="22" y="134" $serif font-size="23" font-weight="700" fill="$navy">better website.</text>
  <text x="22" y="162" $sans font-size="12" fill="$muted">Web development, software,</text>
  <text x="22" y="180" $sans font-size="12" fill="$muted">mobile apps and branding.</text>
  <rect x="22" y="198" width="292" height="34" fill="$navy"/>
  <text x="168" y="220" $sans font-size="10.5" font-weight="700" letter-spacing="1.2" fill="#FFFFFF" text-anchor="middle">VISIT HWEBTECHNOLOGIES.COM</text>
</svg>
SVG;

$svgs['advertise-300x600.svg'] = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="300" height="600" viewBox="0 0 300 600" role="img" aria-label="Advertise with The Daily Monitor">
  <rect width="300" height="600" fill="$navy"/>
  <rect x="0" y="0" width="300" height="6" fill="$gold"/>
  <text x="28" y="62" $sans font-size="10" font-weight="700" letter-spacing="3" fill="$gold">ADVERTISE</text>
  <text x="28" y="116" $serif font-size="30" font-weight="700" fill="#FFFFFF">Put your</text>
  <text x="28" y="152" $serif font-size="30" font-weight="700" fill="#FFFFFF">brand in front</text>
  <text x="28" y="188" $serif font-size="30" font-weight="700" fill="#FFFFFF">of decision-</text>
  <text x="28" y="224" $serif font-size="30" font-weight="700" fill="$gold">makers.</text>
  <text x="28" y="268" $sans font-size="13" fill="$mist">Reach policymakers, business</text>
  <text x="28" y="288" $sans font-size="13" fill="$mist">leaders and the global diaspora</text>
  <text x="28" y="308" $sans font-size="13" fill="$mist">through The Daily Monitor.</text>
  <rect x="28" y="344" width="244" height="1" fill="#26375A"/>
  <text x="28" y="382" $sans font-size="13" fill="#FFFFFF">·  Leaderboard &amp; billboard</text>
  <text x="28" y="414" $sans font-size="13" fill="#FFFFFF">·  Sponsored special reports</text>
  <text x="28" y="446" $sans font-size="13" fill="#FFFFFF">·  Executive interviews</text>
  <text x="28" y="478" $sans font-size="13" fill="#FFFFFF">·  Newsletter placements</text>
  <rect x="28" y="512" width="244" height="42" fill="$gold"/>
  <text x="150" y="539" $sans font-size="12" font-weight="700" letter-spacing="1.6" fill="$navy" text-anchor="middle">GET THE MEDIA KIT</text>
  <text x="150" y="580" $sans font-size="10" fill="#8FA0BC" text-anchor="middle">thedailymonitor.com.ng/advertise</text>
</svg>
SVG;

$written = 0;
foreach ($svgs as $name => $svg) {
    file_put_contents($dir . '/' . $name, $svg);
    echo 'wrote ' . $name . ' (' . strlen($svg) . " bytes)\n";
    $written++;
}

echo "\nDone. $written ad images in $dir\n";
