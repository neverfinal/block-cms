{{-- Author-time molecule: a section's kicker (eyebrow) + heading + intro, e.g.
     @component('molecules/section-heading',
       ['eyebrow' => $eyebrow, 'heading' => $heading, 'intro' => $intro]).
     Renders an <h2> (section-level). The consuming block controls width / margin /
     alignment on the wrapper around this include. All three fields round-trip into
     the block's data. --}}
<style>
  .bc-sectionhead__eyebrow { margin: 0 0 14px; font-size: .78rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--theme-accent); }
  .bc-sectionhead__title { font-family: var(--theme-font-serif); margin: 0 0 14px; font-size: 2.2rem; line-height: 1.15; font-weight: 600; letter-spacing: -.01em; color: var(--theme-ink-strong); }
  .bc-sectionhead__intro { margin: 0; font-size: 1.08rem; line-height: 1.6; color: var(--theme-muted); }
</style>
<div class="bc-sectionhead">
  <p class="bc-sectionhead__eyebrow">{{ $eyebrow }}</p>
  <h2 class="bc-sectionhead__title">{{ $heading }}</h2>
  <p class="bc-sectionhead__intro">{{ $intro }}</p>
</div>
