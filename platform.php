<?php
namespace WWM\ContentEditor;
defined( 'ABSPATH' ) || exit;

function option( $key, $fallback = '' ) {
    return get_option( 'wwm_options', [] )[ $key ] ?? $fallback;
}
function limited() {
    return option( 'client' ) && ! current_user_can( 'manage_options' );
}
function label( $pl, $en ) {
    return option( 'language' ) === 'en' ? $en : $pl;
}
function brand() {
    return option( 'brand' ) ?: 'WWM Studio';
}
function types() {
    return class_exists( 'WooCommerce' ) ? [ 'page', 'post', 'product' ] : [ 'page', 'post' ];
}
function draft_key( $id ) {
    return '_wwm_edit_' . get_current_user_id() . '_' . $id;
}
function pending_changes( $id, $revision ) {
    $draft = get_transient( draft_key( $id ) );
    return ( $draft['revision'] ?? '' ) === $revision ? $draft['changes'] : null;
}
function client_check( $changes, $current ) {
    if ( ! limited() ) return;
    foreach ( array_unique( array_merge( array_keys( $changes ), array_keys( $current ) ) ) as $id ) {
        foreach ( [ 'style', 'layout', 'href', 'blank' ] as $key ) {
            if ( ( $changes[$id][$key] ?? null ) !== ( $current[$id][$key] ?? null ) ) {
                invalid( label( 'Tryb klienta pozwala zmieniać tylko tekst i zdjęcia.', 'Client mode only allows text and image changes.' ) );
            }
        }
    }
}

add_action( 'admin_post_wwm_options', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( '403' );
    check_admin_referer( 'wwm_options' );
    update_option( 'wwm_options', [
        'language' => ( $_POST['language'] ?? '' ) === 'en' ? 'en' : 'pl',
        'brand' => sanitize_text_field( wp_unslash( $_POST['brand'] ?? '' ) ),
        'logo' => esc_url_raw( wp_unslash( $_POST['logo'] ?? '' ), [ 'https' ] ),
        'client' => isset( $_POST['client'] ), 'updates' => isset( $_POST['updates'] ),
    ] );
    wp_safe_redirect( studio_url( 0 ) );
    exit;
} );

