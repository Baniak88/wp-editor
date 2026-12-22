<?php
namespace WWM\ContentEditor;
defined( 'ABSPATH' ) || exit;

/*
 * Page templates made of core blocks only, so pages keep working without WWM.
 * Illustrations are original and copied to the media library when a page is created.
 */

function template_list() {
    return [
        'restaurant' => [ label( 'Restauracja', 'Restaurant' ), label( 'Menu z cenami, godziny i rezerwacje', 'Menu with prices, opening hours and bookings' ), label( 'Zielony obrus w kratę, talerz makaronu, pomidory i kieliszek', 'Green checked tablecloth with a plate of pasta, tomatoes and a glass' ) ],
        'builder' => [ label( 'Remonty i wykończenia', 'Building and renovation' ), label( 'Zakres prac, etapy i pytania', 'Services, project stages and questions' ), label( 'Pokój w trakcie remontu z drabiną i pomalowaną ścianą', 'Room being renovated, with a ladder and a half-painted wall' ) ],
        'salon' => [ label( 'Salon urody', 'Hair and beauty' ), label( 'Cennik usług i umawianie wizyt', 'Price list and appointments' ), label( 'Fotel fryzjerski przed okrągłym lustrem', 'Salon chair in front of a round mirror' ) ],
        'physio' => [ label( 'Fizjoterapia', 'Physiotherapy' ), label( 'Wskazania, przebieg wizyty i pytania', 'Conditions, what to expect and questions' ), label( 'Osoba ćwicząca na macie przy oknie', 'Person exercising on a mat by a window' ) ],
        'accounting' => [ label( 'Biuro rachunkowe', 'Accountancy' ), label( 'Pakiety, zakres obsługi i kontakt', 'Packages, what is included and contact' ), label( 'Biurko z laptopem, segregatorami i kawą', 'Desk with a laptop, binders and coffee' ) ],
    ];
}

/* ---------- Block markup ---------- */

// Returns [ classes, inline CSS ] matching what the block editor saves for a style attribute.
function tpl_css( $style ) {
    $class = [];
    $css = '';
    if ( isset( $style['color']['text'] ) ) { $class[] = 'has-text-color'; $css .= 'color:' . $style['color']['text'] . ';'; }
    if ( isset( $style['color']['background'] ) ) { $class[] = 'has-background'; $css .= 'background-color:' . $style['color']['background'] . ';'; }
    foreach ( [ 'margin', 'padding' ] as $box ) {
        foreach ( $style['spacing'][ $box ] ?? [] as $side => $v ) $css .= $box . '-' . $side . ':' . $v . ';';
    }
    foreach ( [ 'fontSize' => 'font-size', 'lineHeight' => 'line-height', 'fontFamily' => 'font-family', 'fontWeight' => 'font-weight', 'letterSpacing' => 'letter-spacing' ] as $key => $name ) {
        if ( isset( $style['typography'][ $key ] ) ) $css .= $name . ':' . $style['typography'][ $key ] . ';';
    }
    foreach ( $style['border'] ?? [] as $key => $v ) {
        if ( 'radius' === $key ) $css .= 'border-radius:' . $v . ';';
        else foreach ( $v as $part => $x ) $css .= 'border-' . $key . '-' . $part . ':' . $x . ';';
    }
    return [ $class, rtrim( $css, ';' ) ];
}

function tpl_tag( $tag, $classes, $css, $inner, $more = '' ) {
    return '<' . $tag . ( $classes ? ' class="' . implode( ' ', $classes ) . '"' : '' ) . $more
        . ( '' !== $css ? ' style="' . esc_attr( $css ) . '"' : '' ) . '>' . $inner . '</' . $tag . '>';
}

function tpl_block( $name, $attrs, $html ) {
    return get_comment_delimited_block_content( $name, $attrs, "\n" . $html . "\n" ) . "\n";
}

function tpl_group( $inner, $style = [], $layout = [ 'type' => 'default' ], $attrs = [] ) {
    [ $class, $css ] = tpl_css( $style );
    $anchor = $attrs['anchor'] ?? '';
    unset( $attrs['anchor'] ); // Read back from the id attribute by the editor.
    if ( $style ) $attrs['style'] = $style;
    $attrs['layout'] = $layout;
    array_unshift( $class, 'wp-block-group' );
    if ( isset( $attrs['align'] ) ) $class[] = 'align' . $attrs['align'];
    if ( isset( $attrs['className'] ) ) $class[] = $attrs['className'];
    return tpl_block( 'core/group', $attrs, tpl_tag( 'div', $class, $css, $inner, $anchor ? ' id="' . $anchor . '"' : '' ) );
}

// Full-width band with centred content.
function tpl_band( $inner, $bg, $ink, $anchor = '', $top = 'clamp(48px,7vw,96px)', $bottom = null ) {
    return tpl_group( $inner, [
        'color' => [ 'background' => $bg, 'text' => $ink ],
        'spacing' => [ 'padding' => [ 'top' => $top, 'right' => '24px', 'bottom' => $bottom ?? $top, 'left' => '24px' ], 'margin' => [ 'top' => '0', 'bottom' => '0' ] ],
    ], [ 'type' => 'constrained', 'contentSize' => '1120px' ], [ 'align' => 'full', 'className' => 'wwm-fx' ] + ( $anchor ? [ 'anchor' => $anchor ] : [] ) );
}

