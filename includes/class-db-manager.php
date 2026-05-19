<?php
/**
 * DB Manager for WP Smart Lead Form
 *
 * Contains database installation routines. No business logic here — installer is a placeholder.
 */

defined( 'ABSPATH' ) || exit;

class WPSLF_DB_Manager {
    /**
     * Create or update the plugin database table for storing leads.
     *
     * Table name: {prefix}smart_leads
     * Columns:
     *  - id (BIGINT) primary key
     *  - name (VARCHAR)
     *  - email (VARCHAR)
     *  - phone (VARCHAR) nullable
     *  - message (TEXT)
     *  - source_page (TEXT) URL where form was submitted
     *  - submitted_at (DATETIME)
     *  - status (ENUM 'new','read') default 'new'
     *
     * Uses dbDelta() for safe installs and upgrades.
     */
    public static function install() {
        global $wpdb;

        $table_name = $wpdb->prefix . 'smart_leads';
        $charset_collate = $wpdb->get_charset_collate();

        // SQL must be formatted exactly for dbDelta to work correctly.
        $sql = "CREATE TABLE $table_name (\n" .
            "  id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,\n" .
            "  name VARCHAR(191) NOT NULL,\n" .
            "  email VARCHAR(191) NOT NULL,\n" .
            "  phone VARCHAR(50) DEFAULT NULL,\n" .
            "  message TEXT NOT NULL,\n" .
            "  source_page TEXT NOT NULL,\n" .
            "  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
            "  status ENUM('new','read') NOT NULL DEFAULT 'new',\n" .
            "  PRIMARY KEY  (id)\n" .
            ") $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Retrieve paginated leads.
     *
     * @param int $per_page Number of records per page.
     * @param int $offset Offset (number of records to skip).
     * @return array List of lead objects.
     */
    public static function get_all_leads( $per_page = 20, $offset = 0 ) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'smart_leads';

        $query = $wpdb->prepare( "SELECT * FROM $table_name ORDER BY submitted_at DESC LIMIT %d, %d", (int) $offset, (int) $per_page );

        return $wpdb->get_results( $query );
    }

    /**
     * Return total number of leads.
     *
     * @return int
     */
    public static function get_lead_count() {
        global $wpdb;

        $table_name = $wpdb->prefix . 'smart_leads';

        // No user input here, safe to run directly.
        $count = $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );

        return (int) $count;
    }

    /**
     * Mark a single lead as read.
     *
     * @param int $id Lead ID.
     * @return bool True on success, false on failure.
     */
    public static function mark_as_read( $id ) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'smart_leads';

        $prepared = $wpdb->prepare( "UPDATE $table_name SET status = %s WHERE id = %d", 'read', (int) $id );

        return (bool) $wpdb->query( $prepared );
    }

    /**
     * Delete a lead by ID.
     *
     * @param int $id Lead ID.
     * @return bool True on success, false on failure.
     */
    public static function delete_lead( $id ) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'smart_leads';

        $prepared = $wpdb->prepare( "DELETE FROM $table_name WHERE id = %d", (int) $id );

        return (bool) $wpdb->query( $prepared );
    }
}
