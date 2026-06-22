<!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Untitled') ?></title>
  <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
  <link href="https://fonts.bunny.net/css?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <!-- Site design tokens. Defines the --theme-* variables blocks and this layout read. -->
  <link rel="stylesheet" href="/theme.css">
  <style>
    * { box-sizing: border-box; }
    body {
      font-family: var(--theme-font-sans);
      margin: 0; color: var(--theme-ink); background: var(--theme-bg);
      -webkit-font-smoothing: antialiased; line-height: 1.65;
    }
    img { max-width: 100%; height: auto; display: block; }
    a { color: inherit; }
    main { display: block; }
    /* Loop wrapper is layout-transparent so author flex/grid containers treat
       each .bcms-item as a direct child (works in both public and edit views). */
    .bcms-loop { display: contents; }
  </style>
</head>
<body>
  <main data-bcms-content>{!! $content !!}</main>
</body>
</html>
