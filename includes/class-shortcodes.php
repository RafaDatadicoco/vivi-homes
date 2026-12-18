<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'vivi_icon_svg' ) ) {
    function vivi_icon_svg( $key ) {
        static $paths = [
            'wifi'     => '<path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/>',
            'snow'     => '<line x1="2" x2="22" y1="12" y2="12"/><line x1="12" x2="12" y1="2" y2="22"/><path d="m20 16-4-4 4-4"/><path d="m4 8 4 4-4 4"/><path d="m16 4-4 4-4-4"/><path d="m8 20 4-4 4 4"/>',
            'flame'    => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
            'pool'     => '<path d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/>',
            'palm'     => '<path d="M12 22c0-5 .4-9 1.6-12.5"/><path d="M13.6 9.5C11 8 7.5 8.5 5 11"/><path d="M13.6 9.5C12 6.5 9 5.5 6 6.5"/><path d="M13.6 9.5C13.2 7 13.6 4.5 15 3"/><path d="M13.6 9.5C14.8 6.8 17 5.2 19.5 5.5"/><path d="M13.6 9.5C16.5 8.5 19.5 9.8 21 12.5"/><path d="M8.5 22h7"/>',
            'coffee'   => '<path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><line x1="6" x2="6" y1="2" y2="4"/><line x1="10" x2="10" y1="2" y2="4"/><line x1="14" x2="14" y1="2" y2="4"/>',
            'oven'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><rect x="5" y="8" width="11" height="8" rx="1"/><line x1="19" y1="9" x2="19.01" y2="9"/><line x1="19" y1="13" x2="19.01" y2="13"/>',
            'fridge'   => '<rect x="5" y="2" width="14" height="20" rx="2"/><line x1="5" y1="10" x2="19" y2="10"/><line x1="9" y1="6" x2="9" y2="7"/><line x1="9" y1="13" x2="9" y2="16"/>',
            'utensils' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
            'washer'   => '<rect x="3" y="2" width="18" height="20" rx="2"/><circle cx="12" cy="13" r="5"/><line x1="7" y1="6" x2="7.01" y2="6"/><line x1="11" y1="6" x2="17" y2="6"/>',
            'tv'       => '<rect x="2" y="7" width="20" height="15" rx="2" ry="2"/><polyline points="17 2 12 7 7 2"/>',
            'car'      => '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
            'sun'      => '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>',
            'tree'     => '<path d="m17 14 3 3.3a1 1 0 0 1-.7 1.7H4.7a1 1 0 0 1-.7-1.7L7 14h-.3a1 1 0 0 1-.7-1.7L9 9h-.2A1 1 0 0 1 8 7.3L12 3l4 4.3a1 1 0 0 1-.8 1.7H15l3 3.3a1 1 0 0 1-.7 1.7H17Z"/><path d="M12 22v-3"/>',
            'dumbbell' => '<path d="m6.5 6.5 11 11"/><path d="m21 21-1-1"/><path d="m3 3 1 1"/><path d="m18 22 4-4"/><path d="m2 6 4-4"/><path d="m3 10 7-7"/><path d="m14 21 7-7"/>',
            'laptop'   => '<path d="M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9m16 0H4m16 0 1.28 2.55a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45L4 16"/>',
            'elevator' => '<rect x="4" y="3" width="16" height="18" rx="2"/><polyline points="9 10 12 7 15 10"/><polyline points="9 14 12 17 15 14"/>',
            'baby'     => '<circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/>',
            'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
            'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
            'shirt'    => '<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>',
            'bed'      => '<path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/>',
            'bath'     => '<path d="M9 6 6.5 3.5a1.5 1.5 0 0 0-1-.5C4.683 3 4 3.683 4 4.5V17a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/><line x1="10" x2="8" y1="5" y2="7"/><line x1="2" x2="22" y1="12" y2="12"/><line x1="7" x2="7" y1="19" y2="21"/><line x1="17" x2="17" y1="19" y2="21"/>',
            'sea'      => '<path d="M22 18H2a4 4 0 0 0 4 4h12a4 4 0 0 0 4-4Z"/><path d="M21 14 10 2 3 14h18Z"/><path d="M10 2v16"/>',
            'wind'     => '<path d="M17.7 7.7a2.5 2.5 0 1 1 1.8 4.3H2"/><path d="M9.6 4.6A2 2 0 1 1 11 8H2"/><path d="M12.6 19.4A2 2 0 1 0 14 16H2"/>',
            'table'    => '<path d="M3 8l1-4h16l1 4"/><path d="M4 8h16"/><path d="M6 8v12"/><path d="M18 8v12"/>',
            'sofa'     => '<path d="M20 9V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v2"/><path d="M2 11a2 2 0 0 1 4 0v3h12v-3a2 2 0 0 1 4 0v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2z"/><path d="M6 19v2"/><path d="M18 19v2"/>',
            'paw'      => '<circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/>',
            'smoke'    => '<path d="M18 12H2v4h16z"/><path d="M22 12v4"/><path d="M7 12v4"/><path d="M18 8c0-2.5-2-2.5-2-5"/><path d="M22 8c0-2.5-2-2.5-2-5"/>',
            'party'    => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
            'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'clock'    => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
            'check'    => '<polyline points="20 6 9 17 4 12"/>',
        ];
        $inner = $paths[ $key ] ?? $paths['check'];
        return '<svg class="vivi-ico" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
    }
}

if ( ! function_exists( 'vivi_amenity_icon' ) ) {
    // Elige un icono según el nombre del servicio (el primero que coincide gana).
    // Solo se busca al inicio de cada palabra, para que "fan" no coincida con "infant".
    function vivi_amenity_icon( $name ) {
        $n = strtolower( (string) $name );
        $map = [
            'wifi' => 'wifi', 'wireless' => 'wifi', 'internet' => 'wifi', 'ethernet' => 'wifi',
            'air condition' => 'snow', 'heating' => 'flame', 'fireplace' => 'flame', 'bbq' => 'flame', 'grill' => 'flame',
            'hot tub' => 'pool', 'jacuzzi' => 'pool', 'pool' => 'pool', 'swimming' => 'pool', 'sauna' => 'pool',
            'beach' => 'palm',
            'coffee' => 'coffee', 'kettle' => 'coffee', 'toaster' => 'coffee',
            'microwave' => 'oven', 'oven' => 'oven', 'stove' => 'oven', 'hob' => 'oven',
            'refrigerator' => 'fridge', 'fridge' => 'fridge', 'freezer' => 'fridge',
            'dining table' => 'table', 'table' => 'table',
            'dishwasher' => 'utensils', 'kitchen' => 'utensils', 'dishes' => 'utensils', 'cooking' => 'utensils', 'cookware' => 'utensils', 'baking' => 'utensils', 'silverware' => 'utensils',
            'washer' => 'washer', 'washing' => 'washer', 'dryer' => 'washer', 'laundry' => 'washer',
            'tv' => 'tv', 'television' => 'tv', 'cable' => 'tv',
            'parking' => 'car', 'garage' => 'car', 'ev charger' => 'car',
            'balcony' => 'sun', 'terrace' => 'sun', 'patio' => 'sun',
            'garden' => 'tree', 'backyard' => 'tree',
            'gym' => 'dumbbell', 'fitness' => 'dumbbell',
            'workspace' => 'laptop', 'laptop' => 'laptop',
            'elevator' => 'elevator', 'lift' => 'elevator',
            'crib' => 'baby', 'high chair' => 'baby', 'baby' => 'baby', 'babysitter' => 'baby', 'children' => 'baby',
            'smoke' => 'shield', 'carbon monoxide' => 'shield', 'fire extinguisher' => 'shield', 'first aid' => 'shield',
            'safe' => 'lock', 'lock' => 'lock',
            'linen' => 'shirt', 'towel' => 'shirt', 'clothing' => 'shirt', 'hanger' => 'shirt', 'wardrobe' => 'shirt', 'closet' => 'shirt', 'iron' => 'shirt',
            'bed' => 'bed', 'pillow' => 'bed', 'blanket' => 'bed', 'mattress' => 'bed',
            'bath' => 'bath', 'shower' => 'bath', 'shampoo' => 'bath', 'soap' => 'bath', 'hair dryer' => 'bath', 'toilet' => 'bath',
            'fan' => 'wind', 'ventilat' => 'wind',
            'sofa' => 'sofa', 'couch' => 'sofa', 'living' => 'sofa',
            'pets' => 'paw',
        ];
        foreach ( $map as $kw => $icon ) {
            if ( preg_match( '/\b' . preg_quote( $kw, '/' ) . '/', $n ) ) return vivi_icon_svg( $icon );
        }
        return vivi_icon_svg( 'check' );
    }
}

