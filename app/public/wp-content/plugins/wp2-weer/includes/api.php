<?php
defined('ABSPATH') || exit;

/** Alleen vaste HTTPS-diensten zijn toegestaan; invoer kan geen doel-URL bepalen. */
function wp2_weer_request($url) {
    $host = wp_parse_url($url, PHP_URL_HOST);
    if ('https' !== wp_parse_url($url, PHP_URL_SCHEME) || !in_array($host, array('geocoding-api.open-meteo.com', 'api.open-meteo.com'), true)) {
        return new WP_Error('wp2_host', 'Deze gegevensbron is niet toegestaan.');
    }
    $response = wp_safe_remote_get($url, array(
        'timeout' => 8,
        'redirection' => 0,
        'limit_response_size' => 256 * 1024,
        'headers' => array('Accept' => 'application/json'),
    ));
    if (is_wp_error($response)) {
        return new WP_Error('wp2_network', 'De weerdienst is niet bereikbaar of reageert te langzaam. Probeer het later opnieuw.');
    }
    $status = wp_remote_retrieve_response_code($response);
    if (429 === $status) {
        return new WP_Error('wp2_limit', 'De weerdienst ontvangt te veel aanvragen. Probeer het over een minuut opnieuw.');
    }
    if (200 !== $status) {
        return new WP_Error('wp2_http', 'De weerdienst gaf een fout terug. Probeer het later opnieuw.');
    }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (JSON_ERROR_NONE !== json_last_error() || !is_array($data) || !empty($data['error'])) {
        return new WP_Error('wp2_json', 'De weerdienst gaf een ongeldig antwoord terug.');
    }
    return $data;
}

function wp2_weer_location($plaats) {
    $key = 'wp2_weer_geo_' . md5($plaats);
    $cached = get_transient($key);
    if (false !== $cached) {
        return $cached;
    }
    $data = wp2_weer_request(add_query_arg(array('name' => $plaats, 'count' => 1, 'language' => 'nl', 'format' => 'json'), 'https://geocoding-api.open-meteo.com/v1/search'));
    if (is_wp_error($data)) {
        $location = $data;
    } elseif (empty($data['results'])) {
        $location = new WP_Error('wp2_not_found', 'Deze plaats is niet gevonden. Controleer de plaatsnaam.');
    } else {
        $location = $data['results'][0] ?? null;
        if (!is_array($location) || !isset($location['latitude'], $location['longitude'], $location['name'])
            || !is_numeric($location['latitude']) || !is_numeric($location['longitude'])
            || abs((float) $location['latitude']) > 90 || abs((float) $location['longitude']) > 180
            || !is_string($location['name']) || '' === trim($location['name'])) {
            $location = new WP_Error('wp2_location_data', 'De weerdienst gaf onvolledige locatiegegevens terug.');
        } else {
            $parts = array($location['name']);
            foreach (array('admin1', 'country') as $field) {
                if (!empty($location[$field]) && is_string($location[$field])) {
                    $parts[] = $location[$field];
                }
            }
            $location = array('latitude' => (float) $location['latitude'], 'longitude' => (float) $location['longitude'], 'label' => implode(', ', $parts));
        }
    }
    set_transient($key, $location, is_wp_error($location) ? MINUTE_IN_SECONDS : DAY_IN_SECONDS);
    return $location;
}

/** De weergave bepaalt welke variabelen bij de API worden opgevraagd. */
function wp2_weer_forecast_url($options, $location) {
    $query = array(
        'latitude' => $location['latitude'],
        'longitude' => $location['longitude'],
        'temperature_unit' => $options['eenheid'],
        'wind_speed_unit' => 'kmh',
        'timezone' => 'auto',
    );
    if ('actueel' === $options['weergave']) {
        $query['current'] = 'temperature_2m,apparent_temperature,weather_code,wind_speed_10m';
        $query['forecast_days'] = 1;
    } else {
        $query['daily'] = 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max';
        $query['forecast_days'] = $options['dagen'];
    }
    return add_query_arg($query, 'https://api.open-meteo.com/v1/forecast');
}

function wp2_weer_valid_time($value, $format) {
    if (!is_string($value)) {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
    return $date && $date->format($format) === $value;
}

/** Ontbrekende/null-waarden zijn fouten, nooit verzonnen nulmetingen. */
function wp2_weer_validate_weather($data, $options) {
    $error = new WP_Error('wp2_incomplete', 'De weerdienst gaf onvolledige weergegevens terug. Probeer het later opnieuw.');
    if (!isset($data['timezone']) || !is_string($data['timezone']) || !in_array($data['timezone'], timezone_identifiers_list(), true)) {
        return $error;
    }
    if ('actueel' === $options['weergave']) {
        $current = $data['current'] ?? null;
        if (!is_array($current) || !wp2_weer_valid_time($current['time'] ?? null, 'Y-m-d\TH:i')) {
            return $error;
        }
        foreach (array('temperature_2m', 'apparent_temperature', 'weather_code', 'wind_speed_10m') as $field) {
            if (!isset($current[$field]) || !is_numeric($current[$field]) || !is_finite((float) $current[$field])) {
                return $error;
            }
        }
    } else {
        $daily = $data['daily'] ?? null;
        if (!is_array($daily) || !isset($daily['time']) || !is_array($daily['time']) || count($daily['time']) !== $options['dagen']) {
            return $error;
        }
        foreach ($daily['time'] as $index => $date) {
            if (!wp2_weer_valid_time($date, 'Y-m-d')) {
                return $error;
            }
            foreach (array('weather_code', 'temperature_2m_max', 'temperature_2m_min', 'precipitation_probability_max') as $field) {
                if (!isset($daily[$field]) || !is_array($daily[$field]) || !isset($daily[$field][$index])
                    || !is_numeric($daily[$field][$index]) || !is_finite((float) $daily[$field][$index])) {
                    return $error;
                }
            }
            if ($daily['precipitation_probability_max'][$index] < 0 || $daily['precipitation_probability_max'][$index] > 100
                || $daily['temperature_2m_min'][$index] > $daily['temperature_2m_max'][$index]) {
                return $error;
            }
        }
    }
    return $data;
}

function wp2_weer_get_weather($input) {
    $options = wp2_weer_validate($input);
    if (is_wp_error($options)) {
        return $options;
    }
    $location = wp2_weer_location($options['plaats']);
    if (is_wp_error($location)) {
        return $location;
    }
    $url = wp2_weer_forecast_url($options, $location);
    $key = 'wp2_weer_data_' . md5($url);
    $data = get_transient($key);
    if (false === $data) {
        $data = wp2_weer_request($url);
        if (!is_wp_error($data)) {
            $data = wp2_weer_validate_weather($data, $options);
        }
        set_transient($key, $data, is_wp_error($data) ? MINUTE_IN_SECONDS : 10 * MINUTE_IN_SECONDS);
    }
    if (is_wp_error($data)) {
        return $data;
    }
    return array('location' => $location, 'data' => $data, 'options' => $options);
}
