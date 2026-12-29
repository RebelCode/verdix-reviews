<?php
// Round-trip test for verdix_save_review(). Run: php tests/test-save-roundtrip.php
// Stubs mimic WordPress update_metadata(): wp_unslash() the value, then run the
// registered sanitize callback, then store.

define( 'ABSPATH', __DIR__ );

$GLOBALS['verdix_test_meta'] = array();

function add_action() {}
function add_filter() {}
function __( $s ) { return $s; }
function register_post_meta() {}
function apply_filters( $hook, $value ) { return $value; }
function current_user_can() { return true; }
function get_option( $name, $default = false ) { return $default; }
function esc_url_raw( $url ) { return $url; }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_json_encode( $data ) { return json_encode( $data ); }
function wp_slash( $value ) { return is_array( $value ) ? array_map( 'wp_slash', $value ) : addslashes( (string) $value ); }
function wp_unslash( $value ) { return is_array( $value ) ? array_map( 'wp_unslash', $value ) : stripslashes( (string) $value ); }
function update_post_meta( $post_id, $key, $value ) {
	$value = wp_unslash( $value );
	if ( '_verdix_review' === $key ) {
		$value = verdix_sanitize_meta( $value );
	}
	$GLOBALS['verdix_test_meta'][ $post_id ][ $key ] = $value;
	return true;
}
function get_post_meta( $post_id, $key, $single = false ) {
	return isset( $GLOBALS['verdix_test_meta'][ $post_id ][ $key ] ) ? $GLOBALS['verdix_test_meta'][ $post_id ][ $key ] : '';
}

foreach ( array( 'hooks', 'offers', 'schema', 'meta' ) as $verdix_file ) {
	require __DIR__ . '/../includes/' . $verdix_file . '.php';
}

$cases = array(
	'double quote'     => array( 'product_name' => 'Laptop sleeve', 'summary' => 'Fits a 13" laptop.', 'pros' => array( 'Holds a 13" MacBook' ), 'rating' => 4 ),
	'accents and euro' => array( 'product_name' => 'Café grinder', 'summary' => 'Costs €5 less.', 'pros' => array( 'It’s quiet' ), 'rating' => 4 ),
	'line break'       => array( 'product_name' => 'Kettle', 'summary' => "Line one\nLine two", 'rating' => 3 ),
	'backslash'        => array( 'product_name' => 'C:\\Tools', 'summary' => 'Path C:\\Tools\\bin', 'rating' => 2 ),
	'plain control'    => array( 'product_name' => 'Plain mug', 'summary' => 'Nothing special here', 'rating' => 5 ),
);

$failures = 0;
$checked  = 0;
foreach ( $cases as $label => $input ) {
	$post_id = $checked + 1;
	verdix_save_review( $post_id, $input );
	$saved = verdix_get_review( $post_id );
	foreach ( array( 'product_name', 'summary' ) as $field ) {
		$checked++;
		$want = sanitize_text_field( $input[ $field ] );
		if ( 'summary' === $field ) {
			$want = sanitize_textarea_field( $input[ $field ] );
		}
		$got = is_array( $saved ) && isset( $saved[ $field ] ) ? $saved[ $field ] : null;
		if ( $got !== $want ) {
			$failures++;
			printf( "FAIL %s / %s: want %s, got %s\n", $label, $field, var_export( $want, true ), var_export( $got, true ) );
		}
	}
	if ( isset( $input['pros'] ) ) {
		$checked++;
		$got = is_array( $saved ) && isset( $saved['pros'][0] ) ? $saved['pros'][0] : null;
		if ( $got !== $input['pros'][0] ) {
			$failures++;
			printf( "FAIL %s / pros: want %s, got %s\n", $label, var_export( $input['pros'][0], true ), var_export( $got, true ) );
		}
	}
}

if ( $checked < 10 ) {
	echo "FAIL only $checked checks ran\n";
	exit( 1 );
}
printf( "%d checks, %d failures\n", $checked, $failures );
exit( $failures ? 1 : 0 );
