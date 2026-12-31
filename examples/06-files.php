<?php

$file = wp_handle_upload($_FILES['photo'], [
    'test_form' => false,
    'mimes' => ['jpg|jpeg' => 'image/jpeg', 'webp' => 'image/webp'],
]);
