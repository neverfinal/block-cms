@defaults([
  'heading'  => 'Ready to get started?',
  'cta_text' => 'Get started',
  'cta_url'  => '/contact',
])
<section class="bc-cta" data-block="cta">
  <style>
    .bc-cta { padding: var(--theme-section-y) var(--theme-gutter); text-align: center; background: var(--theme-bg); }
    .bc-cta__h { max-width: var(--theme-container); margin: 0 auto 24px; font-family: var(--theme-font-serif); font-size: 30px; color: var(--theme-ink-strong); }
  </style>
  <h2 class="bc-cta__h">{{ $heading }}</h2>
  @component('atoms/button', ['label' => $cta_text, 'url' => $cta_url])
</section>
