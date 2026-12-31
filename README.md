# Secure WordPress Code: Escape, Nonce, Rights 🛡️

![Secure WordPress Code: Escape, Nonce, Rights](cover.png)

> Write secure WordPress code: sanitize input, escape output, nonces, capabilities, prepared queries, uploads and real attack examples.

📖 Read on the blog: [blog.zimin.dev/wordpress-security-escaping-nonce-capabilities-sanitize](https://blog.zimin.dev/wordpress-security-escaping-nonce-capabilities-sanitize/)

▶️ Live demo: [zimindev.github.io/blog-wordpress-secure-code](https://zimindev.github.io/blog-wordpress-secure-code/)

Hi, friends! Most hacked sites on WordPress were hacked not through the core, but through a plugin where somebody forgot one line. There are only four rules: check **who**, check **where from**, clean **input**, escape **output**. In the demo we attack our own review form.

```php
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
```

## 1. Input: clean

```php
$name  = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
$email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
$id    = absint($_GET['id'] ?? 0);
$html  = wp_kses_post(wp_unslash($_POST['about'] ?? ''));
$size  = in_array($_POST['size'] ?? '', ['s', 'm', 'l'], true) ? $_POST['size'] : 'm';
```

`wp_unslash()` is needed because WordPress adds slashes to `$_POST` and `$_GET`. Without it `O'Neill` becomes `O\'Neill`.

The best check is a list of allowed values.

## 2. Output: escape

Right **at the moment of printing**, by the place:

- text: `esc_html()`;
- an attribute: `esc_attr()`;
- a link: `esc_url()`;
- text with allowed tags: `wp_kses_post()`;
- data for a script: `wp_json_encode()`.

```php
<a href="<?php echo esc_url($url); ?>" title="<?php echo esc_attr($name); ?>"><?php echo esc_html($name); ?></a>
```

"But I have cleaned it when saving" is not an argument: data also gets into the database through import, other plugins and hands.

## 3. A nonce: where from

Without it another site can make an administrator press your button without knowing it.

```php
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
  <input type="hidden" name="action" value="review">
  <?php wp_nonce_field('review'); ?>
</form>

<a href="<?php echo esc_url(wp_nonce_url($delete_url, 'delete_' . $id)); ?>">Delete</a>
```

In the check use the same name of the action: `delete_15` will not fit `delete_16`.

## 4. Rights: who

```php
if (!current_user_can('edit_post', $id)) {
    wp_die('No access', '', 403);
}
```

- `is_admin()` is **not** a check of rights. It only says that the address begins with `/wp-admin/`.
- Check abilities (`manage_options`, `edit_posts`), not names of roles.
- With an object number: `edit_post` + ID, otherwise an author will change someone else's post.
- `wp_ajax_` works for every subscriber. A nonce does not replace this check.

## 5. SQL

Only `$wpdb->prepare()`. And `sanitize_text_field()` does not save from injections.

## 6. Files

```php
$file = wp_handle_upload($_FILES['photo'], [
    'test_form' => false,
    'mimes' => ['jpg|jpeg' => 'image/jpeg', 'webp' => 'image/webp'],
]);
```

Do not move files by hand with `move_uploaded_file()` and never believe the name and type sent by the browser.

Do not include a file by a name from a request: `include $_GET['page'] . '.php'` opens the whole server.

## 7. Requests to other addresses

If a person gives you an address and your server opens it, take `wp_safe_remote_get()`: it will not let anyone look into your internal network.

And do not do `unserialize()` with data from outside: only JSON.

## Quick self-check

```bash
grep -rnE "echo \\\$_(GET|POST|REQUEST)|unserialize\(|eval\(" my-plugin
grep -rn "wp_ajax_" my-plugin          # is there a nonce and current_user_can in each
wp plugin check my-plugin
```

The tool PHP_CodeSniffer with WordPress Coding Standards finds unescaped output by itself.

Read more: [Security in the Developer Handbook](https://developer.wordpress.org/apis/security/).

## Code examples

The demo is in `index.html`, `style.css` and `script.js`. It runs a real WordPress in the browser with [php-wasm](https://github.com/seanmorris/php-wasm) and [blog-wordpress-playground](https://github.com/zimindev/blog-wordpress-playground). All snippets from the article as separate files:

- [01-intro.php](examples/01-intro.php)
- [02-input-clean.php](examples/02-input-clean.php)
- [03-output-escape.php](examples/03-output-escape.php)
- [04-a-nonce-where-from.php](examples/04-a-nonce-where-from.php)
- [05-rights-who.php](examples/05-rights-who.php)
- [06-files.php](examples/06-files.php)
- [07-quick-self-check.sh](examples/07-quick-self-check.sh)

---

Author: [Sasha Zimin](https://zimin.dev) · Blog: [blog.zimin.dev](https://blog.zimin.dev)
