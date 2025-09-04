<?php
if (!defined('ABSPATH')) exit;

class CONTAISU_Frontend {

    public function __construct() {
        add_shortcode('contaisu_summary', [$this, 'summary_shortcode']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    public function summary_shortcode() {
        global $post;
        if (!$post || !is_singular()) {
            return '';
        }

        $core = new CONTAISU_Core();

        $allowed_types = $core->get_allowed_post_types();

        if (!in_array($post->post_type, $allowed_types, true)) {
            return '';
        }

        $summary = get_post_meta($post->ID, '_contaisu_summary', true);

        if (!$summary) {
            return '';
        }

        // Split into sentences
        $lines = preg_split('/(?<=[.?!\x{0964}\x{0965}])\s+/u', trim($summary), -1, PREG_SPLIT_NO_EMPTY);

        if (empty($lines)) {
            return '';
        }

        $output  = '<div class="contaisu-summary">';
        $output .= '<h3>' . esc_html__('Summary', 'content-ai-summary') . '</h3>';
        $output .= '<ul>';
        foreach ($lines as $line) {
            $output .= '<li>' . esc_html(ltrim($line, "-• ")) . '</li>';
        }
        $output .= '</ul></div>';

        return $output;
    }

    public function enqueue_assets() {
        wp_enqueue_style(
            'contaisu-summary-style',
            CONTAISU_PLUGIN_URL . 'public/css/public.css',
            [],
            time()

        );
    }

}