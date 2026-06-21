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
    .bc-header{background:rgba(255,255,255,.85);backdrop-filter:saturate(140%) blur(8px);border-bottom:1px solid #E0E9F4;position:sticky;top:0;z-index:50}
    .bc-header__inner{max-width:1120px;margin:0 auto;padding:16px 24px;display:flex;align-items:center;justify-content:space-between;gap:24px}
    .bc-header__brand{display:flex;flex-direction:column;text-decoration:none;line-height:1.15}
    .bc-header__name{font-family:"Fraunces",Georgia,serif;font-weight:600;font-size:21px;color:#25303F;letter-spacing:-.01em}
    .bc-header__tag{font-size:12.5px;color:#76808E;letter-spacing:.01em;margin-top:2px}
    .bc-header__nav{display:flex;align-items:center;gap:30px}
    .bc-header__nav a{text-decoration:none;color:#25303F;font-size:15px;font-weight:500;transition:color .15s}
    .bc-header__nav a:hover{color:#6E93C9}
    .bc-header__cta a{display:inline-flex;align-items:center;background:#6E93C9;color:#fff;text-decoration:none;font-size:14.5px;font-weight:600;padding:10px 20px;border-radius:999px;box-shadow:0 4px 14px rgba(110,147,201,.35);transition:background .15s,transform .15s}
    .bc-header__cta a:hover{background:#557AB0;transform:translateY(-1px)}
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
