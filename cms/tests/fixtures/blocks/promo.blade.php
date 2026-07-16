@defaults(['a_text'=>'Buy','a_url'=>'/buy','b_text'=>'Docs','b_url'=>'/docs'])
<section class="bc-promo" data-block="promo">
  @component('atoms/button', ['label' => $a_text, 'url' => $a_url])
  @component('atoms/button', ['label' => $b_text, 'url' => $b_url])
</section>
