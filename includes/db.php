<?php

if (!defined('ABSPATH')) exit;

/**
 * DoContact Database Class
 */
class DoContactDatabase {

    const TABLE_NAME = 'docontact_submissions';

    /**
     * Create database table on plugin activation
     */
    public static function create_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100),
            email VARCHAR(100) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            service VARCHAR(100),
            message LONGTEXT,
            submission_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            status VARCHAR(20) DEFAULT 'new',
            KEY email (email),
            KEY submission_date (submission_date)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    /**
     * Drop the plugin table (used on deactivation/uninstall if desired)
     */
    public static function drop_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;
        $wpdb->query("DROP TABLE IF EXISTS {$table_name}");
    }

    /**
     * Insert a new submission
     *
     * @param array $data Submission data
     * @return int|false Insertion ID or false on error
     */
    public static function insert_submission($data) {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;

        $insert_data = [
            'first_name' => sanitize_text_field($data['first_name']),
            'last_name' => sanitize_text_field($data['last_name']),
            'email' => sanitize_email($data['email']),
            'phone' => sanitize_text_field($data['phone']),
            'service' => sanitize_text_field($data['service']),
            'message' => sanitize_textarea_field($data['message']),
        ];

        $format = ['%s', '%s', '%s', '%s', '%s', '%s'];

        $result = $wpdb->insert($table_name, $insert_data, $format);

        return $result !== false ? $wpdb->insert_id : false;
    }

    /**
     * Get all submissions
     *
     * @param int $limit Limit results
     * @param int $offset Offset for pagination
     * @param string $search_email Search by email (optional)
     * @param string $search_phone Search by phone (optional)
     * @return array Array of submissions
     */
    public static function get_submissions($limit = 50, $offset = 0, $search_email = '', $search_phone = '') {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;

        $where_clauses = [];
        $prepare_values = [];

        if (!empty($search_email)) {
            $where_clauses[] = "email LIKE %s";
            $prepare_values[] = '%' . $wpdb->esc_like($search_email) . '%';
        }

        if (!empty($search_phone)) {
            $where_clauses[] = "phone LIKE %s";
            $prepare_values[] = '%' . $wpdb->esc_like($search_phone) . '%';
        }

        $where_sql = '';
        if (!empty($where_clauses)) {
            $where_sql = ' WHERE ' . implode(' AND ', $where_clauses);
        }

        $query = $wpdb->prepare(
            "SELECT * FROM {$table_name}{$where_sql} ORDER BY submission_date DESC LIMIT %d OFFSET %d",
            array_merge($prepare_values, [$limit, $offset])
        );

        return $wpdb->get_results($query);
    }

    /**
     * Get submission by ID
     *
     * @param int $id Submission ID
     * @return object|null Submission object or null
     */
    public static function get_submission($id) {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;

        $query = $wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE id = %d",
            $id
        );

        return $wpdb->get_row($query);
    }

    /**
     * Get total submissions count
     *
     * @param string $search_email Search by email (optional)
     * @param string $search_phone Search by phone (optional)
     * @return int Total count
     */
    public static function get_total_count($search_email = '', $search_phone = '') {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;

        $where_clauses = [];
        $prepare_values = [];

        if (!empty($search_email)) {
            $where_clauses[] = "email LIKE %s";
            $prepare_values[] = '%' . $wpdb->esc_like($search_email) . '%';
        }

        if (!empty($search_phone)) {
            $where_clauses[] = "phone LIKE %s";
            $prepare_values[] = '%' . $wpdb->esc_like($search_phone) . '%';
        }

        $where_sql = '';
        if (!empty($where_clauses)) {
            $where_sql = ' WHERE ' . implode(' AND ', $where_clauses);
        }

        $query = "SELECT COUNT(*) FROM {$table_name}{$where_sql}";
        if (!empty($prepare_values)) {
            $query = $wpdb->prepare($query, $prepare_values);
        }

        return (int)$wpdb->get_var($query);
    }

    /**
     * Update submission status
     *
     * @param int $id Submission ID
     * @param string $status New status
     * @return bool Success status
     */
    public static function update_status($id, $status) {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;

        $result = $wpdb->update(
            $table_name,
            ['status' => sanitize_text_field($status)],
            ['id' => $id],
            ['%s'],
            ['%d']
        );

        return $result !== false;
    }

    /**
     * Delete submission
     *
     * @param int $id Submission ID
     * @return bool Success status
     */
    public static function delete_submission($id) {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;

        $result = $wpdb->delete($table_name, ['id' => $id], ['%d']);
        return $result !== false;
    }
}