function tpl_heading( $text, $level, $size, $color, $more = [], $center = false ) {
    $style = [ 'color' => [ 'text' => $color ], 'typography' => $more + [ 'fontSize' => $size, 'lineHeight' => '1.1' ] ];
    [ $class, $css ] = tpl_css( $style );
    array_unshift( $class, 'wp-block-heading' );
    $attrs = [ 'style' => $style ];
    if ( 2 !== $level ) $attrs['level'] = $level;
    if ( $center ) { $attrs['textAlign'] = 'center'; $class[] = 'has-text-align-center'; }
    return tpl_block( 'core/heading', $attrs, tpl_tag( 'h' . $level, $class, $css, $text ) );
}

function tpl_text( $text, $size = '17px', $more = [], $center = false ) {
    $style = [ 'typography' => $more + [ 'fontSize' => $size, 'lineHeight' => '1.6' ] ];
    [ $class, $css ] = tpl_css( $style );
    $attrs = [ 'style' => $style ];
    if ( $center ) { $attrs['align'] = 'center'; $class[] = 'has-text-align-center'; }
    return tpl_block( 'core/paragraph', $attrs, tpl_tag( 'p', $class, $css, $text ) );
}

// Each button: [ text, link, background, ink ].
function tpl_buttons( $buttons, $radius = '4px', $center = false ) {
    $html = '';
    foreach ( $buttons as [ $text, $url, $bg, $ink ] ) {
        $style = [ 'color' => [ 'background' => $bg, 'text' => $ink ], 'border' => [ 'radius' => $radius ] ];
        [ $class, $css ] = tpl_css( $style );
        $link = tpl_tag( 'a', array_merge( [ 'wp-block-button__link' ], $class, [ 'wp-element-button' ] ), $css, $text, ' href="' . esc_url( $url ) . '"' );
        $html .= tpl_block( 'core/button', [ 'style' => $style ], '<div class="wp-block-button">' . $link . '</div>' );
    }
    return tpl_block( 'core/buttons', $center ? [ 'layout' => [ 'type' => 'flex', 'justifyContent' => 'center' ] ] : [], '<div class="wp-block-buttons">' . $html . '</div>' );
}

function tpl_image( $image, $ratio, $radius = '0px', $effect = '' ) {
    $attrs = [ 'aspectRatio' => $ratio, 'scale' => 'cover', 'sizeSlug' => 'full', 'linkDestination' => 'none', 'style' => [ 'border' => [ 'radius' => $radius ] ] ];
    if ( $image['id'] ) $attrs = [ 'id' => $image['id'] ] + $attrs;
    if ( $effect ) $attrs['className'] = 'wwm-fx-' . $effect;
    return tpl_block( 'core/image', $attrs, '<figure class="wp-block-image ' . 'size-full has-custom-border' . ( $effect ? ' wwm-fx-' . $effect : '' ) . '"><img src="' . esc_url( $image['url'] ) . '" alt="' . esc_attr( $image['alt'] ) . '"'
        . ( $image['id'] ? ' class="wp-image-' . (int) $image['id'] . '"' : '' ) . ' style="border-radius:' . $radius . ';aspect-ratio:' . $ratio . ';object-fit:cover"/></figure>' );
}

// Columns take [ content, width, style ]. Width and style are optional.
function tpl_columns( $columns, $gap = '40px', $center = false ) {
    $html = '';
    foreach ( $columns as $column ) {
        [ $inner, $width, $style ] = $column + [ '', '', [] ];
        [ $class, $css ] = tpl_css( $style );
        $attrs = [];
        array_unshift( $class, 'wp-block-column' );
        if ( $center ) { $attrs['verticalAlignment'] = 'center'; $class[] = 'is-vertically-aligned-center'; }
        if ( $width ) { $attrs['width'] = $width; $css .= ( $css ? ';' : '' ) . 'flex-basis:' . $width; }
        if ( $style ) $attrs['style'] = $style;
        $html .= tpl_block( 'core/column', $attrs, tpl_tag( 'div', $class, $css, $inner ) );
    }
    $attrs = [ 'style' => [ 'spacing' => [ 'blockGap' => [ 'top' => $gap, 'left' => $gap ] ] ] ];
    if ( $center ) $attrs['verticalAlignment'] = 'center';
    return tpl_block( 'core/columns', $attrs, '<div class="wp-block-columns' . ( $center ? ' are-vertically-aligned-center' : '' ) . '">' . $html . '</div>' );
}

