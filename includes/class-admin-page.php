<?php
/**
 * Admin page for WP Smart Lead Form
 *
 * Provides a native-looking admin table for leads, actions, and a small settings section.
 */

defined( 'ABSPATH' ) || exit;

class WPSLF_Admin_Page {
    /**
     * Render the admin page.
     */
    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Handle settings save
        if ( isset( $_POST['wpslf_settings_submit'] ) && check_admin_referer( 'wpslf_admin_settings', 'wpslf_admin_nonce' ) ) {
            $webhook = isset( $_POST['wpslf_webhook_url'] ) ? esc_url_raw( wp_unslash( $_POST['wpslf_webhook_url'] ) ) : '';
            update_option( 'wpslf_webhook_url', $webhook );
            echo '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>';
        }

        // Handle actions: mark_read, delete
        if ( isset( $_GET['wpslf_action'] ) && isset( $_GET['id'] ) ) {
            $action = sanitize_key( wp_unslash( $_GET['wpslf_action'] ) );
            $id = absint( wp_unslash( $_GET['id'] ) );
            $nonce = isset( $_GET['_wpnonce'] ) ? wp_unslash( $_GET['_wpnonce'] ) : '';

            if ( $action && $id && wp_verify_nonce( $nonce, 'wpslf_action_' . $id ) ) {
                if ( 'mark_read' === $action ) {
                    if ( class_exists( 'WPSLF_DB_Manager' ) ) {
                        WPSLF_DB_Manager::mark_as_read( $id );
                        echo '<div class="notice notice-success is-dismissible"><p>Lead marked as read.</p></div>';
                    }
                } elseif ( 'delete' === $action ) {
                    if ( class_exists( 'WPSLF_DB_Manager' ) ) {
                        WPSLF_DB_Manager::delete_lead( $id );
                        echo '<div class="notice notice-success is-dismissible"><p>Lead deleted.</p></div>';
                    }
                }
            } else {
                echo '<div class="notice notice-error is-dismissible"><p>Action failed: invalid nonce or parameters.</p></div>';
            }
        }

        // Settings value
        $webhook_url = esc_url( get_option( 'wpslf_webhook_url', '' ) );

        // Pagination
        $per_page = 20;
        $paged = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
        $offset = ( $paged - 1 ) * $per_page;

        $leads = array();
        $total = 0;
        if ( class_exists( 'WPSLF_DB_Manager' ) ) {
            $leads = WPSLF_DB_Manager::get_all_leads( $per_page, $offset );
            $total = WPSLF_DB_Manager::get_lead_count();
        }

        $num_pages = ( $per_page > 0 ) ? ceil( $total / $per_page ) : 1;

        // Begin output
        echo '<div class="wrap">';
        echo '<h1>Lead Forms</h1>';

        // Settings box
        echo '<form method="post" class="wpslf-settings">';
        wp_nonce_field( 'wpslf_admin_settings', 'wpslf_admin_nonce' );
        echo '<h2>Settings</h2>';
        echo '<table class="form-table"><tr><th scope="row"><label for="wpslf_webhook_url">Webhook URL</label></th><td>';
        echo '<input name="wpslf_webhook_url" type="url" id="wpslf_webhook_url" value="' . esc_attr( $webhook_url ) . '" class="regular-text" />';
        echo '<p class="description">Optional. If set, each lead will also be POSTed to this URL as JSON.</p>';
        echo '</td></tr></table>';
        echo '<p><button type="submit" name="wpslf_settings_submit" class="button button-primary">Save Settings</button></p>';
        echo '</form>';

        // Leads table
        echo '<h2 class="wp-heading-inline">Leads</h2>';
        echo '<form method="post">';
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr>';
        echo '<th>Name</th><th>Email</th><th>Phone</th><th>Message</th><th>Source Page</th><th>Date</th><th>Status</th><th>Actions</th>';
        echo '</tr></thead>';
        echo '<tbody>';

        if ( ! empty( $leads ) ) {
            foreach ( $leads as $lead ) {
                $id = isset( $lead->id ) ? intval( $lead->id ) : 0;
                $name = isset( $lead->name ) ? esc_html( $lead->name ) : '';
                $email = isset( $lead->email ) ? esc_html( $lead->email ) : '';
                $phone = isset( $lead->phone ) ? esc_html( $lead->phone ) : '';
                $message = isset( $lead->message ) ? esc_html( wp_trim_words( $lead->message, 30 ) ) : '';
                $source = isset( $lead->source_page ) ? esc_url( $lead->source_page ) : '';
                $date = isset( $lead->submitted_at ) ? esc_html( $lead->submitted_at ) : '';
                $status = isset( $lead->status ) ? esc_html( $lead->status ) : '';

                $mark_nonce = wp_create_nonce( 'wpslf_action_' . $id );
                $mark_url = esc_url( add_query_arg( array( 'page' => 'wpslf-lead-forms', 'wpslf_action' => 'mark_read', 'id' => $id, '_wpnonce' => $mark_nonce ), admin_url( 'admin.php' ) ) );
                $del_nonce = wp_create_nonce( 'wpslf_action_' . $id );
                $del_url = esc_url( add_query_arg( array( 'page' => 'wpslf-lead-forms', 'wpslf_action' => 'delete', 'id' => $id, '_wpnonce' => $del_nonce ), admin_url( 'admin.php' ) ) );

                echo '<tr>';
                echo '<td>' . $name . '</td>';
                echo '<td><a href="mailto:' . $email . '">' . $email . '</a></td>';
                echo '<td>' . $phone . '</td>';
                echo '<td>' . $message . '</td>';
                echo '<td>' . ( $source ? '<a href="' . $source . '" target="_blank" rel="noopener">' . $source . '</a>' : '' ) . '</td>';
                echo '<td>' . $date . '</td>';
                echo '<td>' . $status . '</td>';
                echo '<td>';
                if ( 'new' === $status ) {
                    echo '<a href="' . $mark_url . '">Mark as Read</a> | ';
                }
                echo '<a href="' . $del_url . '" onclick="return confirm(\'Are you sure you want to delete this lead?\');">Delete</a>';
                echo '</td>';
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="8">No leads found.</td></tr>';
        }

        echo '</tbody>';
        echo '</table>';
        echo '</form>';

        // Pagination links
        if ( $num_pages > 1 ) {
            $base_url = remove_query_arg( 'paged' );
            echo '<div class="tablenav"><div class="tablenav-pages">';
            $current = $paged;
            $big = 999999999; // placeholder
            $page_links = paginate_links( array(
                'base' => esc_url_raw( add_query_arg( 'paged', '%#%' ) ),
                'format' => '?paged=%#%',
                'current' => $current,
                'total' => $num_pages,
                'prev_text' => '&laquo;',
                'next_text' => '&raquo;',
                'type' => 'list',
            ) );

            echo $page_links;
            echo '</div></div>';
        }

        echo '</div>'; // .wrap
    }
}