// Un número tal como lo dice Guesty: 2 → "2", 2.5 → "2.5" (sin ceros de más). Si no es un número → ''.
// Lo usan la tarjeta Y la ficha, para que un mismo dato no pueda verse distinto en cada sitio.
if ( ! function_exists( 'vivi_format_count' ) ) {
    function vivi_format_count( $v ) {
        if ( ! is_numeric( $v ) ) return '';
        $x = (float) $v;
        return floor( $x ) == $x ? (string) (int) $x : rtrim( rtrim( number_format( $x, 1, '.', '' ), '0' ), '.' );
    }
}

// Enlace a la ficha de una propiedad. Con "Direcciones legibles" apagado (lo habitual) devuelve
// exactamente el enlace de siempre, con ?property_id=; encendido, devuelve /rentals_new/nombre/.
if ( ! function_exists( 'vivi_property_url' ) ) {
    function vivi_property_url( $listing ) {
        if ( class_exists( 'ViVi_Seo' ) && ViVi_Seo::pretty_enabled() ) {
            $slug = ViVi_Seo::slug_for_listing( $listing );
            if ( $slug !== '' ) return home_url( '/' . ViVi_Seo::BASE . '/' . $slug . '/' );
        }
        return home_url( '/rentals_new/?property_id=' . ( $listing['_id'] ?? '' ) );
    }
}

class ViVi_Shortcodes {

    public function __construct() {
        add_shortcode( 'vivi_search',   [ $this, 'render_search' ] );
        add_shortcode( 'vivi_listings', [ $this, 'render_listings' ] );
        add_shortcode( 'vivi_property', [ $this, 'render_property' ] );
        add_shortcode( 'vivi_map',      [ $this, 'render_map' ] );
        add_shortcode( 'vivi_stats',    [ $this, 'render_stats' ] );
        add_shortcode( 'vivi_t',        [ $this, 'render_t' ] );
        add_shortcode( 'vivi_text',     [ $this, 'render_text' ] );
        add_shortcode( 'vivi_currency', [ $this, 'render_currency' ] );
        add_shortcode( 'vivi_types',    [ $this, 'render_types' ] );
        add_shortcode( 'vivi_filters',  [ $this, 'render_filters' ] );
        add_shortcode( 'vivi_slider',   [ $this, 'render_slider' ] );
        add_shortcode( 'vivi_google_reviews', [ $this, 'render_google_reviews' ] );
        add_shortcode( 'vivi_count',    [ $this, 'render_count' ] );
    }

    // ─── DETECTAR IDIOMA ACTIVO ───────────────────────────────────────────────
    private function get_lang() {
        $uri = $_SERVER['REQUEST_URI'] ?? '';

        // Detectar por slug: /es/, /nl/, /de/
        if ( preg_match( '#^/(es|nl|de|en)(/|$)#', $uri, $m ) ) return $m[1];

        // Detectar por parámetro ?lang=es
        if ( ! empty( $_GET['lang'] ) ) return sanitize_text_field( $_GET['lang'] );

        // Detectar por WordPress locale
        $locale = get_locale();
        if ( strpos( $locale, 'es' ) === 0 ) return 'es';
        if ( strpos( $locale, 'nl' ) === 0 ) return 'nl';
        if ( strpos( $locale, 'de' ) === 0 ) return 'de';

        return 'en'; // por defecto
    }

    // ─── [vivi_t] — texto corto inline ───────────────────────────────────────
    // Uso: [vivi_t en="Hello" es="Hola" de="Hallo" nl="Hallo"]
    public function render_t( $atts ) {
        $atts = shortcode_atts( [ 'en' => '', 'es' => '', 'de' => '', 'nl' => '' ], $atts );
        $lang = $this->get_lang();
        return esc_html( $atts[ $lang ] ?: $atts['en'] );
    }

    // ─── [vivi_text] — bloque de texto con contenido HTML ────────────────────
    // Uso: [vivi_text lang="es"]Texto en español[/vivi_text]
    public function render_text( $atts, $content = '' ) {
        $atts        = shortcode_atts( [ 'lang' => 'en' ], $atts );
        $active_lang = $this->get_lang();

        // Solo mostrar si el idioma coincide
        if ( $atts['lang'] !== $active_lang ) return '';

        return do_shortcode( $content );
    }

    // ─── [vivi_search] ────────────────────────────────────────────────────────
    // Idioma base único (EN). Las traducciones las gestiona TranslatePress
    // desde Configuración → Cadenas de traducción.
    // Lista de destinos compartida por el buscador, los contadores y cualquier otro shortcode.
    // Para añadir o quitar una ciudad, solo hay que editar esta línea.
    // ── SERVICIOS CLAVE ────────────────────────────────────────────────────
    // Lista de prioridad basada en los datos reales del catálogo (vivi_amenity_probe).
    // Se muestran los 3 primeros que tenga la propiedad.
    // [etiqueta visible, palabras clave que deben aparecer en el nombre del servicio de Guesty]
    private static function amenity_priority() {
        return [
            [ 'Pool',        [ 'swimming pool', 'outdoor pool', 'communal pool', 'private pool', 'indoor pool', 'rooftop pool', 'infinity pool', 'plunge pool', 'heated pool', 'pool' ] ],
            [ 'Beach',       [ 'beach access', 'waterfront', 'beachfront' ] ],
            [ 'Hot tub',     [ 'hot tub', 'jacuzzi', 'whirlpool' ] ],
            [ 'Sauna',       [ 'sauna' ] ],
            [ 'Gym',         [ 'gym', 'fitness' ] ],
            [ 'BBQ',         [ 'bbq grill', 'barbeque', 'barbecue', 'bbq' ] ],
            [ 'Garden',      [ 'garden or backyard', 'garden view', 'garden' ] ],
            [ 'Bathtub',     [ 'bathtub' ] ],
            [ 'Sea view',    [ 'sea view', 'ocean view', 'waterfront' ] ],
            [ 'Pets allowed',[ 'pets allowed' ] ],
            [ 'Elevator',    [ 'elevator', 'lift' ] ],
            [ 'Resort',      [ 'resort access' ] ],
            [ 'Golf',        [ 'golf' ] ],
            [ 'Parking',     [ 'garage', 'free parking', 'parking' ] ],
            [ 'WiFi',        [ 'wireless internet', 'wifi', 'wi-fi' ] ],
            [ 'Air con',     [ 'air conditioning', 'air condition' ] ],
        ];
    }

    // Devuelve las $count primeras entradas clave que tiene la propiedad.
    // Retorna array de ['label'=>..., 'amenity'=>...] para que la plantilla elija icono o texto.
    public static function get_key_amenities( array $amenities, int $count = 3 ) {
        $lower = array_map( 'strtolower', $amenities );
        $result = [];
        foreach ( self::amenity_priority() as [ $label, $keywords ] ) {
            foreach ( $keywords as $kw ) {
                foreach ( $lower as $i => $a ) {
                    if ( strpos( $a, $kw ) !== false ) {
                        $result[] = [ 'label' => $label, 'amenity' => $amenities[ $i ] ];
                        continue 3;   // siguiente entrada de la lista de prioridad
                    }
                }
            }
            if ( count( $result ) >= $count ) break;
        }
        return array_slice( $result, 0, $count );
    }

    private static function city_list() {
        return [ 'Marbella', 'Benahavís', 'Estepona', 'Casares', 'Mijas', 'La Cala de Mijas', 'Las Lagunas de Mijas', 'Calahonda', 'Fuengirola', 'Benalmádena', 'Torremolinos' ];
    }

    // Nombre corto de una propiedad para el desplegable del buscador: "Azul | Sea View - Terrace" → "Azul"
    public static function short_name( $title ) {
        $t = trim( wp_strip_all_tags( (string) $title ) );
        $p = preg_split( '/\s+[|\-–—]\s+/u', $t );
        return trim( (string) ( $p[0] ?? $t ) );
    }

    // Desde cuántas noches mínimas una propiedad es de "media estancia". Hoy: las de media estancia exigen 60
    // y las vacacionales 1–3, así que 28 las separa con holgura. Se puede cambiar con la opción vivi_mid_min_nights.
    public static function mid_min_nights() {
        $n = (int) get_option( 'vivi_mid_min_nights', 28 );
        return $n >= 2 ? $n : 28;
    }

