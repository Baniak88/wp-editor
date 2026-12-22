<?php
namespace WWM\ContentEditor;
defined( 'ABSPATH' ) || exit;

function text_access( $id ) {
    $type = get_post_type_object( get_post_type( $id ) );
    return $type && in_array( $type->name, types(), true ) && current_user_can( 'edit_post', $id )
        && current_user_can( 'read_post', $id ) && current_user_can( $type->cap->publish_posts )
        && did_action( 'elementor/loaded' )
        && method_exists( 'WP_HTML_Tag_Processor', 'set_modifiable_text' );
}

function text_fields( $nodes ) {
    $fields = [];
    foreach ( (array) $nodes as $node ) {
        if ( ! is_object( $node ) ) continue;
        $fields += text_fields( $node->elements ?? [] );
        $type = $node->widgetType ?? '';
        $key = [ 'heading' => 'title', 'text-editor' => 'editor', 'button' => 'text' ][ $type ] ?? '';
        $id = $node->id ?? '';
        if ( 'image' === $type && empty( $node->settings->__dynamic__ ) && ! empty( $node->settings->image->url )
            && empty( $node->settings->caption_source ) && preg_match( '/^[a-zA-Z0-9_-]+$/D', $id ) ) {
            $fields[ $id ] = [ 'type' => 'image', 'texts' => [] ];
        }
        $parts = [
            'image-box' => [ 'title_text', 'description_text' ],
            'icon-box' => [ 'title_text', 'description_text' ],
            'testimonial' => [ 'testimonial_content', 'testimonial_name', 'testimonial_job' ],
        ][ $type ] ?? [];
        $raw = $node->settings->$key ?? null;
        if ( $parts ) {
            $raw = '';
            foreach ( $parts as $part ) {
                $fragment = $node->settings->$part ?? '';
                if ( ! is_string( $fragment ) ) continue 2;
                $raw .= '<div>' . $fragment . '</div>';
            }
            $key = 'combined';
        }
        if ( ! $key || ! preg_match( '/^[a-zA-Z0-9_-]+$/D', $id ) || ! is_string( $raw )
            || ! empty( $node->settings->__dynamic__ ) || preg_match( '/\[|<script|<style|<iframe|<svg|<textarea/i', $raw ) ) continue;
        $p = new \WP_HTML_Tag_Processor( $raw );
        $texts = [];
        while ( $p->next_token() ) {
            if ( '#text' !== $p->get_token_type() ) continue;
            $value = trim( $p->get_modifiable_text() );
            if ( '' !== $value ) $texts[] = $value;
        }
        if ( $texts && count( $texts ) < 200 ) $fields[ $id ] = [ 'type' => $type, 'texts' => $texts ];
    }
    return $fields;
}

// Only change selected tokens. If a widget's text
// differs from the stored source, discard the entire attempted replacement.
function replace_text( $html, $changes, &$matched = null ) {
    $matched = ! $changes;
    if ( ! $changes ) return $html;
    $p = new \WP_HTML_Tag_Processor( $html );
    $depth = 0;
    $inside = null;
    $seen = [];
    while ( $p->next_token() ) {
        if ( 'DIV' === $p->get_tag() ) {
            if ( $p->is_tag_closer() ) {
                if ( null !== $inside && $depth === $start ) {
                    if ( $index !== count( $change['before'] ) ||
                        ( isset( $change['href'] ) && 1 !== $links ) ||
                        ( 'image' === $change['type'] && 1 !== $images ) ) return $html;
                    $inside = null;
                }
                --$depth;
            } else {
                ++$depth;
                $key = $p->get_attribute( 'data-id' );
                if ( ! is_string( $key ) || ! isset( $changes[ $key ] ) ) continue;
                $change = $changes[ $key ];
                if ( isset( $seen[ $key ] ) || null !== $inside ||
                    ! $p->has_class( 'elementor-widget-' . $change['type'] ) ) return $html;
                $seen[ $key ] = true;
                $inside = $key;
                $start = $depth;
                $index = $links = $images = 0;
            }
        } elseif ( null !== $inside && 'A' === $p->get_tag() && ! $p->is_tag_closer() && isset( $change['href'] ) ) {
            ++$links;
            $p->set_attribute( 'href', $change['href'] );
            if ( $change['blank'] ) {
                $p->set_attribute( 'target', '_blank' );
                $p->set_attribute( 'rel', trim( (string) $p->get_attribute( 'rel' ) . ' noopener' ) );
            } else $p->remove_attribute( 'target' );
        } elseif ( null !== $inside && 'IMG' === $p->get_tag() && 'image' === $change['type'] ) {
            ++$images;
            if ( isset( $change['alt'] ) ) $p->set_attribute( 'alt', $change['alt'] );
            if ( isset( $change['src'] ) ) {
                $p->set_attribute( 'src', $change['src'] );
                foreach ( [ 'srcset', 'sizes', 'data-src', 'data-srcset', 'data-lazy-src', 'data-lazy-srcset' ] as $attr ) $p->remove_attribute( $attr );
                if ( ! empty( $change['srcset'] ) ) $p->set_attribute( 'srcset', $change['srcset'] );
            }
        } elseif ( null !== $inside && '#text' === $p->get_token_type() ) {
            $value = $p->get_modifiable_text();
            $trimmed = trim( $value );
            if ( '' === $trimmed ) continue;
            if ( ( $change['before'][ $index ] ?? null ) !== $trimmed ) return $html;
            $next = $change['after'][ $index++ ];
            if ( $next !== $trimmed ) {
                $offset = strlen( $value ) - strlen( ltrim( $value ) );
                if ( ! $p->set_modifiable_text( substr_replace( $value, $next, $offset, strlen( $trimmed ) ) ) ) return $html;
            }
        }
    }
    $matched = null === $inside && count( $seen ) === count( $changes );
    return $matched ? $p->get_updated_html() : $html;
}

