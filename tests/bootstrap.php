<?php

/**
 * Minimal PHPUnit bootstrap for wp-easy-post-options.
 *
 * This package hooks into WordPress admin/post-save lifecycle events and
 * renders form fields via gebruederheitz/wp-meta-fields. We do not attempt
 * full WordPress integration testing here -- instead we stub out only the
 * handful of WP functions/classes actually called from src/, as simple
 * passthroughs or small configurable recorders, so the core logic can run
 * in isolation.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

/**
 * In-memory post meta store keyed by [postId][metaKey], backing
 * get_post_meta()/update_post_meta() stubs below.
 *
 * @var array<int, array<string, mixed>>
 */
$GLOBALS['__test_post_meta'] = [];

/**
 * Recorder for add_action()/add_filter() calls.
 *
 * @var array<int, array{hook: string, callback: mixed}>
 */
$GLOBALS['__test_added_actions'] = [];
$GLOBALS['__test_added_filters'] = [];

/**
 * Recorder for wp_nonce_field() calls.
 *
 * @var array<int, array{action: string, name: string}>
 */
$GLOBALS['__test_wp_nonce_field_calls'] = [];

/** Controls the return value of the wp_verify_nonce() stub. */
$GLOBALS['__test_wp_verify_nonce_result'] = true;

/** Controls the return value of the current_user_can() stub. */
$GLOBALS['__test_current_user_can'] = true;

if (!function_exists('add_action')) {
    function add_action(
        string $hook,
        $callback,
        int $priority = 10,
        int $accepted_args = 1
    ): bool {
        $GLOBALS['__test_added_actions'][] = [
            'hook' => $hook,
            'callback' => $callback,
        ];

        return true;
    }
}

if (!function_exists('add_filter')) {
    function add_filter(
        string $hook,
        $callback,
        int $priority = 10,
        int $accepted_args = 1
    ): bool {
        $GLOBALS['__test_added_filters'][] = [
            'hook' => $hook,
            'callback' => $callback,
        ];

        return true;
    }
}

if (!function_exists('apply_filters')) {
    /**
     * @param mixed $value
     * @return mixed
     */
    function apply_filters(string $tag, $value)
    {
        return $GLOBALS['__test_filters'][$tag] ?? $value;
    }
}

if (!function_exists('do_action')) {
    function do_action(string $hook, ...$args): void
    {
    }
}

if (!function_exists('get_post_meta')) {
    /**
     * @return mixed
     */
    function get_post_meta(int $postId, string $key = '', bool $single = false)
    {
        return $GLOBALS['__test_post_meta'][$postId][$key] ?? '';
    }
}

if (!function_exists('update_post_meta')) {
    /**
     * @param mixed $value
     */
    function update_post_meta(int $postId, string $key, $value): bool
    {
        $GLOBALS['__test_post_meta'][$postId][$key] = $value;

        return true;
    }
}

if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field(string $text): string
    {
        return trim(strip_tags($text));
    }
}

if (!function_exists('wp_nonce_field')) {
    /**
     * @param int|string $action
     */
    function wp_nonce_field($action = -1, string $name = '_wpnonce'): string
    {
        $GLOBALS['__test_wp_nonce_field_calls'][] = [
            'action' => $action,
            'name' => $name,
        ];

        return '';
    }
}

if (!function_exists('wp_verify_nonce')) {
    /**
     * @param int|string $action
     */
    function wp_verify_nonce(string $nonce, $action = -1)
    {
        return $GLOBALS['__test_wp_verify_nonce_result'];
    }
}

if (!function_exists('get_post_type_object')) {
    function get_post_type_object(string $postType)
    {
        if (isset($GLOBALS['__test_post_type_objects'][$postType])) {
            return $GLOBALS['__test_post_type_objects'][$postType];
        }

        $object = new stdClass();
        $object->name = $postType;
        $object->cap = new stdClass();
        $object->cap->edit_post = 'edit_post';

        return $object;
    }
}

if (!function_exists('current_user_can')) {
    function current_user_can(string $capability, ...$args): bool
    {
        return $GLOBALS['__test_current_user_can'];
    }
}

if (!function_exists('wp_enqueue_script')) {
    function wp_enqueue_script(string $handle, ...$args): void
    {
    }
}

if (!function_exists('wp_register_script')) {
    function wp_register_script($handle, $src = '', $deps = [])
    {
        return true;
    }
}

if (!function_exists('wp_add_inline_script')) {
    function wp_add_inline_script($handle, $data)
    {
        return true;
    }
}

if (!function_exists('__')) {
    function __($text, $domain = 'default')
    {
        return $text;
    }
}

if (!function_exists('esc_attr')) {
    function esc_attr($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES);
    }
}

if (!function_exists('esc_html')) {
    function esc_html($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES);
    }
}

if (!function_exists('locate_template')) {
    /**
     * Always report "no theme override found" so rendering falls back to
     * this package's own bundled templates.
     */
    function locate_template($templateNames, $load = false, $requireOnce = true)
    {
        return '';
    }
}

if (!function_exists('load_template')) {
    /**
     * Minimal stand-in for WP's load_template(): just requires the given
     * template file with $args in scope, since the bundled templates read
     * their input via `[$input] = $args;`.
     */
    function load_template($_template_file, $load_once = true, $args = [])
    {
        if (!is_array($args)) {
            $args = [];
        }
        require $_template_file;
    }
}

if (!class_exists('WP_Post')) {
    class WP_Post
    {
        public int $ID;

        public string $post_type;

        public function __construct(int $id = 0, string $postType = 'post')
        {
            $this->ID = $id;
            $this->post_type = $postType;
        }
    }
}

use Gebruederheitz\Wordpress\PageOrPostOption\Metabox;

/**
 * Shared test fixture (declared here, in the global namespace, so it is
 * available to every test file regardless of load order).
 */
if (!class_exists('FixtureMetabox')) {
    class FixtureMetabox implements Metabox
    {
        public function getContext(): string
        {
            return 'side';
        }

        public function getKey(): string
        {
            return 'fixture-metabox';
        }

        public function getRenderHook(): string
        {
            return 'fixture-render-hook';
        }

        public function getPostTypes(): array
        {
            return ['post'];
        }

        public function getTitle(): string
        {
            return 'Fixture Metabox';
        }

        public function render(WP_Post $post): void
        {
        }
    }
}