    // $stay: 'mid' = solo media estancia · 'holiday' = solo vacacional. Las que no tienen el dato se tratan como vacacionales.
    public static function filter_by_stay( $listings, $stay ) {
        if ( ! in_array( $stay, [ 'mid', 'holiday' ], true ) ) return (array) $listings;
        $mid = self::mid_min_nights();
        return array_values( array_filter( (array) $listings, function ( $l ) use ( $stay, $mid ) {
            $n = self::min_stay( $l );
            $is_mid = ( $n !== null && $n >= $mid );
            return $stay === 'mid' ? $is_mid : ! $is_mid;
        } ) );
    }

    public function render_search( $atts ) {
        $cities = self::city_list();
        $today     = date('Y-m-d');
        $tomorrow  = date('Y-m-d', strtotime('+1 day'));

        // Nombres para el desplegable de "Property name" (sale de la misma copia guardada de Guesty; si falla, el campo funciona igual sin sugerencias)
        $names = [];
        try {
            foreach ( (array) ( new ViVi_Guesty_API() )->get_listings( [ 'limit' => 200 ] ) as $l ) {
                $n = self::short_name( $l['title'] ?? '' );
                if ( $n !== '' ) $names[ self::norm_text( $n ) ] = $n;
            }
            natcasesort( $names );
        } catch ( \Throwable $e ) { $names = []; }

        ob_start(); ?>
        <div class="vivi-search-box">
            <div class="vivi-search-inner">
                <div class="vivi-search-field">
                    <label><?php echo esc_html__( 'Destination', 'vivi' ); ?></label>
                    <select id="vivi-city">
                        <option value=""><?php echo esc_html__( 'All destinations', 'vivi' ); ?></option>
                        <?php foreach ( $cities as $city ) : ?>
                            <option value="<?php echo esc_attr( $city ); ?>"><?php echo esc_html( $city ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="vivi-search-field">
                    <label><?php echo esc_html__( 'Check-in', 'vivi' ); ?></label>
                    <input type="date" id="vivi-checkin" min="<?php echo $today; ?>" value="<?php echo $today; ?>" />
                </div>
                <div class="vivi-search-field">
                    <label><?php echo esc_html__( 'Check-out', 'vivi' ); ?></label>
                    <input type="date" id="vivi-checkout" min="<?php echo $tomorrow; ?>" value="<?php echo $tomorrow; ?>" />
                </div>
                <div class="vivi-search-field">
                    <label><?php echo esc_html__( 'Guests', 'vivi' ); ?></label>
                    <select id="vivi-guests">
                        <?php for ( $i = 1; $i <= 10; $i++ ) : ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?> <?php echo $i === 1 ? esc_html__('guest','vivi') : esc_html__('guests','vivi'); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <button class="vivi-search-btn" id="vivi-search-trigger">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <?php echo esc_html__( 'Search', 'vivi' ); ?>
                </button>
            </div>
            <?php // Segunda fila: filtros extra (nombre, tipo de estancia, piscina). El botón Search de arriba los envía todos. ?>
            <div class="vivi-search-inner vivi-search-extra">
                <div class="vivi-search-field vivi-search-name">
                    <label for="vivi-name"><?php echo esc_html__( 'Property name', 'vivi' ); ?></label>
                    <input type="search" id="vivi-name" maxlength="60" autocomplete="off" list="vivi-names" placeholder="<?php echo esc_attr__( 'e.g. Azul, Casa Sol…', 'vivi' ); ?>" />
                    <?php if ( $names ) : ?>
                    <datalist id="vivi-names">
                        <?php foreach ( $names as $n ) : ?><option value="<?php echo esc_attr( $n ); ?>"></option><?php endforeach; ?>
                    </datalist>
                    <?php endif; ?>
                </div>
                <div class="vivi-search-field">
                    <label for="vivi-stay"><?php echo esc_html__( 'Type of stay', 'vivi' ); ?></label>
                    <select id="vivi-stay">
                        <option value=""><?php echo esc_html__( 'All rentals', 'vivi' ); ?></option>
                        <option value="holiday"><?php echo esc_html__( 'Holiday rentals', 'vivi' ); ?></option>
                        <option value="mid"><?php echo esc_html__( 'Mid-term rentals', 'vivi' ); ?></option>
                    </select>
                </div>
                <label class="vivi-search-check">
                    <input type="checkbox" id="vivi-pool" value="1" />
                    <span><?php echo esc_html__( 'Pool', 'vivi' ); ?></span>
                </label>
            </div>
        </div>
        <?php return ob_get_clean();
    }

    // ─── TIPOS DE PROPIEDAD ───────────────────────────────────────────────────
    // "Villas", "villa" y "Villa" son lo mismo. Guesty guarda el tipo en singular.
    public static function normalize_type( $t ) {
        $t = strtolower( trim( (string) $t ) );
        if ( strlen( $t ) > 3 && substr( $t, -1 ) === 's' ) $t = substr( $t, 0, -1 );
        return $t;
    }

    // Deja solo las propiedades cuyo tipo está en la lista (separada por comas)
    public static function filter_by_type( $listings, $types ) {
        $wanted = array_values( array_filter( array_map( [ __CLASS__, 'normalize_type' ], explode( ',', (string) $types ) ) ) );
        if ( ! $wanted ) return (array) $listings;
        return array_values( array_filter( (array) $listings, function ( $l ) use ( $wanted ) {
            return in_array( self::normalize_type( $l['propertyType'] ?? '' ), $wanted, true );
        } ) );
    }

    // Cuántas propiedades hay de cada tipo, de más a menos
    public static function count_by_type( $listings ) {
        $n = [];
        foreach ( (array) $listings as $l ) {
            $t = trim( (string) ( $l['propertyType'] ?? '' ) );
            if ( $t === '' ) continue;
            $k = self::normalize_type( $t );
            if ( ! isset( $n[ $k ] ) ) $n[ $k ] = [ 'label' => $t, 'count' => 0 ];
            $n[ $k ]['count']++;
        }
        uasort( $n, function ( $a, $b ) { return $b['count'] <=> $a['count']; } );
        return $n;
    }

    private static function plural_label( $label ) {
        $known = [ 'Apartment' => 'Apartments', 'Villa' => 'Villas', 'House' => 'Houses', 'Townhouse' => 'Townhouses' ];
        if ( isset( $known[ $label ] ) ) return $known[ $label ];
        return substr( $label, -1 ) === 's' ? $label : $label . 's';
    }

    // ─── PISCINA, PRECIO Y DORMITORIOS ────────────────────────────────────────
    // Guesty no tiene un campo "piscina": se deduce de los servicios y etiquetas de la
    // propiedad ("Swimming pool", "Private pool", "Communal pool"...) o de un nombre que
    // la menciona. "Pool towels" o "Pool maintenance" no cuentan: son extras, no una piscina.
    public static function has_pool( $l ) {
        $items = array_merge( (array) ( $l['amenities'] ?? [] ), (array) ( $l['tags'] ?? [] ) );
        foreach ( $items as $t ) {
            $t = strtolower( trim( (string) $t ) );
            if ( $t === 'pool' ) return true;
            if ( preg_match( '/\b(swimming|private|communal|community|shared|outdoor|indoor|heated|infinity|rooftop|plunge)\s+pool\b/', $t ) ) return true;
        }
        return (bool) preg_match( '/\bpool\b/i', (string) ( $l['title'] ?? '' ) );
    }

    // ─── CARACTERÍSTICAS PRINCIPALES DE LA TARJETA ────────────────────────────
    // Piscina · Vistas al mar · WiFi · Aparcamiento · Aire acondicionado. Se enseñan, por este orden,
    // las que tiene la propiedad. Las que no tiene no se mencionan (no se pone "sin wifi").
    // Guesty no tiene un servicio llamado "Sea view": se deduce del servicio, de la etiqueta o del
    // nombre de la propiedad ("... Sea View - Terrace"), igual que la piscina.
    private static function feature_texts( $l ) {
        return array_map( function ( $t ) { return strtolower( trim( (string) $t ) ); },
            array_merge( (array) ( $l['amenities'] ?? [] ), (array) ( $l['tags'] ?? [] ) ) );
    }

    private static function any_match( $items, $regex ) {
        foreach ( $items as $t ) if ( preg_match( $regex, $t ) ) return true;
        return false;
    }

    public static function has_sea_view( $l ) {
        $re = '/\b(sea|ocean)\s*views?\b|\bviews?\s+(of|over|to)\s+the\s+(sea|ocean)\b/i';
        return self::any_match( self::feature_texts( $l ), $re ) || (bool) preg_match( $re, (string) ( $l['title'] ?? '' ) );
    }

    public static function has_wifi( $l ) {
        return self::any_match( self::feature_texts( $l ), '/\b(wi-?fi|wireless internet)\b/' );
    }

    public static function has_parking( $l ) {
        $re = '/\b(parking|garage)\b/i';
        return self::any_match( self::feature_texts( $l ), $re ) || (bool) preg_match( $re, (string) ( $l['title'] ?? '' ) );
    }

    public static function has_ac( $l ) {
        return self::any_match( self::feature_texts( $l ), '/\bair[\s-]*condition|\ba\/c\b/' );
    }

    // Devuelve las características que tiene la propiedad, en el orden fijo de arriba
    public static function card_features( $l ) {
        $out = [];
        if ( self::has_pool( $l ) )     $out[] = [ 'key' => 'pool',    'label' => 'Pool',             'icon' => 'pool' ];
        if ( self::has_sea_view( $l ) ) $out[] = [ 'key' => 'sea',     'label' => 'Sea view',         'icon' => 'sea'  ];
        if ( self::has_wifi( $l ) )     $out[] = [ 'key' => 'wifi',    'label' => 'WiFi',             'icon' => 'wifi' ];
        if ( self::has_parking( $l ) )  $out[] = [ 'key' => 'parking', 'label' => 'Parking',          'icon' => 'car'  ];
        if ( self::has_ac( $l ) )       $out[] = [ 'key' => 'ac',      'label' => 'Air conditioning', 'icon' => 'snow' ];
        return $out;
    }

    // Precio base por noche en EUR; null si la propiedad no lo tiene
    public static function base_price( $l ) {
        $v = $l['prices']['basePrice'] ?? null;
        return is_numeric( $v ) ? (float) $v : null;
    }

    private static function num_or_null( $v ) {
        return ( $v !== '' && $v !== null && is_numeric( $v ) && $v >= 0 ) ? (float) $v : null;
    }

    // $min_price/$max_price: por noche (precio base). $min_bedrooms: "N o más". $pool: true = solo con piscina.
    public static function filter_by_specs( $listings, $min_price = null, $max_price = null, $min_bedrooms = null, $pool = false ) {
        if ( $min_price === null && $max_price === null && $min_bedrooms === null && ! $pool ) return (array) $listings;

        return array_values( array_filter( (array) $listings, function ( $l ) use ( $min_price, $max_price, $min_bedrooms, $pool ) {
            if ( $min_price !== null || $max_price !== null ) {
                $p = self::base_price( $l );
                if ( $p === null ) return false;
                if ( $min_price !== null && $p < $min_price ) return false;
                if ( $max_price !== null && $p > $max_price ) return false;
            }
            if ( $min_bedrooms !== null ) {
                $b = $l['bedrooms'] ?? null;
                if ( ! is_numeric( $b ) || (int) $b < $min_bedrooms ) return false;
            }
            if ( $pool && ! self::has_pool( $l ) ) return false;
            return true;
        } ) );
    }

    // Búsqueda por nombre. Cada palabra que se escribe tiene que aparecer en el nombre de la propiedad;
    // da igual mayúsculas, acentos ("dali" encuentra "Dalí") y el orden. "sea view" encuentra "Adam | Private Pool - Sea View".
    private static function norm_text( $s ) {
        $s = (string) $s;
        if ( function_exists( 'remove_accents' ) ) $s = remove_accents( $s );
        return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s );
    }

