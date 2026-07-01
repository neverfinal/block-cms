@defaults(['body' => '<p>Rich text.</p>'])
<div class="bc-c-rich" data-block="content/rich">
  <style>.bc-c-rich{font-size:1.07rem;line-height:1.7;color:var(--theme-muted)}.bc-c-rich a{color:var(--theme-accent-strong)}</style>
  @rich($body)
</div>
