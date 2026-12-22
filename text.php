<?php
namespace WWM\ContentEditor;
defined( 'ABSPATH' ) || exit;

function text_access( $id ) {
    return can_copy( $id ) && current_user_can( 'publish_pages' )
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
        $raw = $node->settings->$key ?? null;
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

// Do not touch attributes or reserialize the document. If a widget's text
// differs from the stored source, discard the entire attempted replacement.
function replace_text( $html, $changes ) {
    if ( ! $changes ) return $html;
    $p = new \WP_HTML_Tag_Processor( $html );
    $depth = 0;
    $inside = null;
    $seen = [];
    while ( $p->next_token() ) {
        if ( 'DIV' === $p->get_tag() ) {
            if ( $p->is_tag_closer() ) {
                if ( null !== $inside && $depth === $start ) {
                    if ( $index !== count( $change['before'] ) ) return $html;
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
                $index = 0;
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
    return null === $inside && count( $seen ) === count( $changes ) ? $p->get_updated_html() : $html;
}

function text_state( $id ) {
    $raw = get_post_meta( $id, '_elementor_data', true );
    $live = get_post_meta( $id, '_wwm_live_text', true );
    $hash = hash( 'sha256', (string) $raw );
    $changes = ( $live['source'] ?? null ) === $hash ? $live['changes'] : [];
    return [ $raw, $live, $hash, $changes, hash( 'sha256', $hash . serialize( $live ) ) ];
}

add_filter( 'elementor/frontend/the_content', function ( $html ) {
    if ( is_admin() || ! is_singular( 'page' ) || isset( $_GET['elementor-preview'] )
        || ! method_exists( 'WP_HTML_Tag_Processor', 'set_modifiable_text' ) ) return $html;
    $id = get_queried_object_id();
    $doc = \Elementor\Plugin::$instance->documents->get_current();
    if ( ! $doc || (int) $doc->get_main_id() !== $id ) return $html;
    if ( ! isset( $_GET['wwm_test'] ) && ! metadata_exists( 'post', $id, '_wwm_live_text' ) ) return $html;
    [ , , , $changes, $revision ] = text_state( $id );
    if ( isset( $_GET['wwm_test'] ) && text_access( $id ) && wp_verify_nonce( $_GET['wwm_test'], 'wwm_test_' . $id ) ) {
        $draft = get_user_meta( get_current_user_id(), '_wwm_test_' . $id, true );
        if ( ( $draft['revision'] ?? '' ) === $revision ) $changes = $draft['changes'];
    }
    return replace_text( $html, $changes );
}, 99 );

add_action( 'template_redirect', function () {
    if ( isset( $_GET['wwm_test'] ) ) {
        if ( ! defined( 'DONOTCACHEPAGE' ) ) define( 'DONOTCACHEPAGE', true );
        nocache_headers();
    }
} );

function text_url( $id ) {
    return admin_url( 'admin-post.php?action=wwm_text&post=' . $id );
}

add_filter( 'page_row_actions', function ( $actions, $post ) {
    if ( isset( $actions['wwm_copy'] ) && text_access( $post->ID ) ) {
        $actions = [ 'wwm_text' => '<a href="' . esc_url( text_url( $post->ID ) ) . '">WWM · Edytuj tekst ze stylami</a>' ] + $actions;
    }
    return $actions;
}, 20, 2 );

add_action( 'admin_post_wwm_text', function () {
    $id = absint( $_GET['post'] ?? 0 );
    if ( ! text_access( $id ) ) wp_die( 'Brak uprawnień lub wymaganego środowiska.' );
    [ $raw, $live, $hash, $changes, $revision ] = text_state( $id );
    $fields = text_fields( json_decode( $raw ) );
    $slot = '_wwm_test_' . $id;
    $user = get_current_user_id();
    $draft = get_user_meta( $user, $slot, true );
    $valid = ( $draft['revision'] ?? null ) === $revision;
    $url = text_url( $id );
    if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
        check_admin_referer( 'wwm_' . $id . '_' . $revision );
        $mode = $_POST['mode'] ?? '';
        if ( 'test' === $mode ) {
            $key = sanitize_key( $_POST['widget'] ?? '' );
            $field = $fields[ $key ] ?? null;
            $values = wp_unslash( $_POST['values'] ?? [] );
            if ( ! $field || ! is_array( $values ) || array_keys( $values ) !== array_keys( $field['texts'] ) ) wp_die( 'Niepełne dane.' );
            foreach ( $values as &$v ) {
                if ( ! is_string( $v ) || '' === trim( $v ) || preg_match( '/[<>\[\]]/', $v ) ) wp_die( 'Wpisz zwykły tekst bez HTML i shortcode.' );
                $v = trim( str_replace( "\r\n", "\n", $v ) );
            }
            unset( $v );
            if ( $field['texts'] === $values ) unset( $changes[ $key ] );
            else $changes[ $key ] = [ 'type' => $field['type'], 'before' => $field['texts'], 'after' => $values ];
            update_user_meta( $user, $slot, wp_slash( [ 'revision' => $revision, 'changes' => $changes, 'token' => wp_generate_uuid4() ] ) );
        } elseif ( 'publish' === $mode && $valid && $draft['token'] === ( $_POST['token'] ?? '' ) ) {
            $new = [ 'source' => $hash, 'changes' => $draft['changes'] ];
            if ( $new !== $live ) {
                $ok = $live ? update_post_meta( $id, '_wwm_live_text', wp_slash( $new ), $live )
                            : add_post_meta( $id, '_wwm_live_text', wp_slash( $new ), true );
                if ( ! $ok ) wp_die( 'Nie zapisano zmian. Odśwież edytor.' );
            }
            delete_user_meta( $user, $slot );
            clean_post_cache( $id );
        } elseif ( 'reset' === $mode ) {
            if ( $live ) delete_post_meta( $id, '_wwm_live_text', $live );
            delete_user_meta( $user, $slot );
            clean_post_cache( $id );
        } else wp_die( 'Nieaktualny podgląd. Odśwież edytor.' );
        wp_safe_redirect( $url );
        exit;
    }
    $nonce = wp_nonce_field( 'wwm_' . $id . '_' . $revision, '_wpnonce', false, false );
    $form = '<form method="post" action="' . esc_url( $url ) . '">' . $nonce;
    ?>
    <!doctype html><html lang="pl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>WWM | Edycja tekstu</title>
    <style>body{max-width:780px;margin:34px auto;padding:0 16px;background:#f1f3fa;color:#1c2137;font:16px/1.55 system-ui}form{background:white;padding:22px;border-radius:14px;margin:20px 0}textarea{display:block;width:100%;box-sizing:border-box;padding:12px;font:inherit;margin:12px 0;border:1px solid #b9bdd3;border-radius:6px}button{background:#5434cc;padding:12px;color:white;border:0;border-radius:7px;cursor:pointer}a{color:#5434cc}small{display:block}strong{color:#5131bf}</style>
    <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>">← Strony</a>
    <h1><?php echo esc_html( get_the_title( $id ) ); ?></h1>
    <p>Zmień jeden widżet i sprawdź podgląd przed publikacją. Kolejna próba zastąpi poprzednią nieopublikowaną zmianę. Oryginał pozostaje w Elementorze.</p>
    <?php
    if ( $live && $live['source'] !== $hash ) echo '<p>Źródło zmieniło się. Poprzednie podmiany są nieaktywne. Publikacja zastąpi ich zestaw.</p>';
    if ( $valid ) {
        $preview = add_query_arg( 'wwm_test', wp_create_nonce( 'wwm_test_' . $id ), get_permalink( $id ) );
        echo $form . '<input type="hidden" name="token" value="' . esc_attr( $draft['token'] ) . '"><a target="_blank" rel="noopener" href="' . esc_url( $preview ) . '">Otwórz podgląd strony ↗</a> &nbsp; <button name="mode" value="publish">Opublikuj podmianę</button></form>';
    }
    if ( $live || $valid ) echo $form . '<button onclick="return confirm(\'Usunąć wszystkie podmiany WWM na tej stronie?\')" name="mode" value="reset">Przywróć wszystkie teksty Elementora</button></form>';
    if ( ! $fields ) echo '<p>Brak obsługiwanych tekstów statycznych.</p>';
    foreach ( $fields as $key => $field ) {
        echo $form . '<strong>' . esc_html( [ 'heading' => 'Nagłówek', 'button' => 'Przycisk', 'text-editor' => 'Tekst' ][ $field['type'] ] ) . '</strong> · ' . esc_html( $key );
        echo '<input type="hidden" name="widget" value="' . esc_attr( $key ) . '">';
        foreach ( $field['texts'] as $i => $text ) {
            $value = $valid ? ( $draft['changes'][ $key ]['after'][ $i ] ?? $text ) : ( $changes[ $key ]['after'][ $i ] ?? $text );
            echo '<label><small>Oryginał: ' . esc_html( $text ) . '</small><textarea required name="values[]">' . esc_textarea( $value ) . '</textarea></label>';
        }
        echo '<button name="mode" value="test">Przygotuj podgląd</button></form>';
    }
    echo '</html>';
    exit;
} );
