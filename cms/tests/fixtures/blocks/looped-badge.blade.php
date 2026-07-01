@defaults(['items' => []])
<section data-block="looped-badge">@foreach ($items as $item)@component('atoms/badge', ['text' => $item['label']])@endforeach</section>
