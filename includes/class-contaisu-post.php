<?php
if (!defined('ABSPATH')) exit;

class CONTAISU_Post {
    private $core;
    private $meta_key = '_contaisu_summary';

    public function __construct() {
        $this->core = new CONTAISU_Core();

        add_action('add_meta_boxes', [$this, 'add_meta_box']);
        add_action('save_post', [$this, 'handle_post_save'], 10, 3);
        add_action('wp_ajax_contaisu_regenerate_summary', [$this, 'ajax_contaisu_regenerate_summary']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }

    public function add_meta_box() {
        $post_types = $this->core->get_allowed_post_types();

        foreach ($post_types as $post_type) {
            add_meta_box(
                'ai-news-summary-box',
                __('AI Generated Summary', 'content-ai-summary'),
                [$this, 'render_meta_box'],
                $post_type,
                'normal',
                'high'
            );
        }
    }

    public function enqueue_admin_assets($hook) {
    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }

     // Verify 'post' param exists and is an integer
    $post_id = filter_input(INPUT_GET, 'post', FILTER_VALIDATE_INT);
    if (!$post_id || !current_user_can('edit_post', $post_id)) {
        return;
    }

    $post_type = get_post_type($post_id);
    if (!in_array($post_type, $this->core->get_allowed_post_types(), true)) {
        return;
    }

   
    wp_enqueue_script(
        'contaisu-summary-admin-js',
        CONTAISU_PLUGIN_URL . 'public/js/public.js',
        ['jquery'],
        CONTAISU_PLUGIN_VERSION,
        true
    );

    
    wp_localize_script('contaisu-summary-admin-js', 'contaisuAiSummaryData', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'post_id' => $post_id,
        'nonce'   => wp_create_nonce('contaisu_generate_nonce'),
    ]);
   }

    public function handle_post_save($post_id, $post, $update) {
        if (
            !$update ||
            wp_is_post_revision($post_id) ||
            !current_user_can('edit_post', $post_id) ||
            (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
            !in_array($post->post_type, $this->core->get_allowed_post_types())
        ) return;

        if (empty($_POST['contaisu_nonce'])) return;

        $nonce = sanitize_text_field(wp_unslash($_POST['contaisu_nonce']));
        if (!wp_verify_nonce($nonce, 'contaisu_nonce')) return;

        // Summary is handled by AJAX. No need to save here.
    }

    public function render_meta_box($post) {
        $summary = get_post_meta($post->ID, $this->meta_key, true);
        wp_nonce_field('contaisu_nonce', 'contaisu_nonce');
        ?>
        <div class="ai-summary-meta-box">
            <div id="ai-summary-content">
                <?php
                if ($summary) {
                    $sentences = preg_split('/(?<=[.?!\x{0964}\x{0965}])\s+/u', trim($summary), -1, PREG_SPLIT_NO_EMPTY);
                    $sentences = array_slice($sentences, 0, 3);
                    echo '<ul class="ai-summary-list">';
                    foreach ($sentences as $sentence) {
                        echo '<li>' . esc_html(trim($sentence)) . '</li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<p class="no-summary">' . esc_html__('No summary generated yet.', 'content-ai-summary') . '</p>';
                }
                ?>
            </div>
            <button type="button" id="regenerate-ai-summary" class="button button-primary">
                <?php esc_html_e('Regenerate Summary', 'content-ai-summary'); ?>
            </button>
            <span class="spinner" style="float: none;"></span>
        </div>
        <?php
    }

    public function ajax_contaisu_regenerate_summary() {
        check_ajax_referer('contaisu_generate_nonce', 'security');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(__('Permission denied', 'content-ai-summary'), 403);
        }

        $post_id = intval($_POST['post_id'] ?? 0);
        if (!$post_id) {
            wp_send_json_error(__('Missing post ID', 'content-ai-summary'), 400);
        }

        $post_type = get_post_type($post_id);
        if (!in_array($post_type, $this->core->get_allowed_post_types())) {
            wp_send_json_error(__('Invalid post type', 'content-ai-summary'), 400);
        }

        $content = get_post_field('post_content', $post_id);
        if (empty($content)) {
            wp_send_json_error(__('Post content is empty.', 'content-ai-summary'), 400);
        }

        $summary = $this->core->generate_summary(wp_strip_all_tags($content));

        if (is_wp_error($summary)) {
            wp_send_json_error($summary->get_error_message(), 500);
        }

        if ($summary) {
            update_post_meta($post_id, $this->meta_key, sanitize_textarea_field($summary));
            wp_send_json_success(['summary' => wpautop($summary)]);
        }

        wp_send_json_error(__('Failed to generate summary', 'content-ai-summary'), 500);
    }
}