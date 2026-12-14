<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Small helper used to store the SMTP password encrypted instead of plain text.
 */
class CCF_Crypto {

	private static function key() {
		return hash( 'sha256', wp_salt( 'auth' ) . 'ccf-smtp', true );
	}

	public static function encrypt( $plain ) {
		$plain = (string) $plain;
		if ( '' === $plain ) {
			return '';
		}
		if ( function_exists( 'openssl_encrypt' ) ) {
			$iv     = random_bytes( 16 );
			$cipher = openssl_encrypt( $plain, 'aes-256-cbc', self::key(), OPENSSL_RAW_DATA, $iv );
			if ( false !== $cipher ) {
				return 'enc:' . base64_encode( $iv . $cipher );
			}
		}
		return 'b64:' . base64_encode( $plain );
	}

	public static function decrypt( $stored ) {
		$stored = (string) $stored;
		if ( '' === $stored ) {
			return '';
		}
		if ( 0 === strpos( $stored, 'enc:' ) && function_exists( 'openssl_decrypt' ) ) {
			$raw = base64_decode( substr( $stored, 4 ), true );
			if ( false === $raw || strlen( $raw ) < 17 ) {
				return '';
			}
			$plain = openssl_decrypt( substr( $raw, 16 ), 'aes-256-cbc', self::key(), OPENSSL_RAW_DATA, substr( $raw, 0, 16 ) );
			return false === $plain ? '' : $plain;
		}
		if ( 0 === strpos( $stored, 'b64:' ) ) {
			return (string) base64_decode( substr( $stored, 4 ), true );
		}
		return '';
	}
}
