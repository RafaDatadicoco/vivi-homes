<?php if ( ! defined( 'ABSPATH' ) ) exit;

$pics         = $listing['pictures'] ?? ( isset($listing['picture']) ? [$listing['picture']] : [] );
$main_pic     = $pics[0]['regular'] ?? $pics[0]['large'] ?? $listing['picture']['regular'] ?? '';
$desc         = $listing['publicDescription'] ?? [];
$summary      = $desc['summary'] ?? '';
$space        = $desc['space'] ?? '';
$access       = $desc['access'] ?? '';
$notes        = $desc['interactionWithGuests'] ?? '';
$price        = intval( $listing['prices']['basePrice'] ?? 0 );
$rating       = $listing['reviews']['avg'] ?? 0;
$rev_count    = $listing['reviews']['count'] ?? 0;
// Privacidad: antes de reservar solo se enseña el pueblo. La calle, el código postal y las
// coordenadas exactas no se leen aquí a propósito, para que no puedan acabar impresos en la
// página (ni en el texto, ni en el mapa, ni en el código fuente).
$city         = trim( (string) ( $listing['address']['city'] ?? '' ) );
$state        = ViVi_Guesty_API::normalize_state( (string) ( $listing['address']['state'] ?? '' ) );
$country      = trim( (string) ( $listing['address']['country'] ?? '' ) );
$area         = $city !== '' ? $city : ( $state !== '' ? $state : $country );

// Número de registro turístico (VUT/VFT): se muestra exactamente como está en Guesty, sin tocarlo.
// Es un dato legal y no se corrige ni se reformatea. Si la propiedad no lo tiene, no se pinta nada.
$license = trim( (string) ( $listing['propertyLicenseNumber'] ?? '' ) );
if ( $license === '' && is_array( $listing['license'] ?? null ) ) {
    $license = trim( (string) ( $listing['license']['licenseNumber'] ?? '' ) );
}
$license = substr( $license, 0, 60 );
$amenities    = $listing['amenities'] ?? [];

// Enlaces legales del formulario de reserva y logo para la pantalla de gracias
$privacy_url = ( function_exists( 'get_privacy_policy_url' ) && get_privacy_policy_url() ) ? get_privacy_policy_url() : home_url( '/privacy-policy/' );
$terms_url   = home_url( '/general-conditions/' );
$logo_id     = get_theme_mod( 'custom_logo' );
$logo_url    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';

// Estancia mínima base de la propiedad ("Length of stay limits" en Guesty)
$min_stay = ( isset( $listing['terms']['minNights'] ) && is_numeric( $listing['terms']['minNights'] ) ) ? (int) $listing['terms']['minNights'] : 0;

// ¿Admite mascotas? Misma regla que las "normas de la casa": solo si Guesty tiene marcado el servicio
// "Pets allowed". Si no, el formulario no ofrece elegir mascotas (igual que el motor de Guesty).
// Normas reales de Guesty (apartado "House rules"). Si Guesty no contesta, $hr_real queda vacío.
$hr_real = ( new ViVi_Guesty_API() )->get_house_rules( $listing['_id'] ?? '' );

$pets_allowed = false;
if ( $hr_real && $hr_real['pets'] !== null ) {
    $pets_allowed = (bool) $hr_real['pets'];
} else {
    foreach ( (array) $amenities as $_am ) {
        if ( stripos( (string) $_am, 'pets allowed' ) !== false ) { $pets_allowed = true; break; }
    }
}

// Calendario de disponibilidad: solo se carga en las fichas
if ( function_exists( 'wp_enqueue_script' ) ) {
    wp_enqueue_style( 'flatpickr' );
    wp_enqueue_script( 'vivi-calendar' );
}

// ── Iconos para servicios y normas ──────────────────────────────────────────
// vivi_icon_svg() y vivi_amenity_icon() se definen en class-shortcodes.php
// (siempre disponibles cuando se renderiza esta plantilla).

$pic_urls = [];
foreach ($pics as $pic) {
    $url = $pic['regular'] ?? $pic['large'] ?? $pic['original'] ?? '';
    if ($url) $pic_urls[] = $url;
}

// ── TEXTOS EN IDIOMA BASE (EN) ─────────────────────────────────────────────
// TranslatePress gestiona las traducciones desde Configuración → Cadenas de traducción.
$t = [
    'holiday_rentals' => __( 'Holiday Rentals', 'vivi' ), 'reviews' => __( 'reviews', 'vivi' ),
    'guests' => __( 'Guests', 'vivi' ), 'bedrooms' => __( 'Bedrooms', 'vivi' ), 'bathrooms' => __( 'Bathrooms', 'vivi' ), 'beds' => __( 'Beds', 'vivi' ), 'type' => __( 'Type', 'vivi' ),
    'description' => __( 'Description', 'vivi' ), 'amenities' => __( 'Amenities', 'vivi' ), 'location' => __( 'Location', 'vivi' ),
    'per_night' => __( '/ night', 'vivi' ), 'checkin' => __( 'Check-in', 'vivi' ), 'checkout' => __( 'Check-out', 'vivi' ),
    'guest_sing' => __( 'guest', 'vivi' ), 'guest_plur' => __( 'guests', 'vivi' ),
    'check_availability' => __( 'Check availability', 'vivi' ), 'no_charge' => __( "You won't be charged until confirmed", 'vivi' ),
    'charged_in_eur' => __( 'Payment is charged in EUR at the confirmed price.', 'vivi' ),
    'photo' => __( 'photo', 'vivi' ), 'previous' => __( 'Previous', 'vivi' ), 'next' => __( 'Next', 'vivi' ),
];
?>

