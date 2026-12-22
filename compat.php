<?php
namespace WWM\ContentEditor;
defined( 'ABSPATH' ) || exit;

function seo_plugins() {
    return array_values( array_filter( [
        defined( 'WPSEO_VERSION' ) ? 'Yoast SEO' : '',
        defined( 'RANK_MATH_VERSION' ) ? 'Rank Math' : '',
        defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' ) ? 'All in One SEO' : '',
        defined( 'SEOPRESS_VERSION' ) ? 'SEOPress' : '',
        defined( 'THE_SEO_FRAMEWORK_VERSION' ) || function_exists( 'the_seo_framework' ) ? 'The SEO Framework' : '',
    ] ) );
}

// Never emit a second public title, description, canonical, robots meta or schema.
add_action( 'template_redirect', function () {
    if ( ! isset( $_GET['wwm_canvas'] ) || ! is_singular( types() ) || ! visual_preview( get_queried_object_id() ) ) return;
    show_admin_bar( false );
    if ( ! defined( 'DONOTCACHEPAGE' ) ) define( 'DONOTCACHEPAGE', true );
    nocache_headers();
    if ( ! headers_sent() ) {
        header( 'X-Robots-Tag: noindex, nofollow', true );
        header( 'Referrer-Policy: same-origin', true );
    }
}, 1 );

function notify_change( $id, $mode ) {
    clean_post_cache( $id );
    if ( has_action( 'litespeed_purge_post' ) ) do_action( 'litespeed_purge_post', $id );
    if ( function_exists( 'rocket_clean_post' ) ) rocket_clean_post( $id );
    do_action( 'wwm_document_saved', $id, $mode );
}

function plain_widgets( $nodes ) {
    if ( ! is_array( $nodes ) ) return false;
    foreach ( $nodes as $node ) {
        if ( ! is_array( $node ) || ! empty( $node['settings']['__dynamic__'] ) ) return false;
        if ( 'widget' === ( $node['elType'] ?? '' ) ) {
            if ( ! in_array( $node['widgetType'] ?? '', [ 'heading', 'text-editor', 'button', 'image', 'divider', 'spacer' ], true ) ) return false;
        } elseif ( ! in_array( $node['elType'] ?? '', [ 'section','column','container' ], true ) ) return false;
        if ( ! empty( $node['elements'] ) && ! plain_widgets( $node['elements'] ) ) return false;
    }
    return true;
}

function fallback_plan( $id, $raw, $next, $restore, $old ) {
    if ( ! in_array( get_post_type( $id ), [ 'page','post' ], true ) ||
        ! apply_filters( 'wwm_sync_post_content', true, $id ) ) return null;
    $current = get_post_field( 'post_content', $id, 'raw' );
    if ( $restore ) {
        if ( ! isset( $old['fallback'] ) ) return null;
        if ( $current !== $old['fallback']['after'] ) invalid( label(
            'Treść WordPressa zmieniła się po zapisie. Przywracanie wstrzymane.',
            'WordPress content has changed since the save. Restore cancelled.'
        ) );
        return [ 'before' => $current, 'after' => $old['fallback']['before'] ];
    }
    if ( has_blocks( $current ) || post_password_required( $id ) ) return null;
    $a = json_decode( $raw, true );
    $b = json_decode( $next, true );
    if ( ! plain_widgets( $a ) || ! plain_widgets( $b ) ) return null;
    $plugin = \Elementor\Plugin::$instance;
    $tags = $plugin->dynamic_tags;
    $db = $plugin->db;
    if ( ! is_callable( [ $db, 'get_plain_text_from_data' ] ) || ! is_callable( [ $tags, 'get_parsing_mode' ] ) ||
        ! is_callable( [ $tags, 'set_parsing_mode' ] ) || ! defined( 'Elementor\Core\DynamicTags\Manager::MODE_REMOVE' ) ) return null;
    $mode = $tags->get_parsing_mode();
    $level = ob_get_level();
    try {
        $tags->set_parsing_mode( \Elementor\Core\DynamicTags\Manager::MODE_REMOVE );
        $previous = $db->get_plain_text_from_data( $a );
        if ( '' !== $current && $current !== $previous ) return null;
        $target = $db->get_plain_text_from_data( $b );
    } catch ( \Throwable $error ) {
        return null;
    } finally {
        while ( ob_get_level() > $level ) ob_end_clean();
        $tags->set_parsing_mode( $mode );
    }
    if ( ! is_string( $target ) || '' === trim( $target ) || strpbrk( $target, '[]' ) !== false ||
        preg_match( '/<!--|<(?:script|iframe|style)\b/i', $target ) || wp_kses_post( $target ) !== $target ) return null;
    return [ 'before' => $current, 'after' => $target ];
}

function sync_fallback( $id, $plan ) {
    if ( ! $plan || get_post_field( 'post_content', $id, 'raw' ) !== $plan['before'] ) return false;
    if ( $plan['before'] === $plan['after'] ) return true;
    $result = wp_update_post( wp_slash( [ 'ID' => $id, 'post_content' => $plan['after'] ] ), true );
    return ! is_wp_error( $result ) && get_post_field( 'post_content', $id, 'raw' ) === $plan['after'];
}
