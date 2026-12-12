(function(){
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function show(el){ el.classList.add('nvu-in'); }
  function init(){
    var items = Array.prototype.slice.call(document.querySelectorAll('ul.products li.product, .nvu-rev'));
    // Las páginas con diseño propio (portada) ya animan sus tarjetas.
    items = items.filter(function(el){ return !el.closest('.nvx, .nvc, .nvg, .nvl'); });
    if (reduce || !('IntersectionObserver' in window)) { items.forEach(show); return; }
    items.forEach(function(el){ if (el.tagName === 'LI') el.classList.add('nvu-esp'); });
    var io = new IntersectionObserver(function(es){
      es.forEach(function(e){
        if (e.isIntersecting) {
          var el = e.target, i = Array.prototype.indexOf.call(el.parentNode.children, el);
          el.style.transitionDelay = (i % 4) * 0.08 + 's';
          show(el); io.unobserve(el);
          setTimeout(function(){ el.style.transitionDelay = ''; }, 1200);
        }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
    items.forEach(function(el){ io.observe(el); });
    // Respaldo: nunca dejar productos ocultos.
    setTimeout(function(){ if (!document.querySelector('.nvu-in')) items.forEach(show); }, 3000);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
