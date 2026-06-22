@defaults([
  'eyebrow' => 'Stimmen',
  'heading' => 'Was Teilnehmende sagen',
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
    .bc-stimmen__head{text-align:center;margin:0 auto 48px;max-width:560px}
    .bc-stimmen__eyebrow{margin:0 0 12px;font-size:.78rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--theme-accent)}
    .bc-stimmen__heading{font-family:var(--theme-font-serif);margin:0;font-size:2.2rem;line-height:1.15;font-weight:600;letter-spacing:-.01em}
    .bc-stimmen__grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
    .bc-stimmen__card{position:relative;background:var(--theme-surface);border-radius:var(--theme-radius);padding:36px 30px 30px;box-shadow:var(--theme-shadow)}
    .bc-stimmen__mark{font-family:var(--theme-font-serif);font-size:3.4rem;line-height:.6;color:var(--theme-border-strong);height:26px;display:block}
    .bc-stimmen__quote{margin:0 0 22px;font-size:1.05rem;line-height:1.6;color:#3c4654}
    .bc-stimmen__name{font-weight:600;font-size:.98rem;color:var(--theme-ink)}
    .bc-stimmen__role{font-size:.88rem;color:var(--theme-subtle);margin-top:2px}
    @media (max-width:860px){.bc-stimmen__grid{grid-template-columns:1fr}.bc-stimmen__inner{padding:64px 20px}}
  </style>
  <div class="bc-stimmen__inner">
    <div class="bc-stimmen__head">
      <p class="bc-stimmen__eyebrow">{{ $eyebrow }}</p>
      <h2 class="bc-stimmen__heading">{{ $heading }}</h2>
    </div>
    <div class="bc-stimmen__grid">
      @foreach ($quotes as $item)
        <figure class="bc-stimmen__card" style="margin:0">
          <span class="bc-stimmen__mark" aria-hidden="true">&ldquo;</span>
          <blockquote class="bc-stimmen__quote" style="margin:0">{{ $item['quote'] }}</blockquote>
          <figcaption>
            <div class="bc-stimmen__name">{{ $item['name'] }}</div>
            <div class="bc-stimmen__role">{{ $item['role'] }}</div>
          </figcaption>
        </figure>
      @endforeach
    </div>
  </div>
</section>
