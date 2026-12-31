<?php

$name  = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
$email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
$id    = absint($_GET['id'] ?? 0);
$html  = wp_kses_post(wp_unslash($_POST['about'] ?? ''));
$size  = in_array($_POST['size'] ?? '', ['s', 'm', 'l'], true) ? $_POST['size'] : 'm';
