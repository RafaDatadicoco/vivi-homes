<?php
/**
 * ViVi Homes · SEO de las fichas de propiedad
 *
 * Tres cosas, cada una con su interruptor en Ajustes → ViVi Guesty (apagadas por defecto):
 *
 *  1. Direcciones legibles:  /rentals_new/adam-private-pool-sea-view-terrace/
 *     en lugar de            /rentals_new/?property_id=6a71f466...
 *     Las direcciones antiguas siguen funcionando y redirigen (301) a la nueva.
 *
 *  2. SEO: título, descripción, enlace canónico y datos para redes sociales propios de cada ficha.
 *     Hoy todas las fichas son la misma página de WordPress y comparten título y canónico.
 *
 *  3. Noindex y estado 404 para propiedades que no existen o que Guesty no publica.
 *
 * Con los dos interruptores apagados este archivo no hace nada: no registra reglas,
 * ni filtros, ni redirecciones.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class ViVi_Seo {

    const BASE      = 'rentals_new';   // página de WordPress donde vive [vivi_property]
    const RULES_VER = '1';             // súbelo si cambian las reglas, para que WordPress las recargue
    const RESERVED  = [ 'feed', 'embed', 'page', 'trackback', 'comments', 'amp', 'attachment' ];

    // ── Interruptores ─────────────────────────────────────────────────────
    public static function pretty_enabled() { return get_option( 'vivi_pretty_urls', '0' ) === '1'; }
    public static function seo_enabled()    { return get_option( 'vivi_seo_meta', '0' ) === '1'; }

    // ── Arranque ──────────────────────────────────────────────────────────
    public static function init() {
        if ( self::pretty_enabled() ) {
            add_action( 'init',              [ __CLASS__, 'add_rules' ] );
            add_filter( 'query_vars',        [ __CLASS__, 'query_vars' ] );
            add_filter( 'redirect_canonical', [ __CLASS__, 'keep_pretty_url' ], 10, 2 );
            add_action( 'template_redirect', [ __CLASS__, 'redirect_old_urls' ], 1 );
            add_action( 'template_redirect', [ __CLASS__, 'set_status' ], 2 );
        }
        // Se comprueba siempre: si se apaga el interruptor, las reglas se retiran
        add_action( 'init', [ __CLASS__, 'maybe_flush' ], 99 );

        if ( self::seo_enabled() ) {
            add_action( 'wp', [ __CLASS__, 'register_seo_hooks' ] );
        }
    }

    // ── Direcciones legibles: reglas ──────────────────────────────────────
    public static function rules() {
        $b = self::BASE;
        return [
            '^' . $b . '/([^/]+)/?$'              => 'index.php?pagename=' . $b . '&vivi_slug=$matches[1]',
            // por si TranslatePress no retira el prefijo de idioma antes de que WordPress lea la dirección
            '^(?:es|nl|de)/' . $b . '/([^/]+)/?$' => 'index.php?pagename=' . $b . '&vivi_slug=$matches[1]',
        ];
    }

    public static function add_rules() {
        foreach ( self::rules() as $regex => $query ) add_rewrite_rule( $regex, $query, 'top' );
    }

    public static function query_vars( $vars ) {
        $vars[] = 'vivi_slug';
        return $vars;
    }

    // Recarga las reglas de WordPress solo cuando cambia el interruptor (o la versión de las reglas)
    public static function maybe_flush() {
        $sig    = ( self::pretty_enabled() ? '1' : '0' ) . '|' . self::RULES_VER;
        $stored = get_option( 'vivi_rewrite_sig', false );
        if ( $stored === $sig ) return;
        if ( $stored === false && ! self::pretty_enabled() ) {      // primera carga con todo apagado: no hay nada que recargar
            update_option( 'vivi_rewrite_sig', $sig );
            return;
        }
        flush_rewrite_rules( false );
        update_option( 'vivi_rewrite_sig', $sig );
    }

    // WordPress intenta "corregir" /rentals_new/adam/ hacia /rentals_new/. Aquí se le impide.
    public static function keep_pretty_url( $redirect, $requested ) {
        return ( (string) get_query_var( 'vivi_slug' ) !== '' ) ? false : $redirect;
    }

    // ── Nombres de dirección (slugs) ──────────────────────────────────────
    public static function slugify( $title ) {
        $s = sanitize_title( wp_strip_all_tags( html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ) ) );
        $s = trim( (string) $s, '-' );
        if ( strlen( $s ) > 100 ) {                       // se corta en un guion, no a mitad de palabra
            $s = substr( $s, 0, 100 );
            $p = strrpos( $s, '-' );
            if ( $p !== false && $p > 40 ) $s = substr( $s, 0, $p );
            $s = trim( $s, '-' );
        }
        if ( $s === '' ) $s = 'property';
        if ( in_array( $s, self::RESERVED, true ) ) $s .= '-property';
        return $s;
    }

    private static function map() {
        $m = get_option( 'vivi_slug_map', [] );
        return is_array( $m ) ? $m : [];
    }

    // La dirección de cada propiedad se asigna la PRIMERA vez que se ve y no vuelve a cambiar,
    // aunque luego editen el título en Guesty: así los enlaces no se rompen.
    public static function slug_for_listing( $listing ) {
        $id = strtolower( trim( (string) ( $listing['_id'] ?? '' ) ) );
        if ( ! preg_match( '/^[a-f0-9]{24}$/', $id ) ) return '';

        $map = self::map();
        if ( isset( $map[ $id ] ) ) return $map[ $id ];

        $used = array_flip( $map );                        // slug => id
        $base = self::slugify( $listing['title'] ?? '' );
        $slug = $base;
        if ( isset( $used[ $slug ] ) ) {                   // título repetido: se añade la ciudad
            $city = self::slugify( $listing['address']['city'] ?? '' );
            if ( $city !== 'property' ) $slug = $base . '-' . $city;
        }
        if ( isset( $used[ $slug ] ) ) $slug = $base . '-' . substr( $id, -6 );   // sigue repetido: final del identificador
        if ( isset( $used[ $slug ] ) ) $slug = $base . '-' . $id;

        $map[ $id ] = $slug;
        update_option( 'vivi_slug_map', $map, false );
        return $slug;
    }

    public static function id_for_slug( $slug ) {
        $slug = strtolower( trim( (string) $slug ) );
        if ( $slug === '' ) return '';

        $id = array_search( $slug, self::map(), true );
        if ( $id !== false ) return $id;

        // No está guardada (por ejemplo, si se borró el ajuste): se reconstruye con las propiedades actuales
        $api = new ViVi_Guesty_API();
        foreach ( $api->get_listings( [ 'limit' => 200 ] ) as $l ) self::slug_for_listing( $l );
        $id = array_search( $slug, self::map(), true );
        return $id === false ? '' : $id;
    }

    // ── ¿Qué ficha se está viendo? ────────────────────────────────────────
    public static function is_property_page() {
        return function_exists( 'is_page' ) && is_page( self::BASE );
    }

    // id de la propiedad de esta petición ('' si no es una ficha o no se encuentra)
    public static function current_id() {
        if ( ! self::is_property_page() ) return '';
        $slug = (string) get_query_var( 'vivi_slug' );
        if ( $slug !== '' ) return self::pretty_enabled() ? self::id_for_slug( $slug ) : '';
        $raw = isset( $_GET['property_id'] ) ? sanitize_text_field( wp_unslash( $_GET['property_id'] ) ) : '';
        return preg_match( '/^[a-f0-9]{24}$/i', $raw ) ? strtolower( $raw ) : '';
    }

    public static function current_listing() {
        $id = self::current_id();
        if ( $id === '' ) return [];
        $api = new ViVi_Guesty_API();
        $l   = $api->get_listing( $id );
        return is_array( $l ) ? $l : [];
    }

    // ── Redirigir las direcciones antiguas a la nueva ─────────────────────
    public static function redirect_old_urls() {
        if ( is_admin() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ) return;
        if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['preview'] ) || ( ( $_GET['action'] ?? '' ) === 'elementor' ) ) return;
        if ( ! self::is_property_page() || (string) get_query_var( 'vivi_slug' ) !== '' ) return;

        $raw = isset( $_GET['property_id'] ) ? sanitize_text_field( wp_unslash( $_GET['property_id'] ) ) : '';
        if ( ! preg_match( '/^[a-f0-9]{24}$/i', $raw ) ) return;
        $id = strtolower( $raw );

        $slug = self::map()[ $id ] ?? '';
        if ( $slug === '' ) {
            $api = new ViVi_Guesty_API();
            $l   = $api->get_listing( $id );
            if ( empty( $l ) ) return;                    // no existe: se deja como está (la ficha dirá "no encontrada")
            $slug = self::slug_for_listing( $l );
        }
        if ( $slug === '' ) return;

        // Se conserva lo que el visitante tenía en la dirección (idioma /es/, utm_..., etc.) y se quita solo property_id
        $path = (string) strtok( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '?' );
        $new  = preg_replace( '#/' . self::BASE . '/?$#', '/' . self::BASE . '/' . $slug . '/', $path, 1, $n );
        if ( ! $n ) return;                               // la dirección no termina como se esperaba: no se toca

        $args = $_GET;
        unset( $args['property_id'] );
        $url = preg_replace( '#^(https?://[^/]+).*$#', '$1', home_url( '/' ) ) . $new;
        if ( $args ) $url = add_query_arg( $args, $url );
        wp_safe_redirect( $url, 301 );
        exit;
    }

    // Estado HTTP correcto: una dirección que no existe o una propiedad que no se publica es un 404
    public static function set_status() {
        if ( (string) get_query_var( 'vivi_slug' ) === '' || ! self::is_property_page() ) return;
        $l = self::current_listing();
        $ok = ! empty( $l ) && ( ViVi_Guesty_API::is_visible( $l ) || current_user_can( 'manage_options' ) );
        if ( ! $ok ) {
            status_header( 404 );
            nocache_headers();
        }
    }

    // ── SEO ───────────────────────────────────────────────────────────────
    public static function register_seo_hooks() {
        if ( ! self::is_property_page() ) return;
        $has_ref = ( (string) get_query_var( 'vivi_slug' ) !== '' ) || isset( $_GET['property_id'] );
        if ( ! $has_ref ) return;                         // la página sin propiedad (/rentals_new/) no se toca

        $l       = self::current_listing();
        $visible = ! empty( $l ) && ViVi_Guesty_API::is_visible( $l );
        $yoast   = defined( 'WPSEO_VERSION' );

        // Propiedad que no existe o que no se publica: que no se indexe
        if ( ! $visible ) {
            if ( $yoast ) add_filter( 'wpseo_robots', function () { return 'noindex, nofollow'; } );
            else add_filter( 'wp_robots', function ( $r ) { $r['noindex'] = true; $r['follow'] = false; unset( $r['max-image-preview'] ); return $r; } );
            return;
        }

        $title = self::seo_title( $l );
        $desc  = self::seo_description( $l );
        $url   = self::canonical_url( $l );
        $img   = self::seo_image( $l );

        if ( $yoast ) {
            add_filter( 'wpseo_title',              function () use ( $title ) { return $title; }, 99 );
            add_filter( 'wpseo_metadesc',           function () use ( $desc )  { return $desc; },  99 );
            add_filter( 'wpseo_canonical',          function () use ( $url )   { return $url; },   99 );
            add_filter( 'wpseo_opengraph_title',    function () use ( $title ) { return $title; }, 99 );
            add_filter( 'wpseo_opengraph_desc',     function () use ( $desc )  { return $desc; },  99 );
            add_filter( 'wpseo_opengraph_url',      function () use ( $url )   { return $url; },   99 );
            add_filter( 'wpseo_twitter_title',      function () use ( $title ) { return $title; }, 99 );
            add_filter( 'wpseo_twitter_description', function () use ( $desc )  { return $desc; },  99 );
            if ( $img ) {
                add_filter( 'wpseo_opengraph_image', function () use ( $img ) { return $img; }, 99 );
                add_filter( 'wpseo_twitter_image',   function () use ( $img ) { return $img; }, 99 );
            }
        } else {
            // Sin Yoast: título de WordPress y descripción + canónico propios
            add_filter( 'pre_get_document_title', function () use ( $title ) { return $title; }, 99 );
            remove_action( 'wp_head', 'rel_canonical' );
            add_action( 'wp_head', function () use ( $desc, $url, $title, $img ) {
                echo '<meta name="description" content="' . esc_attr( $desc ) . '" />' . "\n";
                echo '<link rel="canonical" href="' . esc_url( $url ) . '" />' . "\n";
                echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
                echo '<meta property="og:description" content="' . esc_attr( $desc ) . '" />' . "\n";
                if ( $img ) echo '<meta property="og:image" content="' . esc_url( $img ) . '" />' . "\n";
            }, 1 );
        }
    }

    public static function seo_title( $l ) {
        $t = trim( wp_strip_all_tags( (string) ( $l['title'] ?? '' ) ) );
        return $t === '' ? '' : $t . ' | ViVi Homes';
    }

    // Descripción para buscadores: el principio de la descripción de Guesty, de unos 155 caracteres
    public static function seo_description( $l ) {
        $d = (array) ( $l['publicDescription'] ?? [] );
        foreach ( [ 'summary', 'space', 'neighborhood', 'notes' ] as $k ) {
            $t = self::clean_text( $d[ $k ] ?? '' );
            if ( self::len( $t ) >= 40 ) return self::truncate( $t, 155 );
        }
        // Sin descripción en Guesty: una frase genérica pero correcta
        $name = trim( preg_split( '/\s+[|\-–]\s+/u', (string) ( $l['title'] ?? '' ) )[0] );
        $city = trim( (string) ( $l['address']['city'] ?? '' ) );
        $txt  = ( $name !== '' ? $name : 'Holiday home' ) . ( $city !== '' ? ' in ' . $city : '' ) . '. Holiday rental on the Costa del Sol with ViVi Homes. Book directly with us.';
        return self::truncate( $txt, 155 );
    }

    public static function canonical_url( $l ) {
        $path   = (string) strtok( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '?' );
        $origin = preg_replace( '#^(https?://[^/]+).*$#', '$1', home_url( '/' ) );
        if ( (string) get_query_var( 'vivi_slug' ) !== '' ) return $origin . $path;          // ya es la dirección legible
        return $origin . $path . '?property_id=' . rawurlencode( (string) ( $l['_id'] ?? '' ) );
    }

    public static function seo_image( $l ) {
        $p = $l['picture'] ?? [];
        foreach ( [ 'large', 'regular', 'original' ] as $k ) if ( ! empty( $p[ $k ] ) ) return (string) $p[ $k ];
        $p0 = $l['pictures'][0] ?? [];
        foreach ( [ 'large', 'regular', 'original' ] as $k ) if ( ! empty( $p0[ $k ] ) ) return (string) $p0[ $k ];
        return '';
    }

    // ── Utilidades de texto ───────────────────────────────────────────────
    public static function clean_text( $s ) {
        if ( ! is_scalar( $s ) ) return '';                // un campo que no es texto (lista, nulo...) se ignora
        $s = wp_strip_all_tags( (string) $s );
        $s = html_entity_decode( $s, ENT_QUOTES, 'UTF-8' );
        return trim( preg_replace( '/\s+/u', ' ', $s ) );
    }

    private static function len( $s ) { return preg_match_all( '/./us', (string) $s ); }

    // Corta en el último espacio antes del límite y añade "…". Cuenta caracteres, no bytes.
    public static function truncate( $s, $max ) {
        if ( self::len( $s ) <= $max ) return $s;
        preg_match( '/^.{1,' . (int) $max . '}/us', $s, $m );
        $cut = $m[0] ?? '';
        $sp  = strrpos( $cut, ' ' );
        if ( $sp !== false && self::len( substr( $cut, 0, $sp ) ) > $max * 0.6 ) $cut = substr( $cut, 0, $sp );
        return rtrim( $cut, " \t,;:-–.|" ) . '…';
    }
}
