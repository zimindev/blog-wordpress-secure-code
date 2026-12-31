<?php

if (!current_user_can('edit_post', $id)) {
    wp_die('No access', '', 403);
}
