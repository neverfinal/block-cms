@defaults([
  'brand'    => 'Sabine Vogt',
  'tagline'  => 'Medienkompetenz & digitale Bildung',
  'nav'      => [
    ['label' => 'Angebote',   'url' => '#angebote'],
    ['label' => 'Über mich',  'url' => '#ueber-mich'],
    ['label' => 'Stimmen',    'url' => '#stimmen'],
    ['label' => 'Termine',    'url' => '#termine'],
  ],
  'cta_text' => 'Termin anfragen',
  'cta_url'  => '#kontakt',
])
<header class="bc-header" data-block="header">
  <style>
    .bc-header{background:rgba(255,255,255,.85);backdrop-filter:saturate(140%) blur(8px);border-bottom:1px solid var(--theme-border);position:sticky;top:0;z-index:50}
    .bc-header__inner{max-width:var(--theme-container);margin:0 auto;padding:16px 24px;display:flex;align-items:center;justify-content:space-between;gap:24px}
    .bc-header__brand{display:flex;flex-direction:column;text-decoration:none;line-height:1.15}
    .bc-header__name{font-family:var(--theme-font-serif);font-weight:600;font-size:21px;color:var(--theme-ink);letter-spacing:-.01em}
    .bc-header__tag{font-size:12.5px;color:var(--theme-subtle);letter-spacing:.01em;margin-top:2px}
    .bc-header__nav{display:flex;align-items:center;gap:30px}
    .bc-header__nav a{text-decoration:none;color:var(--theme-ink);font-size:15px;font-weight:500;transition:color var(--theme-transition)}
    .bc-header__nav a:hover{color:var(--theme-accent)}
    .bc-header__cta a{display:inline-flex;align-items:center;background:var(--theme-accent);color:var(--theme-on-accent);text-decoration:none;font-size:14.5px;font-weight:600;padding:10px 20px;border-radius:var(--theme-radius-pill);box-shadow:var(--theme-shadow-accent);transition:background var(--theme-transition),transform var(--theme-transition)}
    .bc-header__cta a:hover{background:var(--theme-accent-strong);transform:translateY(-1px)}
    @media (max-width:820px){
      .bc-header__nav{display:none}
      .bc-header__inner{padding:14px 20px}
    }
  </style>
  <div class="bc-header__inner">
    <a class="bc-header__brand" href="/">
      <span class="bc-header__name">{{ $brand }}</span>
      <span class="bc-header__tag">{{ $tagline }}</span>
    </a>
    <nav class="bc-header__nav">
      @foreach ($nav as $item)
        @link($item['label'], $item['url'])
      @endforeach
    </nav>
    <span class="bc-header__cta">@link($cta_text, $cta_url)</span>
  </div>
</header>
