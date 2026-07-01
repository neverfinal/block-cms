{{-- Author-time atom: outline / secondary call-to-action link. Pairs with
     atoms/button as the lower-emphasis action, e.g.
     @component('atoms/button-outline', ['label' => $cta2_text, 'url' => $cta2_url]).
     Renders a real <a>; the wrapper styles the inner anchor so anchors never nest. --}}
<style>
  .bc-btn-outline > a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 22px;
    text-decoration: none;
    border-radius: var(--theme-radius-pill);
    background: var(--theme-surface);
    color: var(--theme-ink);
    border: 1px solid var(--theme-border-strong);
    font-family: var(--theme-font-sans);
    font-weight: 600;
    font-size: 15px;
    transition: border-color var(--theme-transition), color var(--theme-transition), transform var(--theme-transition);
  }
  .bc-btn-outline > a:hover { border-color: var(--theme-accent); color: var(--theme-accent-strong); transform: translateY(-2px); }
  .bc-btn-outline > a:focus-visible { outline: 3px solid var(--theme-accent-strong); outline-offset: 3px; }
</style>
<span class="bc-btn-outline">@link($label, $url)</span>
