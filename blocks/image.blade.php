@defaults([
  'image'   => '/media/placeholder.svg',
  'caption' => 'Workshop-Impression: Gemeinsam Medien entdecken',
])
<section class="bc-image" data-block="image">
  <style>
    .bc-image{color:var(--theme-ink);background:var(--theme-bg)}
    .bc-image__inner{max-width:1000px;margin:0 auto;padding:56px 24px}
    .bc-image__frame{border-radius:var(--theme-radius);overflow:hidden;background:var(--theme-border);box-shadow:var(--theme-shadow-lg)}
    .bc-image__frame img{display:block;width:100%;height:auto}
    .bc-image__caption{margin:16px 0 0;text-align:center;font-size:.95rem;color:var(--theme-subtle)}
    @media (max-width:760px){
      .bc-image__inner{padding:36px 20px}
    }
  </style>
  <div class="bc-image__inner">
    <figure class="bc-image__figure" style="margin:0">
      <div class="bc-image__frame">
        @image($image)
      </div>
      <figcaption class="bc-image__caption">{{ $caption }}</figcaption>
    </figure>
  </div>
</section>
