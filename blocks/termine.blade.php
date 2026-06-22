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
    .bc-termine__head{max-width:620px;margin:0 0 40px}
    .bc-termine__eyebrow{margin:0 0 12px;font-size:.78rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--theme-accent)}
    .bc-termine__heading{font-family:var(--theme-font-serif);margin:0 0 14px;font-size:2.2rem;line-height:1.15;font-weight:600;letter-spacing:-.01em}
    .bc-termine__intro{margin:0;font-size:1.05rem;line-height:1.6;color:var(--theme-muted)}
    .bc-termine__list{display:flex;flex-direction:column;gap:14px}
    .bc-termine__row{display:flex;align-items:center;gap:22px;background:var(--theme-bg);border:1px solid var(--theme-border);border-radius:var(--theme-radius);padding:18px 22px;transition:border-color var(--theme-transition),box-shadow var(--theme-transition)}
    .bc-termine__row:hover{border-color:var(--theme-border-strong);box-shadow:var(--theme-shadow)}
    .bc-termine__date{flex:0 0 auto;width:62px;text-align:center;background:var(--theme-surface);border:1px solid var(--theme-border);border-radius:var(--theme-radius-sm);padding:8px 0}
    .bc-termine__day{font-family:var(--theme-font-serif);display:block;font-size:1.5rem;font-weight:600;line-height:1;color:var(--theme-accent-strong)}
    .bc-termine__month{display:block;font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;color:var(--theme-subtle);margin-top:4px}
    .bc-termine__body{flex:1 1 auto;min-width:0}
    .bc-termine__title{margin:0 0 4px;font-size:1.05rem;font-weight:600;color:var(--theme-ink)}
    .bc-termine__meta{margin:0;font-size:.92rem;color:var(--theme-subtle)}
    .bc-termine__cta{flex:0 0 auto}
    .bc-termine__cta a{display:inline-flex;align-items:center;background:var(--theme-accent);color:var(--theme-on-accent);text-decoration:none;font-size:14px;font-weight:600;padding:9px 18px;border-radius:var(--theme-radius-pill);transition:background var(--theme-transition)}
    .bc-termine__cta a:hover{background:var(--theme-accent-strong)}
    @media (max-width:640px){
      .bc-termine__inner{padding:64px 20px}
      .bc-termine__row{flex-wrap:wrap;gap:14px}
      .bc-termine__cta{flex-basis:100%}
      .bc-termine__cta a{width:100%;justify-content:center}
    }
  </style>
  <div class="bc-termine__inner">
    <div class="bc-termine__head">
      <p class="bc-termine__eyebrow">{{ $eyebrow }}</p>
      <h2 class="bc-termine__heading">{{ $heading }}</h2>
      <p class="bc-termine__intro">{{ $intro }}</p>
    </div>
    <div class="bc-termine__list">
      @foreach ($events as $event)
        <div class="bc-termine__row">
          <div class="bc-termine__date">
            <span class="bc-termine__day">{{ $event['day'] }}</span>
            <span class="bc-termine__month">{{ $event['month'] }}</span>
          </div>
          <div class="bc-termine__body">
            <p class="bc-termine__title">{{ $event['title'] }}</p>
            <p class="bc-termine__meta">{{ $event['meta'] }}</p>
          </div>
          <span class="bc-termine__cta">@link($event['link_text'], $event['link_url'])</span>
        </div>
      @endforeach
    </div>
  </div>
</section>
