</div></main>
<footer class="site-foot"><div class="wrap">
  <?php wp_nav_menu(['theme_location' => 'footer', 'container' => 'nav', 'fallback_cb' => false]); ?>
  <?php dynamic_sidebar('footer'); ?>
</div></footer>
<?php wp_footer(); ?>
</body>
</html>
