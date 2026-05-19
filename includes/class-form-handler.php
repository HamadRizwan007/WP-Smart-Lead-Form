<?php
/**
 * Form handler for WP Smart Lead Form
 *
 * Provides form rendering and AJAX submission handling. Uses vanilla JS (fetch) on frontend.
 */

defined( 'ABSPATH' ) || exit;

class WPSLF_Form_Handler {
    /**
     * Render the lead capture form HTML.
     *
     * Includes:
     * - Name (required)
     * - Email (required)
     * - Phone (optional)
     * - Message (required)
     * - Honeypot field named "website" (hidden)
     * - WordPress nonce field for security
     *
     * The form is intended to be submitted via AJAX.
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML markup for the form.
     */
    public static function render_form( $atts = array() ) {
        $atts = shortcode_atts( array(
            'title' => 'Contact Us',
            'submit_text' => 'Send',
        ), $atts, 'smart_lead_form' );

        // Create a nonce for verifying the AJAX request.
        $nonce = wp_create_nonce( 'wpslf_submit' );

        ob_start();
        ?>
        <div class="wpslf-form">
            <h2><?php echo esc_html( $atts['title'] ); ?></h2>
            <form class="wpslf-lead-form" method="post" data-wpslf-nonce="<?php echo esc_attr( $nonce ); ?>" data-wpslf-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
                <?php // Honeypot field: hidden from users but visible to bots ?>
                <div style="display:none;" aria-hidden="true">
                    <label>Website (leave empty): <input type="text" name="website" /></label>
                </div>

                <p>
                    <label>Name (required)<br />
                        <input type="text" name="name" required />
                    </label>
                </p>

                <p>
                    <label>Email (required)<br />
                        <input type="email" name="email" required />
                    </label>
                </p>

                <p>
                    <label>Phone (optional)<br />
                        <input type="text" name="phone" />
                    </label>
                </p>

                <p>
                    <label>Message (required)<br />
                        <textarea name="message" required></textarea>
                    </label>
                </p>

                <?php // Standard WordPress nonce field (helps non-JS users as well) ?>
                <?php echo wp_nonce_field( 'wpslf_submit', 'wpslf_nonce', true, false ); // outputs hidden input ?>

                <?php // Source page will be filled by JS before submission ?>
                <input type="hidden" name="source_page" value="" />

                <p>
                    <button type="submit"><?php echo esc_html( $atts['submit_text'] ); ?></button>
                </p>

                <div class="wpslf-form-response" aria-live="polite"></div>
            </form>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Handle AJAX submission from the frontend form.
     *
     * Hook to both logged-in and non-logged-in AJAX actions:
     * - wp_ajax_wpslf_submit
     * - wp_ajax_nopriv_wpslf_submit
     *
     * This method verifies nonce, checks honeypot, sanitizes and validates inputs,
     * inserts into the DB, optionally posts to a webhook, and returns JSON response.
     */
    public static function handle_ajax_submission() {
        // Allow only POST requests
        if ( 'POST' !== strtoupper( $_SERVER['REQUEST_METHOD'] ) ) {
            wp_send_json_error( array( 'message' => 'Invalid request method.' ), 405 );
        }

        // Verify nonce safely without dying.
        $nonce_ok = false;
        if ( isset( $_POST['wpslf_nonce'] ) ) {
            $nonce_ok = wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpslf_nonce'] ) ), 'wpslf_submit' );
        }

        if ( ! $nonce_ok ) {
            wp_send_json_error( array( 'message' => 'Security check failed.' ), 403 );
        }

        // Honeypot check: bots will fill this; legitimate users won't.
        if ( ! empty( $_POST['website'] ) ) {
            wp_send_json_error( array( 'message' => 'Spam detected.' ), 400 );
        }

        // Sanitize inputs
        $name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
        $email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
        $phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : null;
        $message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
        $source_page = isset( $_POST['source_page'] ) ? esc_url_raw( wp_unslash( $_POST['source_page'] ) ) : '';

        // Basic validation
        if ( empty( $name ) || empty( $email ) || empty( $message ) ) {
            wp_send_json_error( array( 'message' => 'Please complete required fields.' ), 422 );
        }

        if ( ! is_email( $email ) ) {
            wp_send_json_error( array( 'message' => 'Please provide a valid email address.' ), 422 );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'smart_leads';

        $data = array(
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'message' => $message,
            'source_page' => $source_page,
            'submitted_at' => current_time( 'mysql', 1 ), // GMT time
            'status' => 'new',
        );

        $format = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' );

        $inserted = $wpdb->insert( $table_name, $data, $format );

        if ( false === $inserted ) {
            wp_send_json_error( array( 'message' => 'Failed to save lead.' ), 500 );
        }

        $lead_id = (int) $wpdb->insert_id;

        // Optionally send to webhook if configured in options
        $webhook = get_option( 'wpslf_webhook_url', '' );
        if ( $webhook ) {
            $body = array(
                'id' => $lead_id,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'message' => $message,
                'source_page' => $source_page,
                'submitted_at' => $data['submitted_at'],
            );

            wp_remote_post( $webhook, array(
                'timeout' => 5,
                'headers' => array( 'Content-Type' => 'application/json' ),
                'body' => wp_json_encode( $body ),
            ) );
        }

        wp_send_json_success( array( 'message' => 'Thank you, your lead has been received.', 'id' => $lead_id ) );
    }
}

// Hook AJAX handlers when the file is included.
add_action( 'wp_ajax_wpslf_submit', array( 'WPSLF_Form_Handler', 'handle_ajax_submission' ) );
add_action( 'wp_ajax_nopriv_wpslf_submit', array( 'WPSLF_Form_Handler', 'handle_ajax_submission' ) );
