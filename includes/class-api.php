<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ViVi_Guesty_API {

    // Método público para acceder al token desde functions.php
    public function get_token_public() { return $this->get_token(); }

    // ─── TOKEN ────────────────────────────────────────────────────────────────
    private function get_token() {
        $cached = get_transient( 'vivi_guesty_token' );
        if ( $cached ) return $cached;

        // Guesty limita las renovaciones de token (3 cada 24 h). Si varias visitas
        // llegan a la vez sin token, solo una lo pide y las demás esperan.
        if ( get_transient( 'vivi_token_lock' ) ) {
            for ( $i = 0; $i < 10; $i++ ) {
                usleep( 300000 );
                $cached = get_transient( 'vivi_guesty_token' );
                if ( $cached ) return $cached;
            }
        }

        set_transient( 'vivi_token_lock', 1, 30 );
        $token = $this->request_token();
        delete_transient( 'vivi_token_lock' );
        return $token;
    }

    private function request_token() {
        $client_id     = get_option( 'vivi_client_id',     VIVI_CLIENT_ID );
        $client_secret = get_option( 'vivi_client_secret', VIVI_CLIENT_SECRET );

        $response = wp_remote_post( VIVI_AUTH_URL, [
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
                'accept'       => 'application/json',
            ],
            'body' => [
                'grant_type'    => 'client_credentials',
                'client_id'     => $client_id,
                'client_secret' => $client_secret,
            ],
            'timeout' => 15,
        ]);

        if ( is_wp_error( $response ) ) {
            update_option( 'vivi_last_token_error', [
                'http_code' => 0,
                'error'     => $response->get_error_message(),
                'time'      => current_time( 'mysql' ),
            ], false );
            return null;
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( ! empty( $body['access_token'] ) ) {
            set_transient( 'vivi_guesty_token', $body['access_token'], 23 * HOUR_IN_SECONDS );
            delete_option( 'vivi_last_token_error' );
            return $body['access_token'];
        }

        // Solo se guarda el motivo del fallo: nunca credenciales ni tokens.
        $reason = '';
        if ( is_array( $body ) ) {
            foreach ( [ 'error_description', 'errorSummary', 'error', 'message' ] as $k ) {
                if ( ! empty( $body[ $k ] ) && is_string( $body[ $k ] ) ) { $reason = $body[ $k ]; break; }
            }
        }
        update_option( 'vivi_last_token_error', [
            'http_code' => $code,
            'error'     => $reason,
            'time'      => current_time( 'mysql' ),
        ], false );

        return null;
    }

    // ─── PETICIÓN GENÉRICA ────────────────────────────────────────────────────
    private function request( $endpoint, $params = [] ) {
        // Modo demo: devuelve datos de ejemplo sin llamar a la API
        if ( get_option( 'vivi_demo_mode', '1' ) === '1' ) {
            return $this->demo_listings( $params );
        }

        $token = $this->get_token();
        if ( ! $token ) return [];

        $url      = VIVI_API_BASE . $endpoint;
        if ( ! empty( $params ) ) $url = add_query_arg( $params, $url );

        $response = wp_remote_get( $url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 15,
        ]);

        if ( is_wp_error( $response ) ) return [];

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        return $body['results'] ?? $body ?? [];
    }

    // ─── OBTENER LISTADO DE PROPIEDADES ───────────────────────────────────────
    public function get_listings( $params = [] ) {
        $query = [];
        if ( ! empty( $params['city'] ) )     $query['city']         = $params['city'];
        if ( ! empty( $params['checkIn'] ) )  $query['checkIn']      = $params['checkIn'];
        if ( ! empty( $params['checkOut'] ) ) $query['checkOut']     = $params['checkOut'];
        if ( ! empty( $params['guests'] ) )   $query['minOccupancy'] = intval( $params['guests'] );
        // Cuántas se quieren al final. A Guesty se le piden todas (200): el filtro de propiedades
        // visibles y el límite se aplican aquí, en ese orden. Así "4 tarjetas" son 4 aunque alguna
        // de las primeras esté oculta, y todas las secciones comparten la misma copia guardada.
        $want            = ! empty( $params['limit'] ) ? intval( $params['limit'] ) : 100;
        $query['limit']  = 200;
        $query['skip']   = 0;
        // Los listados solo necesitan la foto principal y los datos de la tarjeta. Las fotos
        // y la descripción completas se piden en la ficha (get_listing).
        $query['fields'] = 'title nickname address picture prices amenities accommodates bedrooms bathrooms propertyType roomType reviews tags terms active isListed isTest';

        // Sin fechas, el listado se guarda 10 minutos: las secciones de una misma página
        // (tarjetas, mapa, contadores, tipos) comparten una sola consulta a Guesty.
        // Con fechas no se guarda nunca, porque la disponibilidad cambia.
        $cache_key = '';
        if ( empty( $params['checkIn'] ) && empty( $params['checkOut'] ) && get_option( 'vivi_demo_mode', '1' ) !== '1' ) {
            $cache_key = 'vivi_ls_' . self::cache_version() . '_' . md5( wp_json_encode( $query ) );
            $hit = get_transient( $cache_key );
            if ( is_array( $hit ) && ! empty( $hit ) ) return array_slice( $hit, 0, $want );
        }

        $results = $this->request( '/listings', $query );
        $list    = isset( $results['results'] ) ? $results['results'] : ( is_array( $results ) ? $results : [] );

        // Solo propiedades que Guesty publica: se quitan las inactivas, las no listadas y las de prueba
        $list = array_values( array_filter( (array) $list, [ __CLASS__, 'is_visible' ] ) );

        // Filtro por huéspedes: Guesty no filtra por capacidad en /listings,
        // así que lo hacemos aquí con el campo 'accommodates' que ya viene en la respuesta.
        if ( ! empty( $query['minOccupancy'] ) ) {
            $min  = intval( $query['minOccupancy'] );
            $list = array_values( array_filter( $list, function ( $l ) use ( $min ) {
                $cap = $l['accommodates'] ?? null;
                return is_numeric( $cap ) && (int) $cap >= $min;
            } ) );
        }

        // Una respuesta vacía no se guarda: puede ser un fallo puntual de Guesty
        if ( $cache_key && ! empty( $list ) ) set_transient( $cache_key, $list, 10 * MINUTE_IN_SECONDS );

        return array_slice( $list, 0, $want );
    }

    // ¿Se muestra esta propiedad en la web? Es la misma regla que sigue el motor de reservas de
    // Guesty: activa, listada y no de prueba. Solo se oculta si Guesty lo dice de forma explícita:
    // si falta algún dato, la propiedad se muestra (mejor ver una de más que vaciar la web).
    public static function is_visible( $l ) {
        if ( ( $l['active']   ?? null ) === false ) return false;
        if ( ( $l['isListed'] ?? null ) === false ) return false;
        if ( ( $l['isTest']   ?? null ) === true )  return false;
        return true;
    }

    // ─── OBTENER UNA PROPIEDAD POR ID ─────────────────────────────────────────
    public function get_listing( $id, $lang = 'en' ) {
        if ( get_option( 'vivi_demo_mode', '1' ) === '1' ) {
            $all = $this->demo_listings();
            foreach ( $all as $l ) {
                if ( $l['_id'] === $id ) return $l;
            }
            return $all[0] ?? [];
        }

        // Dentro de una misma petición la ficha se pide una sola vez (el SEO del <head> y el cuerpo la comparten)
        static $memo = [];
        if ( isset( $memo[ $id ] ) ) return $memo[ $id ];

        $token = $this->get_token();
        if ( ! $token ) return [];

        $url = VIVI_API_BASE . '/listings/' . $id . '?fields=title address picture pictures prices amenities accommodates bedrooms bathrooms propertyType roomType publicDescription reviews tags beds terms active isListed isTest propertyLicenseNumber license';

        $response = wp_remote_get( $url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 15,
        ]);

        if ( is_wp_error( $response ) ) return [];
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        // Si Guesty responde con un error (propiedad que no existe, sin permiso...) no es una propiedad
        if ( ! is_array( $body ) || empty( $body['_id'] ) ) return [];
        $memo[ $id ] = $body;
        return $body;
    }

    // ─── NORMAS DE LA CASA (las reales, las que usa el motor de Guesty) ──────────
    // Guesty guarda las normas en su propio apartado ("House rules"): mascotas, fumar, fiestas,
    // niños, bebés y horas de silencio. La web leía antes los "servicios" (amenities) y deducía
    // las normas de ahí; son dos listas distintas y no siempre coinciden. Aquí se lee la buena.
    // Devuelve [] si Guesty no contesta: en ese caso la ficha NO debe afirmar que algo está permitido.
    public function get_house_rules( $id ) {
        if ( get_option( 'vivi_demo_mode', '1' ) === '1' || ! $id ) return [];

        $key = 'vivi_hr_' . self::cache_version() . '_' . md5( (string) $id );
        $hit = get_transient( $key );
        if ( is_array( $hit ) ) return $hit;     // una lista vacía guardada = "Guesty no contestó hace poco"

        $raw = $this->raw_house_rules( $id );
        $out = self::parse_house_rules( $raw, $id );

        // Lo bueno se guarda 1 hora; un fallo solo 3 minutos, para no machacar a Guesty ni quedarse con el fallo
        set_transient( $key, $out, $out ? HOUR_IN_SECONDS : 3 * MINUTE_IN_SECONDS );
        return $out;
    }

    // Respuesta cruda de Guesty (también la usa el botón de diagnóstico)
    public function raw_house_rules( $id ) {
        $token = $this->get_token();
        if ( ! $token ) return null;
        $url = add_query_arg( [ 'propertyIds' => $id ], VIVI_API_BASE . '/properties/house-rules' );
        $response = wp_remote_get( $url, [
            'headers' => [ 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json' ],
            'timeout' => 15,
        ] );
        if ( is_wp_error( $response ) ) return null;
        if ( (int) wp_remote_retrieve_response_code( $response ) !== 200 ) return null;
        return json_decode( wp_remote_retrieve_body( $response ), true );
    }

    // Convierte la respuesta de Guesty en un array simple. Cada norma es true / false / null (null = Guesty no lo dice).
    public static function parse_house_rules( $raw, $id = '' ) {
        if ( ! is_array( $raw ) ) return [];
        // La respuesta puede venir como lista, o dentro de results / data
        $list = $raw;
        foreach ( [ 'results', 'data' ] as $k ) { if ( isset( $raw[ $k ] ) && is_array( $raw[ $k ] ) ) { $list = $raw[ $k ]; break; } }
        if ( isset( $list['partiesAllowed'] ) || isset( $list['petsAllowed'] ) || isset( $list['quietHours'] ) ) $list = [ $list ];
        $row = null;
        foreach ( (array) $list as $r ) {
            if ( ! is_array( $r ) ) continue;
            $rid = $r['propertyId'] ?? $r['listingId'] ?? $r['unitTypeId'] ?? $r['_id'] ?? $r['id'] ?? null;
            if ( $rid !== null && (string) $rid === (string) $id ) { $row = $r; break; }
            if ( $row === null ) $row = $r;      // pedimos una sola propiedad: si no trae id, la única fila es la suya
        }
        if ( ! is_array( $row ) ) return [];

        $bool = function ( $k ) use ( $row ) { return ( isset( $row[ $k ] ) && is_bool( $row[ $k ] ) ) ? $row[ $k ] : null; };
        $q    = is_array( $row['quietHours'] ?? null ) ? $row['quietHours'] : [];
        $quiet = ( ! empty( $q['set'] ) && ! empty( $q['start'] ) && ! empty( $q['end'] ) )
            ? [ 'start' => (string) $q['start'], 'end' => (string) $q['end'] ] : null;

        $out = [
            'pets'     => $bool( 'petsAllowed' ),
            'smoking'  => $bool( 'smokingAllowed' ),
            'parties'  => $bool( 'partiesAllowed' ),
            'children' => $bool( 'suitableForChildren' ),
            'infants'  => $bool( 'suitableForInfants' ),
            'quiet'    => $quiet,
        ];
        // Si no vino ni una sola norma, es como si Guesty no hubiera contestado
        $any = false;
        foreach ( [ 'pets', 'smoking', 'parties', 'children', 'infants' ] as $k ) { if ( $out[ $k ] !== null ) $any = true; }
        return $any ? $out : [];
    }

    // ─── RESEÑAS ──────────────────────────────────────────────────────────────
    // Reseñas reales de cada propiedad (las que Guesty recoge de Airbnb, Booking, etc.).
    // Devuelve una lista de ['name','rating','date','text','channel']. Si no hay o Guesty no
    // contesta, devuelve [] y la ficha no enseña la sección.
    public function get_reviews( $id, $limit = 30 ) {
        if ( get_option( 'vivi_demo_mode', '1' ) === '1' || ! $id ) return [];

        // Si Reva está activada y ya tiene datos de esta propiedad, se usan las de Reva (Airbnb + Booking + Vrbo...).
        // Si no hay datos de Reva para ella, se sigue con Guesty como siempre.
        if ( class_exists( 'ViVi_Reva' ) && ViVi_Reva::enabled() ) {
            $rv = ViVi_Reva::reviews_for( $id );
            if ( $rv !== null ) return $rv;
        }

        $key = 'vivi_rv_' . self::cache_version() . '_' . md5( $id . '|' . $limit );
        $hit = get_transient( $key );
        if ( is_array( $hit ) ) return $hit;

        $raw = $this->raw_reviews( $id, $limit );
        $out = self::parse_reviews( $raw );

        set_transient( $key, $out, $out ? 6 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
        return $out;
    }

    public function raw_reviews( $id, $limit = 30 ) {
        $token = $this->get_token();
        if ( ! $token ) return null;
        $url = add_query_arg( [ 'listingId' => $id, 'limit' => (int) $limit, 'skip' => 0 ], VIVI_API_BASE . '/reviews' );
        $response = wp_remote_get( $url, [
            'headers' => [ 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json' ],
            'timeout' => 15,
        ] );
        if ( is_wp_error( $response ) ) return null;
        if ( (int) wp_remote_retrieve_response_code( $response ) !== 200 ) return null;
        return json_decode( wp_remote_retrieve_body( $response ), true );
    }

    // Cada canal (Airbnb, Booking...) guarda la reseña con una forma distinta: se prueban las formas conocidas.
    public static function parse_reviews( $raw ) {
        if ( ! is_array( $raw ) ) return [];
        // Buscar la lista de reseñas dentro de la respuesta (puede estar en data, data.reviews, results...)
        $find = function ( $node ) use ( &$find ) {
            if ( ! is_array( $node ) ) return null;
            if ( $node && array_keys( $node ) === range( 0, count( $node ) - 1 ) && is_array( $node[0] ) ) return $node;
            foreach ( [ 'reviews', 'results', 'data', 'items' ] as $k ) {
                if ( isset( $node[ $k ] ) ) { $r = $find( $node[ $k ] ); if ( $r !== null ) return $r; }
            }
            return null;
        };
        $items = $find( $raw );
        if ( ! $items ) return [];

        $pick = function ( $arr, $paths ) {
            foreach ( $paths as $p ) {
                $v = $arr;
                foreach ( explode( '.', $p ) as $seg ) { if ( is_array( $v ) && array_key_exists( $seg, $v ) ) $v = $v[ $seg ]; else { $v = null; break; } }
                if ( is_string( $v ) && trim( $v ) !== '' ) return trim( $v );
                if ( is_numeric( $v ) ) return $v;
            }
            return null;
        };

        $out = [];
        foreach ( $items as $it ) {
            if ( ! is_array( $it ) ) continue;
            $rr = is_array( $it['rawReview'] ?? null ) ? $it['rawReview'] : [];

            $text = $pick( $rr, [ 'public_review', 'comment', 'text', 'review_text', 'body.value' ] )
                 ?? $pick( $it, [ 'publicReview', 'comment', 'text', 'content' ] );
            // Booking: parte positiva y negativa
            if ( $text === null && is_array( $rr['content'] ?? null ) ) {
                $text = trim( implode( ' ', array_filter( [ (string) ( $rr['content']['positive'] ?? '' ), (string) ( $rr['content']['negative'] ?? '' ) ] ) ) );
            }
            if ( ! is_string( $text ) || trim( $text ) === '' ) continue;      // sin texto no hay reseña que enseñar

            $rating = $pick( $rr, [ 'overall_rating', 'rating', 'scoring.review_score', 'review_score', 'starRatingOverall' ] ) ?? $pick( $it, [ 'rating', 'overallRating' ] );
            $rating = is_numeric( $rating ) ? (float) $rating : null;
            if ( $rating !== null && $rating > 5 ) $rating = $rating / 2;      // Booking puntúa sobre 10
            if ( $rating !== null && ( $rating <= 0 || $rating > 5 ) ) $rating = null;

            $name = $pick( $rr, [ 'reviewer_name', 'reviewer.name', 'guest_name', 'author', 'reservation.primaryGuest.firstName' ] ) ?? $pick( $it, [ 'reviewerName', 'guestName', 'guest.fullName', 'guest.firstName' ] );
            // Privacidad: solo el nombre de pila
            $name = is_string( $name ) ? trim( preg_split( '/\s+/', $name )[0] ) : '';

            $date_raw = $pick( $rr, [ 'submitted_at', 'created_timestamp', 'date', 'createdDateTime' ] ) ?? $pick( $it, [ 'createdAt', 'createdAtGuesty', 'submittedAt', 'date' ] );
            $ts = is_numeric( $date_raw ) ? ( (int) $date_raw > 100000000000 ? (int) ( $date_raw / 1000 ) : (int) $date_raw ) : ( $date_raw ? strtotime( (string) $date_raw ) : 0 );

            $channel = strtolower( (string) ( $it['channelId'] ?? $it['channel'] ?? '' ) );
            $channel = strpos( $channel, 'airbnb' ) !== false ? 'Airbnb'
                     : ( strpos( $channel, 'booking' ) !== false ? 'Booking.com'
                     : ( ( strpos( $channel, 'homeaway' ) !== false || strpos( $channel, 'vrbo' ) !== false ) ? 'Vrbo' : '' ) );   // Vrbo llega como "homeaway2"

            $out[] = [
                'name'    => $name,
                'rating'  => $rating,
                'ts'      => $ts ?: 0,
                'text'    => wp_strip_all_tags( $text ),
                'channel' => $channel,
            ];
        }
        // Más recientes primero
        usort( $out, function ( $a, $b ) { return $b['ts'] <=> $a['ts']; } );
        return $out;
    }

    // Nota mínima (sobre 5) para enseñar una reseña. Se cambia en Ajustes → ViVi Guesty; 0 = enseñar todas.
    public static function min_review_rating() {
        $v = (float) str_replace( ',', '.', (string) get_option( 'vivi_min_review_rating', '4' ) );
        return max( 0.0, min( 5.0, $v ) );
    }

    // Se quedan las reseñas con nota igual o superior al mínimo. Una reseña sin nota no se puede
    // comprobar, así que con el filtro activo no se enseña. Con mínimo 0 se devuelven todas.
    public static function filter_reviews_by_rating( $reviews, $min ) {
        if ( ! is_array( $reviews ) ) return [];
        if ( $min <= 0 ) return array_values( $reviews );
        return array_values( array_filter( $reviews, function ( $r ) use ( $min ) {
            return isset( $r['rating'] ) && $r['rating'] !== null && (float) $r['rating'] + 0.001 >= $min;
        } ) );
    }

    // Diagnóstico para el administrador: qué contesta Guesty exactamente para una propiedad
    public function debug_listing( $id ) {
        $listing = $this->get_listing( $id );
        $am = array_values( array_filter( (array) ( $listing['amenities'] ?? [] ), function ( $a ) {
            return preg_match( '/pets|smok|event|part|suitable|child|infant/i', (string) $a );
        } ) );
        $rv = $this->raw_reviews( $id, 2 );
        return [
            'titulo'                      => $listing['title'] ?? '(no se pudo leer la propiedad)',
            'servicios_relacionados_con_normas (amenities)' => $am,
            'publicDescription.guestControls'               => $listing['publicDescription']['guestControls'] ?? '(no viene)',
            'normas_reales (/properties/house-rules)'       => $this->raw_house_rules( $id ) ?? '(Guesty no contestó o dio error)',
            'normas_que_usa_la_web'                         => self::parse_house_rules( $this->raw_house_rules( $id ), $id ) ?: '(vacío: la web no enseñará "permitido")',
            'reseñas_crudas (2 primeras)'                   => $rv === null ? '(Guesty no contestó o dio error: puede faltar permiso de reseñas en la API)' : $rv,
            'reseñas_que_usa_la_web'                        => array_slice( self::parse_reviews( $this->raw_reviews( $id, 30 ) ), 0, 3 ) ?: '(vacío)',
        ];
    }

    // Número que forma parte de cada copia guardada de Guesty. Al cambiarlo (botón
    // "Actualizar datos de Guesty ahora" en Ajustes) todas las copias dejan de valer.
    public static function cache_version() {
        return preg_replace( '/[^0-9A-Za-z]/', '', (string) get_option( 'vivi_cache_ver', '1' ) );
    }

    // ─── MONEDAS DE LA WEB ────────────────────────────────────────────────────
    // Monedas que ofrece el selector. Los precios de Guesty llegan en EUR y solo se
    // convierten para mostrarlos: el importe real siempre es en euros.
    public static function display_currencies() {
        // Lista acordada con el cliente: monedas de sus mercados principales.
        // EUR siempre va primero.
        return [
            'EUR' => '€',
            'GBP' => '£',
            'USD' => '$',
            'CHF' => 'CHF',
            'SEK' => 'kr',
            'NOK' => 'kr',
            'DKK' => 'kr',
            'PLN' => 'zł',
        ];
    }

    // Tasas EUR → otras monedas. Se guardan 12 h. Si el servicio falla se sigue usando
    // la última tasa buena (hasta 7 días); pasado ese tiempo se devuelve [] y la web
    // oculta el selector, mostrando solo euros.
    public static function fx_rates() {
        $cached = get_transient( 'vivi_fx_rates' );
        if ( is_array( $cached ) && ! empty( $cached ) ) return $cached;

        $last  = get_option( 'vivi_fx_rates_last', [] );
        $stale = ( is_array( $last ) && ! empty( $last['rates'] ) && ( time() - (int) ( $last['time'] ?? 0 ) ) < 7 * DAY_IN_SECONDS )
            ? $last['rates'] : [];

        // Una sola visita a la vez consulta el servicio
        if ( get_transient( 'vivi_fx_lock' ) ) return $stale;
        set_transient( 'vivi_fx_lock', 1, 60 );

        $response = wp_remote_get( 'https://open.er-api.com/v6/latest/EUR', [ 'timeout' => 8 ] );
        delete_transient( 'vivi_fx_lock' );

        if ( is_wp_error( $response ) || (int) wp_remote_retrieve_response_code( $response ) !== 200 ) return $stale;

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( empty( $body['rates'] ) || ! is_array( $body['rates'] ) ) return $stale;

        $rates = [];
        foreach ( array_keys( self::display_currencies() ) as $code ) {
            if ( $code === 'EUR' ) continue;
            $r = $body['rates'][ $code ] ?? null;
            if ( is_numeric( $r ) && $r > 0 ) $rates[ $code ] = round( (float) $r, 6 );
        }
        if ( empty( $rates ) ) return $stale;

        set_transient( 'vivi_fx_rates', $rates, 12 * HOUR_IN_SECONDS );
        update_option( 'vivi_fx_rates_last', [ 'time' => time(), 'rates' => $rates ], false );
        return $rates;
    }

    // ─── NORMALIZACIÓN DE DIRECCIÓN ──────────────────────────────────────────
    // Guesty no garantiza coherencia entre propiedades: la misma región puede estar
    // escrita de formas distintas. Esta función la deja siempre igual.
    // Solo toca los campos que tienen variantes conocidas; el resto sale tal cual.
    public static function normalize_address( array $addr ) : array {
        // Estado / región
        if ( isset( $addr['state'] ) ) {
            $addr['state'] = self::normalize_state( (string) $addr['state'] );
        }
        // País
        if ( isset( $addr['country'] ) ) {
            $s = trim( $addr['country'] );
            if ( $s === 'ES' || $s === 'España' || $s === 'Espana' ) $addr['country'] = 'Spain';
        }
        return $addr;
    }

    public static function normalize_state( string $raw ) : string {
        static $map = [
            // Andalucía
            'andalucia'  => 'Andalucía',
            'andalucía'  => 'Andalucía',
            'andalusia'  => 'Andalucía',
            // Málaga (por si llega sin tilde o con variante EN)
            'malaga'     => 'Málaga',
            'málaga'     => 'Málaga',
        ];
        $trimmed = trim( $raw );

        // Andalucía en cualquier idioma: Andalusia (EN/IT), Andalusië (NL), Andalusien (DE/SV),
        // Andalousie (FR), Andaluzia (PT)... Guesty la guarda como cada equipo la escribió.
        // Se reconoce por cómo EMPIEZA la palabra, para no tener que ir añadiendo idiomas uno a uno.
        if ( preg_match( '/^andal(?:u(?:s|c|z)|ou(?:s|c|z))/iu', $trimmed ) ) return 'Andalucía';

        // mb_strtolower si está disponible, si no un reemplazo seguro de las mayúsculas más habituales
        $key = function_exists( 'mb_strtolower' )
            ? mb_strtolower( $trimmed, 'UTF-8' )
            : strtolower( strtr( $trimmed, 'ÁÉÍÓÚÜÑÇ', 'áéíóúüñç' ) );
        return $map[ $key ] ?? trim( $raw );
    }

    // ─── GET JSON (Open API) ──────────────────────────────────────────────────
    // Devuelve [ 'code' => HTTP, 'body' => array|null, 'error' => string|null ].
    public function get_json( $endpoint, $retry = true ) {
        $token = $this->get_token();
        if ( ! $token ) return [ 'code' => 0, 'body' => null, 'error' => 'no_token' ];

        $response = wp_remote_get( VIVI_API_BASE . $endpoint, [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'accept'        => 'application/json',
            ],
            'timeout' => 20,
        ]);

        if ( is_wp_error( $response ) ) {
            return [ 'code' => 0, 'body' => null, 'error' => $response->get_error_message() ];
        }

        $code = (int) wp_remote_retrieve_response_code( $response );

        if ( $code === 401 && $retry ) {
            delete_transient( 'vivi_guesty_token' );
            return $this->get_json( $endpoint, false );
        }

        return [
            'code'  => $code,
            'body'  => json_decode( wp_remote_retrieve_body( $response ), true ),
            'error' => null,
        ];
    }

    // ─── POST JSON (Open API) ─────────────────────────────────────────────────
    // Devuelve [ 'code' => HTTP, 'body' => array|null, 'error' => string|null ].
    // Si el token guardado ya no vale (401) lo renueva una vez y reintenta.
    public function post_json( $endpoint, $payload, $retry = true ) {
        $token = $this->get_token();
        if ( ! $token ) return [ 'code' => 0, 'body' => null, 'error' => 'no_token' ];

        $response = wp_remote_post( VIVI_API_BASE . $endpoint, [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
                'accept'        => 'application/json',
            ],
            'body'    => wp_json_encode( $payload ),
            'timeout' => 25,
        ]);

        if ( is_wp_error( $response ) ) {
            return [ 'code' => 0, 'body' => null, 'error' => $response->get_error_message() ];
        }

        $code = (int) wp_remote_retrieve_response_code( $response );

        if ( $code === 401 && $retry ) {
            delete_transient( 'vivi_guesty_token' );
            return $this->post_json( $endpoint, $payload, false );
        }

        return [
            'code'  => $code,
            'body'  => json_decode( wp_remote_retrieve_body( $response ), true ),
            'error' => null,
        ];
    }

    // ─── DEBUG: ver respuesta cruda de la API ────────────────────────────────
    public function debug() {
        // Limpiar token cacheado para forzar nueva autenticación
        delete_transient( 'vivi_guesty_token' );
        delete_option( 'vivi_last_token_error' );

        $client_id     = get_option( 'vivi_client_id',     VIVI_CLIENT_ID );
        $client_secret = get_option( 'vivi_client_secret', VIVI_CLIENT_SECRET );

        // Intentar autenticación y capturar respuesta completa
        $auth_response = wp_remote_post( VIVI_AUTH_URL, [
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
                'accept'       => 'application/json',
            ],
            'body' => [
                'grant_type'    => 'client_credentials',
                'client_id'     => $client_id,
                'client_secret' => $client_secret,
            ],
            'timeout' => 15,
        ]);

        $debug = [
            'auth_url'      => VIVI_AUTH_URL,
            'api_base'      => VIVI_API_BASE,
            'client_id'     => $client_id ? substr( $client_id, 0, 8 ) . '...' : 'NO DEFINIDO',
            'client_secret' => $client_secret ? '***definido***' : 'NO DEFINIDO',
        ];

        if ( is_wp_error( $auth_response ) ) {
            $debug['auth_error'] = $auth_response->get_error_message();
            return $debug;
        }

        $auth_code = wp_remote_retrieve_response_code( $auth_response );
        $auth_body = json_decode( wp_remote_retrieve_body( $auth_response ), true );

        $debug['auth_http_code'] = $auth_code;
        // El token nunca se muestra: se pueden copiar y pegar estos resultados sin riesgo.
        $shown = is_array( $auth_body ) ? $auth_body : [];
        if ( isset( $shown['access_token'] ) ) {
            $shown['access_token'] = '(oculto, ' . strlen( (string) $shown['access_token'] ) . ' caracteres)';
        }
        $debug['auth_response']  = $shown;

        if ( empty( $auth_body['access_token'] ) ) {
            $debug['conclusion'] = 'FALLO EN AUTENTICACIÓN — ver auth_response para el motivo';
            return $debug;
        }

        // Token OK — probar endpoint de listings
        $token    = $auth_body['access_token'];
        $url      = VIVI_API_BASE . '/listings?limit=3&fields=title address';
        $response = wp_remote_get( $url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 15,
        ]);

        if ( is_wp_error( $response ) ) {
            $debug['listings_error'] = $response->get_error_message();
            return $debug;
        }

        $debug['listings_http_code'] = wp_remote_retrieve_response_code( $response );
        $debug['listings_response']  = json_decode( wp_remote_retrieve_body( $response ), true );
        $debug['conclusion']         = 'TOKEN OK — ver listings_response';

        return $debug;
    }

    // ─── DATOS DE EJEMPLO (MODO DEMO) ─────────────────────────────────────────
    private function demo_listings( $params = [] ) {
        $listings = [
            [
                '_id'          => 'demo-001',
                'title'        => 'Sole Mio — Sea View · Terrace · Pool',
                'propertyType' => 'Apartment',
                'roomType'     => 'Entire home/apt',
                'accommodates' => 4,
                'bedrooms'     => 2,
                'bathrooms'    => 2,
                'address'      => [ 'city' => 'Fuengirola', 'country' => 'Spain', 'full' => 'Fuengirola, Málaga, España' ],
                'picture'      => [ 'regular' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=600&q=80' ],
                'prices'       => [ 'basePrice' => 108, 'currency' => 'EUR' ],
                'amenities'    => [ 'Pool', 'Air conditioning', 'Terrace', 'Internet', 'Dishwasher' ],
                'publicDescription' => [
                    'summary' => 'Stylish 2-bedroom apartment with Sea View, Terrace and Pool in Fuengirola.',
                    'space'   => 'Bright and comfortable apartment with stunning sea views, private terrace and access to communal pool. Perfect for families or couples seeking a relaxing holiday on the Costa del Sol.',
                ],
                'reviews' => [ 'count' => 24, 'avg' => 4.8 ],
                'pictures' => [
                    [ 'regular' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=800&q=80' ],
                    [ 'regular' => 'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?w=800&q=80' ],
                    [ 'regular' => 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?w=800&q=80' ],
                ],
            ],
            [
                '_id'          => 'demo-002',
                'title'        => 'Villa Adam — Pool · Mijas',
                'propertyType' => 'Townhouse',
                'roomType'     => 'Entire home/apt',
                'accommodates' => 6,
                'bedrooms'     => 3,
                'bathrooms'    => 2,
                'address'      => [ 'city' => 'Mijas', 'country' => 'Spain', 'full' => 'La Cala de Mijas, Málaga, España' ],
                'picture'      => [ 'regular' => 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?w=600&q=80' ],
                'prices'       => [ 'basePrice' => 195, 'currency' => 'EUR' ],
                'amenities'    => [ 'Private pool', 'Terrace', 'BBQ', 'Air conditioning', 'WiFi', 'Parking' ],
                'publicDescription' => [
                    'summary' => 'Stylish 3-bedroom townhouse with private pool, sea and mountain views, 600m from the beach.',
                    'space'   => 'Enjoy a relaxing stay on the Costa del Sol in this modern holiday home with spacious terrace, private pool and beautiful views of both the sea and the mountains.',
                ],
                'reviews' => [ 'count' => 13, 'avg' => 4.9 ],
                'pictures' => [
                    [ 'regular' => 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?w=800&q=80' ],
                    [ 'regular' => 'https://images.unsplash.com/photo-1564013799919-ab600027ffc6?w=800&q=80' ],
                    [ 'regular' => 'https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=800&q=80' ],
                ],
            ],
            [
                '_id'          => 'demo-003',
                'title'        => 'Luxury Penthouse — Marbella Golden Mile',
                'propertyType' => 'Apartment',
                'roomType'     => 'Entire home/apt',
                'accommodates' => 4,
                'bedrooms'     => 2,
                'bathrooms'    => 2,
                'address'      => [ 'city' => 'Marbella', 'country' => 'Spain', 'full' => 'Marbella, Málaga, España' ],
                'picture'      => [ 'regular' => 'https://images.unsplash.com/photo-1600047509807-ba8f99d2cdde?w=600&q=80' ],
                'prices'       => [ 'basePrice' => 320, 'currency' => 'EUR' ],
                'amenities'    => [ 'Pool', 'Gym', 'Concierge', 'Air conditioning', 'Terrace', 'Sea view' ],
                'publicDescription' => [
                    'summary' => 'Exclusive penthouse on the Marbella Golden Mile with panoramic sea views and 5-star amenities.',
                    'space'   => 'Experience luxury living in this stunning penthouse located in the heart of the Marbella Golden Mile. Featuring a private rooftop terrace with breathtaking sea views.',
                ],
                'reviews' => [ 'count' => 8, 'avg' => 5.0 ],
                'pictures' => [
                    [ 'regular' => 'https://images.unsplash.com/photo-1600047509807-ba8f99d2cdde?w=800&q=80' ],
                    [ 'regular' => 'https://images.unsplash.com/photo-1582268611958-ebfd161ef9cf?w=800&q=80' ],
                    [ 'regular' => 'https://images.unsplash.com/photo-1560185007-cde436f6a4d0?w=800&q=80' ],
                ],
            ],
            [
                '_id'          => 'demo-004',
                'title'        => 'Casa Benalmádena — Beachfront · Family',
                'propertyType' => 'Apartment',
                'roomType'     => 'Entire home/apt',
                'accommodates' => 5,
                'bedrooms'     => 2,
                'bathrooms'    => 1,
                'address'      => [ 'city' => 'Benalmádena', 'country' => 'Spain', 'full' => 'Benalmádena, Málaga, España' ],
                'picture'      => [ 'regular' => 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600&q=80' ],
                'prices'       => [ 'basePrice' => 142, 'currency' => 'EUR' ],
                'amenities'    => [ 'Beach access', 'Air conditioning', 'WiFi', 'Parking', 'Balcony' ],
                'publicDescription' => [
                    'summary' => 'Beachfront apartment in Benalmádena, perfect for families, steps from the sea.',
                    'space'   => 'Wake up to the sound of the waves in this beautiful beachfront apartment. Direct access to the beach, spacious living area and fully equipped kitchen.',
                ],
                'reviews' => [ 'count' => 31, 'avg' => 4.7 ],
                'pictures' => [
                    [ 'regular' => 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=800&q=80' ],
                    [ 'regular' => 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=800&q=80' ],
                ],
            ],
            [
                '_id'          => 'demo-005',
                'title'        => 'Golf Villa Torremolinos — Quiet & Peaceful',
                'propertyType' => 'House',
                'roomType'     => 'Entire home/apt',
                'accommodates' => 6,
                'bedrooms'     => 3,
                'bathrooms'    => 2,
                'address'      => [ 'city' => 'Torremolinos', 'country' => 'Spain', 'full' => 'Torremolinos, Málaga, España' ],
                'picture'      => [ 'regular' => 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?w=600&q=80' ],
                'prices'       => [ 'basePrice' => 175, 'currency' => 'EUR' ],
                'amenities'    => [ 'Private pool', 'Golf nearby', 'Garden', 'BBQ', 'Air conditioning', 'WiFi' ],
                'publicDescription' => [
                    'summary' => 'Peaceful villa near golf courses in Torremolinos, with private pool and garden.',
                    'space'   => 'Perfect retreat for golf enthusiasts. This charming villa offers a private pool, beautiful garden and is located just minutes from several top golf courses on the Costa del Sol.',
                ],
                'reviews' => [ 'count' => 19, 'avg' => 4.6 ],
                'pictures' => [
                    [ 'regular' => 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?w=800&q=80' ],
                    [ 'regular' => 'https://images.unsplash.com/photo-1576013551627-0cc20b96c2a7?w=800&q=80' ],
                ],
            ],
            [
                '_id'          => 'demo-006',
                'title'        => 'Studio Fuengirola Centro — Beach & Shops',
                'propertyType' => 'Apartment',
                'roomType'     => 'Entire home/apt',
                'accommodates' => 2,
                'bedrooms'     => 1,
                'bathrooms'    => 1,
                'address'      => [ 'city' => 'Fuengirola', 'country' => 'Spain', 'full' => 'Fuengirola, Málaga, España' ],
                'picture'      => [ 'regular' => 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?w=600&q=80' ],
                'prices'       => [ 'basePrice' => 79, 'currency' => 'EUR' ],
                'amenities'    => [ 'Air conditioning', 'WiFi', 'Beach 200m', 'Shops nearby' ],
                'publicDescription' => [
                    'summary' => 'Cosy studio in the heart of Fuengirola, 200m from the beach.',
                    'space'   => 'Ideal for couples looking for a central location. Walking distance to the beach, restaurants and shops. Fully equipped and recently renovated.',
                ],
                'reviews' => [ 'count' => 42, 'avg' => 4.5 ],
                'pictures' => [
                    [ 'regular' => 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?w=800&q=80' ],
                ],
            ],
        ];

        // Filtro por ciudad si se pasa
        if ( ! empty( $params['city'] ) ) {
            $city = strtolower( $params['city'] );
            $listings = array_filter( $listings, function( $l ) use ( $city ) {
                return strpos( strtolower( $l['address']['city'] ), $city ) !== false;
            });
        }

        // Filtro por huéspedes
        if ( ! empty( $params['minOccupancy'] ) ) {
            $min = intval( $params['minOccupancy'] );
            $listings = array_filter( $listings, function( $l ) use ( $min ) {
                return $l['accommodates'] >= $min;
            });
        }

        return array_values( $listings );
    }
}