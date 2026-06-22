@defaults([
  'body' => [
    ['block' => 'content/headline', 'data' => ['text' => 'A flexible section']],
    ['block' => 'content/rich',     'data' => ['body' => '<p>Drop blocks into this section.</p>']],
  ],
])
<section class="bc-section" data-block="section">
  <style>
    .bc-section{background:var(--theme-surface);color:var(--theme-ink)}
    .bc-section__inner{max-width:960px;margin:0 auto;padding:64px 24px;display:flex;flex-direction:column;gap:28px}
  </style>
  <div class="bc-section__inner">
    @slot($body, ['content/*', 'text'])
  </div>
</section>
