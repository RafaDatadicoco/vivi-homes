<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Flujo de reserva dentro de la web (sin salir a guestybookings.com).
 *
 *  Paso 1 → vivi_quote   : POST /v1/quotes               (presupuesto con fechas y huéspedes)
 *  Paso 2 → vivi_inquiry : POST /v1/reservations-v3/quote (solicitud de reserva sobre ese presupuesto)
 *
 * Guesty Open API · guía "Reservations V3 Booking Flow".
 * Todas las llamadas a Guesty salen del servidor; el navegador nunca ve token ni secret.
 */
class ViVi_Booking {

    // Valor de 'source' que la documentación usa en el ejemplo de presupuesto.
    const QUOTE_SOURCE = 'website';

    // Estado con el que se crea la solicitud. NUNCA 'confirmed': eso bloquearía
    // el calendario y crearía una reserva firme sin pago.
    const INQUIRY_STATUS = 'inquiry';

    // Origen que declara el presupuesto. Guesty aplica sus cuotas y reglas de precio según
    // el origen: con "website" el precio coincide con el del motor de reservas alojado;
    // con "OAPI" sale más bajo. Se puede cambiar en Ajustes → ViVi Guesty.
    private function quote_source() {
        $v = trim( sanitize_text_field( (string) get_option( 'vivi_quote_source', self::QUOTE_SOURCE ) ) );
        return $v !== '' ? $this->cut( $v, 40 ) : self::QUOTE_SOURCE;
    }

    public function __construct() {
        foreach ( [ 'quote', 'inquiry', 'calendar' ] as $action ) {
            add_action( 'wp_ajax_vivi_' . $action,        [ $this, 'ajax_' . $action ] );
            add_action( 'wp_ajax_nopriv_vivi_' . $action, [ $this, 'ajax_' . $action ] );
        }
    }

    // ─── UTILIDADES ───────────────────────────────────────────────────────────

    private function fail( $code, $detail = '' ) {
        $data = [ 'code' => $code ];
        // Solo un administrador logueado ve el detalle técnico (para depurar).
        if ( $detail && current_user_can( 'manage_options' ) ) {
            $data['detail'] = $detail;
        }
        wp_send_json_error( $data );
    }

