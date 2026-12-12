<?php
/* Plugin Name: Navit – Solo recoger en tienda
 * Description: Mientras no haya envíos, el checkout queda fijo en "Recoger en tienda". Borrar o renombrar a .off para volver a mostrar envíos. */
add_action('wp_footer',function(){
  if(!function_exists('is_checkout')||!is_checkout()) return; ?>
<script>
(function(){
 function go(){
  if(!window.wp||!wp.data||!wp.data.select('wc/store/checkout')) return setTimeout(go,200);
  var S='wc/store/checkout';
  function fix(){var s=wp.data.select(S);if(s.prefersCollection&&s.prefersCollection()!==true){wp.data.dispatch(S).setPrefersCollection(true);}}
  fix(); wp.data.subscribe(fix);
 }
 go();
})();
</script>
<style>.wc-block-checkout__shipping-method{display:none!important}</style>
<?php },100);