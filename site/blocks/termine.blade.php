@defaults([
  'eyebrow' => 'Termine',
  'heading' => 'Nächste Veranstaltungen',
  'intro'   => 'Offene Workshops und Vorträge, zu denen Sie sich anmelden können. Sie wünschen einen Termin für Ihre Einrichtung? Sprechen Sie mich gern an.',
  'events'  => [
    [
      'day'   => '24',
      'month' => 'Sept',
      'title' => 'Workshop: Sicher im Netz – für Schulklassen 5–7',
      'meta'  => 'Stadtbibliothek Münster · 09:00–12:00 Uhr',
      'link_text' => 'Anmelden',
      'link_url'  => '#kontakt',
    ],
    [
      'day'   => '08',
      'month' => 'Okt',
      'title' => 'Elternabend: Smartphone, Games & TikTok verstehen',
      'meta'  => 'Online via Zoom · 19:30–21:00 Uhr',
      'link_text' => 'Anmelden',
      'link_url'  => '#kontakt',
    ],
    [
      'day'   => '15',
      'month' => 'Nov',
      'title' => 'Vortrag: Fake News und KI im Schulalltag',
      'meta'  => 'Fachtag Medienbildung, Köln · 14:00 Uhr',
      'link_text' => 'Anmelden',
      'link_url'  => '#kontakt',
    ],
  ],
])
<section class="bc-termine" id="termine" data-block="termine">
  <style>
    .bc-termine{background:var(--theme-surface);color:var(--theme-ink)}
    .bc-termine__inner{max-width:880px;margin:0 auto;padding:88px 24px}
    /* Head width + margin; the eyebrow/heading/intro come from molecules/section-heading. */
    .bc-termine__head{max-width:620px;margin:0 0 40px}
    /* Semantic list; each row is a molecules/event-item (<li>). */
    .bc-termine__list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:14px}
    @media (max-width:640px){
      .bc-termine__inner{padding:64px 20px}
    }
  </style>
  <div class="bc-termine__inner">
    <div class="bc-termine__head">
      @component('molecules/section-heading', ['eyebrow' => $eyebrow, 'heading' => $heading, 'intro' => $intro])
    </div>
    <ul class="bc-termine__list">
      @foreach ($events as $event)
        @component('molecules/event-item', [
          'day' => $event['day'], 'month' => $event['month'],
          'title' => $event['title'], 'meta' => $event['meta'],
          'link_text' => $event['link_text'], 'link_url' => $event['link_url'],
        ])
      @endforeach
    </ul>
  </div>
</section>