    private function rate_limited( $bucket, $max, $window ) {
        $key = 'vivi_rl_' . md5( $bucket . '|' . ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
        $n   = (int) get_transient( $key );
        if ( $n >= $max ) return true;
        set_transient( $key, $n + 1, $window );
        return false;
    }

    private function clean_date( $value ) {
        $value = sanitize_text_field( (string) $value );
        $d     = DateTime::createFromFormat( 'Y-m-d', $value );
        return ( $d && $d->format( 'Y-m-d' ) === $value ) ? $value : '';
    }

    private function cut( $value, $max ) {
        return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
    }

    private function clean_text( $value, $max ) {
        return $this->cut( trim( sanitize_text_field( wp_unslash( (string) $value ) ) ), $max );
    }

    private function normalize_phone( $value ) {
        $value = preg_replace( '/[^\d+]/', '', (string) $value );
        if ( strpos( $value, '00' ) === 0 ) $value = '+' . substr( $value, 2 );
        return preg_match( '/^\+\d{7,15}$/', $value ) ? $value : '';
    }

    private function log( $message ) {
        error_log( 'ViVi booking: ' . $message );
    }

    // Guarda las últimas 30 incidencias para verlas en Ajustes → ViVi Guesty.
    // Nunca se guardan datos personales del huésped.
    private function log_event( $stage, $data = [] ) {
        $log = get_option( 'vivi_booking_log', [] );
        if ( ! is_array( $log ) ) $log = [];
        if ( isset( $data['message'] ) ) $data['message'] = $this->cut( (string) $data['message'], 300 );
        array_unshift( $log, array_merge( [ 'time' => current_time( 'mysql' ), 'stage' => $stage ], $data ) );
        update_option( 'vivi_booking_log', array_slice( $log, 0, 30 ), false );
    }

    // Texto del fallo; si no hubo token, incluye el motivo que dio Guesty al pedirlo.
    private function failure_text( $res ) {
        if ( ( $res['error'] ?? '' ) === 'no_token' ) {
            return 'No se pudo obtener el token de Guesty: ' . wp_json_encode( get_option( 'vivi_last_token_error', [] ) );
        }
        return $this->guesty_message( $res );
    }

    private function guesty_message( $res ) {
        if ( is_array( $res['body'] ) ) {
            foreach ( [ 'message', 'error', 'errorMessage' ] as $k ) {
                if ( ! empty( $res['body'][ $k ] ) && is_string( $res['body'][ $k ] ) ) return $res['body'][ $k ];
            }
        }
        return (string) ( $res['error'] ?? '' );
    }

    // ─── RESUMEN DEL PRESUPUESTO ──────────────────────────────────────────────
    // Convierte la respuesta de Guesty en lo mínimo que ve el huésped.
    // Es estática y no usa WordPress, para poder probarla con un JSON de ejemplo.
    public static function summarize_quote( $quote ) {
        $out = [
            'quoteId'   => (string) ( $quote['_id'] ?? '' ),
            'expiresAt' => (string) ( $quote['expiresAt'] ?? '' ),
            'plans'     => [],
            'blocked'   => [],
        ];

        $plans = $quote['rates']['ratePlans'] ?? [];
        if ( ! is_array( $plans ) ) return $out;

        foreach ( $plans as $plan ) {
            // notApplicable es null si el plan se puede usar; si trae algún true, no.
            $na      = $plan['notApplicable'] ?? null;
            $flagged = [];
            if ( is_array( $na ) ) {
                foreach ( $na as $flag => $on ) {
                    if ( $on === true ) $flagged[] = $flag;
                }
            }
            if ( $flagged ) {
                $out['blocked'] = array_merge( $out['blocked'], $flagged );
                continue;
            }

            $money = $plan['money']['money'] ?? null;
            if ( ! is_array( $money ) ) continue;

            $accommodation = (float) ( $money['fareAccommodationAdjusted'] ?? $money['fareAccommodation'] ?? 0 );
            $fees          = (float) ( $money['totalFees']  ?? 0 );
            $taxes         = (float) ( $money['totalTaxes'] ?? 0 );

            $items = [];
            foreach ( ( $money['invoiceItems'] ?? [] ) as $item ) {
                if ( ( $item['type'] ?? '' ) === 'ACCOMMODATION_FARE' ) continue;
                $amount = (float) ( $item['amount'] ?? 0 );
                if ( $amount == 0 ) continue;
                $items[] = [
                    'title'  => (string) ( $item['title'] ?? '' ),
                    'amount' => round( $amount, 2 ),
                ];
            }

            $days     = is_array( $plan['days'] ?? null ) ? $plan['days'] : [];
            $currency = $money['currency'] ?? ( $days[0]['currency'] ?? 'EUR' );

            $out['plans'][] = [
                'ratePlanId'    => (string) ( $plan['ratePlan']['_id'] ?? '' ),
                'name'          => (string) ( $plan['ratePlan']['name'] ?? '' ),
                'cancellation'  => (string) ( $plan['ratePlan']['cancellationPolicy'] ?? '' ),
                'currency'      => (string) $currency,
                'nights'        => count( $days ),
                'accommodation' => round( $accommodation, 2 ),
                'fees'          => round( $fees, 2 ),
                'taxes'         => round( $taxes, 2 ),
                'total'         => round( $accommodation + $fees + $taxes, 2 ),
                'items'         => $items,
            ];
        }

        // El más barato primero.
        usort( $out['plans'], function ( $a, $b ) {
            return $a['total'] <=> $b['total'];
        });

        return $out;
    }

    // ─── CALENDARIO DE DISPONIBILIDAD ─────────────────────────────────────────
    // Resume los días que devuelve Guesty en lo que necesita el calendario de la ficha.
    // Estática y sin WordPress, para poder probarla.
    public static function summarize_calendar( $days, $from, $to ) {
        $blocked = $cta = $ctd = [];
        $min     = [];
        $counts  = [];

        foreach ( (array) $days as $d ) {
            $date = (string) ( $d['date'] ?? '' );
            if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) continue;

            // Solo 'available' deja dormir esa noche; reservado, bloqueado, etc. no.
            if ( ( $d['status'] ?? 'available' ) !== 'available' ) $blocked[ $date ] = true;
            if ( ! empty( $d['cta'] ) ) $cta[ $date ] = true;   // cerrado a llegadas
            if ( ! empty( $d['ctd'] ) ) $ctd[ $date ] = true;   // cerrado a salidas

            // Se mandan todos los mínimos, también el 1: así el calendario sabe cuándo es de verdad 1
            // y cuándo es que falta el dato.
            $n = (int) ( $d['minNights'] ?? 0 );
            if ( $n >= 1 ) { $min[ $date ] = $n; $counts[ $n ] = ( $counts[ $n ] ?? 0 ) + 1; }
        }

        // Estancia mínima habitual de la propiedad: la que más se repite en el año
        $base_min = 0;
        if ( $counts ) { arsort( $counts ); $base_min = (int) key( $counts ); }

        return [
            'from'    => $from,
            'to'      => $to,
            'blocked' => array_keys( $blocked ),
            'cta'     => array_keys( $cta ),
            'ctd'     => array_keys( $ctd ),
            'min'     => (object) $min,
            'base_min' => $base_min,
        ];
    }

