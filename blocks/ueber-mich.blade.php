@defaults([
  'image'    => '/media/placeholder.svg',
  'eyebrow'  => 'Über mich',
  'heading'  => 'Hallo, ich bin Sabine Vogt',
  'body'     => '<p>Seit über zehn Jahren begleite ich Schulen, Familien und Teams auf dem Weg zu einem sicheren und selbstbestimmten Umgang mit digitalen Medien. Als Medienpädagogin verbinde ich fundiertes Wissen mit viel Praxis – und der Überzeugung, dass Medienkompetenz Freude machen darf.</p><p>Ob Workshop, Vortrag oder persönliche Beratung: Mir ist wichtig, dass alle mit konkreten, alltagstauglichen Ideen nach Hause gehen.</p>',
  'points'   => [
    ['label' => 'Medienpädagogik'],
    ['label' => 'Jugendmedienschutz'],
    ['label' => 'Elternarbeit'],
    ['label' => 'Fake News & KI'],
  ],
  'link_text' => 'Mehr erfahren',
  'link_url'  => '#kontakt',
])
<section class="bc-ueber" id="ueber-mich" data-block="ueber-mich">
  <style>
    .bc-ueber{background:#fff;color:#25303F}
    .bc-ueber__inner{max-width:1080px;margin:0 auto;padding:88px 24px;display:grid;grid-template-columns:0.85fr 1fr;gap:56px;align-items:center}
    .bc-ueber__media{position:relative;border-radius:24px;overflow:hidden;background:#E0E9F4;box-shadow:0 14px 40px rgba(37,48,63,.1)}
    .bc-ueber__media img{display:block;width:100%;height:100%;object-fit:cover;aspect-ratio:4/5}
    .bc-ueber__eyebrow{margin:0 0 12px;font-size:.78rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#6E93C9}
    .bc-ueber__heading{font-family:"Fraunces",Georgia,serif;margin:0 0 18px;font-size:2.1rem;line-height:1.15;font-weight:600;letter-spacing:-.01em}
    .bc-ueber__body{margin:0 0 24px;font-size:1.06rem;line-height:1.7;color:#5a6573}
    .bc-ueber__body p{margin:0 0 14px}
    .bc-ueber__points{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 28px;padding:0;list-style:none}
    .bc-ueber__chip{display:inline-flex;align-items:center;gap:7px;padding:8px 15px;background:#F4F7FB;border:1px solid #E0E9F4;border-radius:999px;font-size:.92rem;font-weight:500;color:#557AB0}
    .bc-ueber__chip::before{content:"";width:7px;height:7px;border-radius:999px;background:#6E93C9}
    .bc-ueber__link a{display:inline-flex;align-items:center;gap:8px;font-weight:600;text-decoration:none;color:#557AB0}
    .bc-ueber__link a:hover{color:#6E93C9}
    @media (max-width:820px){.bc-ueber__inner{grid-template-columns:1fr;gap:32px;padding:64px 20px}.bc-ueber__media{max-width:360px}}
  </style>
  <div class="bc-ueber__inner">
    <div class="bc-ueber__media">
      @image($image)
    </div>
    <div class="bc-ueber__text">
      <p class="bc-ueber__eyebrow">{{ $eyebrow }}</p>
      <h2 class="bc-ueber__heading">{{ $heading }}</h2>
      <div class="bc-ueber__body">@rich($body)</div>
      <ul class="bc-ueber__points">
        @foreach ($points as $point)
          <li class="bc-ueber__chip">{{ $point['label'] }}</li>
        @endforeach
      </ul>
      <span class="bc-ueber__link">@link($link_text, $link_url)</span>
    </div>
  </div>
</section>
