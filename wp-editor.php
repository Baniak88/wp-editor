<?php
/**
 * Plugin Name: WWM Content Editor
 * Description: Edycja tekstu ze stylami Elementora, kopie blokowe i studio HTML.
 * Version: 1.0.0-beta.8
 * Update URI: https://github.com/Baniak88/wp-editor
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: Worcester Web Maker
 * License: GPL-2.0-or-later
 */

namespace WWM\ContentEditor;

defined( 'ABSPATH' ) || exit;

function can_copy( $id ) {
    return 'page' === get_post_type( $id )
        && current_user_can( 'edit_pages' )
        && current_user_can( 'edit_post', $id )
        && current_user_can( 'read_post', $id );
}

add_filter( 'page_row_actions', function ( $actions, $post ) {
    if ( ! limited() && can_copy( $post->ID ) && metadata_exists( 'post', $post->ID, '_elementor_data' ) ) {
        $url = add_query_arg( [
            'post_type' => 'page',
            'wwm_source' => $post->ID,
        ], admin_url( 'post-new.php' ) );
        $actions['wwm_copy'] = '<a href="' . esc_url( $url ) . '">' . esc_html( label('WWM · Edytuj kopię w blokach','WWM · Edit a block copy') ) . '</a>';
    }
    return $actions;
}, 10, 2 );

function source_id() {
    global $pagenow;
    if ( 'post-new.php' !== $pagenow || 'page' !== get_current_screen()->post_type ) {
        return 0;
    }
    return isset( $_GET['wwm_source'] ) ? absint( $_GET['wwm_source'] ) : 0;
}

add_action( 'admin_notices', function () {
    if ( source_id() && ! get_current_screen()->is_block_editor() ) {
        echo '<div class="notice notice-error"><p>' . esc_html( label( 'WWM wymaga włączonego edytora blokowego dla stron.', 'WWM requires the block editor to be enabled for pages.' ) ) . '</p></div>';
    }
} );

function clean_nodes( $nodes ) {
    $result = [];
    foreach ( $nodes as $node ) {
        if ( ! is_array( $node ) ) {
            $result[] = [ 'type' => 'invalid' ];
            continue;
        }
        $settings = (array) ( $node['settings'] ?? [] );
        $type = sanitize_key( $node['elType'] ?? '' );
        $item = [ 'type' => $type ];
        if ( 'widget' !== $type ) {
            $item['children'] = clean_nodes( (array) ( $node['elements'] ?? [] ) );
            $item['direction'] = sanitize_key( $settings['flex_direction'] ?? '' );
        } else {
            $item['widget'] = sanitize_key( $node['widgetType'] ?? '' );
            if ( empty( $settings['__dynamic__'] ) ) {
                $allowed = [
                    'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'br' => [],
                    'u' => [], 's' => [], 'a' => [ 'href' => true ],
                ];
                if ( 'text-editor' === $item['widget'] ) {
                    $allowed += array_fill_keys( [ 'p','h1','h2','h3','h4','h5','h6','ul','ol','li','blockquote' ], [] );
                }
                $field = [ 'heading' => 'title', 'text-editor' => 'editor', 'button' => 'text' ][ $item['widget'] ] ?? '';
                $raw = $field ? (string) ( $settings[ $field ] ?? '' ) : '';
                $item['html'] = wp_kses( preg_replace( '/<!--.*?-->/s', '', $raw ), $allowed );
                $item['tag'] = sanitize_key( $settings['header_size'] ?? 'h2' );
                $item['url'] = esc_url_raw( $settings['link']['url'] ?? '' );
                $item['external'] = ! empty( $settings['link']['is_external'] );
                if ( 'image' === $item['widget'] ) {
                    $id = absint( $settings['image']['id'] ?? 0 );
                    $item['src'] = esc_url_raw( $settings['image']['url'] ?? '' );
                    $item['alt'] = sanitize_text_field( $settings['image']['alt'] ?? '' );
                    if ( $id && wp_attachment_is_image( $id ) && current_user_can( 'read_post', $id ) ) {
                        $item['id'] = $id;
                        $item['src'] = wp_get_attachment_url( $id );
                        $item['alt'] = get_post_meta( $id, '_wp_attachment_image_alt', true );
                    }
                }
            } else {
                $item['dynamic'] = true;
            }
        }
        $result[] = $item;
    }
    return $result;
}

