@inline
@defaults([
  'heading' => 'Warum Medienkompetenz heute zählt',
  'body'    => 'Kinder und Jugendliche wachsen ganz selbstverständlich mit Smartphones, Games und sozialen Netzwerken auf. Medienkompetenz heißt, sie dabei zu begleiten: kritisch zu denken, Chancen zu nutzen und Risiken einzuschätzen. Genau dafür schaffe ich Räume – für Schulen, Familien und Teams.',
])
<section class="bc-text" data-block="text">
  <style>
    .bc-text{color:var(--theme-ink);background:var(--theme-surface);text-align:center}
    .bc-text__inner{max-width:720px;margin:0 auto;padding:80px 24px}
    .bc-text__heading{font-family:var(--theme-font-serif);margin:0 0 20px;font-size:2.1rem;line-height:1.18;font-weight:600;letter-spacing:-.01em}
    .bc-text__body{font-size:1.12rem;line-height:1.75;color:var(--theme-muted)}
    .bc-text__body a{color:var(--theme-accent-strong);text-decoration:underline;text-underline-offset:3px}
    @media (max-width:760px){
      .bc-text__inner{padding:56px 20px}
      .bc-text__heading{font-size:1.7rem}
    }
  </style>
  <div class="bc-text__inner">
    <h2 class="bc-text__heading">{{ $heading }}</h2>
    <div class="bc-text__body">@rich($body)</div>
  </div>
</section>
