{{-- Author-time molecule: an event list row (date + title + meta + action). It
     renders an <li>, so include it inside a <ul> loop in the block:
       <ul>@foreach ($events as $event)
         @component('molecules/event-item', [
           'day' => $event['day'], 'month' => $event['month'],
           'title' => $event['title'], 'meta' => $event['meta'],
           'link_text' => $event['link_text'], 'link_url' => $event['link_url'],
         ])
       @endforeach</ul>
     Renders an <h3> title (beneath the section's <h2>) and composes atoms/button
     for the action. All fields round-trip per loop item. --}}
<style>
  .bc-event { display: flex; align-items: center; gap: 22px; background: var(--theme-bg); border: 1px solid var(--theme-border); border-radius: var(--theme-radius); padding: 18px 22px; transition: border-color var(--theme-transition), box-shadow var(--theme-transition); }
  .bc-event:hover { border-color: var(--theme-border-strong); box-shadow: var(--theme-shadow); }
  .bc-event__date { flex: 0 0 auto; width: 62px; text-align: center; background: var(--theme-surface); border: 1px solid var(--theme-border); border-radius: var(--theme-radius-sm); padding: 8px 0; }
  .bc-event__day { font-family: var(--theme-font-serif); display: block; font-size: 1.5rem; font-weight: 600; line-height: 1; color: var(--theme-accent-strong); }
  .bc-event__month { display: block; font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: var(--theme-subtle); margin-top: 4px; }
  .bc-event__body { flex: 1 1 auto; min-width: 0; }
  .bc-event__title { margin: 0 0 4px; font-size: 1.05rem; font-weight: 600; color: var(--theme-ink); }
  .bc-event__meta { margin: 0; font-size: .92rem; color: var(--theme-subtle); }
  .bc-event__cta { flex: 0 0 auto; }
  @media (max-width: 640px) { .bc-event { flex-wrap: wrap; gap: 14px; } .bc-event__cta { flex-basis: 100%; } .bc-event__cta .bc-btn > a { width: 100%; } }
</style>
<li class="bc-event">
  <span class="bc-event__date">
    <span class="bc-event__day">{{ $day }}</span>
    <span class="bc-event__month">{{ $month }}</span>
  </span>
  <div class="bc-event__body">
    <h3 class="bc-event__title">{{ $title }}</h3>
    <p class="bc-event__meta">{{ $meta }}</p>
  </div>
  <span class="bc-event__cta">@component('atoms/button', ['label' => $link_text, 'url' => $link_url])</span>
</li>
