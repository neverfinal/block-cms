@defaults([
  'image'   => '/media/placeholder.svg',
  'caption' => 'Workshop-Impression: Gemeinsam Medien entdecken',
])
<section class="bc-image" data-block="image">
  <style>
    .bc-image{color:#25303F;background:#F4F7FB}
    .bc-image__inner{max-width:1000px;margin:0 auto;padding:56px 24px}
    .bc-image__frame{border-radius:22px;overflow:hidden;background:#E0E9F4;box-shadow:0 14px 40px rgba(37,48,63,.1)}
    .bc-image__frame img{display:block;width:100%;height:auto}
    .bc-image__caption{margin:16px 0 0;text-align:center;font-size:.95rem;color:#76808E}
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