function dashboard() {
    $admin = current_user_can( 'manage_options' );
    $block = wp_is_block_theme();
    $links = [
        'edit.php?post_type=page' => label( 'Strony', 'Pages' ),
        'edit.php' => label( 'Wpisy', 'Posts' ),
        'post-new.php?post_type=page' => label( 'Nowa strona blokowa', 'New block page' ),
    ];
    if ( ! limited() && current_user_can( 'edit_pages' ) ) $links['edit.php?post_type=page&page=wwm-html'] = 'HTML Studio';
    if ( class_exists( 'WooCommerce' ) && current_user_can( 'edit_products' ) ) $links['edit.php?post_type=product'] = label( 'Produkty WooCommerce', 'WooCommerce products' );
    if ( current_user_can( 'edit_theme_options' ) && ! limited() ) {
        if ( $block ) {
            $links['site-editor.php?path=/navigation'] = label( 'Nawigacja', 'Navigation' );
            $links['site-editor.php?path=/patterns'] = label( 'Nagłówek, stopka i wzorce', 'Header, footer and patterns' );
            $links['site-editor.php'] = label( 'Edytor witryny', 'Site editor' );
        } else {
            if ( current_theme_supports( 'menus' ) ) $links['nav-menus.php'] = 'Menu';
            $links['customize.php'] = label( 'Nagłówek i stopka w motywie', 'Theme header and footer' );
        }
    }
    echo '<div class="wrap wwm-home"><h1><span>W</span> ' . esc_html( brand() ) . '</h1><p>' . esc_html( label( 'Na liście wybierz „WWM · Edytuj wizualnie” przy dokumencie Elementora. W edytorze blokowym otwórz panel WWM.', 'Choose WWM visual editing next to an Elementor document or open the WWM sidebar in the block editor.' ) ) . '</p>';
    foreach ( $links as $path => $name ) echo '<a style="margin:0 6px 8px 0" class="button button-primary" href="' . esc_url( admin_url( $path ) ) . '">' . esc_html( $name ) . '</a>';
    if ( ! $admin ) { echo '</div>'; return; }
    $seo = seo_plugins();
    $checks = [
        'WordPress' => get_bloginfo( 'version' ) . ( method_exists( 'WP_HTML_Tag_Processor', 'set_modifiable_text' ) ? ' ✓' : ' (6.7+ required)' ),
        'PHP' => PHP_VERSION,
        'Elementor' => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : label( 'Nieaktywny. Edycja wizualna niedostępna.', 'Inactive. Visual editing unavailable.' ),
        'WooCommerce' => defined( 'WC_VERSION' ) ? WC_VERSION : label( 'Nieaktywny', 'Inactive' ),
        'SEO' => count( $seo ) > 1 ? implode( ', ', $seo ) . label( ' · Sprawdź konflikt.', ' · Check for conflicts.' ) : ( implode( ', ', $seo ) ?: label( 'Nie wykryto znanego dodatku', 'No recognised SEO plugin' ) ),
        label( 'Motyw', 'Theme' ) => wp_get_theme()->get( 'Name' ),
        label( 'Domena podglądu', 'Preview origin' ) => array_intersect_key( wp_parse_url( admin_url() ), array_flip( ['host','scheme','port'] ) ) === array_intersect_key( wp_parse_url( home_url() ), array_flip( ['host','scheme','port'] ) ) ? 'OK' : label( 'Różne adresy mogą blokować podgląd', 'Different origins may block preview' ),
        label( 'Widoczność strony', 'Site visibility' ) => get_option('blog_public') ? label('Indeksowanie dozwolone w ustawieniach WP','Indexing allowed in WP settings') : label('WordPress zniechęca do indeksowania','WordPress discourages indexing'),
        'Cache' => defined( 'WP_CACHE' ) && WP_CACHE ? label( 'Sprawdź wykluczenie wwm_canvas', 'Check exclusion for wwm_canvas' ) : 'WP_CACHE off',
    ];
    echo '<h2>' . esc_html( label( 'Diagnostyka', 'Diagnostics' ) ) . '</h2><table style="max-width:800px" class="widefat striped">';
    foreach ( $checks as $name => $value ) echo '<tr><th>' . esc_html( $name ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
    echo '</table><h2>' . esc_html( label( 'Ustawienia', 'Settings' ) ) . '</h2><form action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post"><input type="hidden" name="action" value="wwm_options">';
    wp_nonce_field( 'wwm_options' );
    ?>
    <p><label>Panel <select name="language"><option value="pl">Polski</option><option value="en" <?php selected( option('language'), 'en' ); ?>>English (UK)</option></select></label></p>
    <p><label><?php echo esc_html( label('Nazwa','Name') ); ?> <input name="brand" maxlength="35" value="<?php echo esc_attr(brand()); ?>"></label></p>
    <p><label>Logo (HTTPS) <input class="regular-text" type="url" name="logo" value="<?php echo esc_attr(option('logo')); ?>"></label></p>
    <p><label><input type="checkbox" name="client" <?php checked(option('client')); ?>><?php echo esc_html(label('Tryb klienta w WWM dla osób bez uprawnień administratora. Tylko tekst i zdjęcia. Nie ogranicza innych edytorów.', 'WWM client mode for non-admins. Text and images only. Other editors are unaffected.')); ?></label></p>
    <p><label><input type="checkbox" name="updates" <?php checked(option('updates')); ?>><?php echo esc_html(label('Sprawdzaj wydania w GitHub Releases. Automatyczną instalację włącz osobno w panelu Wtyczki.', 'Check GitHub Releases. Enable automatic installation separately under Plugins.')); ?></label></p>
    <?php
    submit_button( label( 'Zapisz ustawienia', 'Save settings' ) );
    echo '</form></div>';
}

// Only offer packaged, stable GitHub Releases from this repository.
add_filter( 'update_plugins_github.com', function ( $update, $plugin, $file ) {
    if ( plugin_basename( __DIR__ . '/wp-editor.php' ) !== $file || ! option( 'updates' ) ) return $update;
    $release = get_site_transient( 'wwm_stable_release' );
    if ( false === $release ) {
        $response = wp_safe_remote_get( 'https://api.github.com/repos/Baniak88/wp-editor/releases/latest', [ 'timeout' => 5 ] );
        if ( 200 !== wp_remote_retrieve_response_code( $response ) ) return $update;
        $release = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $release ) ) return $update;
        set_site_transient( 'wwm_stable_release', $release, 6 * HOUR_IN_SECONDS );
    }
    $tag = $release['tag_name'] ?? '';
    if ( ! preg_match( '/^v?(\d+\.\d+\.\d+)$/D', $tag, $m ) || ! empty( $release['prerelease'] ) || ! empty( $release['draft'] ) ) return $update;
    $base = 'https://github.com/Baniak88/wp-editor/releases';
    $url = $base . '/download/' . $tag . '/wp-editor-' . $m[1] . '.zip';
    foreach ( $release['assets'] ?? [] as $asset ) {
        if ( $url === ( $asset['browser_download_url'] ?? '' ) ) return [
            'slug' => 'wp-editor', 'version' => $m[1], 'url' => $base . '/tag/' . $tag, 'package' => $url,
        ];
    }
    return $update;
}, 10, 3 );

