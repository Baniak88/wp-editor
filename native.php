<?php
namespace WWM\ContentEditor;
defined( 'ABSPATH' ) || exit;

function native_document( $id ) {
    if ( limited() || ! text_access( $id ) ) return false;
    $doc = \Elementor\Plugin::$instance->documents->get( $id );
    return $doc && $doc->is_built_with_elementor() && $doc->is_editable_by_current_user()
        && class_exists( '\Elementor\Core\Files\CSS\Post' );
}

function native_backup( $id, $hash ) {
    $copy = get_post_meta( $id, '_wwm_native_backup_' . $hash, true );
    return is_array( $copy ) && isset( $copy['raw'], $copy['overlay'], $copy['time'] ) ? $copy : null;
}

function native_fail( $id, $reason ) {
    invalid( 'Element ' . $id . ': ' . $reason . ' ' . label( 'Możesz użyć „Zapisz w WWM”.', 'You can use “Save in WWM” instead.' ) );
}

// Match the same text tokens as the visual editor. Keep all surrounding HTML.
function native_fragment( $raw, $row, &$index, &$links, $id, $inline ) {
    $p = new \WP_HTML_Tag_Processor( $raw );
    while ( $p->next_token() ) {
        if ( $inline && isset( $row['href'] ) && 'A' === $p->get_tag() && ! $p->is_tag_closer() ) {
            ++$links;
            $p->set_attribute( 'href', $row['href'] );
            if ( $row['blank'] ) {
                $p->set_attribute( 'target', '_blank' );
                $p->set_attribute( 'rel', trim( (string) $p->get_attribute( 'rel' ) . ' noopener' ) );
            } else $p->remove_attribute( 'target' );
        }
        if ( '#text' !== $p->get_token_type() ) continue;
        $old = $p->get_modifiable_text();
        $part = trim( $old );
        if ( '' === $part ) continue;
        if ( ( $row['before'][ $index ] ?? null ) !== $part ) native_fail( $id, label( 'Niezgodna treść źródłowa.', 'The source text does not match.' ) );
        $value = $row['after'][ $index++ ];
        if ( $part === $value ) continue;
        $start = strlen( $old ) - strlen( ltrim( $old ) );
        if ( ! $p->set_modifiable_text( substr_replace( $old, $value, $start, strlen( $part ) ) ) ) {
            native_fail( $id, label( 'Nie można zachować formatowania.', 'The formatting cannot be preserved.' ) );
        }
    }
    return $p->get_updated_html();
}

function native_widget( $node, $row ) {
    $id = $node->id;
    if ( ! empty( $row['layout'] ) ) native_fail( $id, label( 'Odstępy, tło i własny CSS działają w trybie WWM.', 'Spacing, background and custom CSS only work when saved in WWM.' ) );
    $type = $node->widgetType ?? '';
    $s = $node->settings ?? null;
    if ( $type !== $row['type'] || ! is_object( $s ) || ! empty( $s->__dynamic__ ) ) {
        native_fail( $id, label( 'Nietypowe lub dynamiczne ustawienia.', 'Unusual or dynamic settings.' ) );
    }
    $keys = [
        'heading' => [ 'title' ], 'button' => [ 'text' ], 'text-editor' => [ 'editor' ],
        'image-box' => [ 'title_text', 'description_text' ], 'icon-box' => [ 'title_text', 'description_text' ],
        'testimonial' => [ 'testimonial_content', 'testimonial_name', 'testimonial_job' ], 'image' => [],
    ];
    if ( ! isset( $keys[ $type ] ) ) native_fail( $id, label( 'Nieobsługiwany widżet.', 'Unsupported widget.' ) );
    $index = $links = 0;
    foreach ( $keys[ $type ] as $key ) {
        if ( ! isset( $s->$key ) ) continue;
        if ( ! is_string( $s->$key ) ) native_fail( $id, label( 'Nietypowe pole tekstowe.', 'Unusual text field.' ) );
        $s->$key = native_fragment( $s->$key, $row, $index, $links, $id, 'text-editor' === $type );
    }
    if ( $index !== count( $row['after'] ) ) native_fail( $id, label( 'Niepełne dopasowanie tekstu.', 'The text only partly matches.' ) );
    if ( isset( $row['href'] ) ) {
        if ( 'text-editor' === $type ) {
            if ( 1 !== $links ) native_fail( $id, label( 'Link nie jest jednoznaczny.', 'The link is ambiguous.' ) );
        } else {
            if ( ! is_object( $s->link ?? null ) || empty( $s->link->url ) ||
                ( 'image' === $type && 'custom' !== ( $s->link_to ?? '' ) ) ) {
                native_fail( $id, label( 'Link nie jest zwykłym odnośnikiem Elementora.', 'The link is not a standard Elementor link.' ) );
            }
            $s->link->url = $row['href'];
            $s->link->is_external = $row['blank'] ? 'on' : '';
        }
    }
    if ( 'image' === $type ) {
        if ( ! is_object( $s->image ?? null ) ) native_fail( $id, label( 'Nieznany format zdjęcia.', 'Unknown image format.' ) );
        if ( isset( $row['media'] ) ) {
            $s->image->id = $row['media'];
            $s->image->url = $row['src'];
        }
        $alt = get_post_meta( (int) ( $s->image->id ?? 0 ), '_wp_attachment_image_alt', true );
        if ( isset( $row['alt'] ) && $row['alt'] !== $alt ) native_fail( $id, label( 'Własny ALT wymagałby zmiany zdjęcia w całej bibliotece.', 'Custom alt text would change this image across the media library.' ) );
    }
    if ( empty( $row['style'] ) ) return;
    $style = $row['style'];
    $color = [ 'heading' => 'title_color', 'text-editor' => 'text_color', 'button' => 'button_text_color' ][ $type ] ?? '';
    if ( ! $color ) native_fail( $id, label( 'Nieobsługiwany styl.', 'Unsupported style.' ) );
    $globals = (array) ( $s->__globals__ ?? [] );
    if ( isset( $style['color'] ) ) {
        if ( ! empty( $globals[ $color ] ) ) native_fail( $id, label( 'Kolor jest powiązany ze stylem globalnym.', 'The colour is linked to a global style.' ) );
        $s->$color = $style['color'];
    }
    foreach ( [ 'size' => 'typography_font_size', 'mobile' => 'typography_font_size_mobile' ] as $key => $control ) {
        if ( ! isset( $style[ $key ] ) ) continue;
        if ( ! empty( $globals['typography_typography'] ) ) native_fail( $id, label( 'Czcionka jest powiązana ze stylem globalnym.', 'The font is linked to a global style.' ) );
        $s->typography_typography = 'custom';
        $s->$control = (object) [ 'unit' => 'px', 'size' => $style[ $key ], 'sizes' => [] ];
    }
}

