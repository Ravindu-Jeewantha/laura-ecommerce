/**
 * product.js
 * ---------------------------------------------------------------
 * Product detail page behavior: clicking a thumbnail swaps the
 * main gallery image. Loaded only on product.php via $extraScripts.
 * ---------------------------------------------------------------
 */
document.addEventListener('DOMContentLoaded', function () {
  var mainImage = document.getElementById('mainProductImage');
  var thumbs = document.querySelectorAll('[data-gallery-thumb]');

  thumbs.forEach(function (thumb) {
    thumb.addEventListener('click', function () {
      if (!mainImage) return;
      mainImage.src = thumb.src;
      thumbs.forEach(function (t) { t.classList.remove('active'); });
      thumb.classList.add('active');
    });
  });
});
