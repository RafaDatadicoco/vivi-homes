<?php
/**
 * Plugin Name: ViVi Homes — Guesty Integration
 * Description: Conecta WordPress con la API de Guesty. Shortcodes: [vivi_search] [vivi_listings] [vivi_property]
 * Version: 1.0.0
 * Author: ViVi Homes
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'VIVI_GUESTY_PATH', plugin_dir_path( __FILE__ ) );
define( 'VIVI_GUESTY_URL',  plugin_dir_url( __FILE__ ) );

// ─── CREDENCIALES ─────────────────────────────────────────────────────────────
// Cuando tengas las credenciales de Guesty, reemplaza estos valores
define( 'VIVI_CLIENT_ID',     'TU_CLIENT_ID_AQUI' );
define( 'VIVI_CLIENT_SECRET', 'TU_CLIENT_SECRET_AQUI' );
define( 'VIVI_API_BASE',      'https://open-api.guesty.com/v1' );
define( 'VIVI_AUTH_URL',      'https://open-api.guesty.com/oauth2/token' );

// ─── CARGAR ARCHIVOS ──────────────────────────────────────────────────────────
require_once VIVI_GUESTY_PATH . 'includes/class-api.php';
require_once VIVI_GUESTY_PATH . 'includes/class-reva.php';
require_once VIVI_GUESTY_PATH . 'includes/class-shortcodes.php';
require_once VIVI_GUESTY_PATH . 'includes/class-booking.php';
require_once VIVI_GUESTY_PATH . 'includes/class-seo.php';
ViVi_Seo::init();

// ─── CARGAR ASSETS ────────────────────────────────────────────────────────────
add_action( 'wp_enqueue_scripts', function() {
    // Leaflet (mapa)
    wp_enqueue_style(
        'leaflet-css',
        'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css',
        [],
        '1.9.4'
    );
    wp_enqueue_script(
        'leaflet-js',
        'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js',
        [],
        '1.9.4',
        false // cargar en el HEAD para que esté disponible antes del shortcode
    );

    // Plugin. La versión es la fecha del archivo: al subir uno nuevo, los navegadores y la caché lo recargan solos
    // (con "1.0.0" fijo se quedaban con el viejo y los cambios no se veían).
    $vivi_ver = function ( $rel ) {
        $f = VIVI_GUESTY_PATH . $rel;
        return file_exists( $f ) ? (string) filemtime( $f ) : '1.0.0';
    };
    wp_enqueue_style(
        'vivi-guesty-style',
        VIVI_GUESTY_URL . 'assets/css/vivi.css',
        [ 'leaflet-css' ],
        $vivi_ver( 'assets/css/vivi.css' )
    );
    wp_enqueue_script(
        'vivi-guesty-script',
        VIVI_GUESTY_URL . 'assets/js/vivi.js',
        [ 'jquery', 'leaflet-js' ],
        $vivi_ver( 'assets/js/vivi.js' ),
        true
    );
    wp_enqueue_script(
        'vivi-map-script',
        VIVI_GUESTY_URL . 'assets/js/vivi-map.js',
        [ 'leaflet-js' ],
        $vivi_ver( 'assets/js/vivi-map.js' ),
        true
    );
    wp_enqueue_script(
        'vivi-currency-script',
        VIVI_GUESTY_URL . 'assets/js/vivi-currency.js',
        [ 'jquery', 'vivi-guesty-script' ],
        '1.0.0',
        true
    );
    wp_enqueue_script(
        'vivi-booking-script',
        VIVI_GUESTY_URL . 'assets/js/vivi-booking.js',
        [ 'jquery', 'vivi-guesty-script', 'vivi-currency-script' ],
        $vivi_ver( 'assets/js/vivi-booking.js' ),
        true
    );
    wp_localize_script( 'vivi-guesty-script', 'viviAjax', [
        'ajaxurl'    => admin_url( 'admin-ajax.php' ),
        'nonce'      => wp_create_nonce( 'vivi_nonce' ),
        'resultsUrl' => 'https://vivi-homes.com/property_new/',
        'rates'      => ViVi_Guesty_API::fx_rates(),
        // Si el archivo de shortcodes es una versión anterior (sin esta función), se usa 28 y la web no se rompe
        'midMinNights' => ( class_exists( 'ViVi_Shortcodes' ) && method_exists( 'ViVi_Shortcodes', 'mid_min_nights' ) ) ? ViVi_Shortcodes::mid_min_nights() : 28,
    ]);
});


// ─── CALENDARIO (flatpickr, incluido en el plugin: no se carga nada de terceros) ─
// Solo se registra aquí; la ficha lo carga cuando se muestra.
add_action( 'wp_enqueue_scripts', function() {
    $v = '4.6.13';
    wp_register_style( 'flatpickr', VIVI_GUESTY_URL . 'assets/vendor/flatpickr/flatpickr.min.css', [], $v );
    wp_register_script( 'flatpickr', VIVI_GUESTY_URL . 'assets/vendor/flatpickr/flatpickr.min.js', [], $v, true );
    foreach ( [ 'es', 'nl', 'de' ] as $lang ) {
        wp_register_script( 'flatpickr-' . $lang, VIVI_GUESTY_URL . 'assets/vendor/flatpickr/l10n/' . $lang . '.js', [ 'flatpickr' ], $v, true );
    }
    wp_register_script(
        'vivi-calendar',
        VIVI_GUESTY_URL . 'assets/js/vivi-calendar.js',
        [ 'jquery', 'vivi-guesty-script', 'flatpickr', 'flatpickr-es', 'flatpickr-nl', 'flatpickr-de' ],
        '1.0.0',
        true
    );
});

// ─── PÁGINA DE AJUSTES EN EL ADMIN ───────────────────────────────────────────
add_action( 'admin_menu', function() {
    add_options_page(
        'ViVi Guesty',
        'ViVi Guesty',
        'manage_options',
        'vivi-guesty',
        'vivi_settings_page'
    );
});

function vivi_settings_page() {
    // Actualizar datos de Guesty ahora: la web vuelve a leerlos en la próxima visita
    if ( isset( $_GET['vivi_refresh'] ) && check_admin_referer( 'vivi_refresh' ) ) {
        update_option( 'vivi_cache_ver', (string) time() );
        if ( has_action( 'litespeed_purge_all' ) ) do_action( 'litespeed_purge_all' );
        echo '<div class="notice notice-success is-dismissible"><p><strong>Datos actualizados.</strong> La web volverá a leer Guesty en la próxima visita.</p></div>';
    }

    // Vaciar el registro del formulario de reserva
    if ( isset( $_GET['vivi_clear_log'] ) && check_admin_referer( 'vivi_clear_log' ) ) {
        delete_option( 'vivi_booking_log' );
    }
    // Diagnóstico de UNA propiedad: qué contesta Guesty de normas y reseñas (solo administradores)
    if ( isset( $_GET['vivi_debug_listing'] ) && current_user_can( 'manage_options' ) ) {
        $id     = preg_replace( '/[^0-9A-Za-z]/', '', (string) wp_unslash( $_GET['vivi_debug_listing'] ) );
        $api    = new ViVi_Guesty_API();
        $result = $id !== '' ? $api->debug_listing( $id ) : 'Falta el ID de la propiedad';
        echo '<div class="wrap"><h1>ViVi · Diagnóstico de una propiedad</h1><pre style="background:#f5f5f5;padding:20px;overflow:auto;white-space:pre-wrap;">';
        echo esc_html( print_r( $result, true ) );
        echo '</pre><a href="' . esc_url( admin_url( 'options-general.php?page=vivi-guesty' ) ) . '">← Volver</a></div>';
        return;
    }
    // Pantallas de Reva (prueba de conexión y sincronización de reseñas)
    if ( function_exists( 'vivi_reva_admin_screens' ) && vivi_reva_admin_screens() ) return;
    // Ejecutar debug si se solicita
    if ( isset( $_GET['vivi_debug'] ) ) {
        $api    = new ViVi_Guesty_API();
        $result = $api->debug();
        echo '<div class="wrap"><h1>ViVi Debug</h1><pre style="background:#f5f5f5;padding:20px;overflow:auto;">';
        print_r( $result );
        echo '</pre><a href="' . admin_url('options-general.php?page=vivi-guesty') . '">← Volver</a></div>';
        return;
    }
    ?>
    <div class="wrap">
        <h1>ViVi Homes — Configuración Guesty</h1>
        <p><a href="<?php echo admin_url('options-general.php?page=vivi-guesty&vivi_debug=1'); ?>" class="button">🔍 Probar conexión con Guesty</a></p>
        <form method="get" action="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>" style="margin:0 0 14px">
            <input type="hidden" name="page" value="vivi-guesty" />
            <input type="text" name="vivi_debug_listing" placeholder="ID de la propiedad en Guesty" class="regular-text" />
            <button class="button">🔎 Ver normas y reseñas que devuelve Guesty</button>
        </form>
        <p>
            <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'options-general.php?page=vivi-guesty&vivi_refresh=1' ), 'vivi_refresh' ) ); ?>" class="button button-primary">🔄 Actualizar datos de Guesty ahora</a>
            <span class="description">Úsalo después de cambiar algo en Guesty (dirección, fotos, precios, etiquetas). Si no, la web puede tardar hasta 10 minutos en enseñarlo.</span>
        </p>
        <p>
            <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'options-general.php?page=vivi-guesty&vivi_reva_test=1' ), 'vivi_reva_test' ) ); ?>" class="button">🔍 Probar conexión con Reva</a>
            <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'options-general.php?page=vivi-guesty&vivi_reva_sync=1' ), 'vivi_reva_sync' ) ); ?>" class="button button-primary">⭐ Sincronizar reseñas de Reva ahora</a>
            <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'options-general.php?page=vivi-guesty&vivi_reva_sync=1&full=1' ), 'vivi_reva_sync' ) ); ?>" class="button">Sincronización completa</a>
            <span class="description">
                <?php $vivi_rv_at = (int) get_option( 'vivi_reva_last_sync_at', 0 ); echo $vivi_rv_at ? 'Última sincronización: ' . esc_html( wp_date( 'd/m/Y H:i', $vivi_rv_at ) ) . '.' : 'Todavía no se ha sincronizado.'; ?>
                La normal solo trae lo nuevo; la completa lo vuelve a traer todo.
            </span>
        </p>
        <form method="post" action="options.php">
            <?php settings_fields( 'vivi_guesty_group' ); ?>
            <?php do_settings_sections( 'vivi_guesty_group' ); ?>
            <table class="form-table">
                <tr>
                    <th>Client ID</th>
                    <td><input type="text" name="vivi_client_id" value="<?php echo esc_attr( get_option('vivi_client_id') ); ?>" class="regular-text" /></td>
                </tr>
                <tr>
                    <th>Client Secret</th>
                    <td><input type="password" name="vivi_client_secret" value="<?php echo esc_attr( get_option('vivi_client_secret') ); ?>" class="regular-text" /></td>
                </tr>
                <tr>
                    <th>Modo</th>
                    <td>
                        <select name="vivi_demo_mode">
                            <option value="1" <?php selected( get_option('vivi_demo_mode'), '1' ); ?>>Demo (datos de ejemplo)</option>
                            <option value="0" <?php selected( get_option('vivi_demo_mode'), '0' ); ?>>Producción (API real de Guesty)</option>
                        </select>
                        <p class="description">Usa modo Demo hasta que tengas las credenciales de Guesty.</p>
                    </td>
                </tr>
                <tr>
                    <th>Formulario de reserva</th>
                    <td>
                        <select name="vivi_booking_mode">
                            <option value="test" <?php selected( get_option('vivi_booking_mode', 'test'), 'test' ); ?>>Prueba (no envía nada a Guesty)</option>
                            <option value="live" <?php selected( get_option('vivi_booking_mode', 'test'), 'live' ); ?>>Real (crea la solicitud en Guesty)</option>
                        </select>
                        <p class="description">En modo Prueba el huésped ve todo el flujo, el presupuesto es real, pero la solicitud no se crea en Guesty.</p>
                    </td>
                </tr>
                <tr>
                    <th>Email de avisos</th>
                    <td>
                        <input type="email" name="vivi_notify_email" value="<?php echo esc_attr( get_option('vivi_notify_email', get_option('admin_email')) ); ?>" class="regular-text" />
                        <p class="description">Recibe una copia de cada solicitud, con la petición especial del huésped.</p>
                    </td>
                </tr>
                <tr>
                    <th>Origen en Guesty (source)</th>
                    <td>
                        <input type="text" name="vivi_quote_source" value="<?php echo esc_attr( get_option('vivi_quote_source', 'website') ); ?>" class="regular-text" placeholder="website" />
                        <p class="description">Guesty calcula el precio según este origen. Con <code>website</code> el precio coincide con el del motor de reservas de Guesty. También es la etiqueta que llevan las solicitudes de la web en Guesty. No lo cambies sin hacer una prueba.</p>
                    </td>
                </tr>
                <tr>
                    <th>Direcciones legibles de las fichas</th>
                    <td>
                        <select name="vivi_pretty_urls">
                            <option value="0" <?php selected( get_option('vivi_pretty_urls','0'), '0' ); ?>>Desactivadas (como siempre: ?property_id=…)</option>
                            <option value="1" <?php selected( get_option('vivi_pretty_urls','0'), '1' ); ?>>Activadas (/rentals_new/nombre-de-la-propiedad/)</option>
                        </select>
                        <p class="description">Al activarlas, las direcciones antiguas con <code>?property_id=</code> siguen funcionando y redirigen a la nueva. Si algo va mal, vuelve a <strong>Desactivadas</strong> y todo queda como antes.</p>
                    </td>
                </tr>
                <tr>
                    <th>SEO de las fichas</th>
                    <td>
                        <select name="vivi_seo_meta">
                            <option value="0" <?php selected( get_option('vivi_seo_meta','0'), '0' ); ?>>Desactivado (como siempre)</option>
                            <option value="1" <?php selected( get_option('vivi_seo_meta','0'), '1' ); ?>>Activado (título, descripción y enlace canónico por propiedad)</option>
                        </select>
                        <p class="description">Cada ficha tendrá el nombre de la propiedad como título, una descripción para buscadores y su propio enlace canónico. Las propiedades que no existen o que Guesty no publica se marcan como "noindex".</p>
                    </td>
                </tr>
                <tr>
                    <th>Reseñas: nota mínima</th>
                    <td>
                        <select name="vivi_min_review_rating">
                            <?php $vivi_minrv = (string) get_option( 'vivi_min_review_rating', '4' ); ?>
                            <option value="0"   <?php selected( $vivi_minrv, '0' );   ?>>Enseñar todas las reseñas</option>
                            <option value="3"   <?php selected( $vivi_minrv, '3' );   ?>>3 estrellas o más</option>
                            <option value="4"   <?php selected( $vivi_minrv, '4' );   ?>>4 estrellas o más (recomendado)</option>
                            <option value="4.5" <?php selected( $vivi_minrv, '4.5' ); ?>>4,5 estrellas o más</option>
                            <option value="5"   <?php selected( $vivi_minrv, '5' );   ?>>Solo 5 estrellas</option>
                        </select>
                        <p class="description">En cada ficha solo se enseñan las reseñas con esta nota o más. La nota media y el número total de reseñas siguen siendo los reales de Guesty. Si una ficha no tiene ninguna reseña que cumpla, la sección no aparece.</p>
                    </td>
                </tr>
                <tr>
                    <th>Reseñas desde Reva</th>
                    <td>
                        <select name="vivi_reva_enabled">
                            <option value="0" <?php selected( get_option( 'vivi_reva_enabled', '0' ), '0' ); ?>>No (usar solo Guesty, como siempre)</option>
                            <option value="1" <?php selected( get_option( 'vivi_reva_enabled', '0' ), '1' ); ?>>Sí (Airbnb + Booking + Vrbo desde Reva)</option>
                        </select>
                        <p class="description">Con "Sí", cada ficha enseña las reseñas de Reva. Si una propiedad no tiene datos de Reva, usa Guesty. Después de activarlo pulsa <strong>Sincronizar reseñas de Reva ahora</strong>.</p>
                        <p><input type="text" name="vivi_reva_email" value="<?php echo esc_attr( get_option( 'vivi_reva_email', '' ) ); ?>" class="regular-text" placeholder="Email de la cuenta de Reva" autocomplete="off" /></p>
                        <p><input type="password" name="vivi_reva_token" value="<?php echo esc_attr( get_option( 'vivi_reva_token', '' ) ); ?>" class="regular-text" placeholder="Clave de la API de Reva (Authentication token)" autocomplete="new-password" /></p>
                        <p><input type="text" name="vivi_reva_company_id" value="<?php echo esc_attr( get_option( 'vivi_reva_company_id', 'a2b3d1d0-9c6e-4d18-8a6b-94d117aa6030' ) ); ?>" class="regular-text" placeholder="ID de la empresa en Reva" /></p>
                        <select name="vivi_reva_use_flag">
                            <option value="0" <?php selected( get_option( 'vivi_reva_use_flag', '0' ), '0' ); ?>>Elegir solo por nota mínima (la de arriba)</option>
                            <option value="1" <?php selected( get_option( 'vivi_reva_use_flag', '0' ), '1' ); ?>>Enseñar solo las marcadas "publicar" en Reva (y además la nota mínima)</option>
                        </select>
                        <p class="description">Usa la segunda opción cuando el cliente ya haya marcado en Reva cuáles se publican. Si no hay ninguna marcada, las fichas se quedarán sin reseñas.</p>
                    </td>
                </tr>
                <tr>
                    <th>Página de gracias (URL)</th>
                    <td>
                        <input type="url" name="vivi_thanks_url" value="<?php echo esc_attr( get_option('vivi_thanks_url', '') ); ?>" class="regular-text" placeholder="https://vivi-homes.com/thank-you/" />
                        <p class="description">Si la rellenas, al enviar la solicitud el huésped pasa a esa página. Déjala vacía para mostrar el agradecimiento dentro de la ficha.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>

        <hr />
        <h2>Registro del formulario de reserva</h2>
        <?php $vivi_log = get_option( 'vivi_booking_log', [] ); ?>
        <?php if ( empty( $vivi_log ) || ! is_array( $vivi_log ) ) : ?>
            <p>No hay incidencias registradas.</p>
        <?php else : ?>
            <p>Últimas 30 incidencias, la más reciente primero. No incluye datos personales de los huéspedes.
                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'options-general.php?page=vivi-guesty&vivi_clear_log=1' ), 'vivi_clear_log' ) ); ?>">Vaciar registro</a></p>
            <table class="widefat striped" style="max-width:1100px">
                <thead><tr><th>Fecha</th><th>Fase</th><th>HTTP</th><th>Detalle</th><th>Propiedad</th><th>Fechas</th></tr></thead>
                <tbody>
                <?php foreach ( $vivi_log as $row ) : ?>
                    <tr>
                        <td><?php echo esc_html( $row['time'] ?? '' ); ?></td>
                        <td><?php echo esc_html( $row['stage'] ?? '' ); ?></td>
                        <td><?php echo esc_html( $row['http'] ?? '' ); ?></td>
                        <td><?php echo esc_html( $row['message'] ?? '' ); ?></td>
                        <td><code><?php echo esc_html( $row['listing'] ?? '' ); ?></code></td>
                        <td><?php echo esc_html( $row['dates'] ?? '' ); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php }

// Limpieza: versiones anteriores guardaban aquí la respuesta completa del token.
add_action( 'admin_init', function() {
    $e = get_option( 'vivi_last_token_error' );
    if ( is_array( $e ) && isset( $e['response'] ) ) delete_option( 'vivi_last_token_error' );
});

add_action( 'admin_init', function() {
    register_setting( 'vivi_guesty_group', 'vivi_client_id' );
    register_setting( 'vivi_guesty_group', 'vivi_client_secret' );
    register_setting( 'vivi_guesty_group', 'vivi_demo_mode' );
    register_setting( 'vivi_guesty_group', 'vivi_booking_mode' );
    register_setting( 'vivi_guesty_group', 'vivi_notify_email' );
    register_setting( 'vivi_guesty_group', 'vivi_quote_source', [ 'sanitize_callback' => 'sanitize_text_field' ] );
    register_setting( 'vivi_guesty_group', 'vivi_pretty_urls', [ 'sanitize_callback' => function ( $v ) { return $v === '1' ? '1' : '0'; } ] );
    register_setting( 'vivi_guesty_group', 'vivi_seo_meta',    [ 'sanitize_callback' => function ( $v ) { return $v === '1' ? '1' : '0'; } ] );
    register_setting( 'vivi_guesty_group', 'vivi_thanks_url', [ 'sanitize_callback' => 'esc_url_raw' ] );
    register_setting( 'vivi_guesty_group', 'vivi_reva_enabled',    [ 'sanitize_callback' => function ( $v ) { return $v === '1' ? '1' : '0'; } ] );
    register_setting( 'vivi_guesty_group', 'vivi_reva_use_flag',   [ 'sanitize_callback' => function ( $v ) { return $v === '1' ? '1' : '0'; } ] );
    register_setting( 'vivi_guesty_group', 'vivi_reva_email',      [ 'sanitize_callback' => 'sanitize_email' ] );
    register_setting( 'vivi_guesty_group', 'vivi_reva_token',      [ 'sanitize_callback' => function ( $v ) { return preg_replace( '/[^0-9A-Za-z_\-\.=]/', '', (string) $v ); } ] );
    register_setting( 'vivi_guesty_group', 'vivi_reva_company_id', [ 'sanitize_callback' => function ( $v ) { return preg_replace( '/[^0-9A-Za-z_-]/', '', (string) $v ); } ] );
    register_setting( 'vivi_guesty_group', 'vivi_min_review_rating', [ 'sanitize_callback' => function ( $v ) {
        $v = max( 0, min( 5, (float) str_replace( ',', '.', (string) $v ) ) );
        $s = rtrim( rtrim( number_format( $v, 1, '.', '' ), '0' ), '.' );
        return $s === '' ? '0' : $s;
    } ] );
});

// ─── AJAX: búsqueda dinámica ──────────────────────────────────────────────────
add_action( 'wp_ajax_vivi_search',        'vivi_ajax_search' );
add_action( 'wp_ajax_nopriv_vivi_search', 'vivi_ajax_search' );

function vivi_ajax_search() {
    check_ajax_referer( 'vivi_nonce', 'nonce' );

    $api      = new ViVi_Guesty_API();
    $params   = [
        'checkIn'     => sanitize_text_field( $_POST['checkIn']  ?? '' ),
        'checkOut'    => sanitize_text_field( $_POST['checkOut'] ?? '' ),
        'guests'      => intval( $_POST['guests'] ?? 1 ),
        'city'        => sanitize_text_field( $_POST['city']     ?? '' ),
    ];
    $listings = $api->get_listings( $params );

    ob_start();
    foreach ( $listings as $listing ) {
        include VIVI_GUESTY_PATH . 'templates/listing-card.php';
    }
    $html = ob_get_clean();

    wp_send_json_success( [ 'html' => $html, 'count' => count( $listings ) ] );
}