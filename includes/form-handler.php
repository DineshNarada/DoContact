<?php

if (!defined('ABSPATH')) exit;

/**
 * DoContact Form Handler Class
 */
class DoContactFormHandler {

    /**
     * Constructor - Register AJAX handlers
     */
    public function __construct() {
        add_action('wp_ajax_nopriv_docontact_submit', [$this, 'handle_form_submission']);
        add_action('wp_ajax_docontact_submit', [$this, 'handle_form_submission']);
    }

    /**
     * Handle form submission via AJAX
     */
    public function handle_form_submission() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'docontact_nonce')) {
            wp_send_json_error(['message' => 'Security check failed']);
        }

        // Prepare and sanitize input
        $data = [
            'first_name' => isset($_POST['first_name']) ? sanitize_text_field($_POST['first_name']) : '',
            'last_name' => isset($_POST['last_name']) ? sanitize_text_field($_POST['last_name']) : '',
            'email' => isset($_POST['email']) ? sanitize_email($_POST['email']) : '',
            'phone' => isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '',
            'service' => isset($_POST['service']) ? sanitize_text_field($_POST['service']) : '',
            'message' => isset($_POST['message']) ? sanitize_textarea_field($_POST['message']) : '',
        ];

        // Validate sanitized data
        $validation = $this->validate_form($data);
        if (!$validation['valid']) {
            wp_send_json_error(['message' => $validation['message']]);
        }

        // Enforce maximum length on server side as a safety net (do NOT trim here so spaces/dots count)
        if (isset($data['message'])) {
            $data['message'] = mb_substr($data['message'], 0, 600);
        }

        // Insert into database
        $result = DoContactDatabase::insert_submission($data);

        if ($result) {
            $thankyou_url = add_query_arg(['thankyou' => '1', 'submission_id' => $result], wp_get_referer());
            wp_send_json_success([
                'message' => 'Thank you for contacting us! We will get back to you shortly.',
                'redirect' => $thankyou_url,
                'submission_id' => $result
            ]);
        } else {
            wp_send_json_error(['message' => 'An error occurred while processing your request. Please try again.']);
        }
    }

    /**
     * Validate form data
     *
     * @param array $data Form data
     * @return array Validation result with 'valid' and 'message' keys
     */
    private function validate_form($data) {
        // Check required fields
        if (empty($data['first_name'])) {
            return ['valid' => false, 'message' => 'First name is required'];
        }

        if (empty($data['email'])) {
            return ['valid' => false, 'message' => 'Email is required'];
        }

        if (empty($data['phone'])) {
            return ['valid' => false, 'message' => 'Phone number is required'];
        }

        // Validate email format
        if (!is_email($data['email'])) {
            return ['valid' => false, 'message' => 'Please enter a valid email address'];
        }

        // Validate phone number (allow digits, spaces, hyphens, plus, parentheses)
        $phone = preg_replace('/[^0-9+\-\s\(\)]/', '', $data['phone']);
        if (strlen($phone) < 7) {
            return ['valid' => false, 'message' => 'Please enter a valid phone number'];
        }

        // Message length validation removed — UI limits input to 600 characters

        return ['valid' => true, 'message' => ''];
    }
}
