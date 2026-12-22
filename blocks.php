<?php
namespace WWM\ContentEditor;
defined( 'ABSPATH' ) || exit;

// Keep SEO providers in charge of saving, access checks and regenerating their indices.
function seo_snapshot( $id ) {
    $providers = [];
    if ( defined( 'WPSEO_VERSION' ) ) $providers['Yoast SEO'] = [ '_yoast_wpseo_title', '_yoast_wpseo_metadesc' ];
    if ( defined( 'RANK_MATH_VERSION' ) ) $providers['Rank Math'] = [ 'rank_math_title', 'rank_math_description' ];
    $out = [];
    foreach ( $providers as $name => $keys ) {
        $out[$name] = [
            'title' => wp_strip_all_tags( (string) get_post_meta( $id, $keys[0], true ) ),
            'description' => wp_strip_all_tags( (string) get_post_meta( $id, $keys[1], true ) ),
        ];
    }
    return $out;
}

add_action( 'enqueue_block_editor_assets', function () {
    global $post;
    if ( ! $post || ! in_array( $post->post_type, types(), true ) || ! current_user_can( 'edit_post', $post->ID ) || limited() ) return;
    wp_enqueue_script( 'wwm-sections', plugins_url( 'blocks.js', __FILE__ ), [
        'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-blocks', 'wp-element', 'wp-data', 'wp-components',
    ], '1.0.0-beta.6', true );
    $config = [ 'brand' => brand(), 'en' => option('language') === 'en', 'seo' => seo_snapshot( $post->ID ) ];
    wp_add_inline_script( 'wwm-sections', 'window.wwmBlocks=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
} );

add_action( 'add_meta_boxes_product', function ( $post ) {
    if ( ! class_exists( 'WooCommerce' ) || ! current_user_can( 'edit_post', $post->ID ) || limited() ) return;
    add_meta_box( 'wwm-product', brand(), function ( $post ) {
        $product = wc_get_product( $post->ID );
        if ( ! $product ) return;
        echo '<p>SKU: ' . esc_html( $product->get_sku() ) . '</p>';
        echo '<p>' . esc_html( label( 'Stan', 'Stock' ) ) . ': ' . esc_html( $product->get_stock_status() ) . '</p>';
        if ( ! $product->get_image_id() ) echo '<p>' . esc_html( label('Brak zdjęcia produktu.', 'Missing product image.') ) . '</p>';
        foreach ( seo_snapshot( $post->ID ) as $name => $fields ) echo '<p>' . esc_html( $name . ' · ' . $fields['title'] ) . '</p>';
        if ( text_access( $post->ID ) && metadata_exists( 'post', $post->ID, '_elementor_data' ) ) {
            echo '<a class="button" href="' . esc_url( studio_url( $post->ID ) ) . '">' . esc_html( label('Edytuj wizualnie', 'Edit visually') ) . '</a>';
        }
    }, 'product', 'side' );
} );
