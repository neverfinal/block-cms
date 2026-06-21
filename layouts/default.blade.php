<!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Untitled') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; }
    body {
      font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      margin: 0; color: #25303F; background: #F4F7FB;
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
