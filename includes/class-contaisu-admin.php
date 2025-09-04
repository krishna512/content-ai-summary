<?php
if (!defined('ABSPATH')) exit;

class CONTAISU_Admin {
    public function __construct() {
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    public function add_settings_page() {
        add_submenu_page(
            'options-general.php',
            esc_html__('AI Summary Settings', 'content-ai-summary'),
            esc_html__('Gemini API Key', 'content-ai-summary'),
            'manage_options',
            'contaisu-summary',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings() {
        register_setting('contaisu-summary_group', 'contaisu_summary_api_key', [
            'sanitize_callback' => [$this, 'validate_api_key']
        ]);

        register_setting('contaisu-summary_group', 'contaisu_post_types', [
            'sanitize_callback' => function($input) {
                return array_map('sanitize_text_field', (array)$input);
            }
        ]);

        add_settings_section('main_section', esc_html__('API Settings', 'content-ai-summary'), null, 'contaisu-summary');

        add_settings_field('api_key', esc_html__('Gemini API Key', 'content-ai-summary'),
            [$this, 'api_key_field'], 'contaisu-summary', 'main_section');

        add_settings_field('post_types', esc_html__('Enabled Post Types', 'content-ai-summary'),
            [$this, 'post_types_field'], 'contaisu-summary', 'main_section');
    }

    public function validate_api_key($input) {
        $new_key = sanitize_text_field($input);

        if (!empty($new_key) && strlen($new_key) < 30) {
            add_settings_error(
                'contaisu_summary_api_key',
                'invalid_api_key',
                esc_html__('Invalid Gemini API key format', 'content-ai-summary')
            );
            return get_option('contaisu_summary_api_key');
        }

        return $new_key;
    }

    public function api_key_field() {
        $api_key = get_option('contaisu_summary_api_key');
        echo '<input type="password" name="contaisu_summary_api_key" class="regular-text" value="' . esc_attr($api_key) . '">';
        echo '<p class="description">' . esc_html__('Get your API key from', 'content-ai-summary') . ' 
              <a href="https://makersuite.google.com/app/apikey" target="_blank">Google AI Studio</a> ' . esc_html__('or', 'content-ai-summary') . ' 
              <a href="https://console.cloud.google.com/apis/credentials" target="_blank">Google Cloud Console</a>.</p>';
    }

    public function post_types_field() {
        $selected = get_option('contaisu_post_types', ['post']);
        $post_types = get_post_types([
            'public' => true,
            'show_ui' => true
        ], 'objects');

        echo '<fieldset>';
        foreach ($post_types as $post_type) {
            $checked = in_array($post_type->name, $selected) ? 'checked' : '';
            echo sprintf(
                '<label><input type="checkbox" name="contaisu_post_types[]" value="%s" %s> %s</label><br>',
                esc_attr($post_type->name),
                esc_attr($checked),
                esc_html($post_type->label)
            );
        }
        echo '</fieldset>';
    }

    public function enqueue_assets($hook) {
        if ($hook === 'settings_page_ai-news-summary') {
            wp_enqueue_style(
                'contaisu-summary-admin',
                CONTAISU_PLUGIN_URL . 'admin/css/admin.css',
                [],
                CONTAISU_PLUGIN_VERSION
            );
        }
    }

    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('YoungInnovations Gemini Settings', 'content-ai-summary'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('contaisu-summary_group');
                do_settings_sections('contaisu-summary');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}

