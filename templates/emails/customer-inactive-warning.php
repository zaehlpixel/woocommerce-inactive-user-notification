<?php
/**
 * E-Mail an Kunden: Warnung vor Löschung eines inaktiven Kontos (HTML).
 *
 * Den Mailtext ändern Sie unter WooCommerce → Einstellungen → E-Mails → Inaktives Konto: Warnung an Kunden.
 * Diese Vorlage kann im Theme überschrieben werden: yourtheme/woocommerce/emails/customer-inactive-warning.php
 *
 * @package WCIUN\Templates\Emails
 * @version 0.2.0
 *
 * @var string   $email_heading      Überschrift.
 * @var string   $additional_content Zusatztext aus den E-Mail-Einstellungen.
 * @var string   $body               Fertiger Mailtext als HTML (bereits maskiert und bereinigt).
 * @var array    $data               Werte: customer_name, username, last_active_date, earliest_date, login_url, contact_email.
 * @var string   $blogname           Name des Shops.
 * @var WC_Email $email              E-Mail-Objekt.
 */

use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined( 'ABSPATH' ) || exit;

$email_improvements_enabled = FeaturesUtil::feature_is_enabled( 'email_improvements' );

do_action( 'woocommerce_email_header', $email_heading, $email );

echo $email_improvements_enabled ? '<div class="email-introduction">' : '';

echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wird in render_body_html() maskiert und mit wp_kses_post bereinigt.

echo $email_improvements_enabled ? '</div>' : '';

if ( $additional_content ) {
	echo $email_improvements_enabled ? '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="email-additional-content email-additional-content-aligned">' : '';
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
	echo $email_improvements_enabled ? '</td></tr></table>' : '';
}

do_action( 'woocommerce_email_footer', $email );
