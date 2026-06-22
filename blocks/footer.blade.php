@defaults([
  'cta_heading' => 'Bereit für mehr Medienkompetenz?',
  'cta_text'    => 'Erzählen Sie mir von Ihrer Schule, Ihrem Elternabend oder Ihrem Team – ich melde mich mit einem passenden Vorschlag.',
  'email_label' => 'kontakt@sabine-vogt.de',
  'email_url'   => 'mailto:kontakt@sabine-vogt.de',
  'brand'       => 'Sabine Vogt',
  'tagline'     => 'Medienkompetenz & digitale Bildung',
  'links'       => [
    ['label' => 'Angebote',   'url' => '#angebote'],
    ['label' => 'Über mich',  'url' => '#ueber-mich'],
    ['label' => 'Termine',    'url' => '#termine'],
    ['label' => 'Impressum',  'url' => '#'],
  ],
  'copyright'   => 'Sabine Vogt. Alle Rechte vorbehalten.',
])
<footer class="bc-footer" id="kontakt" data-block="footer">
  <style>
    .bc-footer{background:var(--theme-ink);color:#dce4ee}
    .bc-footer__cta{max-width:var(--theme-container);margin:0 auto;padding:72px 24px 56px;text-align:center;border-bottom:1px solid rgba(255,255,255,.1)}
    .bc-footer__cta-h{font-family:var(--theme-font-serif);margin:0 0 14px;font-size:2.1rem;line-height:1.18;font-weight:600;color:var(--theme-on-accent);letter-spacing:-.01em}
    .bc-footer__cta-p{max-width:520px;margin:0 auto 28px;font-size:1.05rem;line-height:1.6;color:#aeb9c8}
    .bc-footer__email a{display:inline-flex;align-items:center;background:var(--theme-accent);color:var(--theme-on-accent);text-decoration:none;font-size:15.5px;font-weight:600;padding:13px 28px;border-radius:var(--theme-radius-pill);box-shadow:var(--theme-shadow-accent);transition:background var(--theme-transition),transform var(--theme-transition)}
    .bc-footer__email a:hover{background:#7fa0d2;transform:translateY(-2px)}
    .bc-footer__inner{max-width:var(--theme-container);margin:0 auto;padding:40px 24px;display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap}
    .bc-footer__brand{display:flex;flex-direction:column;line-height:1.2}
    .bc-footer__name{font-family:var(--theme-font-serif);font-weight:600;font-size:19px;color:var(--theme-on-accent)}
    .bc-footer__tag{font-size:13px;color:#8e9bac;margin-top:3px}
    .bc-footer__links{display:flex;align-items:center;gap:26px;flex-wrap:wrap}
    .bc-footer__links a{text-decoration:none;color:#aeb9c8;font-size:15px;transition:color var(--theme-transition)}
    .bc-footer__links a:hover{color:var(--theme-on-accent)}
    .bc-footer__legal{max-width:var(--theme-container);margin:0 auto;padding:0 24px 36px;font-size:.85rem;color:var(--theme-subtle)}
    @media (max-width:760px){
      .bc-footer__cta{padding:56px 20px 44px}
      .bc-footer__cta-h{font-size:1.6rem}
      .bc-footer__inner{flex-direction:column;align-items:flex-start;gap:18px;padding:32px 20px}
      .bc-footer__legal{padding:0 20px 28px}
    }
  </style>
  <div class="bc-footer__cta">
    <h2 class="bc-footer__cta-h">{{ $cta_heading }}</h2>
    <p class="bc-footer__cta-p">{{ $cta_text }}</p>
    <span class="bc-footer__email">@link($email_label, $email_url)</span>
  </div>
  <div class="bc-footer__inner">
    <span class="bc-footer__brand">
      <span class="bc-footer__name">{{ $brand }}</span>
      <span class="bc-footer__tag">{{ $tagline }}</span>
    </span>
    <nav class="bc-footer__links">
      @foreach ($links as $item)
        @link($item['label'], $item['url'])
      @endforeach
    </nav>
  </div>
  <p class="bc-footer__legal">&copy; {{ $copyright }}</p>
</footer>