    // Pide un tramo del calendario. Si Guesty lo rechaza por demasiado largo (400),
    // lo parte por la mitad y reintenta. Devuelve null si algo falla de verdad.
    private function fetch_calendar_range( $api, $listing, $a, $b, $depth = 0 ) {
        $res = $api->get_json( '/availability-pricing/api/calendar/listings/' . $listing
            . '?startDate=' . $a . '&endDate=' . $b );

        if ( $res['code'] >= 200 && $res['code'] < 300 && is_array( $res['body'] ) ) {
            return (array) ( $res['body']['data']['days'] ?? [] );
        }

        $span = ( strtotime( $b ) - strtotime( $a ) ) / DAY_IN_SECONDS;
        if ( $res['code'] === 400 && $span > 31 && $depth < 4 ) {
            $mid   = gmdate( 'Y-m-d', strtotime( $a . ' +' . intval( $span / 2 ) . ' days' ) );
            $next  = gmdate( 'Y-m-d', strtotime( $mid . ' +1 day' ) );
            $left  = $this->fetch_calendar_range( $api, $listing, $a, $mid, $depth + 1 );
            $right = $this->fetch_calendar_range( $api, $listing, $next, $b, $depth + 1 );
            if ( $left === null || $right === null ) return null;
            return array_merge( $left, $right );
        }

        $text = $this->failure_text( $res );
        $this->log( 'calendar HTTP ' . $res['code'] . ' ' . $text );
        $this->log_event( 'calendar', [
            'http' => $res['code'], 'message' => $text, 'listing' => $listing, 'dates' => $a . ' → ' . $b,
        ] );
        return null;
    }

    public function ajax_calendar() {
        if ( $this->rate_limited( 'calendar', 60, 10 * MINUTE_IN_SECONDS ) ) $this->fail( 'rate' );

        $listing = sanitize_text_field( wp_unslash( $_POST['listing'] ?? '' ) );
        if ( ! preg_match( '/^[a-f0-9]{24}$/i', $listing ) ) $this->fail( 'calendar_failed' );

        // La disponibilidad se guarda 10 minutos. El presupuesto vuelve a comprobarla siempre.
        $cache_key = 'vivi_cal_' . ViVi_Guesty_API::cache_version() . '_' . $listing;
        $data      = get_transient( $cache_key );

        if ( ! is_array( $data ) ) {
            $from = current_time( 'Y-m-d' );
            $to   = gmdate( 'Y-m-d', strtotime( $from . ' +365 days' ) );
            $api  = new ViVi_Guesty_API();
            $days = [];

            // Trozos de 90 días
            for ( $a = $from; $a <= $to; $a = gmdate( 'Y-m-d', strtotime( $b . ' +1 day' ) ) ) {
                $b = gmdate( 'Y-m-d', strtotime( $a . ' +89 days' ) );
                if ( $b > $to ) $b = $to;
                $chunk = $this->fetch_calendar_range( $api, $listing, $a, $b );
                if ( $chunk === null ) $this->fail( 'calendar_failed' );
                $days = array_merge( $days, $chunk );
            }

            $data = self::summarize_calendar( $days, $from, $to );
            set_transient( $cache_key, $data, 10 * MINUTE_IN_SECONDS );
        }

        wp_send_json_success( $data );
    }