function native_walk( $nodes, $changes, &$seen ) {
    foreach ( $nodes as $node ) {
        $key = $node->id ?? '';
        if ( isset( $changes[ $key ] ) ) {
            if ( isset( $seen[ $key ] ) ) native_fail( $key, label( 'Powtórzony identyfikator.', 'Duplicate element ID.' ) );
            native_widget( $node, $changes[ $key ] );
            $seen[ $key ] = true;
        }
        if ( ! empty( $node->elements ) && is_array( $node->elements ) ) native_walk( $node->elements, $changes, $seen );
    }
}

function native_write( $id, $state, $changes, $restore = false ) {
    [ $raw, $live, $hash, , $revision ] = $state;
    if ( ! native_document( $id ) || wp_check_post_lock( $id ) ) invalid( label( 'Brak dostępu do Elementora lub strona jest edytowana przez inną osobę.', 'No access to Elementor, or someone else is editing this page.' ) );
    if ( 1 !== count( get_post_meta( $id, '_elementor_data', false ) ) ) invalid( label( 'Niejednoznaczny dokument.', 'Ambiguous document.' ) );
    $old = native_backup( $id, $hash );
    $overlay = hash( 'sha256', serialize( $live ) );
    if ( $restore ) {
        if ( ! $old || $old['overlay'] !== $overlay ) invalid( label( 'Nie można cofnąć zapisu po kolejnych zmianach strony.', 'The save cannot be undone because the page has changed since.' ) );
        $next = $old['raw'];
    } else {
        if ( ! $changes ) invalid( label( 'Brak podmian do przeniesienia.', 'There are no overrides to transfer.' ) );
        $nodes = json_decode( $raw );
        if ( ! is_array( $nodes ) ) invalid( label( 'Niepoprawna struktura Elementora.', 'Invalid Elementor structure.' ) );
        $seen = [];
        native_walk( $nodes, $changes, $seen );
        if ( count( $seen ) !== count( $changes ) ) invalid( label( 'Nie odnaleziono wszystkich widżetów.', 'Some widgets were not found.' ) );
        $next = json_encode( $nodes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION );
    }
    if ( ! is_string( $next ) || ! is_array( json_decode( $next ) ) || $raw === $next ) invalid( label( 'Nie znaleziono zmian do zapisania.', 'No changes to save.' ) );
    $target = hash( 'sha256', $next );
    $slot = '_wwm_native_backup_' . $target;
    $backup = [ 'raw' => $raw, 'overlay' => $overlay, 'time' => current_time( 'Y-m-d H:i:s' ), 'undo' => $restore ];
    $plan = fallback_plan( $id, $raw, $next, $restore, $old );
    if ( $plan ) $backup['fallback'] = $plan;
    if ( text_state( $id )[4] !== $revision ) invalid( label( 'Strona zmieniła się podczas edycji.', 'The page changed while you were editing.' ) );
    update_post_meta( $id, $slot, wp_slash( $backup ) );
    if ( get_post_meta( $id, $slot, true ) !== $backup ) invalid( label( 'Nie udało się zweryfikować kopii. Zapis przerwany.', 'The backup could not be verified. Save cancelled.' ) );
    // Conditional write keeps unrelated widgets, including those from inactive add-ons.
    if ( ! update_post_meta( $id, '_elementor_data', wp_slash( $next ), $raw ) ) {
        invalid( label( 'Konflikt wersji lub błąd zapisu. Odśwież stronę.', 'Version conflict or save error. Refresh the page.' ) );
    }
    delete_post_meta( $id, '_elementor_element_cache' );
    \Elementor\Core\Files\CSS\Post::create( $id )->delete();
    clean_post_cache( $id );
    if ( get_post_meta( $id, '_elementor_data', true ) !== $next ) {
        invalid( label( 'Weryfikacja po zapisie nie powiodła się. Sprawdź dokument przed dalszą edycją.', 'The check after saving failed. Review the document before editing further.' ) );
    }
    $synced = sync_fallback( $id, $plan );
    if ( ! $synced && $plan && get_post_field( 'post_content', $id, 'raw' ) === $plan['before'] ) {
        unset( $backup['fallback'] );
        update_post_meta( $id, $slot, wp_slash( $backup ) );
    }
    notify_change( $id, $restore ? 'restore' : 'elementor' );
    delete_transient( draft_key( $id ) );
    if ( $old ) delete_post_meta( $id, '_wwm_native_backup_' . $hash, $old );
    reply( [ 'synced' => $synced, 'revision' => text_state( $id )[4] ] );
}
