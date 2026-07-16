{{-- Author-time molecule: an offer / feature card (icon + heading + text). Use
     inside a grid loop in the block:
       @foreach ($cards as $card)
         @component('molecules/offer-card', ['title' => $card['title'], 'text' => $card['text']])
       @endforeach
     Renders an <article> with an <h3> (a card heading beneath the section's <h2>).
     The icon is decorative (aria-hidden). --}}
<style>
  .bc-offercard { background: var(--theme-surface); border: 1px solid var(--theme-border); border-radius: var(--theme-radius); padding: 34px 30px; box-shadow: var(--theme-shadow); transition: transform var(--theme-transition), box-shadow var(--theme-transition); }
  .bc-offercard:hover { transform: translateY(-4px); box-shadow: var(--theme-shadow-lg); }
  .bc-offercard__icon { display: flex; align-items: center; justify-content: center; width: 54px; height: 54px; border-radius: var(--theme-radius-sm); background: var(--theme-border); color: var(--theme-accent-strong); margin-bottom: 20px; }
  .bc-offercard__icon svg { width: 26px; height: 26px; }
  .bc-offercard__title { font-family: var(--theme-font-serif); margin: 0 0 10px; font-size: 1.35rem; font-weight: 600; color: var(--theme-ink); }
  .bc-offercard__text { margin: 0; font-size: 1rem; line-height: 1.6; color: var(--theme-muted); }
</style>
<article class="bc-offercard">
  <span class="bc-offercard__icon" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 7l8 4 8-4-8-4Z"/><path d="M4 7v6l8 4 8-4V7"/></svg>
  </span>
  <h3 class="bc-offercard__title">{{ $title }}</h3>
  <p class="bc-offercard__text">{{ $text }}</p>
</article>
