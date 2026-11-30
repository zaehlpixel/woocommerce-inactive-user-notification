<?php
/**
 * Fingerabdruck des WooCommerce-Löschcodes.
 *
 * Die Löschsperre hängt davon ab, wie WooCommerce inaktive Konten auswählt und löscht. Statt jede
 * WooCommerce-Version einzeln freizugeben, wird der Code der beiden zuständigen Methoden normalisiert
 * (ohne Kommentare und Leerraum) und gehasht. Bleibt dieser Code bei einem Update gleich, ist die Sperre
 * nachweislich unberührt. Nur wenn er sich ändert, ist eine Prüfung nötig.
 *
 * Bewusst ohne WordPress-Abhängigkeit, damit der Fingerabdruck auch außerhalb von WordPress berechnet
 * werden kann (zum Beispiel für neue WooCommerce-Versionen vor dem Update).
 *
 * @package WCIUN
 */

defined( 'ABSPATH' ) || defined( 'WCIUN_TESTING' ) || exit;

final class WCIUN_Fingerprint {

	/** Methoden von WC_Privacy, deren Code die Sperre voraussetzt. */
	const METHODS = array( 'delete_inactive_accounts', 'delete_inactive_accounts_query' );

	/**
	 * Fingerabdrücke von WooCommerce-Löschcode, gegen den der Integrationstest erfolgreich lief.
	 * Gleicher Code in vielen Versionen ergibt denselben Fingerabdruck.
	 */
	const KNOWN = array(
		// Unverändert von WooCommerce 10.0.0 bis mindestens 11.3.1.
		// Integrationstest mit echtem WooCommerce-Code bestanden: 11.2.1, 11.2.2, 11.3.1.
		'85c337e61b44816af8e9bcb10901c2f6e7c6ca958c23e7d2bd24fc81244b542d',
	);

	/**
	 * Fingerabdruck für den Inhalt von class-wc-privacy.php.
	 *
	 * @param string $file_contents Quelltext der Datei.
	 * @return string|null sha256 oder null, wenn eine Methode fehlt.
	 */
	public static function of_file( $file_contents ) {
		$parts = array();
		foreach ( self::METHODS as $method ) {
			$code = self::extract_method( (string) $file_contents, $method );
			if ( null === $code ) {
				return null;
			}
			$parts[] = self::normalize( $code );
		}
		return hash( 'sha256', implode( "\n", $parts ) );
	}

	/**
	 * Schneidet eine Methode samt Rumpf aus PHP-Quelltext aus (über den Tokenizer, nicht über Zeilennummern).
	 *
	 * @param string $source PHP-Quelltext.
	 * @param string $name   Methodenname.
	 * @return string|null
	 */
	public static function extract_method( $source, $name ) {
		$tokens = token_get_all( $source );
		$count  = count( $tokens );
		for ( $i = 0; $i < $count; $i++ ) {
			if ( ! is_array( $tokens[ $i ] ) || T_FUNCTION !== $tokens[ $i ][0] ) {
				continue;
			}
			// Nächstes Nicht-Leerraum-Token muss der gesuchte Name sein.
			$j = $i + 1;
			while ( $j < $count && is_array( $tokens[ $j ] ) && T_WHITESPACE === $tokens[ $j ][0] ) {
				$j++;
			}
			if ( $j >= $count || ! is_array( $tokens[ $j ] ) || T_STRING !== $tokens[ $j ][0] || $tokens[ $j ][1] !== $name ) {
				continue;
			}
			// Bis zur passenden schließenden Klammer des Rumpfs sammeln.
			$out   = '';
			$depth = 0;
			$open  = false;
			for ( $k = $i; $k < $count; $k++ ) {
				$text = is_array( $tokens[ $k ] ) ? $tokens[ $k ][1] : $tokens[ $k ];
				$out .= $text;
				$is_open = '{' === $tokens[ $k ] || ( is_array( $tokens[ $k ] ) && in_array( $tokens[ $k ][0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) );
				if ( $is_open ) {
					$depth++;
					$open = true;
				} elseif ( '}' === $tokens[ $k ] ) {
					$depth--;
					if ( $open && 0 === $depth ) {
						return $out;
					}
				}
			}
			return null;
		}
		return null;
	}

	/**
	 * Entfernt Kommentare und Leerraum, damit reine Formatierungsänderungen den Fingerabdruck nicht ändern.
	 *
	 * @param string $code Methodencode.
	 * @return string
	 */
	public static function normalize( $code ) {
		$tokens = token_get_all( '<?php ' . $code );
		$out    = array();
		foreach ( $tokens as $t ) {
			if ( is_array( $t ) ) {
				if ( in_array( $t[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_OPEN_TAG ), true ) ) {
					continue;
				}
				$out[] = $t[1];
			} else {
				$out[] = $t;
			}
		}
		return implode( ' ', $out );
	}
}