// Name on the left, price or hours on the right.
function tpl_rows( $rows, $line, $size = '18px' ) {
    $html = '';
    foreach ( $rows as $row ) {
        $left = tpl_text( $row[0], $size, [ 'fontWeight' => '600' ] ) . ( isset( $row[2] ) ? tpl_text( $row[2], '15px' ) : '' );
        $html .= tpl_group(
            tpl_group( $left, [ 'spacing' => [ 'blockGap' => '2px' ], 'layout' => [ 'selfStretch' => 'fixed', 'flexSize' => '62%' ] ] ) . tpl_text( str_replace( ' ', '&nbsp;', $row[1] ), $size, [ 'fontWeight' => '600' ] ),
            [ 'spacing' => [ 'padding' => [ 'top' => '14px', 'bottom' => '14px' ], 'margin' => [ 'top' => '0', 'bottom' => '0' ] ],
              'border' => [ 'bottom' => [ 'color' => $line, 'style' => 'solid', 'width' => '1px' ] ] ],
            [ 'type' => 'flex', 'flexWrap' => 'nowrap', 'justifyContent' => 'space-between', 'verticalAlignment' => 'top' ]
        );
    }
    return tpl_group( $html, [ 'spacing' => [ 'blockGap' => '0' ] ] );
}

function tpl_faq( $items, $line ) {
    $html = '';
    foreach ( $items as [ $question, $answer ] ) {
        $style = [ 'typography' => [ 'fontSize' => '18px' ], 'spacing' => [ 'padding' => [ 'top' => '16px', 'bottom' => '16px' ] ], 'border' => [ 'bottom' => [ 'color' => $line, 'style' => 'solid', 'width' => '1px' ] ] ];
        [ , $css ] = tpl_css( $style );
        $html .= tpl_block( 'core/details', [ 'style' => $style ], tpl_tag( 'details', [ 'wp-block-details' ], $css, '<summary>' . $question . '</summary>' . tpl_text( $answer ) ) );
    }
    return tpl_group( $html, [ 'spacing' => [ 'blockGap' => '0' ] ] );
}

/* ---------- Templates ---------- */

