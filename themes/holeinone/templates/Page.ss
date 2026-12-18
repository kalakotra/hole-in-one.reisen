<!doctype html>
<html lang="$ContentLocale">
<head>
    <% base_tag %>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <% include SeoHead %>
    <link rel="icon" href="$resourceURL('themes/holeinone/images/favicon.svg')" type="image/svg+xml">
    <link rel="icon" href="$resourceURL('themes/holeinone/images/favicon-32.png')" sizes="32x32" type="image/png">
    <link rel="apple-touch-icon" href="$resourceURL('themes/holeinone/images/apple-touch-icon.png')">
    <meta name="theme-color" content="#0E3B2E">
    $ViteClient.RAW
    <link rel="preload" href="$Vite('node_modules/@fontsource-variable/inter/files/inter-latin-wght-normal.woff2')" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="$Vite('node_modules/@fontsource/fraunces/files/fraunces-latin-600-normal.woff2')" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="$Vite('app/client/src/scss/app.scss')">
    <script type="module" src="$Vite('app/client/src/js/app.js')"></script>
    <% if $AdSenseClient %><meta name="hio-adsense" content="$AdSenseClient"><% end_if %>
</head>
<body class="$ClassName.ShortName.LowerCase">
    <% include IconSprite %>
    <% include Header %>
    <main id="main" tabindex="-1">
        $Layout
    </main>
    <% include Footer %>
</body>
</html>
