<?php
/**
 * Warn-E-Mail an Kunden.
 *
 * @package WCIUN
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WCIUN_Email_Customer_Warning', false ) && class_exists( 'WC_Email' ) ) :

	/**
	 * Eigene WooCommerce-E-Mail: erscheint unter WooCommerce → Einstellungen → E-Mails und nutzt Kopf, Fuß,
	 * Farben und Schrift des Shops. Rein transaktional: keine Werbung, kein Passwort, kein Login-Token.
	 *
	 * Betreff, Überschrift, Mailtext und Zusatztext lassen sich in den E-Mail-Einstellungen ändern.
	 */
	class WCIUN_Email_Customer_Warning extends WC_Email {

		/** Höchste Länge des Mailtexts in Zeichen. */
		const BODY_MAX_LENGTH = 5000;

		/** @var string Benutzername des Empfängers. */
		public $user_login = '';

		/** @var string Wenn gesetzt, geht die Mail an diese Adresse statt an den Kunden (Testmodus). */
		protected $override_to = '';

		/** @var string Echte Adresse des Kunden, nur für den Testbetreff. */
		protected $real_to = '';

		/** @var array Daten für die Vorlage. */
		protected $data = array();

		public function __construct() {
			$this->id             = 'wciun_customer_warning';
			$this->customer_email = true;
			$this->title          = __( 'Inaktives Konto: Warnung an Kunden', 'wciun' );
			$this->description    = __( 'Wird Kunden etwa vier Wochen vor der möglichen automatischen Löschung ihres inaktiven Kontos geschickt. Der Versand wird über Einstellungen → Inaktive Konten gesteuert.', 'wciun' );
			$this->template_base  = WCIUN_DIR . 'templates/';
			$this->template_html  = 'emails/customer-inactive-warning.php';
			$this->template_plain = 'emails/plain/customer-inactive-warning.php';
			$this->email_group    = 'accounts';

			// Platzhalter für Betreff und Überschrift (WooCommerce ergänzt {site_title}, {site_address}, {site_url}).
			$this->placeholders = array(
				'{customer_name}'          => '',
				'{username}'               => '',
				'{last_active_date}'       => '',
				'{earliest_deletion_date}' => '',
				'{login_url}'              => '',
			);

			parent::__construct();
		}

		public function get_default_subject() {
			return __( 'Ihr Kundenkonto bei {site_title}: bitte einmal anmelden, wenn Sie es behalten möchten', 'wciun' );
		}

		public function get_default_heading() {
			return __( 'Ihr Kundenkonto wird bald entfernt', 'wciun' );
		}

		public function get_default_additional_content() {
			return '';
		}

		/**
		 * Standardtext des Mailtexts. Absätze sind durch Leerzeilen getrennt.
		 *
		 * @return string
		 */
		public static function default_body_text() {
			return implode(
				"\n\n",
				array(
					__( 'Hallo {customer_name},', 'wciun' ),
					__( 'Sie haben sich seit dem {last_active_date} nicht mehr in Ihrem Kundenkonto bei {site_title} angemeldet. Wir entfernen Kundenkonten, die längere Zeit nicht genutzt werden. Ihr Konto (Benutzername: {username}) kann deshalb frühestens ab dem {earliest_deletion_date} entfernt werden. Der genaue Zeitpunkt hängt von unseren automatischen Abläufen ab und kann einige Tage später liegen.', 'wciun' ),
					__( 'Sie möchten Ihr Konto behalten? Dann melden Sie sich bis dahin einfach einmal an. Damit gilt Ihr Konto wieder als aktiv, und die Frist beginnt neu. Auch ein Besuch im Shop, bei dem Sie bereits angemeldet sind, zählt.', 'wciun' ),
					'{login_link}',
					__( 'Wenn Sie nichts tun, wird Ihr Konto entfernt. Ihre bisherigen Bestellungen bleiben bei uns gespeichert, sind dann aber nicht mehr mit einem Kundenkonto verbunden.', 'wciun' ),
					__( 'Bei Fragen schreiben Sie uns gern an {contact_email}.', 'wciun' ),
				)
			);
		}

		/**
		 * Platzhalter, die im Mailtext erlaubt sind.
		 *
		 * @return string[]
		 */
		public static function body_tokens() {
			return array(
				'{customer_name}',
				'{username}',
				'{last_active_date}',
				'{earliest_deletion_date}',
				'{login_link}',
				'{login_url}',
				'{contact_email}',
				'{site_title}',
				'{site_address}',
			);
		}

		/**
		 * Der eingestellte Mailtext, bei leerem Feld der Standardtext.
		 *
		 * @return string
		 */
		public function get_body_text() {
			$text = trim( (string) $this->get_option( 'body_text' ) );
			return '' === $text ? self::default_body_text() : $text;
		}

		/**
		 * Zusätzliche Felder in den E-Mail-Einstellungen: Mailtext nach der Überschrift.
		 */
		public function init_form_fields() {
			parent::init_form_fields();

			$tokens = '<code>' . implode( '</code>, <code>', array_map( 'esc_html', self::body_tokens() ) ) . '</code>';
			$field  = array(
				'title'       => __( 'Mailtext', 'wciun' ),
				'type'        => 'textarea',
				'css'         => 'width:400px; height: 320px;',
				'placeholder' => self::default_body_text(),
				'default'     => '',
				'description' =>
					/* translators: %s: HTML-Tag als Text */
					sprintf( __( 'Haupttext der E-Mail. Absätze werden durch eine Leerzeile getrennt, einfache Auszeichnungen wie %s sind erlaubt. Leer lassen für den Standardtext.', 'wciun' ), '<code>' . esc_html( '<strong>' ) . '</code>' )
					. ' ' .
					/* translators: %s: Liste der Platzhalter */
					sprintf( __( 'Verfügbare Platzhalter: %s', 'wciun' ), $tokens )
					. ' ' .
					__( 'Der Anmelde-Link {login_link} wird immer angezeigt: Fehlt er im Text, wird er am Ende angehängt.', 'wciun' ),
			);

			$fields = array();
			foreach ( $this->form_fields as $key => $definition ) {
				$fields[ $key ] = $definition;
				if ( 'heading' === $key ) {
					$fields['body_text'] = $field;
				}
			}
			if ( ! isset( $fields['body_text'] ) ) {
				$fields['body_text'] = $field;
			}
			$this->form_fields = $fields;
		}

		/**
		 * Bereinigt den Mailtext beim Speichern: nur erlaubtes HTML, begrenzte Länge.
		 *
		 * @param string $key   Feldschlüssel.
		 * @param mixed  $value Eingabe.
		 * @return string
		 */
		public function validate_body_text_field( $key, $value ) {
			$value = is_null( $value ) ? '' : trim( stripslashes( (string) $value ) );
			$value = wp_kses_post( $value );
			return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, self::BODY_MAX_LENGTH ) : substr( $value, 0, self::BODY_MAX_LENGTH );
		}

		public function get_subject() {
			$subject = parent::get_subject();
			if ( $this->override_to ) {
				$subject = '[TEST für ' . $this->real_to . '] ' . $subject;
			}
			return $subject;
		}

		/**
		 * Verschickt die Warnung. Die Rückgabe sagt nur, ob der Mailserver die Nachricht angenommen hat,
		 * nicht, ob sie zugestellt wurde.
		 *
		 * @param int    $user_id     Benutzer.
		 * @param int    $last_active Letzte Aktivität (Unix-Zeit).
		 * @param int    $earliest    Frühester Löschzeitpunkt (Unix-Zeit).
		 * @param string $override_to Testadresse oder leer.
		 * @return bool
		 */
		public function trigger( $user_id, $last_active = 0, $earliest = 0, $override_to = '' ) {
			$user = get_userdata( (int) $user_id );
			if ( ! $user || ! is_email( $user->user_email ) ) {
				return false;
			}
			$this->setup_locale();

			$this->object      = $user;
			$this->user_login  = $user->user_login;
			$this->real_to     = $user->user_email;
			$this->override_to = $override_to && is_email( $override_to ) ? $override_to : '';
			$this->recipient   = $this->override_to ? $this->override_to : $user->user_email;

			$name = '';
			if ( class_exists( 'WC_Customer' ) ) {
				$name = (string) ( new WC_Customer( $user->ID ) )->get_billing_first_name();
			}
			if ( '' === $name ) {
				$name = (string) $user->first_name;
			}
			if ( '' === $name && false === strpos( (string) $user->display_name, '@' ) ) {
				$name = (string) $user->display_name;
			}
			if ( '' === $name ) {
				$name = __( 'Kundin, Kunde', 'wciun' );
			}

			// Der Text ist deutsch, daher ein festes, in jeder Sprache eindeutiges Datumsformat (änderbar per Filter).
			$date_format = (string) apply_filters( 'wciun_date_format', 'd.m.Y' );
			$contact     = $this->get_reply_to_enabled() && is_email( $this->get_reply_to_address() ) ? $this->get_reply_to_address() : $this->get_from_address();
			if ( ! is_email( $contact ) ) {
				$contact = (string) get_option( 'admin_email' );
			}

			$this->data = array(
				'customer_name'    => $name,
				'username'         => $user->user_login,
				'last_active_date' => wp_date( $date_format, (int) $last_active ),
				'earliest_date'    => wp_date( $date_format, (int) $earliest ),
				'login_url'        => wc_get_page_permalink( 'myaccount' ),
				'contact_email'    => $contact,
			);

			$this->placeholders['{customer_name}']          = $this->data['customer_name'];
			$this->placeholders['{username}']               = $this->data['username'];
			$this->placeholders['{last_active_date}']       = $this->data['last_active_date'];
			$this->placeholders['{earliest_deletion_date}'] = $this->data['earliest_date'];
			$this->placeholders['{login_url}']              = $this->data['login_url'];

			$sent = false;
			if ( $this->is_enabled() && $this->get_recipient() ) {
				$sent = (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
			}
			$this->restore_locale();
			return $sent;
		}

		/**
		 * Beispieldaten für die Vorschau in den E-Mail-Einstellungen, wenn keine echte Mail vorbereitet ist.
		 *
		 * @return array
		 */
		protected function preview_data() {
			$date_format = (string) apply_filters( 'wciun_date_format', 'd.m.Y' );
			$contact     = $this->get_reply_to_enabled() && is_email( $this->get_reply_to_address() ) ? $this->get_reply_to_address() : $this->get_from_address();
			return array(
				'customer_name'    => 'Maria',
				'username'         => 'maria.muster',
				'last_active_date' => wp_date( $date_format, strtotime( '-35 months' ) ),
				'earliest_date'    => wp_date( $date_format, strtotime( '+28 days' ) ),
				'login_url'        => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' ),
				'contact_email'    => is_email( $contact ) ? $contact : (string) get_option( 'admin_email' ),
			);
		}

		/**
		 * Werte der aktuellen Mail, ohne vorbereitete Mail die Beispieldaten der Vorschau.
		 *
		 * @return array
		 */
		protected function current_data() {
			return ! empty( $this->data['customer_name'] ) ? $this->data : $this->preview_data();
		}

		/**
		 * Mailtext als HTML. Werte aus Kundendaten werden maskiert, der fertige Text läuft durch wp_kses_post.
		 *
		 * @param string|null $text Text oder null für den eingestellten.
		 * @param array|null  $data Werte oder null für die der aktuellen Mail.
		 * @return string
		 */
		public function render_body_html( $text = null, $data = null ) {
			$text = null === $text ? $this->get_body_text() : (string) $text;
			$data = null === $data ? $this->current_data() : (array) $data;
			if ( false === strpos( $text, '{login_link}' ) && false === strpos( $text, '{login_url}' ) ) {
				$text .= "\n\n{login_link}"; // Der Anmelde-Link darf nie fehlen.
			}
			$map = array(
				'{customer_name}'          => esc_html( $data['customer_name'] ?? '' ),
				'{username}'               => esc_html( $data['username'] ?? '' ),
				'{last_active_date}'       => esc_html( $data['last_active_date'] ?? '' ),
				'{earliest_deletion_date}' => esc_html( $data['earliest_date'] ?? '' ),
				'{login_url}'              => esc_url( $data['login_url'] ?? '' ),
				'{login_link}'             => '<a class="link" href="' . esc_url( $data['login_url'] ?? '' ) . '">' . esc_html__( 'Zur Anmeldung', 'wciun' ) . '</a>',
				'{contact_email}'          => '<a class="link" href="' . esc_url( 'mailto:' . ( $data['contact_email'] ?? '' ) ) . '">' . esc_html( $data['contact_email'] ?? '' ) . '</a>',
				'{site_title}'             => esc_html( $this->get_blogname() ),
				'{site_address}'           => esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
			);
			return wp_kses_post( wpautop( wptexturize( strtr( $text, $map ) ) ) );
		}

		/**
		 * Mailtext als reiner Text.
		 *
		 * @param string|null $text Text oder null für den eingestellten.
		 * @param array|null  $data Werte oder null für die der aktuellen Mail.
		 * @return string
		 */
		public function render_body_plain( $text = null, $data = null ) {
			$text = null === $text ? $this->get_body_text() : (string) $text;
			$data = null === $data ? $this->current_data() : (array) $data;
			if ( false === strpos( $text, '{login_link}' ) && false === strpos( $text, '{login_url}' ) ) {
				$text .= "\n\n{login_link}";
			}
			$login = (string) ( $data['login_url'] ?? '' );
			$map   = array(
				'{customer_name}'          => (string) ( $data['customer_name'] ?? '' ),
				'{username}'               => (string) ( $data['username'] ?? '' ),
				'{last_active_date}'       => (string) ( $data['last_active_date'] ?? '' ),
				'{earliest_deletion_date}' => (string) ( $data['earliest_date'] ?? '' ),
				'{login_url}'              => $login,
				'{login_link}'             => __( 'Zur Anmeldung:', 'wciun' ) . ' ' . $login,
				'{contact_email}'          => (string) ( $data['contact_email'] ?? '' ),
				'{site_title}'             => $this->get_blogname(),
				'{site_address}'           => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
			);
			// Absätze behalten, Auszeichnungen entfernen.
			$plain = wp_strip_all_tags( strtr( $text, $map ) );
			return trim( preg_replace( "/\n{3,}/", "\n\n", str_replace( "\r\n", "\n", $plain ) ) );
		}

		/**
		 * Warnt beim Speichern der E-Mail-Einstellungen vor unbekannten Platzhaltern und fehlenden Angaben.
		 *
		 * @return bool
		 */
		public function process_admin_options() {
			$result = parent::process_admin_options();
			$known  = array_merge( array_keys( $this->placeholders ), self::body_tokens(), array( '{site_title}', '{site_address}', '{site_url}' ) );
			foreach ( array( 'subject', 'heading', 'body_text', 'additional_content' ) as $field ) {
				$value = (string) $this->get_option( $field );
				if ( preg_match_all( '/\{[a-z_]+\}/i', $value, $m ) ) {
					foreach ( array_unique( $m[0] ) as $token ) {
						if ( ! in_array( $token, $known, true ) ) {
							WC_Admin_Settings::add_error(
								sprintf(
									/* translators: 1: Platzhalter, 2: erlaubte Platzhalter */
									__( 'Unbekannter Platzhalter %1$s. Er wird unverändert in die E-Mail geschrieben. Erlaubt sind: %2$s', 'wciun' ),
									esc_html( $token ),
									esc_html( implode( ', ', array_unique( $known ) ) )
								)
							);
						}
					}
				}
			}
			$body = trim( (string) $this->get_option( 'body_text' ) );
			if ( '' !== $body ) {
				if ( false === strpos( $body, '{earliest_deletion_date}' ) ) {
					WC_Admin_Settings::add_error( __( 'Der Mailtext nennt kein Löschdatum ({earliest_deletion_date}). Kunden erfahren dann nicht, bis wann sie sich anmelden sollten.', 'wciun' ) );
				}
				if ( false === strpos( $body, '{login_link}' ) && false === strpos( $body, '{login_url}' ) ) {
					WC_Admin_Settings::add_message( __( 'Der Mailtext enthält keinen Anmelde-Link. Er wird automatisch am Ende der E-Mail angehängt.', 'wciun' ) );
				}
			}
			return $result;
		}

		protected function template_args() {
			return array(
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'data'               => $this->data,
				'body'               => $this->render_body_html(),
				'blogname'           => $this->get_blogname(),
				'sent_to_admin'      => false,
				'email'              => $this,
			);
		}

		public function get_content_html() {
			return wc_get_template_html( $this->template_html, $this->template_args() + array( 'plain_text' => false ), '', $this->template_base );
		}

		public function get_content_plain() {
			$args         = $this->template_args();
			$args['body'] = $this->render_body_plain();
			return wc_get_template_html( $this->template_plain, $args + array( 'plain_text' => true ), '', $this->template_base );
		}
	}

endif;

return new WCIUN_Email_Customer_Warning();
