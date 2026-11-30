<?php
/**
 * Selbsttest der Löschsperre.
 *
 * Die Sperre hängt davon ab, dass WooCommerce inaktive Konten so auswählt und löscht wie im geprüften Code.
 * Statt einzelne WooCommerce-Versionen freizugeben, vergleicht der Test einen Fingerabdruck dieses Codes
 * (siehe WCIUN_Fingerprint). Updates, die den Code nicht ändern, bleiben dadurch ohne Meldung.
 *
 * @package WCIUN
 */

defined( 'ABSPATH' ) || exit;

final class WCIUN_Selftest {

	const OPTION    = 'wciun_selftest';
	const CONFIRMED = 'wciun_confirmed_fingerprints';

	/**
	 * Fingerabdrücke von geprüftem WooCommerce-Löschcode: fest eingebaute plus vom Administrator bestätigte.
	 *
	 * @return string[]
	 */
	public static function known_fingerprints() {
		$confirmed = get_option( self::CONFIRMED, array() );
		$all       = array_values( array_unique( array_merge( WCIUN_Fingerprint::KNOWN, is_array( $confirmed ) ? $confirmed : array() ) ) );
		return (array) apply_filters( 'wciun_known_fingerprints', $all );
	}

	/**
	 * Fingerabdruck des installierten WooCommerce-Löschcodes.
	 *
	 * @return string|null Null, wenn WooCommerce fehlt oder der Code nicht gefunden wird.
	 */
	public static function current_fingerprint() {
		if ( ! class_exists( 'WC_Privacy' ) ) {
			return null;
		}
		try {
			$file   = ( new ReflectionClass( 'WC_Privacy' ) )->getFileName();
			$source = $file ? file_get_contents( $file ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokale Datei.
			return false === $source ? null : WCIUN_Fingerprint::of_file( $source );
		} catch ( Throwable $e ) {
			return null;
		}
	}

	/**
	 * Ein Administrator bestätigt geänderten WooCommerce-Löschcode nach eigener Prüfung.
	 *
	 * @return bool
	 */
	public static function confirm_current_fingerprint() {
		$fp = self::current_fingerprint();
		if ( ! $fp ) {
			return false;
		}
		$confirmed   = get_option( self::CONFIRMED, array() );
		$confirmed   = is_array( $confirmed ) ? $confirmed : array();
		$confirmed[] = $fp;
		update_option( self::CONFIRMED, array_values( array_unique( $confirmed ) ), false );
		return true;
	}

	/**
	 * Führt den Test aus und speichert das Ergebnis.
	 *
	 * @return array
	 */
	public static function run() {
		$checks = array();
		$wc_ver = defined( 'WC_VERSION' ) ? WC_VERSION : '';

		$wc_ok    = class_exists( 'WooCommerce' ) && class_exists( 'WC_Privacy' ) && '' !== $wc_ver;
		$checks[] = array(
			'id'       => 'wc_loaded',
			'label'    => 'WooCommerce geladen',
			'ok'       => $wc_ok,
			'required' => true,
			'detail'   => $wc_ok ? 'Version ' . $wc_ver : 'WooCommerce oder WC_Privacy fehlt.',
		);

		$fp       = $wc_ok ? self::current_fingerprint() : null;
		$fp_ok    = $fp && in_array( $fp, self::known_fingerprints(), true );
		$short    = $fp ? substr( $fp, 0, 12 ) : '–';
		$checks[] = array(
			'id'       => 'wc_code',
			'label'    => 'Lösch-Code von WooCommerce wie geprüft',
			'ok'       => (bool) $fp_ok,
			'required' => true,
			'detail'   => $fp_ok
				? sprintf( 'Unverändert gegenüber dem geprüften Code (WooCommerce %s, Fingerabdruck %s).', $wc_ver, $short )
				: ( $fp
					? sprintf( 'Mit WooCommerce %s hat sich der Code geändert, mit dem WooCommerce inaktive Konten auswählt und löscht (Fingerabdruck %s). Bitte den Integrationstest mit dieser Version ausführen und den Code danach auf der Plugin-Seite bestätigen.', $wc_ver, $short )
					: 'Der Lösch-Code von WooCommerce wurde nicht gefunden.' ),
		);

		$src_ok     = false;
		$src_detail = 'Methode WC_Privacy::delete_inactive_accounts_query nicht gefunden.';
		if ( $wc_ok && method_exists( 'WC_Privacy', 'delete_inactive_accounts_query' ) ) {
			try {
				$ref    = new ReflectionMethod( 'WC_Privacy', 'delete_inactive_accounts_query' );
				$lines  = file( $ref->getFileName() );
				$code   = is_array( $lines ) ? implode( '', array_slice( $lines, $ref->getStartLine() - 1, $ref->getEndLine() - $ref->getStartLine() + 1 ) ) : '';
				$tokens = array( 'WP_User_Query', 'woocommerce_delete_inactive_account_roles', 'wc_last_active', 'wp_delete_user' );
				$miss   = array();
				foreach ( $tokens as $t ) {
					if ( false === strpos( $code, $t ) ) {
						$miss[] = $t;
					}
				}
				$src_ok     = empty( $miss ) && '' !== $code;
				$src_detail = $src_ok ? 'Auswahl per WP_User_Query über wc_last_active, Löschung per wp_delete_user.' : 'Die WooCommerce-Löschfunktion sieht anders aus. Es fehlt: ' . implode( ', ', $miss );
			} catch ( Throwable $e ) {
				$src_detail = 'Quelltext nicht lesbar: ' . $e->getMessage();
			}
		}
		$checks[] = array(
			'id'       => 'wc_source',
			'label'    => 'Löschfunktion von WooCommerce im erwarteten Aufbau',
			'ok'       => $src_ok,
			'required' => true,
			'detail'   => $src_detail,
		);

		$sql_ok = false;
		try {
			$sql    = WCIUN_Gate::probe_sql();
			$sql_ok = false !== strpos( $sql, WCIUN_Markers::RELEASE ) && false !== strpos( $sql, WCIUN_Markers::VALID_UNTIL ) && false !== strpos( $sql, WCIUN_Markers::ACTIVE_REF );
		} catch ( Throwable $e ) {
			$sql_ok = false;
		}
		$checks[] = array(
			'id'       => 'gate_sql',
			'label'    => 'Sperre hängt an einer Abfrage wie der von WooCommerce',
			'ok'       => $sql_ok,
			'required' => true,
			'detail'   => $sql_ok ? 'Die Bedingungen der Sperre sind in der Abfrage enthalten.' : 'Die Bedingungen der Sperre fehlen in der Abfrage.',
		);

		// as_next_scheduled_action() liefert true, solange die Aktion gerade läuft, sonst den Zeitstempel oder false.
		$next     = function_exists( 'as_next_scheduled_action' ) ? as_next_scheduled_action( WCIUN_Scanner::HOOK_DAILY ) : false;
		$checks[] = array(
			'id'       => 'scheduler',
			'label'    => 'Täglicher Lauf des Plugins geplant',
			'ok'       => false !== $next,
			'required' => true,
			'detail'   => self::next_run_text( $next, 'Keine geplante Aktion gefunden.' ),
		);

		$woo_next = function_exists( 'as_next_scheduled_action' ) ? as_next_scheduled_action( 'woocommerce_cleanup_personal_data' ) : false;
		$checks[] = array(
			'id'       => 'wc_cleanup',
			'label'    => 'WooCommerce-Bereinigung geplant (Information)',
			'ok'       => false !== $woo_next,
			'required' => false,
			'detail'   => self::next_run_text( $woo_next, 'Keine geplante Bereinigung gefunden.' ),
		);

		$ok = true;
		foreach ( $checks as $c ) {
			if ( $c['required'] && ! $c['ok'] ) {
				$ok = false;
			}
		}
		$result = array(
			'time'           => time(),
			'ok'             => $ok,
			'checks'         => $checks,
			'plugin_version' => WCIUN_VERSION,
			'wc_version'     => $wc_ver,
		);
		update_option( self::OPTION, $result, false );
		return $result;
	}

	/**
	 * Text zum Ergebnis von as_next_scheduled_action().
	 *
	 * @param int|bool $next    Zeitstempel, true (läuft gerade) oder false (nicht geplant).
	 * @param string   $missing Text, wenn nichts geplant ist.
	 * @return string
	 */
	private static function next_run_text( $next, $missing ) {
		if ( true === $next ) {
			return 'Läuft gerade.';
		}
		return false === $next ? $missing : 'Nächster Lauf: ' . wp_date( 'd.m.Y H:i', (int) $next );
	}

	/**
	 * Letztes gespeichertes Ergebnis.
	 *
	 * @return array
	 */
	public static function last() {
		$r = get_option( self::OPTION, array() );
		return is_array( $r ) ? $r : array();
	}

	/**
	 * Aktuelles Ergebnis. Wurde das Plugin oder WooCommerce seit dem letzten Test aktualisiert, läuft der Test
	 * sofort neu, damit nach einem Update weder eine veraltete Warnung stehen bleibt noch eine nötige fehlt.
	 *
	 * @return array
	 */
	public static function current() {
		$last = self::last();
		$wc   = defined( 'WC_VERSION' ) ? WC_VERSION : '';
		if ( empty( $last ) || ( $last['plugin_version'] ?? '' ) !== WCIUN_VERSION || ( $last['wc_version'] ?? '' ) !== $wc ) {
			return self::run();
		}
		return $last;
	}
}
