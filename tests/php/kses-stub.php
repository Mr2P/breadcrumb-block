<?php
/**
 * A stand-in for wp_kses() with the separator allowlist.
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

/**
 * Keep only the allowlisted elements and attributes.
 *
 * The real wp_kses() drops a disallowed element but keeps its text content.
 * This stand-in does the same, so the unit tests stay pure unit tests.
 *
 * @param string $markup  The markup to filter.
 * @param array  $allowed The allowed elements and attributes.
 * @return string
 */
function kses_stub( string $markup, array $allowed ): string {
	return (string) preg_replace_callback(
		'#<(/?)([a-z][a-z0-9-]*)([^>]*)>#i',
		static function ( $tag ) use ( $allowed ) {
			$name = strtolower( $tag[2] );

			if ( ! array_key_exists( $name, $allowed ) ) {
				return '';
			}

			if ( '/' === $tag[1] ) {
				return '</' . $name . '>';
			}

			$self_closing = str_ends_with( rtrim( $tag[3] ), '/' );

			$attributes = '';
			preg_match_all( '/([a-z][a-z0-9-]*)=(?:"([^"]*)"|\'([^\']*)\')/i', $tag[3], $matches, PREG_SET_ORDER );

			foreach ( $matches as $attribute ) {
				$attribute_name  = strtolower( $attribute[1] );
				$attribute_value = '' !== $attribute[2] ? $attribute[2] : ( $attribute[3] ?? '' );

				if ( array_key_exists( $attribute_name, $allowed[ $name ] ) ) {
					$attributes .= ' ' . $attribute_name . '="' . $attribute_value . '"';
				}
			}

			return '<' . $name . $attributes . ( $self_closing ? ' />' : '>' );
		},
		$markup
	);
}
