<?php
/**
 * E-Mail an Kunden: Warnung vor Löschung eines inaktiven Kontos (Text).
 *
 * Den Mailtext ändern Sie unter WooCommerce → Einstellungen → E-Mails → Inaktives Konto: Warnung an Kunden.
 * Diese Vorlage kann im Theme überschrieben werden: yourtheme/woocommerce/emails/plain/customer-inactive-warning.php
 *
 * @package WCIUN\Templates\Emails\Plain
 * @version 0.2.0
 *
 * @var string   $email_heading
 * @var string   $additional_content
 * @var string   $body Fertiger Mailtext als reiner Text.
 * @var array    $data
 * @var string   $blogname
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) );
echo "\n=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

echo esc_html( $body ) . "\n\n";

echo "\n----------------------------------------\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) );
	echo "\n\n----------------------------------------\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