    // ─── PASO 1: PRESUPUESTO ──────────────────────────────────────────────────
    public function ajax_quote() {
        if ( $this->rate_limited( 'quote', 30, 10 * MINUTE_IN_SECONDS ) ) $this->fail( 'rate' );

        $listing = sanitize_text_field( wp_unslash( $_POST['listing'] ?? '' ) );
        $in      = $this->clean_date( wp_unslash( $_POST['checkIn']  ?? '' ) );
        $out     = $this->clean_date( wp_unslash( $_POST['checkOut'] ?? '' ) );
        $adults  = max( 1, min( 20, intval( $_POST['adults']  ?? 1 ) ) );
        $kids    = max( 0, min( 20, intval( $_POST['kids']    ?? 0 ) ) );
        $infants = max( 0, min( 20, intval( $_POST['infants'] ?? 0 ) ) );

        if ( ! preg_match( '/^[a-f0-9]{24}$/i', $listing ) ) $this->fail( 'quote_failed' );
        if ( ! $in || ! $out )                               $this->fail( 'dates' );

        $today  = current_time( 'Y-m-d' );
        $nights = ( strtotime( $out ) - strtotime( $in ) ) / DAY_IN_SECONDS;
        if ( $in < $today || $out <= $in || $nights > 365 )  $this->fail( 'dates' );

        $body = [
            'listingId'             => $listing,
            'checkInDateLocalized'  => $in,
            'checkOutDateLocalized' => $out,
            'guestsCount'           => $adults + $kids,
            'numberOfGuests'        => [
                'numberOfAdults'   => $adults,
                'numberOfChildren' => $kids,
                'numberOfInfants'  => $infants,
            ],
            'source'         => $this->quote_source(),
            // Respetar el calendario, las estancias mínimas y los bloqueos.
            // Por defecto Guesty los ignora, así que se indican en false.
            'ignoreTerms'    => false,
            'ignoreCalendar' => false,
            'ignoreBlocks'   => false,
        ];

        $api = new ViVi_Guesty_API();
        $res = $api->post_json( '/quotes', $body );

        if ( $res['code'] < 200 || $res['code'] >= 300 || ! is_array( $res['body'] ) ) {
            $text = $this->failure_text( $res );
            $this->log( 'quote HTTP ' . $res['code'] . ' ' . $text );
            $this->log_event( 'quote', [
                'http'    => $res['code'], 'message' => $text, 'listing' => $listing,
                'dates'   => $in . ' → ' . $out . ' (' . (int) $nights . ' noches)',
            ] );
            $this->fail( $res['code'] === 429 ? 'rate' : 'quote_failed', 'HTTP ' . $res['code'] . ' ' . $text );
        }

        $summary = self::summarize_quote( $res['body'] );

        if ( empty( $summary['plans'] ) ) {
            $this->log_event( 'blocked', [
                'http'    => $res['code'],
                'message' => 'Bloqueado por: ' . ( $summary['blocked'] ? implode( ', ', array_unique( $summary['blocked'] ) ) : 'sin planes de tarifa aplicables' ),
                'listing' => $listing,
                'dates'   => $in . ' → ' . $out . ' (' . (int) $nights . ' noches)',
            ] );
            $stay = array_intersect( $summary['blocked'], [ 'minNights', 'maxNights' ] );
            $this->fail( $stay ? 'stay_length' : 'unavailable', implode( ',', $summary['blocked'] ) );
        }

        // ── Código de descuento (cupón de Guesty) ───────────────────────────────
        // Se pide un segundo presupuesto con el cupón y se compara con el de antes: si el total baja, el cupón
        // vale para esa propiedad y esas fechas. Si no baja (o Guesty lo rechaza), se devuelve el presupuesto
        // normal y se avisa de que el código no ha servido. La comprobación de las reglas la hace Guesty.
        $coupon_raw = (string) wp_unslash( $_POST['coupon'] ?? '' );
        $coupon     = strtoupper( substr( preg_replace( '/[^A-Za-z0-9]/', '', $coupon_raw ), 0, 40 ) );
        $extra      = [];
        if ( trim( $coupon_raw ) !== '' ) {
            // Límite más estricto para que nadie pueda ir probando códigos
            if ( $this->rate_limited( 'coupon', 10, 10 * MINUTE_IN_SECONDS ) ) $this->fail( 'rate' );

            $applied  = false;
            $discount = 0.0;
            if ( $coupon !== '' ) {
                $res_c = $api->post_json( '/quotes', $body + [ 'couponCode' => $coupon ] );
                if ( $res_c['code'] >= 200 && $res_c['code'] < 300 && is_array( $res_c['body'] ) ) {
                    $summary_c = self::summarize_quote( $res_c['body'] );
                    if ( ! empty( $summary_c['plans'] ) ) {
                        $discount = round( (float) $summary['plans'][0]['total'] - (float) $summary_c['plans'][0]['total'], 2 );
                        if ( $discount > 0.009 ) { $applied = true; $summary = $summary_c; }
                    }
                } elseif ( $res_c['code'] !== 400 ) {
                    // 400 = Guesty rechaza el código (normal si no existe); cualquier otro fallo sí se anota
                    $this->log_event( 'coupon', [ 'http' => $res_c['code'], 'message' => $this->failure_text( $res_c ), 'listing' => $listing ] );
                }
            }
            $extra['coupon'] = [ 'code' => $coupon, 'applied' => $applied, 'discount' => $applied ? $discount : 0 ];
        }

        // Solo el plan elegido y solo lo que ve el huésped.
        wp_send_json_success( [
            'quoteId'   => $summary['quoteId'],
            'expiresAt' => $summary['expiresAt'],
            'plan'      => $summary['plans'][0],
        ] + $extra );
    }

