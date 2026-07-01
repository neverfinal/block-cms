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
    .bc-hero{background:radial-gradient(120% 90% at 50% -10%,var(--theme-border) 0%,var(--theme-bg) 55%);color:var(--theme-ink);text-align:center}
    .bc-hero__inner{max-width:880px;margin:0 auto;padding:104px 24px 96px}
    .bc-hero__eyebrow{display:inline-block;margin:0 0 22px;padding:7px 16px;font-size:.78rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--theme-accent-strong);background:var(--theme-surface);border:1px solid var(--theme-border);border-radius:var(--theme-radius-pill);box-shadow:var(--theme-shadow-sm)}
    .bc-hero__heading{font-family:var(--theme-font-serif);margin:0 0 22px;font-size:3.2rem;line-height:1.08;font-weight:600;letter-spacing:-.015em;color:var(--theme-ink-strong)}
    .bc-hero__subtitle{max-width:660px;margin:0 auto 36px;font-size:1.18rem;line-height:1.65;color:var(--theme-muted)}
    /* Layout only — the button looks live in the atoms/button + atoms/button-outline components. */
    .bc-hero__actions{display:flex;justify-content:center;gap:14px;flex-wrap:wrap}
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
      @component('atoms/button', ['label' => $cta1_text, 'url' => $cta1_url])
      @component('atoms/button-outline', ['label' => $cta2_text, 'url' => $cta2_url])
    </div>
  </div>
</section>
