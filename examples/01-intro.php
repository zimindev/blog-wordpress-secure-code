<?php
add_action('admin_post_review', 'pizza_review');
add_action('admin_post_nopriv_review', 'pizza_review');

function pizza_review(): void
{
    // 1. did it come from our form
    if (!wp_verify_nonce(sanitize_key($_POST['_wpnonce'] ?? ''), 'review')) {
        wp_die('The form is out of date', '', 403);
    }
    // 2. may this person do it
    if (!is_user_logged_in()) {
        wp_die('Log in first', '', 401);
    }
    // 3. clean what came
    $text = sanitize_textarea_field(wp_unslash($_POST['text'] ?? ''));
    $stars = min(5, max(1, absint($_POST['stars'] ?? 5)));
    $site = esc_url_raw(wp_unslash($_POST['site'] ?? ''), ['https', 'http']);

    update_option('last_review', compact('text', 'stars', 'site'));
    wp_safe_redirect(home_url('/thanks/'));
    exit;
}

function try_review(array $data): void
{
    [, $answer] = demo_request('POST', '/wp-admin/admin-post.php', $data, function () {
        do_action(is_user_logged_in() ? 'admin_post_review' : 'admin_post_nopriv_review');
    });
    echo trim($answer), "\n";
}

demo(function () {
    $attack = ['text' => 'Tasty! <script>steal()</script>', 'stars' => '999', 'site' => 'javascript:steal()'];

    try_review($attack);
    try_review($attack + ['_wpnonce' => wp_create_nonce('review')]);
    login('ivan');
    try_review($attack + ['_wpnonce' => wp_create_nonce('review')]);
    print_r(get_option('last_review'));

    // 4. escape when printing: the same text in different places
    $name = 'Pizza "4 & more" <img src=x onerror=steal()>';
    echo "\nesc_html:   ", esc_html($name);
    echo "\nesc_attr:   <input value=\"", esc_attr($name), '">';
    echo "\nesc_url:    ", esc_url('/search/?q=four cheeses&x="onclick=steal()');
    echo "\nesc_js in JSON: ", wp_json_encode($name, JSON_HEX_TAG | JSON_HEX_AMP);
    echo "\nwp_kses:    ", wp_kses('<b>Hot</b> <script>steal()</script><a href="/" onclick="steal()">menu</a>', ['b' => [], 'a' => ['href' => []]]), "\n";
});
