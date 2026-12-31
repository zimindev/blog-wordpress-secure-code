<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
  <input type="hidden" name="action" value="review">
  <?php wp_nonce_field('review'); ?>
</form>

<a href="<?php echo esc_url(wp_nonce_url($delete_url, 'delete_' . $id)); ?>">Delete</a>