    public static function filter_by_name( $listings, $q ) {
        $q = trim( (string) $q );
        if ( $q === '' ) return (array) $listings;
        $words = array_values( array_filter( preg_split( '/[\s,;|\-]+/u', self::norm_text( $q ) ), function ( $w ) { return $w !== ''; } ) );
        if ( ! $words ) return (array) $listings;
        return array_values( array_filter( (array) $listings, function ( $l ) use ( $words ) {
            $hay = self::norm_text( $l['title'] ?? '' );
            foreach ( $words as $w ) if ( strpos( $hay, $w ) === false ) return false;
            return true;
        } ) );
    }

    // ─── [vivi_filters] ───────────────────────────────────────────────────────
    // Barra de filtros para la página de resultados. Envía los filtros en la dirección
    // (?min_price=&max_price=&bedrooms=&pool=1) y conserva lo que ya hubiera (ciudad, fechas...).
    // Uso: [vivi_filters] encima de [vivi_listings]
    public function render_filters( $atts ) {
        $atts = shortcode_atts( [ 'search' => '' ], $atts );
        $with_search = in_array( strtolower( (string) $atts['search'] ), [ '1', 'yes', 'true', 'on' ], true );
        $path = strtok( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ), '?' );
        $sel_q = substr( trim( sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ) ), 0, 60 );
        $keep = [];
        foreach ( [ 'city', 'checkIn', 'checkOut', 'guests', 'type', 'stay' ] as $k ) {
            $v = sanitize_text_field( wp_unslash( $_GET[ $k ] ?? '' ) );
            if ( $v !== '' ) $keep[ $k ] = $v;
        }
        // Si la barra no tiene campo de nombre pero la dirección trae una búsqueda, se conserva (si no, "Apply" la borraría sin avisar)
        $q_hidden = ( ! $with_search && $sel_q !== '' ) ? $sel_q : '';
        $sel_min = self::num_or_null( $_GET['min_price'] ?? '' );
        $sel_max = self::num_or_null( $_GET['max_price'] ?? '' );
        $sel_bed = self::num_or_null( $_GET['bedrooms'] ?? '' );
        $sel_pool = ( $_GET['pool'] ?? '' ) === '1';
        $reset = $path . ( $keep ? '?' . http_build_query( $keep ) : '' );

        ob_start(); ?>
        <form class="vivi-filters" method="get" action="<?php echo esc_url( $path ); ?>">
            <?php foreach ( $keep as $k => $v ) : ?>
                <input type="hidden" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $v ); ?>" />
            <?php endforeach; ?>
            <?php if ( $q_hidden !== '' ) : ?><input type="hidden" name="q" value="<?php echo esc_attr( $q_hidden ); ?>" /><?php endif; ?>

            <?php if ( $with_search ) : ?>
            <div class="vivi-filter-field vivi-filter-search">
                <label for="vivi-f-q"><?php echo esc_html__( 'Search by name', 'vivi' ); ?></label>
                <input type="search" id="vivi-f-q" name="q" value="<?php echo esc_attr( $sel_q ); ?>" maxlength="60" autocomplete="off" placeholder="<?php echo esc_attr__( 'Property name, e.g. Adam, Casa Sol…', 'vivi' ); ?>" />
            </div>
            <?php endif; ?>

            <div class="vivi-filter-field">
                <label for="vivi-f-min"><?php echo esc_html__( 'Min. price / night', 'vivi' ); ?></label>
                <select id="vivi-f-min" name="min_price">
                    <option value=""><?php echo esc_html__( 'Any', 'vivi' ); ?></option>
                    <?php foreach ( [ 50, 100, 150, 200, 300, 500 ] as $n ) : ?>
                        <option value="<?php echo $n; ?>" <?php echo $sel_min === (float) $n ? 'selected' : ''; ?>>€<?php echo $n; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="vivi-filter-field">
                <label for="vivi-f-max"><?php echo esc_html__( 'Max. price / night', 'vivi' ); ?></label>
                <select id="vivi-f-max" name="max_price">
                    <option value=""><?php echo esc_html__( 'Any', 'vivi' ); ?></option>
                    <?php foreach ( [ 100, 150, 200, 300, 500, 1000 ] as $n ) : ?>
                        <option value="<?php echo $n; ?>" <?php echo $sel_max === (float) $n ? 'selected' : ''; ?>>€<?php echo $n; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="vivi-filter-field">
                <label for="vivi-f-bed"><?php echo esc_html__( 'Bedrooms', 'vivi' ); ?></label>
                <select id="vivi-f-bed" name="bedrooms">
                    <option value=""><?php echo esc_html__( 'Any', 'vivi' ); ?></option>
                    <?php foreach ( [ 1, 2, 3, 4, 5 ] as $n ) : ?>
                        <option value="<?php echo $n; ?>" <?php echo $sel_bed === (float) $n ? 'selected' : ''; ?>><?php echo $n; ?>+</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <label class="vivi-filter-check">
                <input type="checkbox" name="pool" value="1" <?php echo $sel_pool ? 'checked' : ''; ?> />
                <span><?php echo esc_html__( 'Pool', 'vivi' ); ?></span>
            </label>

            <div class="vivi-filter-actions">
                <button type="submit" class="vivi-filter-btn"><?php echo esc_html__( 'Apply filters', 'vivi' ); ?></button>
                <a class="vivi-filter-reset" href="<?php echo esc_url( $reset ); ?>"><?php echo esc_html__( 'Reset', 'vivi' ); ?></a>
            </div>
        </form>
        <?php return ob_get_clean();
    }

    // ─── ETIQUETAS ────────────────────────────────────────────────────────────
    // Las etiquetas se ponen en Guesty (Properties → la propiedad → Settings → Tags).
    // Varias etiquetas separadas por coma: sale la propiedad que tenga CUALQUIERA de ellas.
    // Mayúsculas y espacios de más no importan.
    public static function filter_by_tag( $listings, $tags ) {
        $wanted = array_values( array_filter( array_map( function ( $t ) {
            return strtolower( trim( $t ) );
        }, explode( ',', (string) $tags ) ) ) );
        if ( ! $wanted ) return (array) $listings;

        return array_values( array_filter( (array) $listings, function ( $l ) use ( $wanted ) {
            foreach ( (array) ( $l['tags'] ?? [] ) as $t ) {
                if ( in_array( strtolower( trim( (string) $t ) ), $wanted, true ) ) return true;
            }
            return false;
        } ) );
    }

    // ─── ESTANCIA MÍNIMA ──────────────────────────────────────────────────────
    // Es el mínimo base de la propiedad en Guesty ("Length of stay limits → Minimum length of
    // stay"). No tiene en cuenta los cambios por fechas de la estrategia de precios.
    public static function min_stay( $listing ) {
        $v = $listing['terms']['minNights'] ?? null;
        return is_numeric( $v ) ? (int) $v : null;
    }

    // $max: solo propiedades cuyo mínimo sea este número de noches o MENOS
    // $min: solo propiedades cuyo mínimo sea este número de noches o MÁS
    // Las que no tienen el dato no se pueden clasificar y se dejan fuera.
    public static function filter_by_min_stay( $listings, $max = '', $min = '' ) {
        $max = ( $max === '' || $max === null ) ? null : (int) $max;
        $min = ( $min === '' || $min === null ) ? null : (int) $min;
        if ( $max === null && $min === null ) return (array) $listings;

        return array_values( array_filter( (array) $listings, function ( $l ) use ( $max, $min ) {
            $n = self::min_stay( $l );
            if ( $n === null ) return false;
            if ( $max !== null && $n > $max ) return false;
            if ( $min !== null && $n < $min ) return false;
            return true;
        } ) );
    }

    // ─── [vivi_types] ─────────────────────────────────────────────────────────
    // Tarjetas con los tipos de propiedad y cuántas hay de cada uno. Cada tarjeta lleva al
    // listado filtrado. Uso: [vivi_types]  ·  [vivi_types types="Apartment,Villa,House"]
    public function render_types( $atts ) {
        $atts   = shortcode_atts( [ 'types' => '', 'city' => '' ], $atts );
        $api    = new ViVi_Guesty_API();
        $params = [ 'limit' => 200 ];
        if ( $atts['city'] ) $params['city'] = $atts['city'];
        $counts = self::count_by_type( $api->get_listings( $params ) );

        if ( $atts['types'] ) {
            $show = [];
            foreach ( explode( ',', $atts['types'] ) as $t ) {
                $k = self::normalize_type( $t );
                if ( $k !== '' && isset( $counts[ $k ] ) ) $show[ $k ] = $counts[ $k ];
            }
            $counts = $show;
        }
        if ( empty( $counts ) ) return '';

        ob_start(); ?>
        <div class="vivi-stats-grid">
            <?php foreach ( $counts as $k => $c ) :
                $url = 'https://vivi-homes.com/property_new/?type=' . rawurlencode( $k );
                if ( $atts['city'] ) $url .= '&city=' . rawurlencode( $atts['city'] );
            ?>
            <a href="<?php echo esc_url( $url ); ?>" class="vivi-stat-card">
                <div class="vivi-stat-icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#bedb00" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                </div>
                <div class="vivi-stat-info">
                    <span class="vivi-stat-city"><?php echo esc_html( self::plural_label( $c['label'] ) ); ?></span>
                    <span class="vivi-stat-count"><span class="vivi-stat-n"><?php echo intval( $c['count'] ); ?></span> <?php echo esc_html( $c['count'] === 1 ? 'property' : 'properties' ); ?></span>
                </div>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#bedb00" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </a>
            <?php endforeach; ?>
        </div>
        <?php return ob_get_clean();
    }

    // ─── [vivi_listings] ──────────────────────────────────────────────────────
    public function render_listings( $atts ) {
        $atts = shortcode_atts( [ 'limit' => 12, 'city' => '', 'tag' => '', 'type' => '', 'min_stay_max' => '', 'min_stay_min' => '', 'min_price' => '', 'max_price' => '', 'bedrooms' => '', 'pool' => '', 'price_unit' => '' ], $atts );
        $api  = new ViVi_Guesty_API();
        $params = [];

        // Leer parámetros de la URL (resultados del buscador)
        $url_city     = sanitize_text_field( $_GET['city']     ?? '' );
        $url_checkin  = sanitize_text_field( $_GET['checkIn']  ?? '' );
        $url_checkout = sanitize_text_field( $_GET['checkOut'] ?? '' );
        $url_guests   = intval( $_GET['guests'] ?? 0 );
        $url_type     = sanitize_text_field( wp_unslash( $_GET['type'] ?? '' ) );
        // Filtros de ficha técnica: la dirección manda sobre el shortcode
        $u_min  = self::num_or_null( $_GET['min_price'] ?? '' );
        $u_max  = self::num_or_null( $_GET['max_price'] ?? '' );
        $u_bed  = self::num_or_null( $_GET['bedrooms'] ?? '' );
        $u_pool = ( $_GET['pool'] ?? '' ) === '1';
        $url_q  = substr( trim( sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ) ), 0, 60 );   // búsqueda por nombre
        // Tipo de estancia (?stay=holiday | mid). En media estancia las fechas de un par de noches no sirven
        // (esas propiedades exigen meses): si el rango es más corto que el mínimo de media estancia, se ignoran.
        $url_stay = sanitize_key( wp_unslash( $_GET['stay'] ?? '' ) );
        if ( ! in_array( $url_stay, [ 'holiday', 'mid' ], true ) ) $url_stay = '';
        if ( $url_stay === 'mid' && $url_checkin !== '' && $url_checkout !== '' ) {
            $a = strtotime( $url_checkin ); $b = strtotime( $url_checkout );
            if ( ! $a || ! $b || ( $b - $a ) / DAY_IN_SECONDS < self::mid_min_nights() ) { $url_checkin = ''; $url_checkout = ''; }
        }
        $url_specs = ( $u_min !== null || $u_max !== null || $u_bed !== null || $u_pool );
        $f_min  = $u_min  ?? self::num_or_null( $atts['min_price'] );
        $f_max  = $u_max  ?? self::num_or_null( $atts['max_price'] );
        $f_bed  = $u_bed  ?? self::num_or_null( $atts['bedrooms'] );
        $f_pool = $u_pool || (string) $atts['pool'] === '1';
        $has_specs = ( $f_min !== null || $f_max !== null || $f_bed !== null || $f_pool );

        $is_search    = ! empty( $url_city ) || ! empty( $url_checkin ) || $url_guests > 0 || $url_type !== '' || $url_specs || $url_q !== '' || $url_stay !== '';

        // Tipo de propiedad: el de la dirección manda sobre el del shortcode
        $type = $url_type !== '' ? $url_type : $atts['type'];

        // Si vienen parámetros de URL tienen prioridad sobre el shortcode
        if ( $is_search ) {
            if ( $url_city )    $params['city']     = $url_city;
            if ( $url_checkin ) $params['checkIn']  = $url_checkin;
            if ( $url_checkout) $params['checkOut'] = $url_checkout;
            if ( $url_guests )  $params['guests']   = $url_guests;
            $params['limit'] = 200;
        } else {
            if ( $atts['city'] ) $params['city'] = $atts['city'];
            if ( $atts['tag'] )  $params['tag']  = $atts['tag'];
            $params['limit'] = intval( $atts['limit'] );
        }

        // Para filtrar por tipo hay que traer todas y quedarse con las del tipo;
        // si se pidiera el límite a Guesty antes, saldrían menos de las que hay.
        $by_stay = ( $atts['min_stay_max'] !== '' || $atts['min_stay_min'] !== '' );
        $tag     = trim( (string) $atts['tag'] );
        if ( $type !== '' || $by_stay || $tag !== '' || $has_specs ) $params['limit'] = 200;

        $listings = $api->get_listings( $params );
        if ( $type !== '' ) $listings = self::filter_by_type( $listings, $type );
        if ( $by_stay )     $listings = self::filter_by_min_stay( $listings, $atts['min_stay_max'], $atts['min_stay_min'] );
        if ( $tag !== '' )  $listings = self::filter_by_tag( $listings, $tag );
        if ( $has_specs )   $listings = self::filter_by_specs( $listings, $f_min, $f_max, $f_bed !== null ? (int) $f_bed : null, $f_pool );
        if ( $url_q !== '' ) $listings = self::filter_by_name( $listings, $url_q );
        if ( $url_stay !== '' ) $listings = self::filter_by_stay( $listings, $url_stay );

        // Aplicar límite en PHP por si la API devuelve más
        $limit = intval( $atts['limit'] );
        if ( $limit > 0 ) $listings = array_slice( $listings, 0, $limit );

        // ID único para que varios shortcodes en la misma página no se interfieran
        $uid  = 'vivi-grid-' . uniqid();

        ob_start(); ?>
        <div class="vivi-listings-wrap">
            <?php if ( $is_search ) : ?>
            <div class="vivi-search-active">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#bedb00" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                <?php echo esc_html__( 'Results for:', 'vivi' ); ?>
                <?php if ($url_city)    echo '<strong>' . esc_html($url_city) . '</strong>'; ?>
                <?php if ($url_type)    echo ' <strong>' . esc_html( ucfirst( $url_type ) ) . '</strong>'; ?>
                <?php if ($url_q !== '') echo ' <strong>“' . esc_html( $url_q ) . '”</strong>'; ?>
                <?php if ($url_stay !== '') echo ' <strong>' . esc_html( $url_stay === 'mid' ? __( 'Mid-term rentals', 'vivi' ) : __( 'Holiday rentals', 'vivi' ) ) . '</strong>'; ?>
                <?php if ( $url_specs ) :
                    if ( $u_min !== null || $u_max !== null ) {
                        $range = ( $u_min !== null ? '€' . (int) $u_min : '' ) . ( $u_min !== null && $u_max !== null ? '–' : ( $u_max !== null ? '' : '+' ) ) . ( $u_max !== null ? ( $u_min === null ? '≤ ' : '' ) . '€' . (int) $u_max : '' );
                        echo ' · <strong>' . esc_html( $range ) . '</strong> ' . esc_html__( 'per night', 'vivi' );
                    }
                    if ( $u_bed !== null ) echo ' · <strong>' . (int) $u_bed . '+</strong> ' . esc_html__( 'bedrooms', 'vivi' );
                    if ( $u_pool )         echo ' · <strong>' . esc_html__( 'Pool', 'vivi' ) . '</strong>';
                endif; ?>
                <?php if ($url_checkin) echo ' · ' . esc_html($url_checkin) . ' → ' . esc_html($url_checkout); ?>
                <?php if ($url_guests)  echo ' · ' . $url_guests . ' ' . esc_html__( 'guests', 'vivi' ); ?>
                <a href="<?php echo esc_url( strtok( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ), '?' ) ); ?>" class="vivi-clear-search"><?php echo esc_html__( '✕ Clear', 'vivi' ); ?></a>
            </div>
            <?php endif; ?>
            <div class="vivi-results-count">
                <span><?php echo count( $listings ); ?></span> <?php echo esc_html__( 'properties found', 'vivi' ); ?>
            </div>
            <div class="vivi-grid" id="<?php echo $uid; ?>">
                <?php foreach ( $listings as $listing ) :
                    // precio mensual: se pasa a la plantilla de la tarjeta para que lo sepa
                    $vivi_price_unit = ( trim( (string) $atts['price_unit'] ) === 'month' ) ? 'month' : 'night';
                    include VIVI_GUESTY_PATH . 'templates/listing-card.php';
                endforeach; ?>
            </div>
            <div class="vivi-loading" id="vivi-loading" style="display:none;">
                <div class="vivi-spinner"></div>
                <p><?php echo esc_html__( 'Searching properties...', 'vivi' ); ?></p>
            </div>
            <div class="vivi-no-results" id="vivi-no-results" style="display:none;">
                <p><?php echo esc_html__( "We couldn't find available properties for your search. Try other dates or destination.", 'vivi' ); ?></p>
            </div>
        </div>
        <?php return ob_get_clean();
    }

    // ─── [vivi_slider] ────────────────────────────────────────────────────────
    // Carrusel con la misma tarjeta del listado. Se ven 4 a la vez (3, 2 y 1 en pantallas más pequeñas).
    // Uso: [vivi_slider names="Villa Mango, Villa Azure, Navio, Azul, The Essence, Hermanos"]
    // Otras formas de elegir: ids="id1,id2" · city="Fuengirola" · tag="featured" (sin names ni ids, salen las primeras `limit`)
    // Ajustes: columns="4" · limit="6" · price_unit="month" · badges="1" (por defecto no enseña Featured/New)
    //          autoplay="0" (quita el movimiento automático) · speed="4" (segundos entre tarjetas)
    //          max_width="1100" (ancho máximo en píxeles, centrado; max_width="0" = todo el ancho)
    public function render_slider( $atts ) {
        $atts = shortcode_atts( [ 'names' => '', 'ids' => '', 'city' => '', 'tag' => '', 'limit' => 6, 'columns' => 4, 'price_unit' => '', 'badges' => '', 'autoplay' => '1', 'speed' => 4, 'max_width' => 1100 ], $atts );
        $cols  = max( 1, min( 6, (int) $atts['columns'] ) );
        $autoplay = in_array( strtolower( trim( (string) $atts['autoplay'] ) ), [ '0', 'no', 'false', 'off' ], true ) ? '0' : '1';
        $speed    = max( 2, min( 20, (float) $atts['speed'] ) );
        $max_w    = (int) $atts['max_width'];
        $style    = '--vivi-cols:' . (int) $cols . ( $max_w > 0 ? ';--vivi-max:' . $max_w . 'px' : '' );
        $limit = max( 1, (int) $atts['limit'] );

        $api    = new ViVi_Guesty_API();
        $params = [ 'limit' => 200 ];                       // se piden todas y se elige aquí; usa la misma copia guardada que el resto
        if ( $atts['city'] !== '' ) $params['city'] = $atts['city'];
        $all = $api->get_listings( $params );

        $missing = [];
        $names = array_values( array_filter( array_map( 'trim', explode( ',', (string) $atts['names'] ) ), 'strlen' ) );
        $ids   = array_values( array_filter( array_map( 'trim', explode( ',', (string) $atts['ids'] ) ), 'strlen' ) );
        if ( $names ) {
            $listings = self::pick_by_names( $all, $names, $missing );
        } elseif ( $ids ) {
            $byid = [];
            foreach ( (array) $all as $l ) $byid[ (string) ( $l['_id'] ?? '' ) ] = $l;
            $listings = [];
            foreach ( $ids as $id ) { if ( isset( $byid[ $id ] ) ) $listings[] = $byid[ $id ]; else $missing[] = $id; }
        } else {
            $listings = (array) $all;
            if ( trim( (string) $atts['tag'] ) !== '' ) $listings = self::filter_by_tag( $listings, $atts['tag'] );
        }
        $listings = array_slice( array_values( $listings ), 0, $limit );

        $notice = '';
        if ( $missing && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) ) {
            $notice = '<p class="vivi-slider-notice">' . esc_html__( 'Not found (only you see this):', 'vivi' ) . ' <strong>' . esc_html( implode( ', ', $missing ) ) . '</strong></p>';
        }
        if ( ! $listings ) return $notice;

        $vivi_price_unit  = ( trim( (string) $atts['price_unit'] ) === 'month' ) ? 'month' : 'night';
        $vivi_card_badges = in_array( strtolower( (string) $atts['badges'] ), [ '1', 'yes', 'true', 'on' ], true );

        ob_start(); ?>
        <div class="vivi-slider" style="<?php echo esc_attr( $style ); ?>" data-autoplay="<?php echo esc_attr( $autoplay ); ?>" data-speed="<?php echo esc_attr( $speed ); ?>">
            <button type="button" class="vivi-slider-btn vivi-slider-prev" aria-label="<?php echo esc_attr__( 'Previous', 'vivi' ); ?>" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <div class="vivi-slider-track" tabindex="0">
                <?php foreach ( $listings as $listing ) : ?>
                <div class="vivi-slider-item"><?php include VIVI_GUESTY_PATH . 'templates/listing-card.php'; ?></div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="vivi-slider-btn vivi-slider-next" aria-label="<?php echo esc_attr__( 'Next', 'vivi' ); ?>" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
            </button>
        </div>
        <?php return $notice . ob_get_clean();
    }

    // Slider con las reseñas de Google de ViVi Homes (vienen de Reva; ver Ajustes → ViVi Guesty → Reseñas desde Reva).
    // Uso: [vivi_google_reviews]
    // Ajustes: limit="30" (cuántas) · columns="4" (a la vez) · min="4" (nota mínima; sin él, la de Ajustes)
    //          title="What our guests say" (title="" lo quita) · url="https://g.page/..." (enlace "ver todas en Google")
    //          autoplay="0" (sin movimiento automático) · speed="5" (segundos entre tarjetas) · max_width="1200"
    public function render_google_reviews( $atts ) {
        $raw  = (array) $atts;
        $atts = shortcode_atts( [ 'limit' => 30, 'columns' => 4, 'min' => '', 'title' => '', 'url' => '', 'autoplay' => '1', 'speed' => 5, 'max_width' => 1200 ], $atts );
        $title = array_key_exists( 'title', $raw ) ? (string) $raw['title'] : __( 'What our guests say', 'vivi' );
        if ( ! class_exists( 'ViVi_Reva' ) ) return '';

        $min   = $atts['min'] !== '' ? max( 0.0, min( 5.0, (float) str_replace( ',', '.', (string) $atts['min'] ) ) ) : ViVi_Guesty_API::min_review_rating();
        $items = ViVi_Reva::google_reviews( $min, max( 1, (int) $atts['limit'] ) );
        if ( ! $items ) {
            if ( current_user_can( 'manage_options' ) ) {
                return '<p class="vivi-slider-notice">' . esc_html__( 'No Google reviews yet (only you see this). In Settings → ViVi Guesty, press "Sincronización completa".', 'vivi' ) . '</p>';
            }
            return '';
        }

        $cols     = max( 1, min( 6, (int) $atts['columns'] ) );
        $autoplay = in_array( strtolower( trim( (string) $atts['autoplay'] ) ), [ '0', 'no', 'false', 'off' ], true ) ? '0' : '1';
        $speed    = max( 2, min( 20, (float) $atts['speed'] ) );
        $max_w    = (int) $atts['max_width'];
        $style    = '--vivi-cols:' . $cols . ( $max_w > 0 ? ';--vivi-max:' . $max_w . 'px' : '' );
        $stats    = ViVi_Reva::google_stats();
        $star     = '<svg width="14" height="14" viewBox="0 0 24 24" fill="#bedb00" stroke="none" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';
        $colors   = [ '#0f8b7b', '#7b2ea0', '#1d7fd1', '#c2571a', '#5b6ee1', '#2e7d32', '#ad1457', '#546e7a' ];

        ob_start(); ?>
        <section class="vivi-gr" style="<?php echo esc_attr( $style ); ?>">
            <?php if ( $title !== '' || $stats['count'] ) : ?>
            <div class="vivi-gr-head">
                <?php if ( $title !== '' ) : ?><h2 class="vivi-gr-title"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
                <?php if ( $stats['count'] ) : ?>
                <p class="vivi-gr-sum"><?php echo $star; ?> <strong><?php echo esc_html( number_format( (float) $stats['avg'], 1 ) ); ?></strong> · <?php echo (int) $stats['count']; ?> <?php echo esc_html__( 'reviews on Google', 'vivi' ); ?>
                    <?php if ( trim( (string) $atts['url'] ) !== '' ) : ?> · <a href="<?php echo esc_url( $atts['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html__( 'See all on Google', 'vivi' ); ?></a><?php endif; ?>
                </p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <div class="vivi-slider vivi-slider--reviews" data-autoplay="<?php echo esc_attr( $autoplay ); ?>" data-speed="<?php echo esc_attr( $speed ); ?>">
                <button type="button" class="vivi-slider-btn vivi-slider-prev" aria-label="<?php echo esc_attr__( 'Previous', 'vivi' ); ?>" hidden>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <div class="vivi-slider-track" tabindex="0">
                    <?php foreach ( $items as $r ) :
                        $name   = trim( (string) ( $r['name'] ?? '' ) );
                        $label  = $name !== '' ? $name : __( 'Guest', 'vivi' );
                        $init   = mb_strtoupper( mb_substr( $label, 0, 1 ) );
                        $color  = $colors[ abs( crc32( $label ) ) % count( $colors ) ];
                        $stars  = max( 0, min( 5, (int) round( (float) ( $r['rating'] ?? 0 ) ) ) );
                        $date   = ! empty( $r['ts'] ) ? wp_date( 'F Y', (int) $r['ts'] ) : '';
                    ?>
                    <div class="vivi-slider-item">
                        <article class="vivi-gcard">
                            <span class="vivi-gcard-avatar" style="background:<?php echo esc_attr( $color ); ?>" aria-hidden="true"><?php echo esc_html( $init ); ?></span>
                            <div class="vivi-gcard-name"><?php echo esc_html( $label ); ?></div>
                            <div class="vivi-gcard-date"><?php echo esc_html( trim( $date . ' · Google', ' ·' ) ); ?></div>
                            <div class="vivi-gcard-stars" role="img" aria-label="<?php echo esc_attr( $stars . ' / 5' ); ?>"><?php echo str_repeat( $star, $stars ); ?></div>
                            <p class="vivi-gcard-text"><?php echo esc_html( (string) $r['text'] ); ?></p>
                            <button type="button" class="vivi-gcard-more" data-more="<?php echo esc_attr__( 'Read more', 'vivi' ); ?>" data-less="<?php echo esc_attr__( 'Show less', 'vivi' ); ?>" hidden><?php echo esc_html__( 'Read more', 'vivi' ); ?></button>
                        </article>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="vivi-slider-btn vivi-slider-next" aria-label="<?php echo esc_attr__( 'Next', 'vivi' ); ?>" hidden>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </section>
        <?php return ob_get_clean();
    }

    // Elige propiedades por el nombre que se escribe, en ese mismo orden. Primero el título igual,
    // luego el que empieza por el nombre y, por último, el que lo contiene como palabra entera:
    // así "Azul" no se confunde con "Villa Azure". Los nombres que no se encuentran se devuelven en $missing.
    public static function pick_by_names( $listings, $names, &$missing = [] ) {
        $out = []; $used = []; $missing = [];
        $prep = function ( $s ) { return trim( preg_replace( '/\s+/u', ' ', self::norm_text( $s ) ) ); };
        foreach ( $names as $name ) {
            $n = $prep( $name );
            if ( $n === '' ) continue;
            $q = preg_quote( $n, '/' );
            $tests = [
                function ( $t ) use ( $n )  { return $t === $n; },
                function ( $t ) use ( $q )  { return (bool) preg_match( '/^' . $q . '([^\p{L}\p{N}]|$)/u', $t ); },
                function ( $t ) use ( $q )  { return (bool) preg_match( '/(^|[^\p{L}\p{N}])' . $q . '([^\p{L}\p{N}]|$)/u', $t ); },
            ];
            $found = null;
            foreach ( $tests as $test ) {
                foreach ( (array) $listings as $l ) {
                    $id = (string) ( $l['_id'] ?? '' );
                    if ( isset( $used[ $id ] ) ) continue;
                    // Se busca por el título público y también por el nombre interno (nickname) de Guesty
                    if ( $test( $prep( $l['title'] ?? '' ) ) || ( ! empty( $l['nickname'] ) && $test( $prep( $l['nickname'] ) ) ) ) { $found = $l; break 2; }
                }
            }
            if ( $found ) { $used[ (string) ( $found['_id'] ?? '' ) ] = true; $out[] = $found; }
            else          { $missing[] = $name; }
        }
        return $out;
    }

    // ─── [vivi_property] ──────────────────────────────────────────────────────
    public function render_property( $atts ) {
        $atts = shortcode_atts( [ 'id' => '' ], $atts );
        $lang = substr( get_locale(), 0, 2 );

        // Dirección legible (/rentals_new/adam-.../): el nombre se traduce al identificador de Guesty.
        // Solo ocurre con "Direcciones legibles" encendido; si el nombre no existe, no se enseña otra propiedad.
        $slug       = ( class_exists( 'ViVi_Seo' ) && ViVi_Seo::pretty_enabled() ) ? (string) get_query_var( 'vivi_slug' ) : '';
        $unresolved = false;
        if ( $slug !== '' ) {
            $id         = ViVi_Seo::id_for_slug( $slug );
            $unresolved = ( $id === '' );
        } else {
            $id = sanitize_text_field( $atts['id'] ?: ( $_GET['property_id'] ?? '' ) );
        }

        $api     = new ViVi_Guesty_API();
        $listing = $id ? $api->get_listing( $id, $lang ) : [];

        // Sin identificador (editor de Elementor, vista previa) se enseña la primera propiedad
        // visible. Con un identificador que no existe NO se enseña otra: se dice que no se encuentra.
        if ( empty( $listing ) && $id === '' && ! $unresolved ) {
            $first   = $api->get_listings( [ 'limit' => 1 ] );
            $listing = $first[0] ?? [];
        }

        $back = '<p><a href="' . esc_url( home_url( '/property_new/' ) ) . '">' . esc_html__( 'See all properties', 'vivi' ) . '</a></p>';

        if ( empty( $listing ) ) {
            return '<div class="vivi-notice" style="text-align:center;padding:48px 16px;"><p>' . esc_html__( 'Property not found.', 'vivi' ) . '</p>' . $back . '</div>';
        }

        // Propiedad inactiva, no listada o de prueba: el público no la ve, un administrador sí (con aviso)
        $admin_note = '';
        if ( ! ViVi_Guesty_API::is_visible( $listing ) ) {
            if ( ! current_user_can( 'manage_options' ) ) {
                return '<div class="vivi-notice" style="text-align:center;padding:48px 16px;"><p>' . esc_html__( 'This property is not available at the moment.', 'vivi' ) . '</p>' . $back . '</div>';
            }
            $admin_note = '<div style="background:#fff4d6;border:1px solid #f0d78a;border-radius:8px;padding:10px 14px;margin:0 0 14px;font-size:13px;">'
                        . esc_html__( 'Only administrators can see this page: the property is not published in Guesty (inactive, not listed or marked as test).', 'vivi' )
                        . '</div>';
        }

        ob_start();
        echo $admin_note;
        include VIVI_GUESTY_PATH . 'templates/listing-single.php';
        return ob_get_clean();
    }
    // ─── [vivi_count] ─────────────────────────────────────────────────────────
    // Número de propiedades publicadas (las mismas que enseñan el slider y el listado).
    // Uso: [vivi_count]                              → "135"   (solo el número, como siempre)
    //      [vivi_count city="Fuengirola"]            → "51"
    //      [vivi_count city="Fuengirola" text="{n} properties"]  → "51 properties"
    //      [vivi_count city="Mijas, La Cala de Mijas"]           → suma varias zonas sin repetir
    // Otros: one="{n} property" (cuando es 1) · zero="Coming soon" (cuando es 0) · tag="featured"
    public function render_count( $atts ) {
        $atts   = shortcode_atts( [ 'city' => '', 'tag' => '', 'text' => '', 'one' => '', 'zero' => '' ], $atts );
        $api    = new ViVi_Guesty_API();
        $cities = array_values( array_filter( array_map( 'trim', explode( ',', (string) $atts['city'] ) ), 'strlen' ) );
        if ( ! $cities ) $cities = [ '' ];

        $seen = [];
        foreach ( $cities as $c ) {
            $params = [ 'limit' => 200 ];
            if ( $c !== '' ) $params['city'] = $c;
            $found = (array) $api->get_listings( $params );
            if ( trim( (string) $atts['tag'] ) !== '' ) $found = self::filter_by_tag( $found, $atts['tag'] );
            foreach ( $found as $l ) $seen[ (string) ( $l['_id'] ?? md5( wp_json_encode( $l ) ) ) ] = true;
        }
        $count = count( $seen );

        if ( $atts['text'] === '' && $atts['one'] === '' && $atts['zero'] === '' ) {
            return '<span class="vivi-count-number">' . $count . '</span>';
        }
        if ( $count === 0 && $atts['zero'] !== '' )      $tpl = $atts['zero'];
        elseif ( $count === 1 && $atts['one'] !== '' )   $tpl = $atts['one'];
        else                                             $tpl = $atts['text'] !== '' ? $atts['text'] : '{n}';
        return '<span class="vivi-count-number">' . esc_html( str_replace( '{n}', (string) $count, $tpl ) ) . '</span>';
    }

    // ─── [vivi_stats] ─────────────────────────────────────────────────────────
    // Muestra contador de propiedades por ciudad
    // Uso: [vivi_stats] o [vivi_stats cities="Marbella,Fuengirola,Estepona"]
    public function render_stats( $atts ) {
        $atts = shortcode_atts( [ 'cities' => '' ], $atts );
        $api  = new ViVi_Guesty_API();

        // Ciudades a mostrar
        $cities = $atts['cities']
            ? array_map( 'trim', explode( ',', $atts['cities'] ) )
            : self::city_list();

        // Contar propiedades por ciudad
        $all      = $api->get_listings( [ 'limit' => 200 ] );
        $by_city  = [];
        foreach ( $all as $l ) {
            $city = $l['address']['city'] ?? '';
            if ( $city ) $by_city[ $city ] = ( $by_city[ $city ] ?? 0 ) + 1;
        }

        ob_start(); ?>
        <div class="vivi-stats-grid">
            <?php foreach ( $cities as $city ) :
                $count = $by_city[ $city ] ?? 0;
                if ( ! $count ) continue;
                $url = 'https://vivi-homes.com/property_new/?city=' . urlencode( $city );
            ?>
            <a href="<?php echo esc_url($url); ?>" class="vivi-stat-card">
                <div class="vivi-stat-icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#9CB000" stroke-width="1.5"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </div>
                <div class="vivi-stat-info">
                    <span class="vivi-stat-city"><?php echo esc_html( $city ); ?></span>
                    <span class="vivi-stat-count"><span class="vivi-stat-n"><?php echo intval( $count ); ?></span> <?php echo esc_html( $count === 1 ? 'property' : 'properties' ); ?></span>
                </div>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9CB000" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </a>
            <?php endforeach; ?>
        </div>
        <?php return ob_get_clean();
    }

    // ─── [vivi_map] ───────────────────────────────────────────────────────────
    // Mapa interactivo con todas las propiedades como marcadores
    // Uso: [vivi_map] o [vivi_map city="Marbella" height="500"]
    public function render_map( $atts ) {
        $atts   = shortcode_atts( [ 'city' => '', 'height' => '500', 'limit' => '200' ], $atts );
        $api    = new ViVi_Guesty_API();
        $params = [ 'limit' => intval( $atts['limit'] ) ];
        if ( $atts['city'] ) $params['city'] = $atts['city'];
        $listings = $api->get_listings( $params );

        // Filtrar propiedades con coordenadas válidas
        $with_coords = array_filter( $listings, function($l) {
            return ! empty( $l['address']['lat'] ) && ! empty( $l['address']['lng'] );
        });

        if ( empty( $with_coords ) ) {
            return '<p>No hay propiedades con coordenadas disponibles.</p>';
        }

        // Preparar datos para JS
        $markers = array_values( array_map( function($l) {
            return [
                'id'    => $l['_id'],
                'title' => $l['title'],
                'lat'   => floatval( $l['address']['lat'] ),
                'lng'   => floatval( $l['address']['lng'] ),
                'city'  => $l['address']['city'] ?? '',
                'price' => intval( $l['prices']['basePrice'] ?? 0 ),
                'img'   => $l['picture']['regular'] ?? '',
                'url'   => vivi_property_url( $l ),
            ];
        }, $with_coords ) );

        $map_id = 'vivi-map-' . uniqid();

        ob_start(); ?>
        <div class="vivi-map-container" id="<?php echo esc_attr( $map_id ); ?>" data-vivi-map="1" style="height:<?php echo intval($atts['height']); ?>px; width:100%; border-radius:14px; overflow:hidden; position:relative;">
            <div id="<?php echo esc_attr( $map_id ); ?>-popup" class="vivi-map-popup" style="display:none;"></div>
        </div>
        <?php // Los pines van como datos (no como script); el código del mapa está en assets/js/vivi-map.js ?>
        <script type="application/json" id="<?php echo esc_attr( $map_id ); ?>-data"><?php echo wp_json_encode( $markers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
        <?php return ob_get_clean();
    }

    // ─── [vivi_currency] ──────────────────────────────────────────────────────
    // Selector de moneda. Convierte los precios para mostrarlos; el importe real es en EUR.
    // Si no hay tasas de cambio fiables, no se muestra nada (la web queda en euros).
    // Uso: [vivi_currency]
    public function render_currency( $atts ) {
        $rates = ViVi_Guesty_API::fx_rates();
        if ( empty( $rates ) ) return '';

        ob_start(); ?>
        <div class="vivi-currency-wrap">
            <select class="vivi-currency-select" aria-label="<?php echo esc_attr__( 'Currency', 'vivi' ); ?>">
                <?php foreach ( ViVi_Guesty_API::display_currencies() as $code => $symbol ) :
                    if ( $code !== 'EUR' && empty( $rates[ $code ] ) ) continue; ?>
                    <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $code . ' ' . $symbol ); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php return ob_get_clean();
    }
}

new ViVi_Shortcodes();