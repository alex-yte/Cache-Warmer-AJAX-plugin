<?php
/**
 * Plugin Name: Cache Warmer AJAX
 * Description: Прогрев кэша по кнопке в админ-баре с прогрессбаром.
 * Version: 1.2
 * Author: Denis
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class CacheWarmerAJAX {
    public function __construct() {
        add_action('admin_bar_menu', [$this, 'add_toolbar_button'], 100);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('wp_ajax_warm_cache_step', [$this, 'ajax_warm_cache_step']);
    }

    public function add_toolbar_button($wp_admin_bar) {
        if ( ! current_user_can('manage_options') ) return;

        $args = [
            'id'    => 'cache_warmer',
            'title' => '🔥 Прогреть кэш',
            'href'  => '#',
            'meta'  => [
                'class' => 'cache-warmer-button',
                'title' => 'Прогреть страницы кэша'
            ]
        ];
        $wp_admin_bar->add_node($args);
    }

    public function enqueue_scripts($hook) {
        if ( ! is_admin() ) return;

        wp_enqueue_style(
            'cache-warmer-css',
            plugin_dir_url(__FILE__) . 'assets/cache-warmer.css',
            [],
            '1.0'
        );

        wp_enqueue_script(
            'cache-warmer-js',
            plugin_dir_url(__FILE__) . 'assets/cache-warmer.js',
            ['jquery'],
            '1.0',
            true
        );

        // Собираем список URL (тут пример: главная + категории товаров)
        $urls = [home_url()];
        $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
        foreach ($terms as $term) {
            $urls[] = get_term_link($term);
        }

        wp_localize_script('cache-warmer-js', 'CacheWarmer', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('warm_cache_nonce'),
            'urls'     => $urls
        ]);
    }

    public function ajax_warm_cache_step() {
        check_ajax_referer('warm_cache_nonce');

        $url = isset($_POST['url']) ? esc_url_raw($_POST['url']) : '';
        if (empty($url)) {
            wp_send_json_error(['message' => 'Нет URL']);
        }

        $response = wp_remote_head($url, ['timeout' => 10]);
        $status   = is_wp_error($response) ? 'error' : wp_remote_retrieve_response_code($response);

        wp_send_json_success(['url' => $url, 'status' => $status]);
    }
}

new CacheWarmerAJAX();
