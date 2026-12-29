<?php
// Run with: npx @wp-playground/cli run-blueprint --blueprint=tests/playground/cpt-meta.json --mount=.:/wordpress/wp-content/plugins/verdix-reviews --mount=tests/playground:/scripts --mount=<out dir>:/out
require '/wordpress/wp-load.php';
wp_set_current_user(1);
foreach (array('book_nocf' => array('title','editor'), 'book_cf' => array('title','editor','custom-fields')) as $pt => $sup) {
  register_post_type($pt, array('public'=>true,'show_in_rest'=>true,'supports'=>$sup,'label'=>$pt));
}
$o = get_option('verdix_settings', array()); $o['post_types'] = array('post','page','book_nocf','book_cf'); update_option('verdix_settings', $o);
verdix_register_meta();
if ( function_exists( 'verdix_add_custom_fields_support' ) ) { verdix_add_custom_fields_support(); }
$res = array('types' => verdix_get_post_types());
foreach (array('book_nocf','book_cf','post') as $pt) {
  $id = wp_insert_post(array('post_type'=>$pt,'post_title'=>'T','post_status'=>'draft'));
  $obj = get_post_type_object($pt); $base = $obj->rest_base ?: $pt;
  $r = new WP_REST_Request('POST', "/wp/v2/$base/$id");
  $r->set_body_params(array('meta' => array('_verdix_review' => wp_json_encode(array('rating'=>4,'product_name'=>'Kindle')))));
  $resp = rest_do_request($r);
  $res[$pt] = array('status'=>$resp->get_status(), 'saved'=>get_post_meta($id,'_verdix_review',true), 'err'=> $resp->is_error() ? $resp->as_error()->get_error_message() : '');
}
file_put_contents(getenv('VX_OUT') ?: '/out/result.json', wp_json_encode($res, JSON_PRETTY_PRINT));
