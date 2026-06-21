@defaults([
  'eyebrow'       => 'Workshops · Vorträge · Hilfe',
  'heading'       => 'Medien verstehen. Souverän begleiten.',
  'subtitle'      => 'Praxisnahe Workshops, Vorträge und persönliche Beratung rund um Medienkompetenz – für Schulen, Familien und Teams, die digitale Medien sicher und selbstbestimmt nutzen wollen.',
  'cta1_text'     => 'Termin anfragen',
  'cta1_url'      => '#kontakt',
  'cta2_text'     => 'Angebote ansehen',
  'cta2_url'      => '#angebote',
])
<section class="bc-hero" data-block="hero">
  <style>
    .bc-hero{background:radial-gradient(120% 90% at 50% -10%,#E0E9F4 0%,#F4F7FB 55%);color:#25303F;text-align:center}
    .bc-hero__inner{max-width:880px;margin:0 auto;padding:104px 24px 96px}
    .bc-hero__eyebrow{display:inline-block;margin:0 0 22px;padding:7px 16px;font-size:.78rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:#557AB0;background:#fff;border:1px solid #E0E9F4;border-radius:999px;box-shadow:0 2px 10px rgba(37,48,63,.05)}
    .bc-hero__heading{font-family:"Fraunces",Georgia,serif;margin:0 0 22px;font-size:3.2rem;line-height:1.08;font-weight:600;letter-spacing:-.015em;color:#1f2a38}
    .bc-hero__subtitle{max-width:660px;margin:0 auto 36px;font-size:1.18rem;line-height:1.65;color:#5a6573}
    .bc-hero__actions{display:flex;justify-content:center;gap:14px;flex-wrap:wrap}
    .bc-hero__actions a{display:inline-flex;align-items:center;text-decoration:none;font-size:15.5px;font-weight:600;padding:13px 26px;border-radius:999px;transition:transform .15s,background .15s,border-color .15s}
    .bc-hero__primary a{background:#6E93C9;color:#fff;box-shadow:0 6px 20px rgba(110,147,201,.4)}
    .bc-hero__primary a:hover{background:#557AB0;transform:translateY(-2px)}
    .bc-hero__secondary a{background:#fff;color:#25303F;border:1px solid #cdd9e8}
    .bc-hero__secondary a:hover{border-color:#6E93C9;color:#557AB0}
    @media (max-width:760px){
      .bc-hero__inner{padding:72px 20px 64px}
      .bc-hero__heading{font-size:2.2rem}
      .bc-hero__subtitle{font-size:1.05rem}
    }
  </style>
  <div class="bc-hero__inner">
    <p class="bc-hero__eyebrow">{{ $eyebrow }}</p>
    <h1 class="bc-hero__heading">{{ $heading }}</h1>
    <div class="bc-hero__subtitle">@rich($subtitle)</div>
    <div class="bc-hero__actions">
      <span class="bc-hero__primary">@link($cta1_text, $cta1_url)</span>
      <span class="bc-hero__secondary">@link($cta2_text, $cta2_url)</span>
    </div>
  </div>
</section>
