{{-- Author-time atom: inline text link with a decorative trailing arrow, e.g.
     @component('atoms/link-arrow', ['label' => $link_text, 'url' => $link_url]).
     The arrow is a CSS ::after glyph, so it stays out of the accessibility tree —
     the link text carries all the meaning. Renders a real <a>. --}}
<style>
  .bc-linkarrow > a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    text-decoration: none;
    color: var(--theme-accent-strong);
    transition: color var(--theme-transition), gap var(--theme-transition);
  }
  .bc-linkarrow > a::after { content: "\2192"; } /* → decorative (CSS-generated) */
  .bc-linkarrow > a:hover { color: var(--theme-accent); gap: 11px; }
  .bc-linkarrow > a:focus-visible { outline: 3px solid var(--theme-accent-strong); outline-offset: 3px; border-radius: 2px; }
</style>
<span class="bc-linkarrow">@link($label, $url)</span>