<div class="vivi-single">

    <?php // ── GALERÍA ───────────────────────────────────────────────────── ?>
    <div class="vivi-gallery-hero">
        <div class="vivi-gallery-main-wrap">
            <?php if ($main_pic) : ?>
            <div class="vivi-slides-container" id="vivi-slides">
                <?php foreach ($pic_urls as $i => $url) : ?>
                <div class="vivi-slide <?php echo $i === 0 ? 'active' : ''; ?>">
                    <img src="<?php echo esc_url($url); ?>" alt="<?php echo esc_attr($listing['title']); ?> - <?php echo esc_attr($t['photo']); ?> <?php echo $i+1; ?>" loading="<?php echo $i === 0 ? 'eager' : 'lazy'; ?>" />
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($pic_urls) > 1) : ?>
            <button class="vivi-gallery-prev" onclick="viviGalleryNav(-1)" aria-label="<?php echo esc_attr($t['previous']); ?>">&#8249;</button>
            <button class="vivi-gallery-next" onclick="viviGalleryNav(1)" aria-label="<?php echo esc_attr($t['next']); ?>">&#8250;</button>
            <span class="vivi-gallery-counter"><span id="vivi-pic-current">1</span> / <?php echo count($pic_urls); ?></span>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php if (count($pic_urls) > 1) : ?>
        <div class="vivi-gallery-strip">
            <?php foreach (array_slice($pic_urls, 0, 8) as $i => $url) : ?>
            <img src="<?php echo esc_url($url); ?>" alt="" class="vivi-thumb-strip <?php echo $i===0?'active':''; ?>" data-index="<?php echo $i; ?>" onclick="viviGallerySet(<?php echo $i; ?>)" loading="lazy" />
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <?php // ── BREADCRUMB ────────────────────────────────────────────────── ?>
    <div class="vivi-breadcrumb">
        <a href="<?php echo home_url('/property_new/'); ?>"><?php echo esc_html($t['holiday_rentals']); ?></a>
        <span>›</span>
        <span><?php echo esc_html($listing['title']); ?></span>
    </div>

    <?php // ── CABECERA ──────────────────────────────────────────────────── ?>
    <div class="vivi-single-header">
        <div class="vivi-single-header-left">
            <?php if ($rating) : ?>
            <div class="vivi-single-rating">
                <?php for ($s=0;$s<5;$s++) : ?>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="<?php echo $s < round($rating) ? '#bedb00' : '#ddd'; ?>" stroke="none"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                <?php endfor; ?>
                <strong><?php echo number_format($rating,1); ?></strong>
                <span>(<?php echo $rev_count; ?> <?php echo esc_html($t['reviews']); ?>)</span>
            </div>
            <?php endif; ?>
            <h1 class="vivi-single-title"><?php echo esc_html($listing['title']); ?></h1>
            <div class="vivi-single-location">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#bedb00" stroke-width="2.5"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <?php echo esc_html( $area ); ?>
            </div>
            <?php if ( $license !== '' ) : ?>
            <div class="vivi-single-license">
                <?php echo esc_html__( 'Tourist registration no.', 'vivi' ); ?>: <strong><?php echo esc_html( $license ); ?></strong>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php // ── SPECS BAR ─────────────────────────────────────────────────── ?>
    <div class="vivi-single-specs">
        <div class="vivi-spec">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#bedb00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <div><strong><?php echo intval($listing['accommodates']); ?></strong><span><?php echo esc_html($t['guests']); ?></span></div>
        </div>
        <div class="vivi-spec">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#bedb00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7v11a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1V7"/><path d="M3 10h18"/><path d="M7 10V4a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v6"/></svg>
            <div><strong><?php echo esc_html( vivi_format_count( $listing['bedrooms'] ?? 0 ) ?: '0' ); ?></strong><span><?php echo esc_html($t['bedrooms']); ?></span></div>
        </div>
        <div class="vivi-spec">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#bedb00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6 6.5 3.5a1.5 1.5 0 0 0-1-.5C4.683 3 4 3.683 4 4.5V17a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/><line x1="10" x2="8" y1="5" y2="7"/><line x1="2" x2="22" y1="12" y2="12"/><line x1="7" x2="7" y1="19" y2="21"/><line x1="17" x2="17" y1="19" y2="21"/></svg>
            <div><strong><?php echo esc_html( vivi_format_count( $listing['bathrooms'] ?? 0 ) ?: '0' ); ?></strong><span><?php echo esc_html($t['bathrooms']); ?></span></div>
        </div>
        <?php if (!empty($listing['beds'])) : ?>
        <div class="vivi-spec">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#bedb00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg>
            <div><strong><?php echo intval($listing['beds']); ?></strong><span><?php echo esc_html($t['beds']); ?></span></div>
        </div>
        <?php endif; ?>
        <div class="vivi-spec">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#bedb00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
            <div><strong><?php echo esc_html($listing['propertyType'] ?? 'Villa'); ?></strong><span><?php echo esc_html($t['type']); ?></span></div>
        </div>
    </div>

    <?php // ── CUERPO ────────────────────────────────────────────────────── ?>
    <div class="vivi-single-body">
        <div class="vivi-single-content">

            <?php if ($summary || $space) : ?>
            <div class="vivi-section">
                <h2><?php echo esc_html($t['description']); ?></h2>
                <?php if ($summary) echo '<p>' . nl2br(esc_html($summary)) . '</p>'; ?>
                <?php if ($space)   echo '<p>' . nl2br(esc_html($space))   . '</p>'; ?>
                <?php if ($access)  echo '<p>' . nl2br(esc_html($access))  . '</p>'; ?>
                <?php if ($notes)   echo '<p>' . nl2br(esc_html($notes))   . '</p>'; ?>
            </div>
            <?php endif; ?>

            <?php
            // Las normas (mascotas, fumar, eventos, niños) no son servicios: van en su propia sección.
            $rule_words = [ 'pets allowed', 'smoking allowed', 'suitable for events', 'suitable for children', 'suitable for infants' ];
            $amen_list  = array_values( array_filter( (array) $amenities, function ( $a ) use ( $rule_words ) {
                $l = strtolower( (string) $a );
                foreach ( $rule_words as $w ) { if ( strpos( $l, $w ) !== false ) return false; }
                return true;
            } ) );
            $amen_visible = 8;
            ?>
            <?php if ( ! empty( $amen_list ) ) : ?>
            <div class="vivi-section vivi-section-amenities">
                <h2><?php echo esc_html( $t['amenities'] ); ?></h2>
                <div class="vivi-amenities">
                    <?php foreach ( $amen_list as $i => $am ) : ?>
                    <div class="vivi-amenity<?php echo $i >= $amen_visible ? ' is-extra' : ''; ?>">
                        <?php echo vivi_amenity_icon( $am ); ?>
                        <span><?php echo esc_html( $am ); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if ( count( $amen_list ) > $amen_visible ) : ?>
                <button type="button" class="vivi-amenities-toggle">
                    <span class="vivi-t-more"><?php echo esc_html__( 'Show all', 'vivi' ); ?> <span>(<?php echo count( $amen_list ); ?>)</span></span>
                    <span class="vivi-t-less"><?php echo esc_html__( 'Show less', 'vivi' ); ?></span>
                </button>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php
            // Normas de la casa. Fuente: el apartado "House rules" de Guesty ($hr_real), que es el que usa
            // su motor de reservas. Ojo con las fiestas: solo se enseña "permitidas" si Guesty lo dice
            // de forma explícita. Si Guesty no contesta o no lo dice, se enseña "No parties or events",
            // para no prometer nunca algo que el propietario no permite.
            // (Los "servicios" de Guesty son otra lista y NO se usan para fiestas, porque no coincide con las normas.)
            $amen_lc = array_map( 'strtolower', (array) $amenities );
            $has_am  = function ( $needle ) use ( $amen_lc ) {
                foreach ( $amen_lc as $a ) { if ( strpos( $a, $needle ) !== false ) return true; }
                return false;
            };
            // Con normas reales: se usa lo que diga Guesty (si algo no viene, se actúa con prudencia).
            // Sin normas reales (Guesty no contestó): mascotas, fumar, niños y bebés como antes; fiestas siempre "no".
            $rule = function ( $key, $amen_needle ) use ( $hr_real, $has_am ) {
                if ( $hr_real ) {
                    if ( $hr_real[ $key ] !== null ) return (bool) $hr_real[ $key ];
                    return in_array( $key, [ 'children', 'infants' ], true ) ? $has_am( $amen_needle ) : false;
                }
                return $key === 'parties' ? false : $has_am( $amen_needle );
            };
            $house_rules = [
                [ 'paw',   $rule( 'pets',     'pets allowed' ),          __( 'Pets allowed', 'vivi' ),               __( 'No pets allowed', 'vivi' ) ],
                [ 'smoke', $rule( 'smoking',  'smoking allowed' ),       __( 'Smoking allowed', 'vivi' ),            __( 'No smoking', 'vivi' ) ],
                [ 'party', $rule( 'parties',  'suitable for events' ),   __( 'Parties and events allowed', 'vivi' ), __( 'No parties or events', 'vivi' ) ],
                [ 'users', $rule( 'children', 'suitable for children' ), __( 'Suitable for children', 'vivi' ),      __( 'Not suitable for children', 'vivi' ) ],
                [ 'baby',  $rule( 'infants',  'suitable for infants' ),  __( 'Suitable for infants', 'vivi' ),       __( 'Not suitable for infants', 'vivi' ) ],
            ];
            // Horas de silencio (si la propiedad las tiene): "Quiet time (21:00 to 8:00)"
            $quiet_txt = '';
            if ( $hr_real && ! empty( $hr_real['quiet'] ) ) {
                $quiet_txt = sprintf( __( 'Quiet time (%1$s to %2$s)', 'vivi' ), $hr_real['quiet']['start'], $hr_real['quiet']['end'] );
            }
            $extra_rules = trim( (string) ( $desc['houseRules'] ?? '' ) );
            ?>
            <div class="vivi-section">
                <h2><?php echo esc_html__( 'House rules', 'vivi' ); ?></h2>
                <div class="vivi-rules">
                    <?php foreach ( $house_rules as $rule ) : ?>
                    <div class="vivi-rule <?php echo $rule[1] ? 'vivi-rule--yes' : 'vivi-rule--no'; ?>">
                        <span class="vivi-rule-ico"><?php echo vivi_icon_svg( $rule[0] ); ?></span>
                        <span><?php echo esc_html( $rule[1] ? $rule[2] : $rule[3] ); ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php if ( $quiet_txt !== '' ) : ?>
                    <div class="vivi-rule vivi-rule--info">
                        <span class="vivi-rule-ico"><?php echo vivi_icon_svg( 'clock' ); ?></span>
                        <span><?php echo esc_html( $quiet_txt ); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if ( $extra_rules !== '' ) : ?>
                <h3 class="vivi-subhead"><?php echo esc_html__( 'Additional rules', 'vivi' ); ?></h3>
                <p><?php echo nl2br( esc_html( $extra_rules ) ); ?></p>
                <?php endif; ?>
            </div>

            <?php if ( $area !== '' ) : ?>
            <div class="vivi-section">
                <h2><?php echo esc_html($t['location']); ?></h2>
                <div class="vivi-map-wrap">
                    <?php // El mapa se pide por nombre del pueblo, no por coordenadas: enseña la zona, no la casa ?>
                    <iframe width="100%" height="300" style="border:0;border-radius:10px;" loading="lazy"
                        title="<?php echo esc_attr( $area ); ?>"
                        src="https://maps.google.com/maps?q=<?php echo esc_attr( rawurlencode( $area . ( $country !== '' && $area !== $country ? ', ' . $country : '' ) ) ); ?>&z=13&output=embed">
                    </iframe>
                </div>
                <p class="vivi-address-text">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#bedb00" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <strong><?php echo esc_html( $area ); ?></strong> · <?php echo esc_html__( 'The exact address is shared after your booking is confirmed.', 'vivi' ); ?>
                </p>
            </div>
            <?php endif; ?>

            <?php
            // Reseñas reales de esta propiedad (Guesty). Si no hay, la sección no aparece.
            $reviews_all = ( new ViVi_Guesty_API() )->get_reviews( $listing['_id'] ?? '' );
            // Solo se muestran las reseñas con buena nota (mínimo en Ajustes → ViVi Guesty, por defecto 4 estrellas).
            // La nota media y el total de arriba siguen siendo los reales de Guesty: aquí solo se elige qué textos se enseñan.
            $reviews = ViVi_Guesty_API::filter_reviews_by_rating( $reviews_all, ViVi_Guesty_API::min_review_rating() );
            if ( $reviews ) :
                $rv_visible = 4;
                $star = '<svg width="13" height="13" viewBox="0 0 24 24" fill="#bedb00" stroke="none" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';
                $rv_total = $rev_count ? (int) $rev_count : count( $reviews );   // el total que dice Guesty; si no, las que tenemos
            ?>
            <div class="vivi-section vivi-section-reviews" id="vivi-reviews">
                <h2><?php echo esc_html( count( $reviews ) < count( $reviews_all ) ? __( 'Highlighted guest reviews', 'vivi' ) : __( 'Guest reviews', 'vivi' ) ); ?></h2>
                <div class="vivi-reviews-head">
                    <?php if ( $rating ) : ?>
                    <span class="vivi-reviews-score"><?php echo $star; ?> <?php echo esc_html( number_format( (float) $rating, 1 ) ); ?></span>
                    <?php endif; ?>
                    <span class="vivi-reviews-count"><?php echo (int) $rv_total; ?> <?php echo esc_html( $t['reviews'] ); ?></span>
                </div>
                <div class="vivi-reviews-grid">
                    <?php foreach ( $reviews as $i => $rv ) : ?>
                    <div class="vivi-review<?php echo $i >= $rv_visible ? ' is-extra' : ''; ?>">
                        <div class="vivi-review-top">
                            <span class="vivi-review-name"><?php echo esc_html( $rv['name'] !== '' ? $rv['name'] : __( 'Guest', 'vivi' ) ); ?></span>
                            <?php if ( $rv['rating'] ) : ?>
                            <span class="vivi-review-stars" aria-label="<?php echo esc_attr( number_format( $rv['rating'], 1 ) ); ?> / 5">
                                <?php echo str_repeat( $star, max( 1, (int) round( $rv['rating'] ) ) ); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <?php
                        $meta = [];
                        if ( $rv['ts'] ) $meta[] = date_i18n( 'F Y', $rv['ts'] );
                        if ( $rv['channel'] !== '' ) $meta[] = $rv['channel'];
                        if ( $meta ) echo '<div class="vivi-review-meta">' . esc_html( implode( ' · ', $meta ) ) . '</div>';
                        ?>
                        <p class="vivi-review-text"><?php echo esc_html( $rv['text'] ); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if ( count( $reviews ) > $rv_visible ) : ?>
                <button type="button" class="vivi-reviews-toggle">
                    <span class="vivi-t-more"><?php echo esc_html__( 'Show all reviews', 'vivi' ); ?> <span>(<?php echo count( $reviews ); ?>)</span></span>
                    <span class="vivi-t-less"><?php echo esc_html__( 'Show fewer reviews', 'vivi' ); ?></span>
                </button>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>

        <?php // ── SIDEBAR RESERVAS ──────────────────────────────────────── ?>
        <div class="vivi-single-sidebar">
            <div class="vivi-booking-box" id="vivi-booking-box"
                 data-listing="<?php echo esc_attr( $listing['_id'] ); ?>"
                 data-title="<?php echo esc_attr( $listing['title'] ); ?>"
                 data-fallback="https://viviholidayhomes.guestybookings.com/"
                 data-min-nights="<?php echo (int) $min_stay; ?>"
                 data-thanks="<?php echo esc_url( get_option( 'vivi_thanks_url', '' ) ); ?>">
            <div class="vivi-step vivi-step-1 active">
                <div class="vivi-booking-price">
                    <span class="vivi-price-from"><?php echo esc_html__( 'from', 'vivi' ); ?></span>
                    <span class="vivi-price-big" data-eur="<?php echo $price; ?>">€<?php echo $price; ?></span>
                    <span class="vivi-price-per"> <?php echo esc_html($t['per_night']); ?></span>
                </div>
                <?php if ($rating) : ?>
                <div class="vivi-booking-rating">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="#bedb00" stroke="none"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    <?php echo number_format($rating,1); ?> · <?php echo $rev_count; ?> <?php echo esc_html($t['reviews']); ?>
                </div>
                <?php endif; ?>
                <div class="vivi-booking-fields">
                    <div class="vivi-booking-field vivi-dates-field">
                        <label for="vivi-dates"><?php echo esc_html( $t['checkin'] ); ?> – <?php echo esc_html( $t['checkout'] ); ?></label>
                        <input type="text" id="vivi-dates" class="vivi-dates-input" placeholder="<?php echo esc_attr__( 'Select dates', 'vivi' ); ?>" readonly />
                        <input type="hidden" id="vivi-book-checkin" />
                        <input type="hidden" id="vivi-book-checkout" />
                        <?php if ( $min_stay > 1 ) : ?>
                        <p class="vivi-min-note"><?php echo esc_html__( 'Minimum stay', 'vivi' ); ?>: <strong><?php echo (int) $min_stay; ?></strong> <?php echo esc_html__( 'nights', 'vivi' ); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="vivi-booking-field vivi-guests-field">
                        <label><?php echo esc_html($t['guests']); ?></label>
                        <button type="button" class="vivi-guests-trigger" id="vivi-guests-trigger">
                            <span id="vivi-guests-summary"><?php echo esc_html($t['guest_sing']); ?></span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="vivi-guests-panel" id="vivi-guests-panel">
                            <div class="vivi-guest-row">
                                <div class="vivi-guest-label">
                                    <strong><?php echo esc_html__('Adults','vivi'); ?></strong>
                                </div>
                                <div class="vivi-guest-counter">
                                    <button type="button" class="vivi-count-btn" data-target="adults" data-op="-">−</button>
                                    <span class="vivi-count-val" id="vivi-count-adults">1</span>
                                    <button type="button" class="vivi-count-btn" data-target="adults" data-op="+">+</button>
                                </div>
                            </div>
                            <div class="vivi-guest-row">
                                <div class="vivi-guest-label">
                                    <strong><?php echo esc_html__('Kids','vivi'); ?></strong>
                                    <span>(2-12)</span>
                                </div>
                                <div class="vivi-guest-counter">
                                    <button type="button" class="vivi-count-btn" data-target="kids" data-op="-">−</button>
                                    <span class="vivi-count-val" id="vivi-count-kids">0</span>
                                    <button type="button" class="vivi-count-btn" data-target="kids" data-op="+">+</button>
                                </div>
                            </div>
                            <div class="vivi-guest-row">
                                <div class="vivi-guest-label">
                                    <strong><?php echo esc_html__('Infants','vivi'); ?></strong>
                                    <span>(0-2)</span>
                                </div>
                                <div class="vivi-guest-counter">
                                    <button type="button" class="vivi-count-btn" data-target="infants" data-op="-">−</button>
                                    <span class="vivi-count-val" id="vivi-count-infants">0</span>
                                    <button type="button" class="vivi-count-btn" data-target="infants" data-op="+">+</button>
                                </div>
                            </div>
                            <?php if ( $pets_allowed ) : ?>
                            <div class="vivi-guest-row">
                                <div class="vivi-guest-label">
                                    <strong><?php echo esc_html__('Pets','vivi'); ?></strong>
                                </div>
                                <div class="vivi-guest-counter">
                                    <button type="button" class="vivi-count-btn" data-target="pets" data-op="-">−</button>
                                    <span class="vivi-count-val" id="vivi-count-pets">0</span>
                                    <button type="button" class="vivi-count-btn" data-target="pets" data-op="+">+</button>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <input type="hidden" id="vivi-book-guests" value="1" />
                        <input type="hidden" id="vivi-book-adults" value="1" />
                        <input type="hidden" id="vivi-book-kids" value="0" />
                        <input type="hidden" id="vivi-book-infants" value="0" />
                        <input type="hidden" id="vivi-book-pets" value="0" />
                    </div>
                </div>
                <button type="button" class="vivi-book-btn" id="vivi-quote-btn">
                    <?php echo esc_html($t['check_availability']); ?>
                </button>
                <div class="vivi-booking-note">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <?php echo esc_html($t['no_charge']); ?>
                </div>
                <?php // Aviso del cobro en euros: solo aparece si el visitante ha elegido otra moneda ?>
                <p class="vivi-eur-notice" id="vivi-eur-notice" hidden>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <?php echo esc_html($t['charged_in_eur']); ?>
                </p>
            </div><?php // fin paso 1 ?>

            <?php // ── PASO 2: desglose + datos del huésped ─────────────────── ?>
            <div class="vivi-step vivi-step-2">
                <button type="button" class="vivi-back-link" id="vivi-back-btn">‹ <?php echo esc_html__( 'Back', 'vivi' ); ?></button>
                <h3 class="vivi-step-title"><?php echo esc_html( $listing['title'] ); ?></h3>

                <div class="vivi-sum-meta">
                    <div><span><?php echo esc_html( $t['checkin'] ); ?></span><strong id="vivi-sum-checkin"></strong></div>
                    <div><span><?php echo esc_html( $t['checkout'] ); ?></span><strong id="vivi-sum-checkout"></strong></div>
                    <div><span><?php echo esc_html__( 'Nights', 'vivi' ); ?></span><strong id="vivi-sum-nights"></strong></div>
                    <div><span><?php echo esc_html( $t['guests'] ); ?></span><strong id="vivi-sum-guests"></strong></div>
                </div>

                <div class="vivi-sum-lines">
                    <div class="vivi-sum-row"><span><?php echo esc_html__( 'Accommodation', 'vivi' ); ?></span><span id="vivi-sum-accommodation"></span></div>
                    <div id="vivi-sum-items"></div>
                    <div class="vivi-sum-row" id="vivi-sum-taxes-row"><span><?php echo esc_html__( 'Taxes', 'vivi' ); ?></span><span id="vivi-sum-taxes"></span></div>
                    <div class="vivi-sum-row vivi-sum-total"><span><?php echo esc_html__( 'Total', 'vivi' ); ?></span><span id="vivi-sum-total"></span></div>
                    <?php // Solo se ve si hay un código de descuento aplicado (el descuento ya está dentro del total) ?>
                    <div class="vivi-sum-row vivi-sum-saving" id="vivi-sum-saving" hidden><span id="vivi-sum-saving-label"></span><span id="vivi-sum-saving-amount"></span></div>
                    <?php // Solo se ve si el huésped eligió otra moneda: el importe real sigue siendo en euros ?>
                    <div class="vivi-sum-eur" id="vivi-sum-eur" hidden>
                        <div class="vivi-sum-pay"><span><?php echo esc_html__( "You'll pay", 'vivi' ); ?></span> <strong id="vivi-sum-eur-total"></strong></div>
                        <p><?php echo esc_html__( 'Prices are shown in your selected currency as an estimate, based on the current exchange rate. The final price is in euros (EUR).', 'vivi' ); ?></p>
                        <p class="vivi-fx-credit"><a href="https://www.exchangerate-api.com" target="_blank" rel="noopener">Rates By Exchange Rate API</a></p>
                    </div>
                </div>
                <?php // Código de descuento (cupón de Guesty) ?>
                <div class="vivi-coupon" id="vivi-coupon">
                    <button type="button" class="vivi-coupon-toggle" id="vivi-coupon-toggle"><?php echo esc_html__( 'Have a discount code?', 'vivi' ); ?></button>
                    <div class="vivi-coupon-form" id="vivi-coupon-form" hidden>
                        <input type="text" id="vivi-coupon-input" maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="<?php echo esc_attr__( 'Discount code', 'vivi' ); ?>" aria-label="<?php echo esc_attr__( 'Discount code', 'vivi' ); ?>" />
                        <button type="button" class="vivi-coupon-apply" id="vivi-coupon-apply"><?php echo esc_html__( 'Apply', 'vivi' ); ?></button>
                    </div>
                    <p class="vivi-coupon-msg" id="vivi-coupon-msg" role="status" hidden></p>
                </div>
                <p class="vivi-sum-cancel" id="vivi-sum-cancel-wrap" hidden><?php echo esc_html__( 'Cancellation policy:', 'vivi' ); ?> <strong id="vivi-sum-cancel"></strong></p>

                <form id="vivi-inquiry-form" novalidate>
                    <div class="vivi-booking-field">
                        <label for="vivi-f-first"><?php echo esc_html__( 'First name', 'vivi' ); ?></label>
                        <input type="text" id="vivi-f-first" name="firstName" autocomplete="given-name" maxlength="60" />
                    </div>
                    <div class="vivi-booking-field">
                        <label for="vivi-f-last"><?php echo esc_html__( 'Last name', 'vivi' ); ?></label>
                        <input type="text" id="vivi-f-last" name="lastName" autocomplete="family-name" maxlength="60" />
                    </div>
                    <div class="vivi-booking-field">
                        <label for="vivi-f-email"><?php echo esc_html__( 'Email', 'vivi' ); ?></label>
                        <input type="email" id="vivi-f-email" name="email" autocomplete="email" />
                    </div>
                    <div class="vivi-booking-field">
                        <label for="vivi-f-phone"><?php echo esc_html__( 'Phone number', 'vivi' ); ?></label>
                        <input type="tel" id="vivi-f-phone" name="phone" autocomplete="tel" placeholder="+34 600 00 00 00" />
                    </div>
                    <div class="vivi-booking-field">
                        <label for="vivi-f-message"><?php echo esc_html__( 'Special request (optional)', 'vivi' ); ?></label>
                        <textarea id="vivi-f-message" name="message" rows="3" maxlength="1000"></textarea>
                    </div>

                    <?php // Campo trampa para bots: las personas no lo ven ?>
                    <div class="vivi-hp" aria-hidden="true">
                        <input type="text" name="website" tabindex="-1" autocomplete="off" />
                    </div>

                    <label class="vivi-check">
                        <input type="checkbox" name="privacy" value="1" />
                        <span>
                            <?php echo esc_html__( 'I have read and accept the', 'vivi' ); ?>
                            <a href="<?php echo esc_url( $privacy_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html__( 'Privacy policy', 'vivi' ); ?></a>
                            |
                            <a href="<?php echo esc_url( $terms_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html__( 'Terms and conditions', 'vivi' ); ?></a>
                        </span>
                    </label>
                    <label class="vivi-check">
                        <input type="checkbox" name="promo" value="1" />
                        <span><?php echo esc_html__( 'I would like to receive discounts, promotions and news from Vivi Holiday Homes', 'vivi' ); ?></span>
                    </label>

                    <button type="submit" class="vivi-book-btn" id="vivi-submit-btn"><?php echo esc_html__( 'Request to book', 'vivi' ); ?></button>
                </form>
            </div>

            <?php // ── PASO 3: gracias ──────────────────────────────────────── ?>
            <div class="vivi-step vivi-step-3">
                <?php if ( $logo_url ) : ?>
                <img class="vivi-thanks-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="" />
                <?php endif; ?>
                <svg class="vivi-thanks-check" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#0d2d00" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10" fill="#bedb00" stroke="#bedb00"/><polyline points="8 12.5 11 15.5 16 9"/></svg>
                <h3><?php echo esc_html__( 'Thank you for your booking request.', 'vivi' ); ?></h3>
                <p><?php echo esc_html__( 'We are delighted that you chose Vivi Holiday Homes for your next holiday.', 'vivi' ); ?></p>
                <p><?php echo esc_html__( 'Your request has been received and our team is reviewing the details.', 'vivi' ); ?></p>
                <p><?php echo esc_html__( 'We will contact you very soon to help you with your booking and answer any questions.', 'vivi' ); ?></p>
            </div>

            <div class="vivi-booking-error" id="vivi-booking-error" role="alert" hidden></div>

            <?php // Textos que usa el JavaScript. Van aquí para que TranslatePress los pueda traducir. ?>
            <div class="vivi-msgs" hidden>
                <span data-key="coupon_enter"><?php echo esc_html__( 'Please enter your discount code.', 'vivi' ); ?></span>
                <span data-key="coupon_applied"><?php echo esc_html__( 'Discount code applied:', 'vivi' ); ?></span>
                <span data-key="coupon_invalid"><?php echo esc_html__( 'This discount code is not valid for this property or these dates.', 'vivi' ); ?></span>
                <span data-key="coupon_save"><?php echo esc_html__( 'You save', 'vivi' ); ?></span>
                <span data-key="coupon_remove"><?php echo esc_html__( 'Remove', 'vivi' ); ?></span>
                <span data-key="dates_required"><?php echo esc_html__( 'Please select your check-in and check-out dates.', 'vivi' ); ?></span>
                <span data-key="dates"><?php echo esc_html__( 'Please choose valid dates: check-out must be after check-in.', 'vivi' ); ?></span>
                <span data-key="unavailable"><?php echo esc_html__( 'These dates are not available for this property. Please try different dates.', 'vivi' ); ?></span>
                <span data-key="stay_length"><?php echo esc_html__( 'This property requires a different length of stay for the selected dates. Please adjust your dates.', 'vivi' ); ?></span>
                <span data-key="rate"><?php echo esc_html__( 'Too many attempts. Please wait a few minutes and try again.', 'vivi' ); ?></span>
                <span data-key="quote_failed"><?php echo esc_html__( "We couldn't calculate the price right now. Please try again.", 'vivi' ); ?></span>
                <span data-key="network"><?php echo esc_html__( 'Connection problem. Please check your internet and try again.', 'vivi' ); ?></span>
                <span data-key="expired"><?php echo esc_html__( 'Your price quote has expired. Please check availability again.', 'vivi' ); ?></span>
                <span data-key="required"><?php echo esc_html__( 'Please enter your first and last name.', 'vivi' ); ?></span>
                <span data-key="email"><?php echo esc_html__( 'Please enter a valid email address.', 'vivi' ); ?></span>
                <span data-key="phone"><?php echo esc_html__( 'Please enter your phone number with country code, for example +34 600 00 00 00.', 'vivi' ); ?></span>
                <span data-key="privacy"><?php echo esc_html__( 'Please accept the Privacy policy and Terms and conditions to continue.', 'vivi' ); ?></span>
                <span data-key="inquiry_failed"><?php echo esc_html__( "We couldn't send your request. Please try again.", 'vivi' ); ?></span>
                <span data-key="fallback"><?php echo esc_html__( 'Book on our booking site instead', 'vivi' ); ?></span>
                <span data-key="checking"><?php echo esc_html__( 'Checking...', 'vivi' ); ?></span>
                <span data-key="sending"><?php echo esc_html__( 'Sending...', 'vivi' ); ?></span>
                <span data-key="min_stay"><?php echo esc_html__( 'Minimum stay', 'vivi' ); ?></span>
                <span data-key="select_checkin"><?php echo esc_html__( 'Select your check-in date', 'vivi' ); ?></span>
                <span data-key="select_checkout"><?php echo esc_html__( 'Select your check-out date', 'vivi' ); ?></span>
                <span data-key="earliest_checkout"><?php echo esc_html__( 'Earliest check-out', 'vivi' ); ?></span>
                <span data-key="too_short"><?php echo esc_html__( 'Minimum stay for this arrival date:', 'vivi' ); ?></span>
                <span data-key="range_blocked"><?php echo esc_html__( 'That stay includes days that are already booked.', 'vivi' ); ?></span>
                <span data-key="no_checkout_day"><?php echo esc_html__( 'Check-out is not possible on that day.', 'vivi' ); ?></span>
                <span data-key="no_checkin_day"><?php echo esc_html__( 'Check-in is not possible on that day.', 'vivi' ); ?></span>
                <span data-key="clear_dates"><?php echo esc_html__( 'Clear dates', 'vivi' ); ?></span>
                <span data-key="fees"><?php echo esc_html__( 'Fees', 'vivi' ); ?></span>
                <span data-key="night"><?php echo esc_html__( 'night', 'vivi' ); ?></span>
                <span data-key="nights"><?php echo esc_html__( 'nights', 'vivi' ); ?></span>
            </div>
            </div><?php // fin caja de reserva ?>
        </div>
    </div>

</div>

<script>
(function() {
    var pics    = <?php echo json_encode(array_values($pic_urls)); ?>;
    var current = 0;

    function showSlide(idx) {
        var slides = document.querySelectorAll('.vivi-slide');
        var thumbs = document.querySelectorAll('.vivi-thumb-strip');
        var counter = document.getElementById('vivi-pic-current');
        if (!slides.length) return;

        slides.forEach(function(s) { s.classList.remove('active'); });
        thumbs.forEach(function(t) { t.classList.remove('active'); });

        current = (idx + pics.length) % pics.length;
        slides[current].classList.add('active');
        if (thumbs[current]) thumbs[current].classList.add('active');
        if (counter) counter.textContent = current + 1;
    }

    window.viviGallerySet = function(i) { showSlide(i); };
    window.viviGalleryNav = function(dir) { showSlide(current + dir); };
})();
</script>