@defaults([
  'eyebrow' => 'Stimmen',
  'heading' => 'Was Teilnehmende sagen',
  'intro'   => 'Rückmeldungen aus Schulen, Elternabenden und Beratungen.',
  'quotes'  => [
    [
      'quote' => 'Der Workshop hat unser Kollegium spürbar bewegt – endlich konkrete Ideen statt erhobenem Zeigefinger. Sehr empfehlenswert!',
      'name'  => 'Andrea Lindner',
      'role'  => 'Schulleiterin, Gesamtschule Lindenhof',
    ],
    [
      'quote' => 'Als Elternabend ein Volltreffer. Sabine erklärt so anschaulich, dass auch wir „digitalen Einwanderer“ alles verstanden haben.',
      'name'  => 'Markus Hoffmann',
      'role'  => 'Elternbeirat',
    ],
    [
      'quote' => 'Die persönliche Beratung hat uns sehr geholfen, klare Regeln für die Mediennutzung zu Hause zu finden. Danke!',
      'name'  => 'Familie Berger',
      'role'  => 'Eltern von zwei Kindern',
    ],
  ],
])
<section class="bc-stimmen" id="stimmen" data-block="stimmen">
  <style>
    .bc-stimmen{background:linear-gradient(180deg,var(--theme-bg) 0%,var(--theme-border) 100%);color:var(--theme-ink)}
    .bc-stimmen__inner{max-width:var(--theme-container);margin:0 auto;padding:88px 24px}
    /* Head width + centering; the eyebrow/heading/intro come from molecules/section-heading. */
    .bc-stimmen__head{text-align:center;margin:0 auto 48px;max-width:560px}
    .bc-stimmen__grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
    @media (max-width:860px){.bc-stimmen__grid{grid-template-columns:1fr}.bc-stimmen__inner{padding:64px 20px}}
  </style>
  <div class="bc-stimmen__inner">
    <div class="bc-stimmen__head">
      @component('molecules/section-heading', ['eyebrow' => $eyebrow, 'heading' => $heading, 'intro' => $intro])
    </div>
    <div class="bc-stimmen__grid">
      @foreach ($quotes as $item)
        @component('molecules/quote-card', ['quote' => $item['quote'], 'name' => $item['name'], 'role' => $item['role']])
      @endforeach
    </div>
  </div>
</section>
