@defaults([
  'image'     => '/media/placeholder.svg',
  'heading'   => 'Medienkompetenz, die im Alltag ankommt',
  'body'      => 'Gemeinsam schauen wir auf die digitale Lebenswelt Ihrer Kinder, Schüler:innen oder Ihres Teams – wertschätzend, praxisnah und ohne erhobenen Zeigefinger. So entstehen Ideen, die wirklich umsetzbar sind.',
  'link_text' => 'Mehr erfahren',
  'link_url'  => '#angebote',
])
@options([
  ['key' => 'layout', 'label' => 'Image position', 'type' => 'select', 'default' => 'left',
   'choices' => ['left' => 'Image left, text right', 'right' => 'Text left, image right'],
   'hint' => 'Which side the image sits on.'],
])
<section class="bc-imgtext" data-block="image-text">
  <style>
    .bc-imgtext{color:var(--theme-ink);background:var(--theme-bg)}
    .bc-imgtext__inner{max-width:var(--theme-container);margin:0 auto;padding:80px 24px;display:grid;grid-template-columns:1fr 1fr;gap:56px;align-items:center}
    .bc-imgtext__media{border-radius:var(--theme-radius);overflow:hidden;background:var(--theme-border);box-shadow:var(--theme-shadow-lg)}
    .bc-imgtext[data-opt-layout="right"] .bc-imgtext__media{order:2}
    .bc-imgtext__media img{display:block;width:100%;height:auto}
    .bc-imgtext__heading{font-family:var(--theme-font-serif);margin:0 0 16px;font-size:2rem;line-height:1.18;font-weight:600;letter-spacing:-.01em}
    .bc-imgtext__body{margin:0 0 24px;font-size:1.07rem;line-height:1.7;color:var(--theme-muted)}
    .bc-imgtext__link a{display:inline-flex;align-items:center;gap:8px;font-weight:600;text-decoration:none;color:var(--theme-accent-strong)}
    .bc-imgtext__link a:hover{color:var(--theme-accent)}
    @media (max-width:760px){
      .bc-imgtext__inner{grid-template-columns:1fr;gap:28px;padding:56px 20px}
    }
  </style>
  <div class="bc-imgtext__inner">
    <div class="bc-imgtext__media">
      @image($image)
    </div>
    <div class="bc-imgtext__text">
      <h2 class="bc-imgtext__heading">{{ $heading }}</h2>
      <div class="bc-imgtext__body">@rich($body)</div>
      <span class="bc-imgtext__link">@link($link_text, $link_url)</span>
    </div>
  </div>
</section>
