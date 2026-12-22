<?php
namespace WWM\ContentEditor;
defined( 'ABSPATH' ) || exit;

function visual_preview( $id ) {
    return isset( $_GET['wwm_canvas'] ) && is_string( $_GET['wwm_canvas'] )
        && text_access( $id ) && wp_verify_nonce( $_GET['wwm_canvas'], 'wwm_canvas_' . $id );
}

function studio_url( $id ) {
    return admin_url( 'edit.php?post_type=page&page=wwm-visual&source=' . (int) $id );
}

foreach ( [ 'page_row_actions', 'post_row_actions' ] as $filter ) add_filter( $filter, function ( $actions, $post ) {
    if ( text_access( $post->ID ) && metadata_exists( 'post', $post->ID, '_elementor_data' ) ) {
        $actions = [ 'wwm_visual' => '<a href="' . esc_url( studio_url( $post->ID ) ) . '">' . esc_html( label( 'WWM · Edytuj wizualnie', 'WWM · Edit visually' ) ) . '</a>' ] + $actions;
    }
    return $actions;
}, 20, 2 );

add_action( 'admin_bar_menu', function ( $bar ) {
    if ( ! is_singular( types() ) ) return;
    $id = get_queried_object_id();
    if ( text_access( $id ) && metadata_exists( 'post', $id, '_elementor_data' ) ) {
        $bar->add_node( [ 'id' => 'wwm', 'title' => label( 'WWM · Edytuj wizualnie', 'WWM · Edit visually' ), 'href' => studio_url( $id ) ] );
    }
}, 95 );