function text_state( $id ) {
    $raw = get_post_meta( $id, '_elementor_data', true );
    if ( ! is_string( $raw ) ) $raw = '';
    $live = get_post_meta( $id, '_wwm_live_text', true );
    $hash = hash( 'sha256', (string) $raw );
    $changes = ( $live['source'] ?? null ) === $hash ? $live['changes'] : [];
    return [ $raw, $live, $hash, $changes, hash( 'sha256', $hash . serialize( $live ) ) ];
}

add_filter( 'elementor/frontend/the_content', function ( $html ) {
    if ( is_admin() || ! is_singular( types() ) || isset( $_GET['elementor-preview'] )
        || ! method_exists( 'WP_HTML_Tag_Processor', 'set_modifiable_text' ) ) return $html;
    $id = get_queried_object_id();
    $doc = \Elementor\Plugin::$instance->documents->get_current();
    if ( ! $doc || (int) $doc->get_main_id() !== $id ) return $html;
    if ( visual_preview( $id ) || ! metadata_exists( 'post', $id, '_wwm_live_text' ) ) return $html;
    [ , , , $changes ] = text_state( $id );
    $output = replace_text( $html, $changes, $matched );
    if ( ! $matched ) return $html;
    $css = '';
    foreach ( $changes as $widget => $row ) {
        if ( ! preg_match( '/^[a-zA-Z0-9_-]+$/D', $widget ) ) continue;
        if ( ! empty( $row['layout'] ) ) {
            $css .= '[data-elementor-id="' . (int) $id . '"] [data-id="' . $widget . '"]{' . layout_rules( $row['layout'] ) . '}';
        }
        if ( empty( $row['style'] ) ) continue;
        $target = [ 'heading' => '.elementor-heading-title', 'button' => '.elementor-button-text', 'text-editor' => ':is(p,li,span,strong,em)' ][ $row['type'] ] ?? '';
        if ( ! $target || ! preg_match( '/^[a-zA-Z0-9_-]+$/D', $widget ) ) continue;
        $base = '[data-elementor-id="' . (int) $id . '"] [data-id="' . $widget . '"]';
        $selector = ( 'text-editor' === $row['type'] ? $base . ',' : '' ) . $base . ' ' . $target;
        $style = $row['style'];
        if ( isset( $style['color'] ) && sanitize_hex_color( $style['color'] ) ) $css .= $selector . '{color:' . $style['color'] . '!important}';
        if ( isset( $style['size'] ) ) $css .= $selector . '{font-size:' . (int) $style['size'] . 'px!important}';
        if ( isset( $style['mobile'] ) ) $css .= '@media(max-width:767px){' . $selector . '{font-size:' . (int) $style['mobile'] . 'px!important}}';
    }
    return ( $css ? '<style>' . $css . '</style>' : '' ) . $output;
}, 99 );

add_action( 'template_redirect', function () {
    if ( isset( $_GET['wwm_canvas'] ) && visual_preview( get_queried_object_id() ) ) {
        show_admin_bar( false );
        if ( ! defined( 'DONOTCACHEPAGE' ) ) define( 'DONOTCACHEPAGE', true );
        nocache_headers();
    }
} );

