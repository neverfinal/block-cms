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
    .bc-imgtext{color:#25303F;background:#F4F7FB}
    .bc-imgtext__inner{max-width:1080px;margin:0 auto;padding:80px 24px;display:grid;grid-template-columns:1fr 1fr;gap:56px;align-items:center}
    .bc-imgtext__media{border-radius:22px;overflow:hidden;background:#E0E9F4;box-shadow:0 12px 36px rgba(37,48,63,.09)}
    .bc-imgtext[data-opt-layout="right"] .bc-imgtext__media{order:2}
    .bc-imgtext__media img{display:block;width:100%;height:auto}
    .bc-imgtext__heading{font-family:"Fraunces",Georgia,serif;margin:0 0 16px;font-size:2rem;line-height:1.18;font-weight:600;letter-spacing:-.01em}
    .bc-imgtext__body{margin:0 0 24px;font-size:1.07rem;line-height:1.7;color:#5a6573}
    .bc-imgtext__link a{display:inline-flex;align-items:center;gap:8px;font-weight:600;text-decoration:none;color:#557AB0}
    .bc-imgtext__link a:hover{color:#6E93C9}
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
