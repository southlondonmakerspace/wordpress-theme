<?php

/**
 * The company's registration details, for the footer and the [slms_company]
 * shortcode. The number, VAT and ICO numbers are set in Settings → Company
 * details; the registered office comes from Companies House, fetched with the
 * directors (see directors.php).
 */
class SLMS_Company_Details {

	const DEFAULT_VAT = 'GB440823316';
	const DEFAULT_ICO = 'ZA693905';

	// Shown until the first fetch, for the default company only
	const DEFAULT_OFFICE = array( 'Kemp House', '152–160 City Road', 'London EC1V 2NX' );

	public static function init() {
		add_shortcode( 'slms_company', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Companies House's address fields as lines. The country is left out, the
	 * town and postcode share a line, and a range of numbers after the
	 * building's name starts the street's line: "Kemp House 152-160 City Road"
	 * becomes "Kemp House", "152–160 City Road".
	 */
	public static function office_lines( $office ) {
		$get = function ( $field ) use ( $office ) {
			$value = trim( (string) ( $office[ $field ] ?? '' ), " \t\n," );

			// Some companies' addresses are filed in capitals
			return 'postal_code' !== $field && $value === mb_strtoupper( $value ) && preg_match( '/\p{L}{2}/u', $value )
				? SLMS_Company_Directors::title_case( $value )
				: $value;
		};

		$first  = $get( 'address_line_1' );
		$second = $get( 'address_line_2' );

		// The street may be in the building's field or the next one. "Unit 5-7"
		// and the like are left as filed.
		if ( preg_match( '/^(.*[^\d\s,]),?\s+(\d+)\s*[-–]\s*(\d+)(?:,?\s+(\D.*))?$/u', $first, $m )
			&& ! preg_match( '/\b(units?|flats?|suites?|arch(es)?|rooms?|floors?)$/iu', $m[1] )
			&& ( '' !== ( $m[4] ?? '' ) || '' !== $second ) ) {
			$first  = $m[1];
			$second = $m[2] . '–' . $m[3] . ' ' . trim( ( $m[4] ?? '' ) . ( '' !== ( $m[4] ?? '' ) && '' !== $second ? ', ' : '' ) . $second );
		}

		$care_of = $get( 'care_of' );
		$po_box  = $get( 'po_box' );

		return array_values( array_filter( array(
			'' !== $care_of ? 'C/O ' . $care_of : '',
			'' !== $po_box ? 'PO Box ' . $po_box : '',
			$get( 'premises' ),
			$first,
			$second,
			trim( $get( 'locality' ) . ' ' . $get( 'postal_code' ) ),
		), 'strlen' ) );
	}

	private static function office() {
		$company = SLMS_Company_Directors::company();
		$cache   = SLMS_Company_Directors::cache();

		if ( ( $cache['company'] ?? '' ) === $company && ! empty( $cache['office'] ) ) {
			return self::office_lines( $cache['office'] );
		}

		return SLMS_Company_Directors::DEFAULT_COMPANY === $company ? self::DEFAULT_OFFICE : array();
	}

	// A detail as plain text: number, office, vat or ico
	public static function value( $field ) {
		switch ( $field ) {
			case 'number':
				return SLMS_Company_Directors::company();
			case 'office':
				return implode( ', ', self::office() );
			case 'vat':
			case 'ico':
				return SLMS_Company_Directors::settings()[ $field ];
		}

		return '';
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'field' => '', 'format' => 'inline' ), $atts, 'slms_company' );

		if ( 'office' === $atts['field'] && 'lines' === $atts['format'] ) {
			return implode( '<br>', array_map( 'esc_html', self::office() ) );
		}

		return esc_html( self::value( $atts['field'] ) );
	}
}

SLMS_Company_Details::init();
