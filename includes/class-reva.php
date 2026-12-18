<?php
/**
 * ViVi — Reseñas desde Reva (https://www.joinreva.com)
 *
 * Reva junta las reseñas de Airbnb, Booking.com, Vrbo, etc. y las enlaza con cada propiedad de Guesty
 * (campo `unit_provider_id` = ID de la propiedad en Guesty). Aquí se leen con la API de Reva, se guardan
 * en la base de datos de WordPress (una entrada por propiedad) y la ficha las pinta con su propio diseño.
 *
 * - No se carga ningún script de terceros en la web: no hay cookies nuevas ni choque con Complianz.
 * - Las reseñas siguen siendo HTML de la propia web (bueno para el SEO y para TranslatePress).
 * - Si Reva está desactivada, o una propiedad no tiene datos de Reva, la ficha usa Guesty como siempre.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class ViVi_Reva {

    const API = 'https://api.joinreva.com/v1';

    // ─── AJUSTES ──────────────────────────────────────────────────────────────
    public static function email()   { return trim( (string) get_option( 'vivi_reva_email', '' ) ); }
    public static function token()   { return trim( (string) get_option( 'vivi_reva_token', '' ) ); }
    public static function company() { return trim( (string) get_option( 'vivi_reva_company_id', 'a2b3d1d0-9c6e-4d18-8a6b-94d117aa6030' ) ); }

    // Activada solo si el ajuste está en "Sí" y están las tres credenciales
    public static function enabled() {
        return get_option( 'vivi_reva_enabled', '0' ) === '1' && self::email() !== '' && self::token() !== '' && self::company() !== '';
    }

    // ─── LLAMADAS A LA API ────────────────────────────────────────────────────
    // Devuelve [ código HTTP, respuesta ya decodificada (o null), texto de error ]
    public static function request( $path, $params = [] ) {
        $url = add_query_arg( $params, self::API . $path );
        $res = wp_remote_get( $url, [
            'timeout' => 25,
            'headers' => [
                'Accept'        => 'application/json',
                'Authorization' => 'Basic ' . base64_encode( self::email() . ':' . self::token() ),
            ],
        ] );
        if ( is_wp_error( $res ) ) return [ 0, null, $res->get_error_message() ];
        $code = (int) wp_remote_retrieve_response_code( $res );
        $body = json_decode( wp_remote_retrieve_body( $res ), true );
        return [ $code, is_array( $body ) ? $body : null, '' ];
    }

    // ─── FORMATO ──────────────────────────────────────────────────────────────
    // Nombre del canal tal como se enseña en la ficha
    public static function channel_label( $raw ) {
        $c = strtolower( trim( (string) $raw ) );
        if ( $c === '' )                                                            return '';
        if ( strpos( $c, 'airbnb' ) !== false )                                     return 'Airbnb';
        if ( strpos( $c, 'booking' ) !== false )                                    return 'Booking.com';
        if ( strpos( $c, 'vrbo' ) !== false || strpos( $c, 'homeaway' ) !== false ) return 'Vrbo';
        if ( strpos( $c, 'google' ) !== false )                                     return 'Google';
        if ( strpos( $c, 'expedia' ) !== false )                                    return 'Expedia';
        if ( strpos( $c, 'tripadvisor' ) !== false )                                return 'Tripadvisor';
        return sanitize_text_field( (string) $raw );
    }

    // Una reseña de Reva → el formato que ya usa la ficha. Sin texto no hay reseña que enseñar (devuelve null).
    public static function normalize( $r ) {
        if ( ! is_array( $r ) ) return null;
        $text = trim( (string) ( $r['description'] ?? '' ) );
        if ( $text === '' ) return null;

        $rating = isset( $r['rating'] ) && is_numeric( $r['rating'] ) ? (float) $r['rating'] : null;
        if ( $rating !== null && ( $rating <= 0 || $rating > 5 ) ) $rating = null;

        // Privacidad: solo el nombre de pila
        $name = trim( (string) ( $r['guest_name'] ?? '' ) );
        $name = $name !== '' ? (string) preg_split( '/\s+/', $name )[0] : '';

        $ts = ! empty( $r['date'] ) ? (int) strtotime( (string) $r['date'] ) : 0;

        return [
            'name'    => $name,
            'rating'  => $rating,
            'ts'      => $ts,
            'text'    => wp_strip_all_tags( $text ),
            'channel' => self::channel_label( $r['channel_name'] ?? '' ),
            'pub'     => ! empty( $r['display_on_website'] ),   // ¿marcada como "publicar" en Reva?
        ];
    }

    // ─── ALMACÉN (una entrada por propiedad de Guesty) ────────────────────────
    public static function key( $provider_id ) {
        return 'vivi_reva_rv_' . preg_replace( '/[^0-9A-Za-z_-]/', '', (string) $provider_id );
    }

    // Guarda un lote de reseñas de la API, agrupadas por propiedad. Si la reseña ya estaba, se actualiza.
    public static function store_batch( array $items ) {
        $by = [];
        foreach ( $items as $r ) {
            if ( ! is_array( $r ) || empty( $r['id'] ) ) continue;
            if ( isset( $r['review_of'] ) && strtolower( (string) $r['review_of'] ) !== 'unit' ) continue;   // las de empresa (Google) no van en fichas
            $pid = preg_replace( '/[^0-9A-Za-z_-]/', '', (string) ( $r['unit_provider_id'] ?? '' ) );
            if ( $pid === '' ) continue;
            $by[ $pid ][ (string) $r['id'] ] = self::normalize( $r );
        }
        foreach ( $by as $pid => $rows ) {
            $cur = get_option( self::key( $pid ), [] );
            if ( ! is_array( $cur ) ) $cur = [];
            foreach ( $rows as $id => $n ) {
                if ( $n === null ) unset( $cur[ $id ] ); else $cur[ $id ] = $n;
            }
            update_option( self::key( $pid ), $cur, false );   // false = no se carga en cada visita
        }
        return count( $by );
    }

    // Reseñas de una propiedad (más recientes primero).
    // null = no hay datos de Reva para esta propiedad → la ficha usa Guesty.
    public static function reviews_for( $provider_id, $limit = 60 ) {
        $cur = get_option( self::key( $provider_id ), null );
        if ( ! is_array( $cur ) ) return null;

        $use_flag = get_option( 'vivi_reva_use_flag', '0' ) === '1';
        $out = [];
        foreach ( $cur as $r ) {
            if ( $use_flag && empty( $r['pub'] ) ) continue;   // solo las marcadas "publicar" en Reva
            $out[] = [
                'name'    => (string) ( $r['name'] ?? '' ),
                'rating'  => $r['rating'] ?? null,
                'ts'      => (int) ( $r['ts'] ?? 0 ),
                'text'    => (string) ( $r['text'] ?? '' ),
                'channel' => (string) ( $r['channel'] ?? '' ),
            ];
        }
        usort( $out, function ( $a, $b ) { return $b['ts'] <=> $a['ts']; } );
        return array_slice( $out, 0, (int) $limit );
    }

    // ─── RESEÑAS DE EMPRESA (Google) ──────────────────────────────────────────
    // Las de Google son de ViVi Homes como empresa, no de una propiedad concreta: se guardan aparte.
    const COMPANY_KEY = 'vivi_reva_company_rv';

    // Google a veces manda "(Translated by Google) texto traducido (Original) texto original": se deja el texto original del huésped.
    public static function clean_google_text( $t ) {
        $t = trim( (string) $t );
        if ( preg_match( '/\(Original\)\s*(.+)$/su', $t, $m ) ) return trim( $m[1] );
        return trim( preg_replace( '/^\(Translated by Google\)\s*/u', '', $t ) );
    }

    // Privacidad: nombre de pila + inicial del apellido ("Hugh M.")
    public static function short_name( $full ) {
        $parts = preg_split( '/\s+/u', trim( (string) $full ), -1, PREG_SPLIT_NO_EMPTY );
        if ( ! $parts ) return '';
        if ( count( $parts ) === 1 ) return $parts[0];
        $last = end( $parts );
        return $parts[0] . ' ' . mb_strtoupper( mb_substr( $last, 0, 1 ) ) . '.';
    }

    public static function store_company_batch( array $items ) {
        $cur = get_option( self::COMPANY_KEY, [] );
        if ( ! is_array( $cur ) ) $cur = [];
        foreach ( $items as $r ) {
            if ( ! is_array( $r ) || empty( $r['id'] ) ) continue;
            if ( isset( $r['review_of'] ) && strtolower( (string) $r['review_of'] ) !== 'company' ) continue;
            $rating = isset( $r['rating'] ) && is_numeric( $r['rating'] ) ? (float) $r['rating'] : null;
            if ( $rating !== null && ( $rating <= 0 || $rating > 5 ) ) $rating = null;
            $cur[ (string) $r['id'] ] = [
                'name'    => self::short_name( $r['guest_name'] ?? '' ),
                'rating'  => $rating,
                'ts'      => ! empty( $r['date'] ) ? (int) strtotime( (string) $r['date'] ) : 0,
                'text'    => wp_strip_all_tags( self::clean_google_text( $r['description'] ?? '' ) ),
                'channel' => self::channel_label( $r['channel_name'] ?? '' ),
                'pub'     => ! empty( $r['display_on_website'] ),
            ];
        }
        update_option( self::COMPANY_KEY, $cur, false );
    }

    // Nota media y número de reseñas de Google (todas las guardadas, como en el panel de Reva)
    public static function google_stats() {
        $cur = get_option( self::COMPANY_KEY, [] );
        $n = 0; $sum = 0.0;
        foreach ( (array) $cur as $r ) {
            if ( ( $r['channel'] ?? '' ) !== 'Google' || ! isset( $r['rating'] ) || $r['rating'] === null ) continue;
            $n++; $sum += (float) $r['rating'];
        }
        return [ 'count' => $n, 'avg' => $n ? round( $sum / $n, 1 ) : 0 ];
    }

    // Reseñas de Google para el slider: con texto, con la nota mínima, y (si está activado) solo las marcadas "publicar" en Reva.
    public static function google_reviews( $min = 4.0, $limit = 30 ) {
        $cur = get_option( self::COMPANY_KEY, [] );
        $use_flag = get_option( 'vivi_reva_use_flag', '0' ) === '1';
        $out = [];
        foreach ( (array) $cur as $r ) {
            if ( ( $r['channel'] ?? '' ) !== 'Google' ) continue;
            if ( trim( (string) ( $r['text'] ?? '' ) ) === '' ) continue;
            if ( $use_flag && empty( $r['pub'] ) ) continue;
            if ( $min > 0 && ( ! isset( $r['rating'] ) || (float) $r['rating'] + 0.001 < $min ) ) continue;
            $out[] = $r;
        }
        usort( $out, function ( $a, $b ) { return (int) $b['ts'] <=> (int) $a['ts']; } );
        return array_slice( $out, 0, (int) $limit );
    }

    // ─── SINCRONIZACIÓN ───────────────────────────────────────────────────────
    // Dos fases seguidas: primero las reseñas de las propiedades ("Unit") y luego las de la empresa ("Company", Google).
    // Pide UNA página (100 reseñas) a Reva y la guarda. $since (AAAA-MM-DD) pide solo lo cambiado desde esa fecha.
    public static function sync_step( $page, $since = '', $phase = 'Unit' ) {
        $phase  = $phase === 'Company' ? 'Company' : 'Unit';
        $params = [ 'page' => max( 1, (int) $page ), 'per_page' => 100, 'listing_type' => $phase ];
        if ( $since !== '' ) $params['min_updated_at_date'] = $since;

        list( $code, $body, $err ) = self::request( '/companies/' . rawurlencode( self::company() ) . '/reviews', $params );
        if ( $code !== 200 || ! is_array( $body ) ) {
            return [ 'ok' => false, 'code' => $code, 'error' => $err ];
        }
        $data = isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : [];
        $f    = isset( $body['filters'] ) && is_array( $body['filters'] ) ? $body['filters'] : [];
        if ( $phase === 'Company' ) self::store_company_batch( $data ); else self::store_batch( $data );

        return [
            'ok'    => true,
            'phase' => $phase,
            'page'  => (int) $page,
            'pages' => max( 1, (int) ( $f['pages'] ?? 1 ) ),
            'total' => (int) ( $f['total_records'] ?? count( $data ) ),
            'count' => count( $data ),
        ];
    }

    // Si todavía no hay reseñas de Google guardadas, esa fase pide todo aunque la sincronización sea "normal"
    public static function since_for( $phase, $since ) {
        if ( $phase === 'Company' && get_option( self::COMPANY_KEY, null ) === null ) return '';
        return $since;
    }

    // Siguiente paso: [fase, página], o null si ya se ha terminado
    public static function next_cursor( $phase, $page, $pages ) {
        if ( $page + 1 <= $pages ) return [ $phase, $page + 1 ];
        if ( $phase === 'Unit' ) return [ 'Company', 1 ];
        return null;
    }

    public static function finish_sync() {
        // Un día de margen para no perder reseñas modificadas justo durante la sincronización
        update_option( 'vivi_reva_last_sync', gmdate( 'Y-m-d', time() - DAY_IN_SECONDS ), false );
        update_option( 'vivi_reva_last_sync_at', time(), false );
        delete_option( 'vivi_reva_cron_page' );
        delete_option( 'vivi_reva_cron_phase' );
    }

    // Tarea automática (WP-Cron): trae solo lo nuevo o cambiado desde la última vez. Si no le da tiempo, sigue 30 s después.
    public static function cron() {
        if ( ! self::enabled() ) return;
        $phase = get_option( 'vivi_reva_cron_phase', 'Unit' ) === 'Company' ? 'Company' : 'Unit';
        $page  = max( 1, (int) get_option( 'vivi_reva_cron_page', 1 ) );
        $since = (string) get_option( 'vivi_reva_last_sync', '' );
        $t0    = microtime( true );
        while ( true ) {
            $r = self::sync_step( $page, self::since_for( $phase, $since ), $phase );
            if ( ! $r['ok'] ) return;   // se reintenta en la próxima ejecución
            $next = self::next_cursor( $phase, $page, $r['pages'] );
            if ( $next === null ) { self::finish_sync(); return; }
            list( $phase, $page ) = $next;
            if ( microtime( true ) - $t0 > 40 ) {
                update_option( 'vivi_reva_cron_phase', $phase, false );
                update_option( 'vivi_reva_cron_page', $page, false );
                wp_schedule_single_event( time() + 30, 'vivi_reva_cron' );
                return;
            }
        }
    }

    // Resumen para el panel: cuántas propiedades y reseñas hay guardadas, por canal
    public static function summary() {
        global $wpdb;
        $names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'vivi\\_reva\\_rv\\_%'" );
        $s = [ 'listings' => 0, 'reviews' => 0, 'published' => 0, 'channels' => [] ];
        foreach ( (array) $names as $n ) {
            $cur = get_option( $n, [] );
            if ( ! is_array( $cur ) ) continue;
            $s['listings']++;
            foreach ( $cur as $r ) {
                $s['reviews']++;
                if ( ! empty( $r['pub'] ) ) $s['published']++;
                $ch = ( $r['channel'] ?? '' ) !== '' ? $r['channel'] : '(sin canal)';
                $s['channels'][ $ch ] = ( $s['channels'][ $ch ] ?? 0 ) + 1;
            }
        }
        arsort( $s['channels'] );
        $s['google'] = self::google_stats();
        return $s;
    }
}

