<?php
/**
 * Plugin Name: Content AI Summary
 * Description: Automatic AI-powered post summaries using Gemini AI.
 * Version: 1.0.0
 * Author: Krishna GC
 * Text Domain: content-ai-summary
 * Requires at least: 5.0
 * Requires PHP: 7.0
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('CONTAISU_PLUGIN_VERSION', '1.0.0');
define('CONTAISU_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('CONTAISU_PLUGIN_URL', plugin_dir_url(__FILE__));

// Load core files
require_once CONTAISU_PLUGIN_PATH . 'includes/class-contaisu-core.php';
require_once CONTAISU_PLUGIN_PATH . 'includes/class-contaisu-admin.php';
require_once CONTAISU_PLUGIN_PATH . 'includes/class-contaisu-post.php';
require_once CONTAISU_PLUGIN_PATH . 'includes/class-contaisu-frontend.php';

class CONTAISU_Run_Plugin {
    public function __construct() {
        $this->init_components();
    }

    private function init_components() {
        new CONTAISU_Core();
        new CONTAISU_Admin();
        new CONTAISU_Post();
        new CONTAISU_Frontend();
    }
}

// Instantiate the main plugin class
 new CONTAISU_Run_Plugin();
