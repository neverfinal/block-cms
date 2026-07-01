{{-- Author-time molecule: a testimonial card (quote + attribution). Use inside a
     loop in the block:
       @foreach ($quotes as $item)
         @component('molecules/quote-card',
           ['quote' => $item['quote'], 'name' => $item['name'], 'role' => $item['role']])
       @endforeach
     Renders semantic <figure> / <blockquote> / <figcaption> with a <cite> for the
     name. The opening quote mark is decorative (aria-hidden). --}}
<style>
  .bc-quotecard { position: relative; margin: 0; background: var(--theme-surface); border-radius: var(--theme-radius); padding: 36px 30px 30px; box-shadow: var(--theme-shadow); }
  .bc-quotecard__mark { font-family: var(--theme-font-serif); font-size: 3.4rem; line-height: .6; color: var(--theme-border-strong); height: 26px; display: block; }
  .bc-quotecard__quote { margin: 0 0 22px; font-size: 1.05rem; line-height: 1.6; color: var(--theme-ink); }
  .bc-quotecard__name { font-style: normal; font-weight: 600; font-size: .98rem; color: var(--theme-ink); }
  .bc-quotecard__role { font-size: .88rem; color: var(--theme-subtle); margin-top: 2px; }
</style>
<figure class="bc-quotecard">
  <span class="bc-quotecard__mark" aria-hidden="true">&ldquo;</span>
  <blockquote class="bc-quotecard__quote">{{ $quote }}</blockquote>
  <figcaption>
    <cite class="bc-quotecard__name">{{ $name }}</cite>
    <div class="bc-quotecard__role">{{ $role }}</div>
  </figcaption>
</figure>