add_action( 'vivi_reva_cron', [ 'ViVi_Reva', 'cron' ] );
add_action( 'init', function () {
    if ( ViVi_Reva::enabled() && ! wp_next_scheduled( 'vivi_reva_cron' ) ) {
        wp_schedule_event( time() + 300, 'twicedaily', 'vivi_reva_cron' );
    }
} );

// ─── PANTALLAS DEL PANEL (Ajustes → ViVi Guesty) ──────────────────────────────
// Devuelve true si ha pintado una pantalla completa (prueba o sincronización).
function vivi_reva_admin_screens() {
    if ( ! current_user_can( 'manage_options' ) ) return false;
    $back = '<p><a href="' . esc_url( admin_url( 'options-general.php?page=vivi-guesty' ) ) . '">← Volver a los ajustes</a></p>';

    // 1) Prueba de conexión: enseña qué contesta Reva (sin la clave)
    if ( isset( $_GET['vivi_reva_test'] ) ) {
        check_admin_referer( 'vivi_reva_test' );
        echo '<div class="wrap"><h1>ViVi · Prueba de conexión con Reva</h1>';
        if ( ViVi_Reva::email() === '' || ViVi_Reva::token() === '' ) {
            echo '<p><strong>Faltan el email o la clave de Reva.</strong> Rellénalos en los ajustes y guarda.</p>' . $back . '</div>';
            return true;
        }
        list( $code, $body, $err ) = ViVi_Reva::request( '/companies/' . rawurlencode( ViVi_Reva::company() ) . '/reviews', [ 'page' => 1, 'per_page' => 3, 'listing_type' => 'Unit' ] );
        echo '<p>Código HTTP: <strong>' . (int) $code . '</strong> ' . ( $code === 200 ? '✅ conexión correcta' : '❌ ' . esc_html( $err ) ) . '</p>';
        if ( is_array( $body ) ) {
            if ( isset( $body['data'] ) && is_array( $body['data'] ) ) {
                foreach ( $body['data'] as &$it ) { if ( is_array( $it ) ) unset( $it['private_feedback'] ); }   // nota privada del huésped: no se enseña
                unset( $it );
            }
            echo '<p>Esto es lo que devuelve Reva (3 primeras reseñas):</p><pre style="background:#f5f5f5;padding:16px;overflow:auto;white-space:pre-wrap;max-height:520px">' . esc_html( wp_json_encode( $body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre>';
        }
        echo $back . '</div>';
        return true;
    }

    // 2) Sincronización: trae las reseñas de Reva por tandas (cada tanda se encadena sola con la siguiente)
    if ( isset( $_GET['vivi_reva_sync'] ) ) {
        check_admin_referer( 'vivi_reva_sync' );
        @set_time_limit( 120 );
        echo '<div class="wrap"><h1>ViVi · Sincronizar reseñas de Reva</h1>';
        if ( ! ViVi_Reva::enabled() ) {
            echo '<p><strong>Reva no está activada.</strong> En los ajustes pon "Reseñas desde Reva" en <em>Sí</em>, rellena email y clave y guarda.</p>' . $back . '</div>';
            return true;
        }
        $page  = max( 1, (int) ( $_GET['p'] ?? 1 ) );
        $phase = ( $_GET['t'] ?? 'Unit' ) === 'Company' ? 'Company' : 'Unit';
        $full  = ! empty( $_GET['full'] );
        $since = $full ? '' : (string) get_option( 'vivi_reva_last_sync', '' );
        $t0    = microtime( true );
        while ( true ) {
            $r = ViVi_Reva::sync_step( $page, ViVi_Reva::since_for( $phase, $since ), $phase );
            if ( ! $r['ok'] ) {
                echo '<p>❌ Reva no contestó bien (código ' . (int) $r['code'] . ') ' . esc_html( (string) $r['error'] ) . '</p><p>Usa antes "Probar conexión con Reva".</p>' . $back . '</div>';
                return true;
            }
            $cur = ViVi_Reva::next_cursor( $phase, $page, $r['pages'] );
            if ( $cur === null ) {
                ViVi_Reva::finish_sync();
                if ( has_action( 'litespeed_purge_all' ) ) do_action( 'litespeed_purge_all' );
                $s = ViVi_Reva::summary();
                echo '<p>✅ <strong>Sincronización terminada.</strong> ' . (int) $s['reviews'] . ' reseñas con texto de ' . (int) $s['listings'] . ' propiedades (' . (int) $s['published'] . ' marcadas como "publicar" en Reva).</p><ul>';
                foreach ( $s['channels'] as $ch => $n ) echo '<li>' . esc_html( $ch ) . ': ' . (int) $n . '</li>';
                echo '</ul><p>⭐ <strong>Google (empresa):</strong> ' . (int) $s['google']['count'] . ' reseñas, nota media ' . esc_html( number_format( (float) $s['google']['avg'], 1 ) ) . '.</p>' . $back . '</div>';
                return true;
            }
            list( $phase, $page ) = $cur;
            if ( microtime( true ) - $t0 > 30 ) break;   // se sigue en la siguiente tanda
        }
        $next = add_query_arg( [ 'page' => 'vivi-guesty', 'vivi_reva_sync' => 1, 'p' => $page, 't' => $phase, 'full' => $full ? 1 : 0, '_wpnonce' => wp_create_nonce( 'vivi_reva_sync' ) ], admin_url( 'options-general.php' ) );
        echo '<p>⏳ Trabajando… ' . ( $phase === 'Company' ? 'reseñas de Google' : 'reseñas de propiedades' ) . ', tanda ' . (int) $page . '. <strong>No cierres esta ventana</strong>, sigue sola.</p>';
        echo '<p><a href="' . esc_url( $next ) . '">Si no avanza en unos segundos, pulsa aquí</a></p>';
        echo '<script>setTimeout(function(){location.href=' . wp_json_encode( $next ) . ';},800);</script></div>';
        return true;
    }
    return false;
}