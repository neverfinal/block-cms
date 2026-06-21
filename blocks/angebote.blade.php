@defaults([
  'eyebrow' => 'Angebote',
  'heading' => 'Wie ich Sie unterstütze',
  'intro'   => 'Drei Wege zu mehr Medienkompetenz – einzeln buchbar oder als aufeinander abgestimmtes Programm.',
  'cards'   => [
    [
      'title' => 'Workshops',
      'text'  => 'Interaktive Workshops für Schulklassen, Kollegien und Teams – vom sicheren Umgang mit Smartphones bis zur Erkennung von Fake News.',
    ],
    [
      'title' => 'Vorträge',
      'text'  => 'Lebendige Vorträge und Impulse für Elternabende, Fachtage und Konferenzen, die komplexe Themen verständlich machen.',
    ],
    [
      'title' => 'Hilfe & Beratung',
      'text'  => 'Persönliche Beratung für Eltern, Lehrkräfte und Einrichtungen – konkrete Antworten auf Ihre Fragen rund um digitale Medien.',
    ],
  ],
])
<section class="bc-angebote" id="angebote" data-block="angebote">
  <style>
    .bc-angebote{background:#F4F7FB;color:#25303F}
    .bc-angebote__inner{max-width:1120px;margin:0 auto;padding:88px 24px}
    .bc-angebote__head{max-width:640px;margin:0 auto 52px;text-align:center}
    .bc-angebote__eyebrow{margin:0 0 14px;font-size:.78rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#6E93C9}
    .bc-angebote__heading{font-family:"Fraunces",Georgia,serif;margin:0 0 14px;font-size:2.2rem;line-height:1.15;font-weight:600;letter-spacing:-.01em}
    .bc-angebote__intro{margin:0;font-size:1.08rem;line-height:1.6;color:#5a6573}
    .bc-angebote__grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
    .bc-angebote__card{background:#fff;border:1px solid #E0E9F4;border-radius:20px;padding:34px 30px;box-shadow:0 6px 24px rgba(37,48,63,.06);transition:transform .18s,box-shadow .18s}
    .bc-angebote__card:hover{transform:translateY(-4px);box-shadow:0 14px 34px rgba(37,48,63,.1)}
    .bc-angebote__icon{display:flex;align-items:center;justify-content:center;width:54px;height:54px;border-radius:16px;background:#E0E9F4;color:#557AB0;margin-bottom:20px}
    .bc-angebote__icon svg{width:26px;height:26px}
    .bc-angebote__title{font-family:"Fraunces",Georgia,serif;margin:0 0 10px;font-size:1.35rem;font-weight:600;color:#25303F}
    .bc-angebote__text{margin:0;font-size:1rem;line-height:1.6;color:#5a6573}
    @media (max-width:860px){.bc-angebote__grid{grid-template-columns:1fr}.bc-angebote__inner{padding:64px 20px}}
  </style>
  <div class="bc-angebote__inner">
    <div class="bc-angebote__head">
      <p class="bc-angebote__eyebrow">{{ $eyebrow }}</p>
      <h2 class="bc-angebote__heading">{{ $heading }}</h2>
      <p class="bc-angebote__intro">{{ $intro }}</p>
    </div>
    <div class="bc-angebote__grid">
      @foreach ($cards as $card)
        <article class="bc-angebote__card">
          <span class="bc-angebote__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 7l8 4 8-4-8-4Z"/><path d="M4 7v6l8 4 8-4V7"/></svg>
          </span>
          <h3 class="bc-angebote__title">{{ $card['title'] }}</h3>
          <p class="bc-angebote__text">{{ $card['text'] }}</p>
        </article>
      @endforeach
    </div>
  </div>
</section>