    // ─── PASO 2: SOLICITUD ────────────────────────────────────────────────────
    public function ajax_inquiry() {
        // Campo trampa para bots: se responde "ok" sin hacer nada.
        if ( ! empty( $_POST['website'] ) ) wp_send_json_success( [ 'ok' => true ] );

        if ( $this->rate_limited( 'inquiry', 4, 15 * MINUTE_IN_SECONDS ) ) $this->fail( 'rate' );

        $first   = $this->clean_text( $_POST['firstName'] ?? '', 60 );
        $last    = $this->clean_text( $_POST['lastName']  ?? '', 60 );
        $email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
        $phone   = $this->normalize_phone( wp_unslash( $_POST['phone'] ?? '' ) );
        $message = $this->cut( trim( sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) ) ), 1000 );
        $privacy = ( $_POST['privacy'] ?? '' ) === '1';
        $promo   = ( $_POST['promo']   ?? '' ) === '1';

        $quote_id = sanitize_text_field( wp_unslash( $_POST['quoteId']    ?? '' ) );
        $plan_id  = sanitize_text_field( wp_unslash( $_POST['ratePlanId'] ?? '' ) );

        if ( ! $first || ! $last )                           $this->fail( 'required' );
        if ( ! is_email( $email ) )                          $this->fail( 'email' );
        if ( ! $phone )                                      $this->fail( 'phone' );
        if ( ! $privacy )                                    $this->fail( 'privacy' );
        if ( ! preg_match( '/^[a-f0-9]{24}$/i', $quote_id ) ) $this->fail( 'inquiry_failed' );
        // 'default-rateplan-id' es el plan que Guesty usa si la propiedad no tiene planes.
        if ( ! preg_match( '/^[A-Za-z0-9_-]{1,64}$/', $plan_id ) ) $this->fail( 'inquiry_failed' );

        $mode    = get_option( 'vivi_booking_mode', 'test' );
        $details = [
            'Listing'   => $this->clean_text( $_POST['listingTitle'] ?? '', 160 ),
            'Check-in'  => $this->clean_date( wp_unslash( $_POST['checkIn']  ?? '' ) ),
            'Check-out' => $this->clean_date( wp_unslash( $_POST['checkOut'] ?? '' ) ),
            'Adults'    => intval( $_POST['adults']  ?? 0 ),
            'Kids'      => intval( $_POST['kids']    ?? 0 ),
            'Infants'   => intval( $_POST['infants'] ?? 0 ),
            'Quote ID'  => $quote_id,
        ];

        // Código de descuento que usó el huésped (el descuento ya va dentro del presupuesto de Guesty)
        $coupon_used = strtoupper( substr( preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['coupon'] ?? '' ) ), 0, 40 ) );
        if ( $coupon_used !== '' ) $details['Discount code'] = $coupon_used;

        // Moneda que vio el huésped (solo informativo; el importe real es el de Guesty, en EUR)
        $seen_cur = strtoupper( sanitize_text_field( wp_unslash( $_POST['displayCurrency'] ?? '' ) ) );
        $seen_tot = isset( $_POST['displayTotal'] ) ? (float) $_POST['displayTotal'] : 0;
        if ( preg_match( '/^[A-Z]{3}$/', $seen_cur ) && $seen_cur !== 'EUR' && $seen_tot > 0 && $seen_tot < 100000000 ) {
            $details['Currency shown to guest'] = $seen_cur . ' ≈ ' . number_format( $seen_tot, 2, '.', '' ) . ' (estimate; final price is in EUR)';
        }

        $reservation_id = '';

        if ( $mode === 'live' ) {
            $api = new ViVi_Guesty_API();
            $res = $api->post_json( '/reservations-v3/quote', [
                'status'         => self::INQUIRY_STATUS,
                'guest'          => [
                    'firstName' => $first,
                    'lastName'  => $last,
                    'phones'    => [ $phone ],
                    'email'     => $email,
                ],
                'quoteId'        => $quote_id,
                'ratePlanId'     => $plan_id,
                'ignoreCalendar' => false,
                'ignoreTerms'    => false,
                'ignoreBlocks'   => false,
            ] );

            if ( $res['code'] < 200 || $res['code'] >= 300 || ! is_array( $res['body'] ) ) {
                $text = $this->failure_text( $res );
                $this->log( 'inquiry HTTP ' . $res['code'] . ' ' . $text );
                $this->log_event( 'inquiry', [ 'http' => $res['code'], 'message' => $text, 'listing' => $quote_id ? 'quote ' . $quote_id : '' ] );
                $this->fail( 'inquiry_failed', 'HTTP ' . $res['code'] . ' ' . $text );
            }

            $reservation_id = (string) ( $res['body']['reservationId'] ?? '' );
            $details['Reservation ID'] = $reservation_id;
            $details['Confirmation code'] = (string) ( $res['body']['confirmationCode'] ?? '' );
            // Enlace directo a la solicitud en Guesty (solo si el ID tiene el formato esperado)
            if ( preg_match( '/^[a-f0-9]{24}$/i', $reservation_id ) ) {
                $details['Open in Guesty'] = 'https://app.guesty.com/reservations/' . $reservation_id;
            }
        }

        // ── Aviso por email al equipo ──────────────────────────────────────────
        // Respaldo de la solicitud y vía para la petición especial del huésped
        // (la guía de Guesty no indica en qué campo enviarla).
        $utm = [];
        foreach ( [ 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid' ] as $k ) {
            $utm[ $k ] = $this->clean_text( $_POST[ $k ] ?? '', 200 );
        }

        $lines = [];
        foreach ( $details as $label => $value ) $lines[] = $label . ': ' . $value;
        $lines[] = '';
        $lines[] = 'Guest: ' . $first . ' ' . $last;
        $lines[] = 'Email: ' . $email;
        $lines[] = 'Phone: ' . $phone;
        $lines[] = 'Promotions opt-in: ' . ( $promo ? 'yes' : 'no' );
        $lines[] = '';
        $lines[] = 'Special request:';
        $lines[] = $message !== '' ? $message : '—';
        $lines[] = '';
        $lines[] = 'Campaign tracking:';
        foreach ( $utm as $k => $v ) $lines[] = $k . ': ' . ( $v !== '' ? $v : '—' );

        $subject = sprintf(
            '%s New booking request – %s',
            $mode === 'live' ? '[ViVi Homes]' : '[ViVi Homes · TEST]',
            $details['Listing'] ?: 'listing'
        );

        wp_mail(
            get_option( 'vivi_notify_email', get_option( 'admin_email' ) ),
            $subject,
            implode( "\n", $lines ),
            [ 'Reply-To: ' . $first . ' ' . $last . ' <' . $email . '>' ]
        );

        wp_send_json_success( [ 'ok' => true, 'mode' => $mode ] );
    }
}

new ViVi_Booking();