{{-- Fixture: a component that binds its own loop var. Include as
     @component('molecules/taglist', ['tags' => $topics]) — only 'tags' is a
     required prop; $tag is bound by the @foreach, not passed in. --}}
<style>.bc-taglist { display:flex; }</style>
<ul class="bc-taglist">@foreach ($tags as $tag)<li>{{ $tag['name'] }}</li>@endforeach</ul>
