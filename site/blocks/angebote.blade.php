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
    .bc-angebote{background:var(--theme-bg);color:var(--theme-ink)}
    .bc-angebote__inner{max-width:var(--theme-container);margin:0 auto;padding:88px 24px}
    /* Head width + centering; the eyebrow/heading/intro come from molecules/section-heading. */
    .bc-angebote__head{max-width:640px;margin:0 auto 52px;text-align:center}
    .bc-angebote__grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
    @media (max-width:860px){.bc-angebote__grid{grid-template-columns:1fr}.bc-angebote__inner{padding:64px 20px}}
  </style>
  <div class="bc-angebote__inner">
    <div class="bc-angebote__head">
      @component('molecules/section-heading', ['eyebrow' => $eyebrow, 'heading' => $heading, 'intro' => $intro])
    </div>
    <div class="bc-angebote__grid">
      @foreach ($cards as $card)
        @component('molecules/offer-card', ['title' => $card['title'], 'text' => $card['text']])
      @endforeach
    </div>
  </div>
</section>