function template_content( $key, $image, $top ) {
    $mail = 'mailto:kontakt@example.com';
    $tel = 'tel:+48000000000';
    $phone = '+48 000 000 000';
    $address = label( 'ul. Przykładowa 1, 00-000 Miasto', '1 Example Street, Town, AB1 2CD' );
    $price = function ( $pln, $gbp ) { return label( $pln . ' zł', '£' . $gbp ); };
    $big = 'clamp(40px,6vw,76px)';
    $mid = 'clamp(30px,3.6vw,46px)';

    if ( 'restaurant' === $key ) {
        [ $sun, $plum, $white, $line ] = [ '#ffc93c', '#3b1030', '#ffffff', '#e3d5df' ];
        $serif = [ 'fontFamily' => 'Georgia,serif', 'fontWeight' => '400' ];
        return tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Domowy makaron i stół dla całej rodziny', 'Fresh pasta and a table for the whole family' ), $top, $big, $plum, $serif )
                    . tpl_text( label( 'Gotujemy codziennie od rana. Karta jest krótka i zmienia się razem z sezonem.', 'We cook from scratch every morning. The menu is short and follows the seasons.' ), '20px' )
                    . tpl_buttons( [ [ label( 'Zarezerwuj stolik', 'Book a table' ), '#rezerwacja', $plum, $white ], [ label( 'Zobacz menu', 'See the menu' ), '#menu', $white, $plum ] ], '40px' ), '50%' ],
                [ tpl_image( $image, '4/5', '18px', 'turn' ), '50%' ],
            ], '56px', true ), $sun, $plum )
        . tpl_band( tpl_heading( 'Menu', 2, $mid, $plum, $serif ) . tpl_columns( [
                [ tpl_heading( label( 'Makarony', 'Pasta' ), 3, '24px', $plum, $serif ) . tpl_rows( [
                    [ label( 'Tagliatelle z grzybami', 'Mushroom tagliatelle' ), $price( 42, 14 ), label( 'Borowiki, masło, tymianek', 'Porcini, butter, thyme' ) ],
                    [ 'Pomodoro', $price( 34, 11 ), label( 'Pomidory, bazylia, parmezan', 'Tomato, basil, parmesan' ) ],
                    [ label( 'Ravioli ze szpinakiem', 'Spinach ravioli' ), $price( 39, 13 ), label( 'Ricotta, szałwia, orzechy', 'Ricotta, sage, walnuts' ) ],
                ], $line ) ],
                [ tpl_heading( label( 'Na początek i na deser', 'Starters and desserts' ), 3, '24px', $plum, $serif ) . tpl_rows( [
                    [ label( 'Zupa dnia', 'Soup of the day' ), $price( 19, 6 ), label( 'Podajemy z własnym chlebem', 'Served with our own bread' ) ],
                    [ 'Burrata', $price( 36, 10 ), label( 'Pieczone pomidory, oliwa', 'Roast tomatoes, olive oil' ) ],
                    [ 'Tiramisu', $price( 24, 7 ), label( 'Na espresso z naszego młynka', 'Made with freshly ground espresso' ) ],
                ], $line ) ],
            ], '64px' ) . tpl_text( label( 'O alergeny zapytaj obsługę.', 'Please ask us about allergens.' ), '15px' ), $white, $plum, 'menu' )
        . tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Zarezerwuj stolik', 'Book a table' ), 2, $mid, $sun, $serif ) . tpl_text( label( 'Zadzwoń lub napisz. Podaj dzień, godzinę i liczbę osób.', 'Call or email us with the day, time and number of guests.' ), '19px' )
                    . tpl_buttons( [ [ label( 'Zadzwoń', 'Call us' ), $tel, $sun, $plum ], [ label( 'Napisz', 'Email us' ), $mail, $white, $plum ] ], '40px' ) . tpl_text( $phone . '<br>' . $address ) ],
                [ tpl_heading( label( 'Godziny otwarcia', 'Opening hours' ), 3, '24px', $white, $serif ) . tpl_rows( [
                    [ label( 'Wtorek do czwartku', 'Tuesday to Thursday' ), '12:00–21:00' ], [ label( 'Piątek i sobota', 'Friday and Saturday' ), '12:00–23:00' ],
                    [ label( 'Niedziela', 'Sunday' ), '12:00–20:00' ], [ label( 'Poniedziałek', 'Monday' ), label( 'nieczynne', 'closed' ) ],
                ], '#7a4a6c' ) ],
            ], '64px' ), $plum, $white, 'rezerwacja' );
    }

    if ( 'builder' === $key ) {
        [ $orange, $black, $white, $grey ] = [ '#ff6b1a', '#161616', '#ffffff', '#f0f0ee' ];
        $bold = [ 'fontWeight' => '800', 'letterSpacing' => '-0.02em' ];
        $service = function ( $name, $text ) use ( $black, $bold ) {
            return [ tpl_heading( $name, 3, '23px', $black, $bold ) . tpl_text( $text ), '', [ 'spacing' => [ 'padding' => [ 'top' => '20px' ] ], 'border' => [ 'top' => [ 'color' => $black, 'style' => 'solid', 'width' => '4px' ] ] ] ];
        };
        $step = function ( $n, $name, $text ) use ( $black, $bold ) {
            return tpl_columns( [ [ tpl_heading( $n . '. ' . $name, 3, '26px', $black, $bold ), '40%' ], [ tpl_text( $text, '18px' ), '60%' ] ], '24px' );
        };
        return tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Remont od projektu do odbioru kluczy', 'Your renovation, from first plan to final keys' ), $top, $big, $black, $bold ), '64%' ],
                [ tpl_text( label( 'Mieszkania, domy i lokale. Jedna ekipa, jeden kosztorys i jedna osoba do kontaktu.', 'Flats, houses and shops. One team, one quote and one person to call.' ), '19px' ) . tpl_buttons( [ [ label( 'Zamów wycenę', 'Get a quote' ), '#kontakt', $orange, $black ] ], '0px' ), '36%' ],
            ], '48px', true ) . tpl_image( $image, '21/9', '0px', 'paint' ), $white, $black, '', 'clamp(40px,6vw,80px)' )
        . tpl_band( tpl_heading( label( 'Co robimy', 'What we do' ), 2, $mid, $black, $bold ) . tpl_columns( [
                $service( label( 'Łazienki', 'Bathrooms' ), label( 'Hydraulika, izolacja, płytki i montaż wyposażenia.', 'Plumbing, waterproofing, tiling and fitting.' ) ),
                $service( label( 'Mieszkania pod klucz', 'Full renovations' ), label( 'Od wyburzeń po malowanie i sprzątanie po budowie.', 'From demolition to painting and the final clean.' ) ),
                $service( label( 'Instalacje', 'Electrics and heating' ), label( 'Elektryka i ogrzewanie z pomiarami i protokołem.', 'Installed, tested and handed over with paperwork.' ) ),
            ], '32px' ), $grey, $black )
        . tpl_band( tpl_heading( label( 'Jak pracujemy', 'How we work' ), 2, $mid, $black, $bold )
                . $step( 1, label( 'Oględziny', 'Site visit' ), label( 'Przyjeżdżamy, mierzymy i spisujemy, czego potrzebujesz.', 'We visit, measure and note down what you need.' ) )
                . $step( 2, label( 'Kosztorys', 'Quote' ), label( 'Dostajesz ceny robocizny i materiałów w osobnych pozycjach.', 'You get labour and materials listed separately.' ) )
                . $step( 3, label( 'Prace', 'Building work' ), label( 'Raz w tygodniu wysyłamy zdjęcia i plan na kolejne dni.', 'Once a week we send photos and the plan for the days ahead.' ) )
                . $step( 4, label( 'Odbiór', 'Handover' ), label( 'Sprawdzamy wszystko razem z Tobą i poprawiamy usterki.', 'We check everything with you and fix any snags.' ) ), $orange, $black )
        . tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Częste pytania', 'Common questions' ), 2, $mid, $black, $bold ), '36%' ],
                [ tpl_faq( [
                    [ label( 'Ile trwa remont łazienki?', 'How long does a bathroom take?' ), label( 'Wpisz typowy czas i od czego zależy.', 'Add your usual timescale and what affects it.' ) ],
                    [ label( 'Czy kupujecie materiały?', 'Do you buy the materials?' ), label( 'Opisz, kto zamawia materiały i jak je rozliczasz.', 'Explain who orders materials and how they are billed.' ) ],
                    [ label( 'Czy dajecie gwarancję?', 'Is the work guaranteed?' ), label( 'Podaj warunki i okres gwarancji.', 'Add the terms and length of your guarantee.' ) ],
                ], '#c9c9c5' ), '64%' ],
            ], '48px' ), $white, $black )
        . tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Opowiedz nam o swoim remoncie', 'Tell us about your project' ), 2, $mid, $white, $bold ) . tpl_text( label( 'Napisz, co chcesz zrobić, podaj metraż i miejscowość.', 'Tell us what you have in mind, the size and the location.' ), '19px' ), '60%' ],
                [ tpl_buttons( [ [ label( 'Napisz do nas', 'Email us' ), $mail, $orange, $black ] ], '0px' ) . tpl_text( $phone . '<br>' . $address, '18px' ), '40%' ],
            ], '48px', true ), $black, $white, 'kontakt' );
    }

    if ( 'salon' === $key ) {
        [ $pink, $wine, $white, $red ] = [ '#f7c4d4', '#4b0d26', '#ffffff', '#c8203f' ];
        $serif = [ 'fontFamily' => 'Didot,Bodoni MT,Georgia,serif', 'fontWeight' => '400' ];
        return tpl_band( tpl_heading( label( 'Włosy, które układają się same', 'Hair that falls into place' ), $top, 'clamp(42px,5.8vw,84px)', $wine, $serif, true )
                . tpl_text( label( 'Strzyżenie, koloryzacja i pielęgnacja. Zaczynamy od rozmowy o tym, ile czasu masz rano.', 'Cuts, colour and care. We start by asking how much time you have in the morning.' ), '20px', [], true )
                . tpl_buttons( [ [ label( 'Umów wizytę', 'Book a visit' ), '#wizyta', $red, $white ] ], '40px', true ) . tpl_image( $image, '16/9', '400px 400px 0px 0px', 'lift' ), $pink, $wine, '', 'clamp(48px,6vw,88px)', '0px' )
        . tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Cennik', 'Prices' ), 2, $mid, $wine, $serif ) . tpl_text( label( 'Ostateczną cenę koloryzacji podajemy po konsultacji, przed rozpoczęciem.', 'We confirm the final price of colour work at your consultation, before we start.' ) ), '34%' ],
                [ tpl_rows( [
                    [ label( 'Strzyżenie z modelowaniem', 'Cut and blow-dry' ), $price( 160, 48 ), label( '60 minut', '60 minutes' ) ],
                    [ label( 'Koloryzacja odrostów', 'Root colour' ), label( 'od 220 zł', 'from £60' ), label( '90 minut', '90 minutes' ) ],
                    [ 'Balayage', label( 'od 480 zł', 'from £130' ), label( '3 godziny, ze strzyżeniem', '3 hours, cut included' ) ],
                    [ label( 'Pielęgnacja włosów', 'Hair treatment' ), $price( 120, 35 ), label( '45 minut', '45 minutes' ) ],
                    [ 'Manicure', $price( 110, 32 ), label( '60 minut', '60 minutes' ) ],
                ], '#ecccd6', '20px' ), '66%' ],
            ], '64px' ), $white, $wine, 'cennik' )
        . tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Pierwsza wizyta', 'Your first visit' ), 2, $mid, $white, $serif ), '34%' ],
                [ tpl_text( label( 'Przyjdź z włosami takimi, jakie nosisz na co dzień. Zabierz zdjęcie fryzury, która Ci się podoba, i takiej, której nie chcesz.', 'Come with your hair the way you usually wear it. Bring a photo of a style you like, and one you don’t.' ), 'clamp(20px,2.4vw,28px)', [ 'lineHeight' => '1.45' ] )
                    . tpl_text( label( 'Jeśli musisz odwołać wizytę, daj znać dzień wcześniej.', 'If you need to cancel, please let us know the day before.' ) ), '66%' ],
            ], '64px' ), $red, $white )
        . tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Umów wizytę', 'Book a visit' ), 2, $mid, $pink, $serif ) . tpl_buttons( [ [ label( 'Zadzwoń', 'Call us' ), $tel, $pink, $wine ], [ label( 'Napisz', 'Email us' ), $mail, $white, $wine ] ], '40px' ) . tpl_text( $phone . '<br>' . $address, '18px' ) ],
                [ tpl_rows( [ [ label( 'Poniedziałek do piątku', 'Monday to Friday' ), '9:00–20:00' ], [ label( 'Sobota', 'Saturday' ), '9:00–15:00' ], [ label( 'Niedziela', 'Sunday' ), label( 'nieczynne', 'closed' ) ] ], '#85405a' ) ],
            ], '64px' ), $wine, $white, 'wizyta' );
    }

    if ( 'physio' === $key ) {
        [ $teal, $mint, $coral, $white, $ink ] = [ '#0a4d52', '#d3f1e4', '#ff8a70', '#ffffff', '#0b2f32' ];
        $soft = [ 'fontWeight' => '600', 'letterSpacing' => '-0.02em' ];
        $card = function ( $name, $text ) use ( $ink, $white, $soft ) {
            return [ tpl_heading( $name, 3, '22px', $ink, $soft ) . tpl_text( $text ), '', [ 'color' => [ 'background' => $white ], 'spacing' => [ 'padding' => [ 'top' => '28px', 'right' => '26px', 'bottom' => '28px', 'left' => '26px' ] ], 'border' => [ 'radius' => '20px' ] ] ];
        };
        $step = function ( $time, $name, $text ) use ( $white, $coral, $soft ) {
            return [ tpl_text( $time, '18px', [ 'fontWeight' => '600' ] ) . tpl_heading( $name, 3, '26px', $white, $soft ) . tpl_text( $text ), '', [ 'spacing' => [ 'padding' => [ 'top' => '20px' ] ], 'border' => [ 'top' => [ 'color' => $coral, 'style' => 'solid', 'width' => '3px' ] ] ] ];
        };
        return tpl_band( tpl_columns( [
                [ tpl_image( $image, '1/1', '28px', 'open' ), '46%' ],
                [ tpl_heading( label( 'Wróć do swobodnego ruchu', 'Get moving comfortably again' ), $top, $big, $white, $soft ) . tpl_text( label( 'Badamy, skąd bierze się problem, i układamy plan ćwiczeń, który zmieścisz w swoim tygodniu.', 'We look for the cause and build an exercise plan that fits into your week.' ), '20px' )
                    . tpl_buttons( [ [ label( 'Umów wizytę', 'Book an appointment' ), '#kontakt', $coral, $ink ] ], '40px' ), '54%' ],
            ], '64px', true ), $teal, $white )
        . tpl_band( tpl_heading( label( 'Z czym możesz przyjść', 'What we can help with' ), 2, $mid, $ink, $soft ) . tpl_columns( [
                $card( label( 'Kręgosłup i szyja', 'Back and neck' ), label( 'Ból po długim siedzeniu, sztywność rano, napięcie karku.', 'Pain after sitting, morning stiffness, a tense neck.' ) ),
                $card( label( 'Urazy sportowe', 'Sports injuries' ), label( 'Skręcenia, przeciążenia i powrót do treningu.', 'Sprains, overuse and getting back to training.' ) ),
                $card( label( 'Po operacji', 'After surgery' ), label( 'Rehabilitacja zgodna z zaleceniami lekarza prowadzącego.', 'Rehabilitation that follows your surgeon’s advice.' ) ),
            ], '24px' ), $mint, $ink )
        . tpl_band( tpl_heading( label( 'Jak wygląda pierwsza wizyta', 'What happens at your first visit' ), 2, $mid, $white, $soft ) . tpl_columns( [
                $step( label( '15 minut', '15 minutes' ), label( 'Rozmowa', 'Conversation' ), label( 'Pytamy o objawy, pracę i codzienny ruch.', 'We ask about symptoms, work and daily activity.' ) ),
                $step( label( '20 minut', '20 minutes' ), label( 'Badanie', 'Assessment' ), label( 'Sprawdzamy zakres ruchu, siłę i to, co nasila ból.', 'We check movement, strength and what makes it worse.' ) ),
                $step( label( '25 minut', '25 minutes' ), label( 'Terapia i plan', 'Treatment and plan' ), label( 'Pokazujemy ćwiczenia i ustalamy, co dalej.', 'We teach you the exercises and agree next steps.' ) ),
            ], '36px' ), $teal, $white )
        . tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Zanim przyjdziesz', 'Before you come' ), 2, $mid, $ink, $soft ), '36%' ],
                [ tpl_faq( [
                    [ label( 'Czy potrzebuję skierowania?', 'Do I need a referral?' ), label( 'Opisz zasady dla wizyt prywatnych i refundowanych.', 'Explain how it works for private and insured patients.' ) ],
                    [ label( 'Co zabrać?', 'What should I bring?' ), label( 'Wygodny strój oraz wyniki badań, jeśli je masz.', 'Comfortable clothes and any scans or test results you have.' ) ],
                    [ label( 'Ile kosztuje wizyta?', 'How much is a session?' ), label( 'Wpisz aktualne ceny pierwszej i kolejnej wizyty.', 'Add current prices for first and follow-up sessions.' ) ],
                ], '#c3d6d2' ), '64%' ],
            ], '48px' ), $white, $ink )
        . tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Umów wizytę', 'Book an appointment' ), 2, $mid, $ink, $soft ) . tpl_text( label( 'Oddzwaniamy w godzinach pracy gabinetu.', 'We return calls during clinic hours.' ), '19px' ), '56%' ],
                [ tpl_buttons( [ [ label( 'Zadzwoń', 'Call us' ), $tel, $ink, $white ], [ label( 'Napisz', 'Email us' ), $mail, $white, $ink ] ], '40px' ) . tpl_text( $phone . '<br>' . $address, '18px' ), '44%' ],
            ], '48px', true ), $coral, $ink, 'kontakt' );
    }

    if ( 'accounting' === $key ) {
        [ $blue, $lime, $white, $ink, $pale ] = [ '#1f3fe0', '#d8f34e', '#ffffff', '#0d1536', '#eaeefc' ];
        $tight = [ 'fontWeight' => '700', 'letterSpacing' => '-0.03em' ];
        $plan = function ( $name, $for, $cost, $text, $main = false ) use ( $blue, $lime, $white, $ink, $pale, $tight ) {
            $color = $main ? $white : $ink;
            return [ tpl_heading( $name, 3, '24px', $color, $tight ) . tpl_text( $for ) . tpl_text( $cost, '34px', [ 'fontWeight' => '700', 'lineHeight' => '1.2' ] ) . tpl_text( $text )
                . tpl_buttons( [ [ label( 'Zapytaj', 'Ask us' ), '#kontakt', $main ? $lime : $blue, $main ? $ink : $white ] ], '8px' ), '',
                [ 'color' => [ 'background' => $main ? $blue : $pale, 'text' => $color ], 'spacing' => [ 'padding' => [ 'top' => '32px', 'right' => '28px', 'bottom' => '32px', 'left' => '28px' ] ], 'border' => [ 'radius' => '12px' ] ] ];
        };
        return tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Ty prowadzisz firmę, my pilnujemy liczb', 'You run the business, we look after the numbers' ), $top, $big, $white, $tight ) . tpl_text( label( 'Księgowość, kadry i podatki dla jednoosobowych firm i spółek.', 'Bookkeeping, payroll and tax for sole traders and limited companies.' ), '20px' )
                    . tpl_buttons( [ [ label( 'Porozmawiajmy', 'Talk to us' ), '#kontakt', $lime, $ink ], [ label( 'Zobacz pakiety', 'See packages' ), '#pakiety', $white, $blue ] ], '8px' ), '56%' ],
                [ tpl_image( $image, '4/3', '12px', 'tilt' ), '44%' ],
            ], '56px', true ), $blue, $white )
        . tpl_band( tpl_heading( label( 'Pakiety', 'Packages' ), 2, $mid, $ink, $tight ) . tpl_columns( [
                $plan( 'Start', label( 'Jednoosobowa firma', 'Sole traders' ), label( 'od 250 zł', 'from £60' ), label( 'Do 20 dokumentów miesięcznie, rozliczenia podatkowe i przypomnienia o płatnościach.', 'Up to 20 documents a month, tax returns and payment reminders.' ) ),
                $plan( label( 'Firma', 'Company' ), label( 'Firma z pracownikami', 'Businesses with staff' ), label( 'od 600 zł', 'from £150' ), label( 'Do 60 dokumentów miesięcznie, kadry i płace oraz rozmowa o wynikach co miesiąc.', 'Up to 60 documents a month, payroll and a monthly call about your results.' ), true ),
                $plan( label( 'Spółka', 'Corporate' ), label( 'Pełna księgowość', 'Full accounts' ), label( 'od 1200 zł', 'from £300' ), label( 'Księgi rachunkowe, sprawozdanie roczne i raporty dla zarządu.', 'Ledgers, annual accounts and management reports.' ) ),
            ], '24px' ) . tpl_text( label( 'Ceny netto za miesiąc. Dokładną kwotę ustalamy po rozmowie.', 'Monthly prices excluding VAT. We confirm the exact fee after a call.' ), '15px' ), $white, $ink, 'pakiety' )
        . tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Co dostajesz co miesiąc', 'What you get every month' ), 2, $mid, $ink, $tight ), '42%' ],
                [ tpl_rows( [
                    [ label( 'Kwoty do zapłaty', 'Amounts to pay' ), label( 'e-mail', 'email' ), label( 'Podatki i składki z terminami i numerami kont', 'Taxes and contributions with dates and account numbers' ) ],
                    [ label( 'Podsumowanie wyniku', 'Results summary' ), 'PDF', label( 'Przychody, koszty i porównanie z poprzednim miesiącem', 'Income, costs and a comparison with last month' ) ],
                    [ label( 'Stały opiekun', 'Named accountant' ), label( 'telefon', 'phone' ), label( 'Jedna osoba, która zna Twoją firmę', 'One person who knows your business' ) ],
                ], '#8fa62a', '20px' ), '58%' ],
            ], '56px' ), $lime, $ink )
        . tpl_band( tpl_columns( [
                [ tpl_heading( label( 'Zmieniasz biuro? Zajmiemy się przejęciem dokumentów', 'Switching accountants? We’ll handle the move' ), 2, $mid, $white, $tight ), '56%' ],
                [ tpl_text( label( 'Napisz, czym zajmuje się Twoja firma i ile dokumentów masz w miesiącu.', 'Tell us what your business does and how many documents you have a month.' ), '19px' ) . tpl_buttons( [ [ label( 'Napisz do nas', 'Email us' ), $mail, $lime, $ink ] ], '8px' ) . tpl_text( $phone . '<br>' . $address, '18px' ), '44%' ],
            ], '56px' ), $ink, $white, 'kontakt' );
    }
    return '';
}

