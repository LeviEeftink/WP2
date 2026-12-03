<?php
/** Uitvoeren met WP-CLI eval-file; geen testframework of extra plug-in nodig. */
if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}
$GLOBALS['wp2_passed'] = 0;
$GLOBALS['wp2_failed'] = 0;
function wp2_test($condition, $message) {
    if ($condition) {
        $GLOBALS['wp2_passed']++;
        WP_CLI::log('PASS ' . $message);
    } else {
        $GLOBALS['wp2_failed']++;
        WP_CLI::warning('FAIL ' . $message);
    }
}
function wp2_test_transients() {
    global $wpdb;
    return $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like('_transient_wp2_weer_') . '%'));
}

$before = wp2_test_transients();
$saved = get_option('wp2_weer_options');
$original_user = get_current_user_id();
$mock = null;
$session = null;
$token = null;
try {
    $defaults = wp2_weer_defaults();
    wp2_test(!is_wp_error(wp2_weer_validate($defaults)), 'Standaardinstellingen zijn geldig');
    foreach (array(
        array('plaats' => ''), array('plaats' => array('Nijmegen')), array('dagen' => 0),
        array('dagen' => 8), array('dagen' => '2.5'), array('weergave' => 'anders'), array('eenheid' => 'kelvin'),
    ) as $invalid) {
        wp2_test(is_wp_error(wp2_weer_validate(array_merge($defaults, $invalid))), 'Ongeldige invoer afgewezen: ' . wp_json_encode($invalid));
    }
    wp2_test(is_wp_error(wp2_weer_validate('bad')), 'Ongeldige optiestructuur afgewezen');
    $clean = wp2_weer_validate(array_merge($defaults, array('plaats' => '<b>Nijmegen</b>')));
    wp2_test('Nijmegen' === $clean['plaats'], 'HTML wordt uit invoer verwijderd');
    $location = array('latitude' => 51.84, 'longitude' => 5.85);
    $current_url = wp2_weer_forecast_url($defaults, $location);
    $forecast_options = array_merge($defaults, array('weergave' => 'verwachting', 'dagen' => 5, 'eenheid' => 'fahrenheit'));
    parse_str(wp_parse_url($current_url, PHP_URL_QUERY), $current_query);
    parse_str(wp_parse_url(wp2_weer_forecast_url($forecast_options, $location), PHP_URL_QUERY), $forecast_query);
    wp2_test(isset($current_query['current']) && !isset($current_query['daily']), 'Actueel vraagt alleen actuele variabelen op');
    wp2_test(isset($forecast_query['daily']) && !isset($forecast_query['current']) && '5' === $forecast_query['forecast_days'] && 'fahrenheit' === $forecast_query['temperature_unit'], 'Verwachting, dagen en eenheid veranderen de API-aanvraag');
    wp2_test(is_wp_error(wp2_weer_request('https://example.com/')), 'Andere API-hosts worden geweigerd');
    wp2_test(is_wp_error(wp2_weer_request('http://api.open-meteo.com/')), 'Onversleutelde API-URL wordt geweigerd');

    // De echte WordPress HTTP-laag wordt alleen tijdens deze groep onderschept.
    $mode = 'success';
    $calls = 0;
    $mock = function ($pre, $args, $url) use (&$mode, &$calls) {
        if (false === strpos($url, '.open-meteo.com/')) {
            return $pre;
        }
        $calls++;
        if ('timeout' === $mode) {
            return new WP_Error('http_request_failed', 'Simulated timeout');
        }
        if ('server' === $mode || 'rate' === $mode) {
            return array('response' => array('code' => 'rate' === $mode ? 429 : 503), 'body' => '{}');
        }
        if ('json' === $mode) {
            return array('response' => array('code' => 200), 'body' => '{broken');
        }
        if (false !== strpos($url, 'geocoding-api')) {
            $body = 'missing_location' === $mode ? array('results' => array()) : array('results' => array(array(
                'name' => '<script>alert(1)</script>Teststad', 'admin1' => 'Testregio', 'country' => 'Testland',
                'latitude' => 12.34, 'longitude' => -56.78,
            )));
        } else {
            parse_str(wp_parse_url($url, PHP_URL_QUERY), $query);
            if (isset($query['current'])) {
                $body = array('timezone' => 'Europe/Amsterdam', 'current' => array(
                    'time' => '2026-01-02T12:00', 'temperature_2m' => 0, 'apparent_temperature' => -2,
                    'weather_code' => 3, 'wind_speed_10m' => 8,
                ));
            } else {
                $body = array('timezone' => 'Europe/Amsterdam', 'daily' => array('time' => array(), 'weather_code' => array(), 'temperature_2m_max' => array(), 'temperature_2m_min' => array(), 'precipitation_probability_max' => array()));
                for ($i = 0; $i < (int) $query['forecast_days']; $i++) {
                    $body['daily']['time'][] = '2026-01-' . str_pad((string) ($i + 2), 2, '0', STR_PAD_LEFT);
                    $body['daily']['weather_code'][] = 3;
                    $body['daily']['temperature_2m_max'][] = 7;
                    $body['daily']['temperature_2m_min'][] = 0;
                    $body['daily']['precipitation_probability_max'][] = 30;
                }
            }
        }
        return array('response' => array('code' => 200), 'body' => wp_json_encode($body));
    };
    add_filter('pre_http_request', $mock, 10, 3);
    foreach (array('timeout' => 'wp2_network', 'server' => 'wp2_http', 'rate' => 'wp2_limit', 'json' => 'wp2_json') as $case => $expected) {
        $mode = $case;
        $result = wp2_weer_request($current_url);
        wp2_test(is_wp_error($result) && $expected === $result->get_error_code(), 'Afhandeling van ' . $case);
    }
    $mode = 'missing_location';
    wp2_test(is_wp_error(wp2_weer_location('WP2-onbekend-' . wp_generate_password(8, false))), 'Onbekende plaats geeft een foutmelding');
    $mode = 'success';
    $test_city = 'WP2-test-' . wp_generate_password(8, false);
    $test_options = array_merge($defaults, array('plaats' => $test_city));
    $calls = 0;
    $result = wp2_weer_get_weather($test_options);
    wp2_test(!is_wp_error($result) && 0 === $result['data']['current']['temperature_2m'] && 2 === $calls, 'Nul graden is een geldige meting; locatie en weer worden opgehaald');
    wp2_weer_get_weather($test_options);
    wp2_test(2 === $calls, 'Herhaalde weergave gebruikt de cache');
    $broken = $result['data'];
    $broken['current']['temperature_2m'] = null;
    wp2_test(is_wp_error(wp2_weer_validate_weather($broken, $test_options)), 'Ontbrekende temperatuur wordt niet als nul getoond');
    $broken = $result['data'];
    $broken['current']['time'] = '2026-02-31T12:00';
    wp2_test(is_wp_error(wp2_weer_validate_weather($broken, $test_options)), 'Ongeldige meetdatum wordt afgewezen');
    $broken['timezone'] = 'Invalid/Timezone';
    wp2_test(is_wp_error(wp2_weer_validate_weather($broken, $test_options)), 'Ongeldige tijdzone wordt afgewezen');
    $forecast_test = array_merge($test_options, array('weergave' => 'verwachting', 'dagen' => 3));
    $forecast = wp2_weer_get_weather($forecast_test);
    wp2_test(!is_wp_error($forecast) && 3 === count($forecast['data']['daily']['time']) && 3 === $calls, 'Weergave wisselen gebruikt een eigen aanvraag en cache');
    $broken = $forecast['data'];
    array_pop($broken['daily']['temperature_2m_min']);
    wp2_test(is_wp_error(wp2_weer_validate_weather($broken, $forecast_test)), 'Onvolledige dagreeksen worden afgewezen');
    $broken = $forecast['data'];
    $broken['daily']['precipitation_probability_max'][0] = 101;
    wp2_test(is_wp_error(wp2_weer_validate_weather($broken, $forecast_test)), 'Onmogelijke neerslagkans wordt afgewezen');
    $html = do_shortcode('[weer_actueel plaats="' . $test_city . '"][weer_verwachting plaats="' . $test_city . '" dagen="3"]');
    wp2_test(2 === substr_count($html, '<section class="wp2-weer"'), 'Meerdere shortcodes werken samen');
    wp2_test(false === strpos($html, '<script>') && false !== strpos($html, '&lt;script&gt;'), 'API-tekst wordt veilig ge-escaped');
    preg_match_all('/id="(wp2-weer-title-[^"]+)"/', $html, $ids);
    wp2_test(2 === count(array_unique($ids[1])), 'Iedere shortcode heeft een unieke toegankelijke titel');
    wp2_test(false !== strpos(do_shortcode('[weer dagen="99"]'), 'Weer niet beschikbaar'), 'Ongeldige shortcode geeft leesbare foutmelding');
    $forced = do_shortcode('[weer_actueel plaats="' . $test_city . '" weergave="verwachting"]');
    wp2_test(false !== strpos($forced, 'Actueel weer'), 'Specifieke shortcode houdt zijn eigen weergave');
    remove_filter('pre_http_request', $mock, 10);
    $mock = null;

    // Echte API: beide weergaven, een andere plaats en een andere eenheid.
    foreach (array($defaults, array_merge($forecast_options, array('plaats' => 'Amsterdam'))) as $options) {
        $loc = wp2_weer_location($options['plaats']);
        if (!is_wp_error($loc)) {
            delete_transient('wp2_weer_data_' . md5(wp2_weer_forecast_url($options, $loc)));
        }
        $live = wp2_weer_get_weather($options);
        wp2_test(!is_wp_error($live), 'LIVE Open-Meteo: ' . $options['plaats'] . ', ' . $options['weergave'] . ', ' . $options['eenheid']);
    }

    // Echte HTTP-controle van de Settings API: rechten, nonce, opslaan en validatie.
    $admins = get_users(array('role' => 'administrator', 'number' => 1));
    if (!$admins) {
        throw new RuntimeException('Geen lokale administrator gevonden voor HTTP-tests.');
    }
    $admin = $admins[0];
    $session = WP_Session_Tokens::get_instance($admin->ID);
    $token = $session->create(time() + 300);
    $cookie = AUTH_COOKIE . '=' . wp_generate_auth_cookie($admin->ID, time() + 300, 'auth', $token)
        . '; ' . LOGGED_IN_COOKIE . '=' . wp_generate_auth_cookie($admin->ID, time() + 300, 'logged_in', $token);
    $settings_url = admin_url('options-general.php?page=wp2-weer');
    $admin_response = wp_remote_get($settings_url, array('headers' => array('Cookie' => $cookie), 'timeout' => 15));
    $admin_html = wp_remote_retrieve_body($admin_response);
    wp2_test(200 === wp_remote_retrieve_response_code($admin_response) && false !== strpos($admin_html, 'wp2-plaats'), 'LIVE instellingenpagina bereikbaar als beheerder');
    preg_match('/name="_wpnonce" value="([^"]+)"/', $admin_html, $nonce);
    if (empty($nonce[1])) {
        throw new RuntimeException('Geen instellingen-nonce gevonden.');
    }
    $body = array('option_page' => 'wp2_weer_group', 'action' => 'update', '_wpnonce' => $nonce[1], '_wp_http_referer' => $settings_url, 'wp2_weer_options' => $forecast_options);
    $request = array('headers' => array('Cookie' => $cookie), 'body' => $body, 'redirection' => 0, 'timeout' => 15);
    $response = wp_remote_post(admin_url('options.php'), $request);
    wp_cache_delete('alloptions', 'options');
    wp_cache_delete('wp2_weer_options', 'options');
    wp2_test(302 === wp_remote_retrieve_response_code($response) && $forecast_options === get_option('wp2_weer_options'), 'LIVE formulier slaat alle vier instellingen op');
    $request['body']['wp2_weer_options']['dagen'] = 99;
    wp_remote_post(admin_url('options.php'), $request);
    wp_cache_delete('alloptions', 'options');
    wp_cache_delete('wp2_weer_options', 'options');
    wp2_test($forecast_options === get_option('wp2_weer_options'), 'LIVE ongeldig formulier bewaart vorige instellingen');
    $request['body']['_wpnonce'] = 'invalid';
    $response = wp_remote_post(admin_url('options.php'), $request);
    wp2_test(403 === wp_remote_retrieve_response_code($response), 'LIVE opslaan zonder geldige nonce wordt geweigerd');
    unset($request['headers']);
    $response = wp_remote_post(admin_url('options.php'), $request);
    wp2_test(302 === wp_remote_retrieve_response_code($response) && false !== strpos(wp_remote_retrieve_header($response, 'location'), 'wp-login.php'), 'LIVE anonieme bezoeker kan niet opslaan');
    wp_set_current_user(0);
    ob_start();
    wp2_weer_settings_page();
    wp2_test('' === ob_get_clean(), 'Instellingen worden niet gerenderd zonder manage_options');
} catch (Throwable $e) {
    wp2_test(false, $e->getMessage());
} finally {
    if ($mock) {
        remove_filter('pre_http_request', $mock, 10);
    }
    wp_cache_delete('alloptions', 'options');
    wp_cache_delete('wp2_weer_options', 'options');
    update_option('wp2_weer_options', $saved);
    wp_set_current_user($original_user);
    if ($session && $token) {
        $session->destroy($token);
    }
    foreach (array_diff(wp2_test_transients(), $before) as $name) {
        delete_transient(substr($name, strlen('_transient_')));
    }
}
WP_CLI::log('Resultaat: ' . $GLOBALS['wp2_passed'] . ' geslaagd, ' . $GLOBALS['wp2_failed'] . ' mislukt.');
if ($GLOBALS['wp2_failed']) {
    WP_CLI::error('Niet alle controles zijn geslaagd.');
}
WP_CLI::success('Alle controles geslaagd. Instellingen hersteld en testsessie verwijderd.');