function layout_rules( $layout ) {
    $css = '';
    foreach ( [ 'padding', 'margin-top', 'margin-bottom', 'border-radius' ] as $name ) {
        if ( isset( $layout[$name] ) ) $css .= $name . ':' . (int) $layout[$name] . 'px!important;';
    }
    if ( ! empty( $layout['bg'] ) && sanitize_hex_color( $layout['bg'] ) ) {
        $bg = $layout['bg'];
        if ( ! empty( $layout['end'] ) && sanitize_hex_color( $layout['end'] ) ) {
            $bg = 'linear-gradient(120deg,' . $bg . ',' . $layout['end'] . ')';
        }
        $css .= 'background:' . $bg . '!important;';
    }
    if ( ! empty( $layout['css'] ) && valid_css( $layout['css'] ) ) $css .= $layout['css'];
    return $css;
}

// Only allow simple, widget-local CSS declarations, without selectors, URLs or markup.
function valid_css( $css ) {
    if ( ! is_string( $css ) || strlen( $css ) > 2048 ) return false;
    foreach ( explode( ';', $css ) as $entry ) {
        if ( '' === trim( $entry ) ) continue;
        if ( ! preg_match( '/^\s*(?:color|background-color|line-height|letter-spacing|font-weight|text-align|text-transform|border(?:-(?:radius|color|width|style))?|padding|margin|box-shadow|max-width|width|opacity)\s*:\s*[a-zA-Z0-9.#% ,\-]+(?:!important)?\s*$/D', $entry ) ) return false;
    }
    return true;
}

function validated_layout( $data ) {
    $clean = [];
    foreach ( (array) $data as $key => $v ) {
        if ( in_array( $key, ['bg','end'], true ) && is_string( $v ) && preg_match( '/^#[\da-f]{6}$/iD', $v ) ) $clean[$key] = $v;
        elseif ( in_array( $key, [ 'margin-top', 'margin-bottom', 'border-radius', 'padding' ], true ) && is_numeric( $v ) && $v >= 0 && $v <= 300 ) $clean[$key] = (int) $v;
        elseif ( 'css' === $key && valid_css( $v ) ) $clean[$key] = $v;
        else invalid( label( 'Sprawdź kod CSS lub zakres odstępów (0 do 300 px).', 'Check CSS declarations and spacing (0 to 300 px).' ) );
    }
    return $clean;
}