add_action( 'admin_menu', function () {
    $hook = add_submenu_page( 'edit.php?post_type=page', brand(), brand(), 'read', 'wwm-visual', __NAMESPACE__ . '\\studio_screen' );
    add_action( 'load-' . $hook, function () {
        $id = absint( $_GET['source'] ?? 0 );
        if ( ! $id ) {
            wp_enqueue_style( 'wwm-dashboard', plugins_url( 'dashboard.css', __FILE__ ), [], '1.0.0-beta.8' );
            return;
        }
        if ( ! text_access( $id ) ) wp_die( esc_html( label( 'Potrzebujesz WordPressa 6.7+, aktywnego Elementora i uprawnień do edycji oraz publikacji stron.', 'You need WordPress 6.7+, active Elementor and permission to edit and publish pages.' ) ) );
        [ $raw, $live, $hash, $changes, $rev ] = text_state( $id );
        if ( current_user_can( 'upload_files' ) ) wp_enqueue_media( [ 'post' => $id ] );
        wp_enqueue_script( 'wwm-visual', plugins_url( 'visual.js', __FILE__ ), [], '1.0.0-beta.8', true );
        wp_enqueue_style( 'wwm-visual', plugins_url( 'visual.css', __FILE__ ), [], '1.0.0-beta.8' );
        $backup = native_backup( $id, $hash );
        $can_restore = $backup && $backup['overlay'] === hash( 'sha256', serialize( $live ) );
        $config = [
            'brand' => brand(), 'logo' => option( 'logo' ), 'language' => english() ? 'en' : 'pl',
            'providers' => seo_plugins(), 'indexable' => (bool) get_option('blog_public'),
            'publishedUrl' => is_post_publicly_viewable( $id ) && ! get_post_field( 'post_password', $id, 'raw' ) ? get_permalink( $id ) : '',
            'editUrl' => limited() ? '' : get_edit_post_link( $id, 'raw' ),
            'seo' => seo_snapshot( $id ), 'client' => (bool) limited(), 'draft' => pending_changes( $id, $rev ), 'user' => get_current_user_id(),
            'native' => native_document( $id ),
            'restore' => $can_restore ? $backup['time'] : '',
            'redoNative' => $can_restore && ! empty( $backup['undo'] ),
            'id' => $id, 'revision' => $rev, 'nonce' => wp_create_nonce( 'wwm_save_' . $id ),
            'title' => get_the_title( $id ), 'fields' => text_fields( json_decode( $raw ) ),
            'live' => (object) $changes, 'stale' => ! $can_restore && $live && $live['source'] !== $hash,
            'history' => ( $live && $live['source'] === $hash ) ? ( $live['history'] ?? [] ) : [],
            'preview' => add_query_arg( 'wwm_canvas', wp_create_nonce( 'wwm_canvas_' . $id ), get_permalink( $id ) ),
            'back' => admin_url( 'edit.php?post_type=' . get_post_type( $id ) ),
        ];
        wp_add_inline_script( 'wwm-visual', 'window.wwmStudio=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
    } );
} );

function studio_screen() {
    if ( empty( $_GET['source'] ) ) {
        dashboard();
        return;
    }
    echo '<div id="wwm-app"></div>';
}

// Elementor and add-ons may print styles or notices while rendering. Keep them out of the JSON reply.
function drop_output() {
    while ( ob_get_level() && ob_end_clean() );
}

function reply( $data = null ) {
    drop_output();
    wp_send_json_success( $data );
}

function invalid( $message ) {
    drop_output();
    wp_send_json_error( $message, 400 );
}

function validated_changes( $input, $fields ) {
    if ( ! is_array( $input ) ) invalid( label( 'Niepoprawny format zmian.', 'Invalid change format.' ) );
    $result = [];
    foreach ( $input as $key => $row ) {
        $field = $fields[ $key ] ?? null;
        if ( ! $field || ! is_array( $row ) || ! is_array( $row['after'] ?? null )
            || array_keys( $field['texts'] ) !== array_keys( $row['after'] ) ) invalid( label( 'Treść źródłowa uległa zmianie.', 'The source content has changed.' ) );
        $item = [ 'type' => $field['type'], 'before' => $field['texts'], 'after' => $row['after'] ];
        foreach ( $item['after'] as $i => $text ) {
            if ( ! is_string( $text ) || ( $text !== $item['before'][ $i ] &&
                ( '' === trim( $text ) || preg_match( '/[<>\[\]]/', $text ) ) ) ) invalid( label( 'Wpisz tekst bez HTML i shortcode.', 'Enter text without HTML or shortcodes.' ) );
        }
        if ( isset( $row['href'] ) ) {
            $href = $row['href'];
            if ( ! is_string( $href ) || ! preg_match( '~^(?:https?://|mailto:|tel:|/(?!/)|#)~i', $href )
                || preg_match( '/[\s<>\[\]]/', $href ) || ! esc_url_raw( $href ) ) invalid( label( 'Nieprawidłowy link.', 'Invalid link.' ) );
            $item['href'] = esc_url_raw( $href );
            $item['blank'] = ! empty( $row['blank'] );
        }
        if ( 'image' !== $field['type'] && ! empty( $row['style'] ) ) {
            foreach ( (array) $row['style'] as $property => $value ) {
                if ( 'color' === $property && is_string( $value ) && preg_match( '/^#[0-9a-f]{6}$/iD', $value ) ) {
                    $item['style']['color'] = $value;
                } elseif ( in_array( $property, [ 'size', 'mobile' ], true ) && is_numeric( $value ) && $value >= 8 && $value <= 160 ) {
                    $item['style'][ $property ] = (int) $value;
                } else invalid( label( 'Sprawdź kolor i wielkość czcionki (8 do 160 px).', 'Check the colour and font size (8 to 160 px).' ) );
            }
        }
        if ( ! empty( $row['layout'] ) ) $item['layout'] = validated_layout( $row['layout'] );
        if ( 'image' === $field['type'] ) {
            if ( isset( $row['alt'] ) && is_string( $row['alt'] ) ) $item['alt'] = sanitize_text_field( $row['alt'] );
            if ( isset( $row['media'] ) ) {
                $media = absint( $row['media'] );
                if ( ! current_user_can( 'read_post', $media ) || ! wp_attachment_is_image( $media ) ||
                    ! wp_get_attachment_image_url( $media, 'full' ) ) invalid( label( 'Obraz jest niedostępny.', 'The image is unavailable.' ) );
                $item['media'] = $media;
                $item['src'] = wp_get_attachment_image_url( $media, 'full' );
                $item['srcset'] = wp_get_attachment_image_srcset( $media, 'full' ) ?: '';
            }
        }
        if ( $item['before'] !== $item['after'] || count( $item ) > 3 ) $result[ $key ] = $item;
    }
    return $result;
}

add_action( 'wp_ajax_wwm_save', function () {
    ob_start();
    $id = absint( $_POST['source'] ?? 0 );
    check_ajax_referer( 'wwm_save_' . $id, 'nonce' );
    if ( ! text_access( $id ) ) invalid( label( 'Brak dostępu.', 'Access denied.' ) );
    [ $raw, $live, $hash, $current, $revision ] = text_state( $id );
    if ( ( $_POST['revision'] ?? '' ) !== $revision ) invalid( label( 'Strona została zmieniona. Odśwież edytor przed zapisem.', 'The page has changed. Refresh the editor before saving.' ) );
    $mode = $_POST['mode'] ?? 'wwm';
    if ( ! in_array( $mode, [ 'wwm', 'elementor', 'restore', 'draft' ], true ) ) invalid( label( 'Nieznany tryb.', 'Unknown mode.' ) );
    $state = [ $raw, $live, $hash, $current, $revision ];
    if ( 'restore' === $mode ) native_write( $id, $state, [], true );
    $data = wp_unslash( $_POST['changes'] ?? '' );
    if ( ! is_string( $data ) || strlen( $data ) > 1048576 ) invalid( label( 'Limit zmian wynosi 1 MB.', 'Changes are limited to 1 MB.' ) );
    $changes = validated_changes( json_decode( $data, true ), text_fields( json_decode( $raw ) ) );
    client_check( $changes, $current );
    if ( 'draft' === $mode ) {
        if ( $changes === $current ) delete_transient( draft_key( $id ) );
        else {
            set_transient( draft_key( $id ), [ 'changes' => $changes, 'revision' => $revision ], DAY_IN_SECONDS );
            if ( pending_changes( $id, $revision ) !== $changes ) invalid( label( 'Nie zapisano szkicu.', 'Draft not saved.' ) );
        }
        reply();
    }
    if ( $changes ) {
        $html = \Elementor\Plugin::$instance->frontend->get_builder_content( $id );
        replace_text( $html, $changes, $matched );
        if ( ! $matched ) invalid( label( 'Nie udało się dopasować elementów do HTML. Zapis wstrzymany.', 'The elements could not be matched to the HTML. Save cancelled.' ) );
    }
    if ( 'elementor' === $mode ) native_write( $id, $state, $changes );
    $history = $live && $live['source'] === $hash ? ( $live['history'] ?? [] ) : [];
    array_unshift( $history, [ 'time' => current_time( 'Y-m-d H:i:s' ), 'changes' => $current ] );
    $new = [ 'source' => $hash, 'changes' => $changes, 'history' => array_slice( $history, 0, 10 ), 'version' => wp_generate_uuid4() ];
    if ( strlen( serialize( $new ) ) > 3000000 ) $new['history'] = array_slice( $history, 0, 1 );
    if ( text_state( $id )[4] !== $revision ) invalid( label( 'Konflikt wersji. Odśwież edytor.', 'Version conflict. Refresh the editor.' ) );
    $ok = $live ? update_post_meta( $id, '_wwm_live_text', wp_slash( $new ), $live )
                : add_post_meta( $id, '_wwm_live_text', wp_slash( $new ), true );
    if ( ! $ok ) invalid( label( 'Nie udało się zapisać zmian. Sprawdź wersję strony.', 'The changes could not be saved. Check the page version.' ) );
    delete_transient( draft_key( $id ) );
    notify_change( $id, 'wwm' );
    reply( [ 'revision' => text_state( $id )[4] ] );
} );
