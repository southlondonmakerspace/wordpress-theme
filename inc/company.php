<?php

/**
 * The company's registration details, for the footer and the [slms_company]
 * shortcode. The number, VAT and ICO numbers are set in Settings → Company
 * details; the registered office comes from Companies House, fetched with the
 * directors (see directors.php).
 */
class SLMS_Company_Details {

	const NAME        = 'South London Makerspace';
	const DEFAULT_VAT = 'GB440823316';
	const DEFAULT_ICO = 'ZA693905';
	const DEFAULT_ADDRESS = "Arch 1129–1130\n41 Norwood Road\nLondon\nSE24 9AJ";

	// Shown until the first fetch, for the default company only
	const DEFAULT_OFFICE = array( 'Kemp House', '152–160 City Road', 'London', 'EC1V 2NX' );

	public static function init() {
		add_shortcode( 'slms_company', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Companies House's address fields as lines. The country is left out, the
	 * town and postcode each have a line, and a range of numbers after the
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
			$get( 'locality' ),
			$get( 'postal_code' ),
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

	// The workshop's address, as set, a line at a time
	public static function address_lines() {
		return array_values( array_filter( array_map( 'trim', preg_split( '/\R/', SLMS_Company_Directors::settings()['address'] ) ), 'strlen' ) );
	}

	// A Google Maps search for the company's name and the workshop's address
	public static function map_url() {
		$query = self::NAME . ', ' . str_replace( '–', '-', self::inline( self::address_lines() ) );

		return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $query );
	}

	// An address on one line, with commas, except before the postcode:
	// "41 Norwood Road, London SE24 9AJ"
	public static function inline( $lines ) {
		return preg_replace( '/, (?=[A-Z]{1,2}\d[A-Z\d]? ?\d[A-Z]{2}$)/', ' ', implode( ', ', $lines ) );
	}

	// Admins see a tint behind values that update themselves, so typed ones
	// stand out. Takes and returns HTML.
	public static function mark( $html ) {
		if ( '' === $html || ! current_user_can( 'manage_options' ) ) {
			return $html;
		}

		return '<span class="slms-live" title="Updates automatically" style="background-color: rgba(255, 196, 0, 0.3)">' . $html . '</span>';
	}

	// The company number, linked to its Companies House page
	public static function number_link() {
		$url = 'https://find-and-update.company-information.service.gov.uk/company/' . rawurlencode( SLMS_Company_Directors::company() );

		return '<a href="' . esc_url( $url ) . '" rel="external">' . esc_html( SLMS_Company_Directors::company() ) . '</a>';
	}

	// A detail as plain text: number, office, address, vat or ico
	public static function value( $field ) {
		switch ( $field ) {
			case 'number':
				return SLMS_Company_Directors::company();
			case 'office':
				return self::inline( self::office() );
			case 'address':
				return self::inline( self::address_lines() );
			case 'vat':
			case 'ico':
				return SLMS_Company_Directors::settings()[ $field ];
		}

		return '';
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'field' => '', 'format' => 'inline', 'name' => 'no' ), $atts, 'slms_company' );

		// With name="yes", an address starts with the company's name
		$name = 'yes' === $atts['name'] ? array( self::NAME ) : array();

		// The workshop's address linked to Google Maps, on one line or several
		if ( 'address' === $atts['field'] && in_array( $atts['format'], array( 'link', 'lines-link' ), true ) ) {
			$lines = array_merge( $name, self::address_lines() );
			$html  = 'link' === $atts['format'] ? esc_html( self::inline( $lines ) ) : implode( '<br>', array_map( 'esc_html', $lines ) );

			return self::mark( '' === $html ? '' : '<a href="' . esc_url( self::map_url() ) . '" rel="external">' . $html . '</a>' );
		}

		if ( in_array( $atts['field'], array( 'office', 'address' ), true ) ) {
			$lines = 'office' === $atts['field'] ? self::office() : self::address_lines();

			if ( ! $lines ) {
				return '';
			}
			$lines = array_merge( $name, $lines );

			return self::mark( 'lines' === $atts['format'] ? implode( '<br>', array_map( 'esc_html', $lines ) ) : esc_html( self::inline( $lines ) ) );
		}

		if ( 'number' === $atts['field'] && 'link' === $atts['format'] ) {
			return self::mark( self::number_link() );
		}

		return self::mark( esc_html( self::value( $atts['field'] ) ) );
	}
}

SLMS_Company_Details::init();
