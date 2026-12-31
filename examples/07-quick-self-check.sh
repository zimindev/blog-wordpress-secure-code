grep -rnE "echo \\\$_(GET|POST|REQUEST)|unserialize\(|eval\(" my-plugin
grep -rn "wp_ajax_" my-plugin          # is there a nonce and current_user_can in each
wp plugin check my-plugin
