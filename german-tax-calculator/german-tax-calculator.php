<?php
/**
 * Plugin Name: German Tax Calculator
 * Plugin URI: https://example.com/german-tax-calculator
 * Description: A comprehensive German income tax and social security calculator with admin-configurable tax year settings.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: german-tax-calculator
 * Domain Path: /languages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('GTC_VERSION', '1.0.0');
define('GTC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GTC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('GTC_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main plugin class
 */
class German_Tax_Calculator {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Get single instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Load required files
     */
    private function load_dependencies() {
        require_once GTC_PLUGIN_DIR . 'includes/class-gtc-database.php';
        require_once GTC_PLUGIN_DIR . 'includes/class-gtc-calculator.php';
        require_once GTC_PLUGIN_DIR . 'includes/class-gtc-shortcode.php';

        if (is_admin()) {
            require_once GTC_PLUGIN_DIR . 'admin/class-gtc-admin.php';
        }
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));

        // Initialize shortcode
        GTC_Shortcode::get_instance();

        // Initialize admin
        if (is_admin()) {
            GTC_Admin::get_instance();
        }
    }

    /**
     * Load plugin textdomain
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'german-tax-calculator',
            false,
            dirname(GTC_PLUGIN_BASENAME) . '/languages'
        );
    }

    /**
     * Enqueue public assets
     */
    public function enqueue_public_assets() {
        wp_register_style(
            'gtc-calculator-style',
            GTC_PLUGIN_URL . 'public/css/calculator.css',
            array(),
            GTC_VERSION
        );

        wp_register_script(
            'gtc-calculator-script',
            GTC_PLUGIN_URL . 'public/js/calculator.js',
            array('jquery'),
            GTC_VERSION,
            true
        );

        wp_localize_script('gtc-calculator-script', 'gtcData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('gtc_calculate_nonce'),
            'currency' => '€',
            'strings' => array(
                'calculating' => __('Calculating...', 'german-tax-calculator'),
                'error' => __('An error occurred. Please try again.', 'german-tax-calculator'),
            )
        ));
    }

    /**
     * Plugin activation
     */
    public static function activate() {
        require_once GTC_PLUGIN_DIR . 'includes/class-gtc-database.php';
        GTC_Database::create_tables();
        GTC_Database::insert_default_data();
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public static function deactivate() {
        flush_rewrite_rules();
    }

    /**
     * Plugin uninstall
     */
    public static function uninstall() {
        require_once GTC_PLUGIN_DIR . 'includes/class-gtc-database.php';
        GTC_Database::drop_tables();
        delete_option('gtc_settings');
    }
}

// Activation/Deactivation hooks
register_activation_hook(__FILE__, array('German_Tax_Calculator', 'activate'));
register_deactivation_hook(__FILE__, array('German_Tax_Calculator', 'deactivate'));

// Initialize plugin
function gtc_init() {
    return German_Tax_Calculator::get_instance();
}
add_action('plugins_loaded', 'gtc_init', 5);