/* ---------- Creating a page ---------- */

function can_use_templates() {
    return ! limited() && current_user_can( 'edit_pages' );
}

// Reuses the copy already in the media library, so repeated use does not add duplicates.
function template_image( $key, $alt ) {
    $image = [ 'id' => 0, 'url' => plugins_url( 'templates/' . $key . '.webp', __FILE__ ), 'alt' => $alt ];
    $found = get_posts( [ 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_wwm_template', 'meta_value' => $key, 'numberposts' => 1, 'fields' => 'ids' ] );
    if ( $found && file_exists( (string) get_attached_file( $found[0] ) ) ) {
        return [ 'id' => $found[0], 'url' => wp_get_attachment_url( $found[0] ) ] + $image;
    }
    if ( ! current_user_can( 'upload_files' ) ) return $image;
    $file = wp_upload_bits( 'wwm-' . $key . '.webp', null, file_get_contents( __DIR__ . '/templates/' . $key . '.webp' ) );
    if ( ! empty( $file['error'] ) ) return $image;
    $id = wp_insert_attachment( [ 'post_mime_type' => 'image/webp', 'post_title' => $alt, 'post_status' => 'inherit' ], $file['file'] );
    if ( ! $id || is_wp_error( $id ) ) return $image;
    require_once ABSPATH . 'wp-admin/includes/image.php';
    wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) );
    update_post_meta( $id, '_wp_attachment_image_alt', $alt );
    update_post_meta( $id, '_wwm_template', $key );
    return [ 'id' => $id, 'url' => $file['url'] ] + $image;
}

