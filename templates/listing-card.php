<?php if ( ! defined( 'ABSPATH' ) ) exit;

// Badge logic: primero de la lista = Featured, segundo = New, resto sin badge
static $vivi_card_index = 0;
$vivi_card_index++;
$badge = '';
if ( $vivi_card_index === 1 ) $badge = 'featured';
elseif ( $vivi_card_index === 2 ) $badge = 'new';
if ( isset( $vivi_card_badges ) && ! $vivi_card_badges ) $badge = '';   // el slider no enseña Featured/New (salvo badges="1")

// Servicios clave de esta propiedad (3, por orden de relevancia para el visitante)
// La función vivi_amenity_icon() devuelve el icono SVG adecuado para cada servicio.
// La lista de prioridad está en ViVi_Shortcodes::amenity_priority() en class-shortcodes.php.
$features = ViVi_Shortcodes::card_features( $listing );   // piscina, vistas al mar, wifi, aparcamiento, aire acondicionado

// Habitaciones, baños y huéspedes. La palabra concuerda con el número (1 Bedroom / 2 Bedrooms) y el número
// va aparte del texto, para que TranslatePress traduzca "Bedrooms" una sola vez y no una por cada número.
// Ojo: el dato que se enseña es el de HABITACIONES (bedrooms), no el de camas; por eso decía "Beds" y era un error.
$_card_num = function ( $v ) { return is_numeric( $v ) ? (float) $v : null; };
$_card_bedrooms  = $_card_num( $listing['bedrooms']      ?? null );
// Baños tal como los dice Guesty (2.5 se enseña como 2.5), igual que la ficha. Si no hay baños (0) no se enseña nada.
$_card_bathrooms = $_card_num( $listing['bathrooms']     ?? null );
if ( $_card_bathrooms !== null && $_card_bathrooms <= 0 ) $_card_bathrooms = null;
$_card_guests    = $_card_num( $listing['accommodates']  ?? null );
?>
<div class="vivi-card">
    <?php
    $property_url = vivi_property_url( $listing );
    ?>
    <div class="vivi-card-img">
        <?php if ( $badge ) : ?>
        <span class="vivi-badge vivi-badge--<?php echo $badge; ?>">
            <?php echo $badge === 'featured' ? 'Featured' : 'New'; ?>
        </span>
        <?php endif; ?>
        <button class="vivi-fav-btn" aria-label="Guardar en favoritos" onclick="event.preventDefault();this.classList.toggle('active');">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        </button>
        <a href="<?php echo esc_url( $property_url ); ?>">
            <img
                src="<?php echo esc_url( $listing['picture']['regular'] ?? '' ); ?>"
                alt="<?php echo esc_attr( $listing['title'] ); ?>"
                loading="lazy"
            />
        </a>
    </div>
    <div class="vivi-card-body">
        <div class="vivi-card-location">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            <?php
            $_card_city  = trim( (string) ( $listing['address']['city']  ?? '' ) );
            $_card_state = ViVi_Guesty_API::normalize_state( (string) ( $listing['address']['state'] ?? 'Málaga' ) );
            echo esc_html( $_card_city !== '' ? $_card_city . ', ' . $_card_state : $_card_state );
            ?>
        </div>
        <h3 class="vivi-card-title">
            <a href="<?php echo esc_url( $property_url ); ?>">
                <?php echo esc_html( $listing['title'] ); ?>
            </a>
        </h3>
        <div class="vivi-card-specs">
            <?php // Lo primero que se ve: las características principales (piscina, vistas al mar, wifi, aparcamiento, aire) ?>
            <?php if ( $features ) : ?>
            <div class="vivi-card-features">
                <?php foreach ( $features as $f ) : ?>
                <span class="vivi-feat-<?php echo esc_attr( $f['key'] ); ?>">
                    <?php echo vivi_icon_svg( $f['icon'] ); ?>
                    <?php echo esc_html__( $f['label'], 'vivi' ); ?>
                </span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if ( $_card_bedrooms !== null ) : ?>
            <span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 9V6a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v3"/><path d="M2 11v8a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-8"/></svg>
                <?php if ( $_card_bedrooms == 0 ) : echo esc_html__( 'Studio', 'vivi' ); else : ?><span class="vivi-n"><?php echo esc_html( vivi_format_count( $_card_bedrooms ) ); ?></span> <?php echo esc_html( $_card_bedrooms == 1 ? __( 'Bedroom', 'vivi' ) : __( 'Bedrooms', 'vivi' ) ); endif; ?>
            </span>
            <?php endif; ?>
            <?php if ( $_card_bathrooms !== null ) : ?>
            <span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6 6.5 3.5a1.5 1.5 0 0 0-1-.5C4.683 3 4 3.683 4 4.5V17a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/><path d="M9 6v9a1 1 0 0 0 1 1h9"/></svg>
                <span class="vivi-n"><?php echo esc_html( vivi_format_count( $_card_bathrooms ) ); ?></span> <?php echo esc_html( $_card_bathrooms == 1 ? __( 'Bathroom', 'vivi' ) : __( 'Bathrooms', 'vivi' ) ); ?>
            </span>
            <?php endif; ?>
            <?php if ( $_card_guests !== null ) : ?>
            <span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 22v-2a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v2"/><circle cx="12" cy="8" r="4"/></svg>
                <span class="vivi-n"><?php echo esc_html( vivi_format_count( $_card_guests ) ); ?></span> <?php echo esc_html( $_card_guests == 1 ? __( 'Guest', 'vivi' ) : __( 'Guests', 'vivi' ) ); ?>
            </span>
            <?php endif; ?>
        </div>
        <div class="vivi-card-footer">
            <div class="vivi-card-price">
                <?php
                $_pu      = $vivi_price_unit ?? 'night';
                $_base    = intval( $listing['prices']['basePrice'] ?? 0 );
                $discount = $listing['prices']['monthlyPriceFactor'] ?? null;
                if ( $_pu === 'month' ) {
                    // Precio por mes = base × 30. Si hay descuento mensual, se aplica.
                    $monthly = ( is_numeric( $discount ) && $discount > 0 && $discount <= 1 )
                        ? round( $_base * 30 * (float) $discount )
                        : $_base * 30;
                    ?>
                <span class="vivi-price-from"><?php echo esc_html__( 'from', 'vivi' ); ?></span>
                <span class="vivi-price-amount" data-eur="<?php echo $monthly; ?>">€ <?php echo number_format( $monthly, 0, '.', ',' ); ?></span>
                <span class="vivi-price-night">/ <?php echo esc_html__( 'month', 'vivi' ); ?></span>
                <span class="vivi-price-note"><?php echo esc_html__( 'est. · price per night from', 'vivi' ); ?> €<?php echo $_base; ?></span>
                <?php } else { ?>
                <span class="vivi-price-from"><?php echo esc_html__( 'from', 'vivi' ); ?></span>
                <span class="vivi-price-amount" data-eur="<?php echo $_base; ?>">€ <?php echo $_base; ?></span>
                <span class="vivi-price-night">/ <?php echo esc_html__( 'night', 'vivi' ); ?></span>
                <?php } ?>
            </div>
            <?php if ( ! empty( $listing['reviews']['avg'] ) ) : ?>
            <div class="vivi-card-rating">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="#B8973E" stroke="#B8973E" stroke-width="1"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                <strong><?php echo number_format( $listing['reviews']['avg'], 1 ); ?></strong>
                <span>(<?php echo intval( $listing['reviews']['count'] ); ?>)</span>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>