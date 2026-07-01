{{-- Author-time atom: solid accent call-to-action link. Include from a block with
     distinct prop keys, e.g. @component('atoms/button', ['label' => $cta_text, 'url' => $cta_url]).
     The editable text + URL round-trip into the calling block's data. Renders a real
     <a>; the wrapper styles the inner anchor so anchors never nest. --}}
<style>
  .bc-btn > a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 22px;
    text-decoration: none;
    border-radius: var(--theme-radius-pill);
    background: var(--theme-accent);
    color: var(--theme-on-accent);
    font-family: var(--theme-font-sans);
    font-weight: 600;
    font-size: 15px;
    box-shadow: var(--theme-shadow-accent);
    transition: background var(--theme-transition), transform var(--theme-transition);
  }
  .bc-btn > a:hover { background: var(--theme-accent-strong); transform: translateY(-2px); }
  .bc-btn > a:focus-visible { outline: 3px solid var(--theme-accent-strong); outline-offset: 3px; }
</style>
<span class="bc-btn">@link($label, $url)</span>
