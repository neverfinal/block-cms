{{-- Author-time atom: a styled call-to-action link. Include from a block with
     distinct prop keys, e.g. @component('atoms/button', ['label' => $cta_text, 'url' => $cta_url]).
     The editable text + URL round-trip into the calling block's data. --}}
<style>
  /* @link emits its own <a>; style the inner anchor via the wrapper so anchors
     never nest. General decisions read the --theme-* tokens. */
  .bc-btn > a {
    display: inline-block;
    padding: 12px 22px;
    text-decoration: none;
    border-radius: var(--theme-radius);
    background: var(--theme-accent);
    color: var(--theme-on-accent, #fff);
    font-family: var(--theme-font-sans);
    font-weight: 600;
  }
</style>
<span class="bc-btn">@link($label, $url)</span>
