<?php
namespace WWM\ContentEditor;
defined( 'ABSPATH' ) || exit;

function option( $key, $fallback = '' ) {
    return get_option( 'wwm_options', [] )[ $key ] ?? $fallback;
}
function limited() {
    return option( 'client' ) && ! current_user_can( 'manage_options' );
}
// Personal choice first, then the site setting, then the WordPress language.
function english() {
    $language = get_user_meta( get_current_user_id(), 'wwm_language', true ) ?: option( 'language' );
    return $language ? 'en' === $language : 0 !== strpos( get_user_locale(), 'pl' );
}
function label( $pl, $en ) {
    return english() ? $en : $pl;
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
        'language' => in_array( $_POST['language'] ?? '', [ 'pl', 'en' ], true ) ? $_POST['language'] : '',
        'brand' => sanitize_text_field( wp_unslash( $_POST['brand'] ?? '' ) ),
        'logo' => esc_url_raw( wp_unslash( $_POST['logo'] ?? '' ), [ 'https' ] ),
        'client' => isset( $_POST['client'] ), 'updates' => isset( $_POST['updates'] ),
    ] );
    wp_safe_redirect( add_query_arg( 'saved', 1, studio_url( 0 ) ) );
    exit;
} );

add_action( 'admin_post_wwm_language', function () {
    check_admin_referer( 'wwm_language' );
    if ( ! current_user_can( 'read' ) ) wp_die( '403' );
    update_user_meta( get_current_user_id(), 'wwm_language', ( $_POST['language'] ?? '' ) === 'en' ? 'en' : 'pl' );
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
    ?>
    <?php // WordPress moves notices from other plugins to this marker, which keeps them out of the panel. ?>
    <div class="wrap"><hr class="wp-header-end"></div>
    <div class="wrap wwm-home" lang="<?php echo english() ? 'en-GB' : 'pl'; ?>">
    <div class="wwm-top"><h1><span>W</span> <?php echo esc_html( brand() ); ?></h1>
    <form class="wwm-language" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" role="group" aria-label="Język / Language">
        <input type="hidden" name="action" value="wwm_language"><?php wp_nonce_field( 'wwm_language' ); ?>
        <button name="language" value="pl" lang="pl" aria-pressed="<?php echo english() ? 'false' : 'true'; ?>">Polski</button>
        <button name="language" value="en" lang="en" aria-pressed="<?php echo english() ? 'true' : 'false'; ?>">English</button>
    </form></div>
    <?php if ( isset( $_GET['saved'] ) ) : ?>
        <p class="wwm-saved" role="status"><?php echo esc_html( label( 'Ustawienia zapisane.', 'Settings saved.' ) ); ?></p>
    <?php endif; ?>
    <?php document_list(); template_gallery(); ?>
    <h2><?php echo esc_html( label( 'Skróty', 'Shortcuts' ) ); ?></h2>
    <nav class="wwm-links">
    <?php foreach ( $links as $path => $name ) echo '<a href="' . esc_url( admin_url( $path ) ) . '">' . esc_html( $name ) . '</a>'; ?>
    </nav>
    <?php
    if ( ! $admin ) { echo '</div>'; return; }
    $seo = seo_plugins();
    $origin = array_flip( [ 'host', 'scheme', 'port' ] );
    $same = array_intersect_key( wp_parse_url( admin_url() ), $origin ) === array_intersect_key( wp_parse_url( home_url() ), $origin );
    $modern = method_exists( 'WP_HTML_Tag_Processor', 'set_modifiable_text' );
    $public = (bool) get_option( 'blog_public' );
    $cache = defined( 'WP_CACHE' ) && WP_CACHE;
    // Name, value, needs attention.
    $checks = [
        [ 'WordPress', get_bloginfo( 'version' ) . ( $modern ? '' : label( ' · Edycja wizualna wymaga 6.7+', ' · Visual editing requires 6.7+' ) ), ! $modern ],
        [ 'PHP', PHP_VERSION, false ],
        [ 'Elementor', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : label( 'Nieaktywny. Edycja wizualna niedostępna.', 'Inactive. Visual editing unavailable.' ), ! defined( 'ELEMENTOR_VERSION' ) ],
        [ 'WooCommerce', defined( 'WC_VERSION' ) ? WC_VERSION : label( 'Nieaktywny', 'Inactive' ), false ],
        [ 'SEO', count( $seo ) > 1 ? implode( ', ', $seo ) . label( ' · Sprawdź konflikt.', ' · Check for conflicts.' ) : ( implode( ', ', $seo ) ?: label( 'Nie wykryto znanego dodatku', 'No recognised SEO plugin' ) ), count( $seo ) > 1 ],
        [ label( 'Motyw', 'Theme' ), wp_get_theme()->get( 'Name' ), false ],
        [ label( 'Domena podglądu', 'Preview origin' ), $same ? label( 'Zgodna', 'Matches' ) : label( 'Różne adresy mogą blokować podgląd', 'Different origins may block preview' ), ! $same ],
        [ label( 'Widoczność strony', 'Site visibility' ), $public ? label( 'Indeksowanie dozwolone w ustawieniach WP', 'Indexing allowed in WP settings' ) : label( 'WordPress zniechęca do indeksowania', 'WordPress discourages indexing' ), ! $public ],
        [ 'Cache', $cache ? label( 'Sprawdź wykluczenie wwm_canvas', 'Check exclusion for wwm_canvas' ) : label( 'WP_CACHE wyłączone', 'WP_CACHE off' ), $cache ],
    ];
    usort( $checks, function ( $a, $b ) { return $b[2] <=> $a[2]; } );
    $issues = count( array_filter( array_column( $checks, 2 ) ) );
    echo '<h2>' . esc_html( label( 'Ustawienia', 'Settings' ) ) . '</h2><form class="wwm-settings" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post"><input type="hidden" name="action" value="wwm_options">';
    wp_nonce_field( 'wwm_options' );
    ?>
    <label for="wwm-language"><?php echo esc_html( label( 'Domyślny język', 'Default language' ) ); ?></label>
    <div><select id="wwm-language" name="language" aria-describedby="wwm-language-help"><option value=""><?php echo esc_html( label( 'Jak w WordPressie', 'Same as WordPress' ) ); ?></option><option value="pl" <?php selected( option('language'), 'pl' ); ?>>Polski</option><option value="en" <?php selected( option('language'), 'en' ); ?>>English (UK)</option></select>
        <small id="wwm-language-help"><?php echo esc_html( label( 'Dla osób, które nie wybrały języka przełącznikiem u góry.', 'For people who have not chosen a language with the switch above.' ) ); ?></small></div>
    <label for="wwm-brand"><?php echo esc_html( label( 'Nazwa', 'Name' ) ); ?></label>
    <input id="wwm-brand" type="text" name="brand" maxlength="35" value="<?php echo esc_attr( brand() ); ?>">
    <label for="wwm-logo">Logo</label>
    <div><input id="wwm-logo" type="url" name="logo" placeholder="https://" aria-describedby="wwm-logo-help" value="<?php echo esc_attr( option('logo') ); ?>">
        <small id="wwm-logo-help"><?php echo esc_html( label( 'Adres obrazu HTTPS. Zastępuje literę W w edytorze.', 'HTTPS image address. Replaces the W in the editor.' ) ); ?></small></div>
    <label class="wwm-check"><input type="checkbox" name="client" <?php checked( option('client') ); ?>><span><b><?php echo esc_html( label( 'Tryb klienta', 'Client mode' ) ); ?></b>
        <small><?php echo esc_html( label( 'Osoby bez uprawnień administratora zmieniają w WWM tylko tekst i zdjęcia. Nie ogranicza innych edytorów.', 'Non-admins can only change text and images in WWM. Other editors are unaffected.' ) ); ?></small></span></label>
    <label class="wwm-check"><input type="checkbox" name="updates" <?php checked( option('updates') ); ?>><span><b><?php echo esc_html( label( 'Sprawdzaj aktualizacje w GitHub Releases', 'Check GitHub Releases for updates' ) ); ?></b>
        <small><?php echo esc_html( label( 'Automatyczną instalację włącz osobno w panelu Wtyczki.', 'Enable automatic installation separately under Plugins.' ) ); ?></small></span></label>
    <button class="button button-primary"><?php echo esc_html( label( 'Zapisz ustawienia', 'Save settings' ) ); ?></button>
    </form>
    <details class="wwm-checks"<?php echo $issues ? ' open' : ''; ?>><summary><?php
        echo esc_html( label( 'Diagnostyka', 'Diagnostics' ) );
        echo '<span class="' . ( $issues ? 'warn' : 'fine' ) . '">' . esc_html( $issues ? label( 'Do sprawdzenia: ', 'To review: ' ) . $issues : label( 'Bez uwag', 'No issues' ) ) . '</span>';
    ?></summary><table class="widefat">
    <?php foreach ( $checks as [ $name, $value, $warn ] ) echo '<tr' . ( $warn ? ' class="warn"' : '' ) . '><th scope="row">' . esc_html( $name ) . '</th><td>' . esc_html( $value ) . '</td></tr>'; ?>
    </table></details></div>
    <?php
}

// Start with the task: documents that can be opened in the visual editor.
function document_list() {
    $find = isset( $_GET['find'] ) && is_string( $_GET['find'] ) ? sanitize_text_field( wp_unslash( $_GET['find'] ) ) : '';
    $query = new \WP_Query( [
        'post_type' => types(), 'post_status' => [ 'publish', 'draft', 'pending', 'private', 'future' ],
        'meta_key' => '_elementor_data', 's' => $find, 'posts_per_page' => 50,
        'orderby' => 'modified', 'order' => 'DESC', 'no_found_rows' => true, 'ignore_sticky_posts' => true,
    ] );
    $posts = array_filter( $query->posts, function ( $post ) { return text_access( $post->ID ); } );
    $rest = max( 0, count( $posts ) - 12 );
    $posts = array_slice( $posts, 0, 12 );
    ?>
    <div class="wwm-head"><h2><?php echo esc_html( label( 'Edytuj stronę', 'Edit a page' ) ); ?></h2>
    <?php if ( $posts || '' !== $find ) : ?>
        <form method="get" role="search"><input type="hidden" name="post_type" value="page"><input type="hidden" name="page" value="wwm-visual">
        <input type="search" name="find" value="<?php echo esc_attr( $find ); ?>" placeholder="<?php echo esc_attr( label( 'Szukaj strony', 'Find a page' ) ); ?>" aria-label="<?php echo esc_attr( label( 'Szukaj strony', 'Find a page' ) ); ?>">
        <button class="button"><?php echo esc_html( label( 'Szukaj', 'Search' ) ); ?></button></form>
    <?php endif; ?></div>
    <?php
    if ( ! $posts ) {
        if ( '' !== $find ) {
            $text = label( 'Nie znaleziono strony pasującej do wyszukiwania.', 'No page matches your search.' );
        } elseif ( ! did_action( 'elementor/loaded' ) ) {
            $text = label( 'Włącz Elementora, aby edytować strony wizualnie.', 'Activate Elementor to edit pages visually.' );
        } else {
            $text = label( 'Nie ma tu jeszcze stron z Elementora, które możesz edytować. Strony blokowe edytujesz w edytorze WordPressa, w panelu WWM.', 'There are no Elementor pages you can edit yet. For block pages, open the WWM sidebar in the WordPress editor.' );
        }
        echo '<p class="wwm-empty">' . esc_html( $text );
        if ( '' !== $find ) echo ' <a href="' . esc_url( studio_url( 0 ) ) . '">' . esc_html( label( 'Pokaż wszystkie', 'Show all' ) ) . '</a>';
        echo '</p>';
        return;
    }
    echo '<ul class="wwm-docs">';
    foreach ( $posts as $post ) {
        $title = get_the_title( $post ) ?: label( '(bez tytułu)', '(no title)' );
        // Own labels, because WordPress may run in a different language than this panel.
        $kinds = [ 'page' => label( 'Strona', 'Page' ), 'post' => label( 'Wpis', 'Post' ), 'product' => label( 'Produkt', 'Product' ) ];
        $states = [ 'draft' => label( 'szkic', 'draft' ), 'pending' => label( 'oczekuje na przegląd', 'pending review' ), 'private' => label( 'prywatna', 'private' ), 'future' => label( 'zaplanowana', 'scheduled' ) ];
        $meta = [ $kinds[ $post->post_type ] ?? $post->post_type ];
        if ( isset( $states[ $post->post_status ] ) ) $meta[] = $states[ $post->post_status ];
        $meta[] = label( 'zmieniono ', 'edited ' ) . get_post_modified_time( 'd.m.Y, H:i', false, $post );
        echo '<li><div><a class="wwm-title" href="' . esc_url( studio_url( $post->ID ) ) . '">' . esc_html( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ) . '</a><small>' . esc_html( implode( ' · ', $meta ) ) . '</small></div>';
        if ( is_post_publicly_viewable( $post ) ) echo '<a class="wwm-view" href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( label( 'Zobacz', 'View' ) ) . '</a>';
        echo '<a class="button button-primary" href="' . esc_url( studio_url( $post->ID ) ) . '" aria-label="' . esc_attr( label( 'Edytuj wizualnie: ', 'Edit visually: ' ) . wp_strip_all_tags( $title ) ) . '">' . esc_html( label( 'Edytuj', 'Edit' ) ) . '</a></li>';
    }
    echo '</ul>';
    if ( $rest ) echo '<p>' . esc_html( label( 'Widać 12 ostatnio zmienianych stron. Pozostałe znajdziesz wyszukiwarką.', 'Showing the 12 most recently edited pages. Use search to find the others.' ) ) . '</p>';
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
