<?php
/**
 * Plugin Name: Do Contact Form
 * Plugin URI:  <localhost><wordpress>
 * Description: Simple Contact Us form plugin
 * Version:     18 Dec, 2025
 * Author:      Dinesh
 */

if (!defined('ABSPATH')) {
    exit;
}

// Load required classes
require_once plugin_dir_path(__FILE__) . 'includes/db.php';
require_once plugin_dir_path(__FILE__) . 'includes/form-handler.php';
require_once plugin_dir_path(__FILE__) . 'includes/admin-page.php';

/**
 * DoContact Plugin Main Class
 */
class DoContact {

    /**
     * Constructor - Initialize hooks
     */
    public function __construct() {
        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_shortcode('docontact_form', [$this, 'render_form']);
        add_shortcode('docontact_thankyou', [$this, 'render_thankyou']);
        
        // Initialize form handler for AJAX
        new DoContactFormHandler();
        
        // Initialize admin interface
        if (is_admin()) {
            new DoContactAdmin();
        }
    }

    /**
     * Plugin activation hook
     */
    public function activate() {
        DoContactDatabase::create_table();
    }

    /**
     * Plugin deactivation hook
     */
    public function deactivate() {
        // Drop submissions table
        if (class_exists('DoContactDatabase')) {
            DoContactDatabase::drop_table();
        }

        // Remove stored options
        $options_to_remove = [
            'docontact_services',
            'docontact_form_header',
            'docontact_form_subheader',
            'docontact_thankyou_title',
            'docontact_thankyou_message'
        ];
        
        foreach ($options_to_remove as $option) {
            if (get_option($option) !== false) {
                delete_option($option);
            }
        }
    }

    /**
     * Enqueue frontend CSS and JS
     */
    public function enqueue_assets() {
        wp_enqueue_style('docontact-style', plugin_dir_url(__FILE__) . 'assets/css/style.css');
        wp_enqueue_script('docontact-script', plugin_dir_url(__FILE__) . 'assets/js/form-handler.js', ['jquery'], '1.0.0', true);
        wp_localize_script('docontact-script', 'doContactAjax', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('docontact_nonce')
        ]);
    }

    /**
     * Render contact form shortcode
     */
    public function render_form() {
        ob_start();
        // Debug marker to help diagnose rendering issues
        echo "<!-- DoContact: render_form called -->\n";

        // Check if this is a thank you page
        if (isset($_GET['thankyou']) && $_GET['thankyou'] == '1') {
            $template = plugin_dir_path(__FILE__) . 'templates/thank-you.php';
        } else {
            $template = plugin_dir_path(__FILE__) . 'templates/form-html.php';
        }

        if (file_exists($template)) {
            include $template;
        } else {
            echo "<!-- DoContact: template not found: " . esc_html($template) . " -->";
        }

        return ob_get_clean();
    }

    /**
     * Render thank you page shortcode
     */
    public function render_thankyou() {
        ob_start();
        $template = plugin_dir_path(__FILE__) . 'templates/thank-you.php';
        if (file_exists($template)) {
            include $template;
        } else {
            echo "<!-- DoContact: template not found: " . esc_html($template) . " -->";
        }

        return ob_get_clean();
    }
}

// Initialize plugin
new DoContact();