add_action( 'enqueue_block_editor_assets', function () {
    $id = source_id();
    if ( limited() || ! $id || ! can_copy( $id ) ) {
        return;
    }
    $raw = get_post_meta( $id, '_elementor_data', true );
    $data = is_string( $raw ) ? json_decode( $raw, true ) : null;
    $config = [
        'en' => english(),
        'title' => get_post_field( 'post_title', $id, 'raw' ),
        'nodes' => is_array( $data ) ? clean_nodes( $data ) : [],
    ];
    wp_enqueue_script( 'wwm-content', plugins_url( 'import.js', __FILE__ ),
        [ 'wp-blocks', 'wp-block-library', 'wp-data', 'wp-dom-ready', 'wp-editor', 'wp-components', 'wp-element' ],
        '1.0.0-beta.8', true );
    wp_add_inline_script( 'wwm-content', 'window.wwmImport=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
} );

add_action( 'admin_menu', function () {
    $screen = add_submenu_page( 'edit.php?post_type=page', 'WWM HTML', 'WWM HTML', 'edit_pages', 'wwm-html', '__return_null' );
    add_action( 'load-' . $screen, function () {
        if ( limited() || ! current_user_can( 'edit_pages' ) ) {
            wp_die( esc_html( label( 'Brak dostępu.', 'Access denied.' ) ) );
        }
        $template = file_get_contents( __DIR__ . '/studio.html' );
        if ( english() ) {
            $template = strtr( $template, [
                'lang="pl"' => 'lang="en-GB"', 'Strony' => 'Pages', 'Tytuł strony' => 'Page title', 'Strona główna' => 'Home',
                'Kod HTML' => 'HTML code', 'Edytor HTML' => 'HTML editor', 'Wczytaj plik' => 'Load file', 'Wyczyść' => 'Clear',
                'Przywróć przykład' => 'Restore example', 'Podgląd na żywo' => 'Live preview', 'Komputer' => 'Desktop', 'Telefon' => 'Mobile',
                'Podgląd HTML' => 'HTML preview', ' znaków' => ' characters', 'Cofnij zamianę' => 'Undo replacement', 'Kod wyczyszczony.' => 'Code cleared.', 'Wczytano przykład.' => 'Example loaded.',
                'Wrócono do poprzedniego kodu.' => 'Previous code restored.', 'Wybierz plik HTML.' => 'Choose an HTML file.', 'Wczytano plik: ' => 'File loaded: ',
                'Usuń komentarze, skrypty, iframe i znaczniki dokumentu. Użyj stylów inline.' => 'Remove comments, scripts, iframes and document tags. Use inline styles.', 'Maksymalny rozmiar to 1 MB.' => 'Maximum file size is 1 MB.',
                'Wklej fragment HTML ze stylami w atrybutach style albo upuść plik na pole kodu. WordPress filtruje kod przy zapisie. Skrypty i zewnętrzne zasoby są zablokowane w podglądzie.' => 'Paste HTML with inline styles or drop a file on the code field. WordPress filters saved content. Scripts and external resources are blocked in the preview.',
            ] );
        }
        echo strtr( $template, [
            'WWM Studio' => esc_html( brand() ),
            '<!--wp-fields-->' => wp_nonce_field( 'wwm_draft', '_wpnonce', false, false )
                . '<input type="hidden" name="action" value="wwm_draft">',
            'action="#"' => 'action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"',
            'href="#pages"' => 'href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '"',
            'Pobierz HTML' => label('Utwórz szkic','Create draft'),
        ] );
        exit;
    } );
} );

add_action( 'admin_post_wwm_draft', function () {
    check_admin_referer( 'wwm_draft' );
    if ( limited() || ! current_user_can( 'edit_pages' ) ) {
        wp_die( esc_html( label( 'Brak dostępu.', 'Access denied.' ) ) );
    }
    $html = wp_unslash( $_POST['fragment'] ?? '' );
    if ( ! is_string( $html ) || strlen( $html ) > 1048576 || strpos( $html, '<!--' ) !== false ) {
        wp_die( esc_html( label( 'Użyj fragmentu HTML do 1 MB bez komentarzy.', 'Use an HTML fragment up to 1 MB without comments.' ) ) );
    }
    $html = trim( wp_kses_post( $html ) );
    if ( '' === $html || strpos( $html, '<!--' ) !== false ) {
        wp_die( esc_html( label( 'Brak poprawnego fragmentu HTML.', 'No valid HTML fragment.' ) ) );
    }
    $id = wp_insert_post( wp_slash( [
        'post_type' => 'page',
        'post_status' => 'draft',
        'post_title' => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ),
        'post_content' => "<!-- wp:html -->\n" . str_replace( '[', '&#91;', $html ) . "\n<!-- /wp:html -->",
    ] ), true );
    if ( is_wp_error( $id ) ) {
        wp_die( esc_html( $id->get_error_message() ) );
    }
    wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $id ) );
    exit;
} );
require_once __DIR__ . '/platform.php';
require_once __DIR__ . '/compat.php';
require_once __DIR__ . '/blocks.php';
require_once __DIR__ . '/templates.php';
require_once __DIR__ . '/text.php';
require_once __DIR__ . '/visual.php';
require_once __DIR__ . '/native.php';