add_action( 'admin_post_wwm_template', function () {
    check_admin_referer( 'wwm_template' );
    if ( ! can_use_templates() ) wp_die( esc_html( label( 'Brak dostępu.', 'Access denied.' ) ), 403 );
    $key = isset( $_POST['template'] ) && is_string( $_POST['template'] ) ? sanitize_key( $_POST['template'] ) : '';
    $list = template_list();
    if ( ! isset( $list[ $key ] ) ) wp_die( esc_html( label( 'Nieznany szablon.', 'Unknown template.' ) ), 400 );
    // Keep a single H1: use one in the content only when the theme can hide the page title.
    $no_title = isset( wp_get_theme()->get_page_templates( null, 'page' )['page-no-title'] );
    $id = wp_insert_post( wp_slash( [
        'post_type' => 'page', 'post_status' => 'draft', 'post_title' => $list[ $key ][0],
        'post_content' => template_content( $key, template_image( $key, $list[ $key ][2] ), $no_title ? 1 : 2 ),
    ] ), true );
    if ( is_wp_error( $id ) ) wp_die( esc_html( $id->get_error_message() ) );
    if ( $no_title ) update_post_meta( $id, '_wp_page_template', 'page-no-title' );
    wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $id ) );
    exit;
} );

// Motion loads only on pages that contain template sections, never in the editor.
add_action( 'wp_enqueue_scripts', function () {
    if ( ! is_singular() || false === strpos( (string) get_post_field( 'post_content', get_queried_object_id(), 'raw' ), 'wwm-fx' ) ) return;
    wp_enqueue_style( 'wwm-effects', plugins_url( 'templates/effects.css', __FILE__ ), [], '1.0.0-beta.7' );
    wp_enqueue_script( 'wwm-effects', plugins_url( 'templates/effects.js', __FILE__ ), [], '1.0.0-beta.7', [ 'strategy' => 'defer', 'in_footer' => true ] );
} );

function template_gallery() {
    if ( ! can_use_templates() ) return;
    echo '<h2 id="wwm-templates">' . esc_html( label( 'Nowa strona z szablonu', 'New page from a template' ) ) . '</h2><p>'
        . esc_html( label( 'Powstanie szkic do edycji w edytorze blokowym. Teksty, ceny i dane kontaktowe są przykładowe. Zmień je przed publikacją. Animacje zobaczysz w podglądzie strony.', 'This creates a draft for the block editor. Text, prices and contact details are samples. Replace them before you publish. Preview the page to see the animations.' ) )
        . '</p><form class="wwm-templates" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwm_template">';
    wp_nonce_field( 'wwm_template' );
    foreach ( template_list() as $key => [ $name, $text ] ) {
        echo '<button name="template" value="' . esc_attr( $key ) . '"><img loading="lazy" width="560" height="700" alt="" src="' . esc_url( plugins_url( 'templates/' . $key . '-preview.webp', __FILE__ ) ) . '"><b>' . esc_html( $name ) . '</b><small>' . esc_html( $text ) . '</small><span>' . esc_html( label( 'Utwórz szkic', 'Create draft' ) ) . '</span></button>';
    }
    echo '</form>';
}
