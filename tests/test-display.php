<?php
// Rating presence, price display and schema, colour contrast. Run: php tests/test-display.php

define( 'ABSPATH', __DIR__ );

function add_action() {}
function add_filter() {}
function add_shortcode() {}
function get_post( $id ) { return (object) array( 'ID' => $id ); }
function get_post_meta() { return $GLOBALS['verdix_test_stored']; }
function __( $s ) { return $s; }
function apply_filters( $hook, $value ) { return $value; }
function number_format_i18n( $n, $decimals = 0 ) { return number_format( $n, $decimals ); }

foreach ( array( 'meta', 'offers', 'schema', 'render' ) as $verdix_file ) {
	require __DIR__ . '/../includes/' . $verdix_file . '.php';
}

$checked  = 0;
$failures = 0;
function check( $label, $want, $got ) {
	global $checked, $failures;
	$checked++;
	if ( $want !== $got ) {
		$failures++;
		printf( "FAIL %s: want %s, got %s\n", $label, var_export( $want, true ), var_export( $got, true ) );
	}
}

// A stored 0 is also what an unscored review holds, so neither may publish a rating.
foreach ( array( 'stored 0' => '{"rating":0,"summary":"Broke"}', 'no score' => '{"summary":"Broke"}' ) as $label => $stored ) {
	$GLOBALS['verdix_test_stored'] = $stored;
	check( "$label emits no schema", null, verdix_get_schema_review( 1 ) );
}

$schema = array(
	'49.99'        => '49.99',
	'0'            => '0',
	'49,99'        => '49.99',
	'1,234,567.89' => '1234567.89',
	'1.299,00'     => '1299.00',
	'1,299'        => '1299',
	'$349.99'      => '349.99',
	'USD 12'       => '12',
	'1.299'        => '',
	'€5'           => '',
	'Free'         => '',
	'from 10'      => '',
);
foreach ( $schema as $input => $want ) {
	check( "schema $input", $want, verdix_schema_price( (string) $input, 'USD' ) );
}

$display = array(
	'49.99'    => 'USD 49.99',
	'12499.00' => 'USD 12,499.00',
	'1299'     => 'USD 1,299',
	'1.299,00' => 'USD 1.299,00',
	'$349.99'  => '$349.99',
	'Free'     => 'Free',
	'USD 12'   => 'USD 12',
);
foreach ( $display as $input => $want ) {
	check( "display $input", $want, verdix_format_price( (string) $input, 'USD' ) );
}

check( 'default colours untouched', '', verdix_contrast_vars( '#1e73be', '#fff' ) );
check( 'dark background gets light text', true, false !== strpos( verdix_contrast_vars( '#1e73be', '#14181f' ), '--sb-text: #f5f5f5' ) );
check( 'pale accent gets dark button text', true, false !== strpos( verdix_contrast_vars( '#ffe58a', '#14181f' ), '--sb-accent-text: #111111' ) );

printf( "%d checks, %d failures\n", $checked, $failures );
exit( $failures ? 1 : 0 );
