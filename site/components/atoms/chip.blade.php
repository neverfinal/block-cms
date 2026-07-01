{{-- Author-time atom: a labelled tag / chip. It renders an <li>, so include it
     inside a <ul> in the block's loop:
       <ul>@foreach ($points as $point)
         @component('atoms/chip', ['label' => $point['label']])
       @endforeach</ul>
     The leading dot is a decorative CSS ::before marker. --}}
<style>
  .bc-chip {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 15px;
    background: var(--theme-bg);
    border: 1px solid var(--theme-border);
    border-radius: var(--theme-radius-pill);
    font-size: .92rem;
    font-weight: 500;
    color: var(--theme-accent-strong);
  }
  .bc-chip::before { content: ""; width: 7px; height: 7px; border-radius: var(--theme-radius-pill); background: var(--theme-accent); }
</style>
<li class="bc-chip">{{ $label }}</li>
