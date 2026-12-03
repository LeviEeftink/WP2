<?php
defined('ABSPATH') || exit;

add_action('init', 'wp2_weer_register_shortcodes');
function wp2_weer_register_shortcodes() {
    foreach (array('weer', 'weer_actueel', 'weer_verwachting') as $tag) {
        add_shortcode($tag, 'wp2_weer_shortcode');
    }
}

// Een klein, afgeschermd stylesheet. Geen JavaScript of externe lettertypen.
add_action('wp_enqueue_scripts', 'wp2_weer_styles');
function wp2_weer_styles() {
    wp_enqueue_style('wp2-weer', plugins_url('assets/weer.css', WP2_WEER_FILE), array(), WP2_WEER_VERSION);
}

function wp2_weer_description($code) {
    $codes = array(
        0 => 'Onbewolkt', 1 => 'Overwegend helder', 2 => 'Halfbewolkt', 3 => 'Bewolkt',
        45 => 'Mist', 48 => 'Rijpmist', 51 => 'Lichte motregen', 53 => 'Motregen', 55 => 'Dichte motregen',
        56 => 'Lichte aanvriezende motregen', 57 => 'Aanvriezende motregen',
        61 => 'Lichte regen', 63 => 'Regen', 65 => 'Zware regen', 66 => 'Lichte ijzel', 67 => 'Zware ijzel',
        71 => 'Lichte sneeuw', 73 => 'Sneeuw', 75 => 'Zware sneeuw', 77 => 'Sneeuwkorrels',
        80 => 'Lichte regenbuien', 81 => 'Regenbuien', 82 => 'Zware regenbuien',
        85 => 'Lichte sneeuwbuien', 86 => 'Zware sneeuwbuien',
        95 => 'Onweer', 96 => 'Onweer met lichte hagel', 99 => 'Onweer met zware hagel',
    );
    return $codes[(int) $code] ?? 'Weertype onbekend';
}

function wp2_weer_temperature($value, $unit) {
    return number_format_i18n((float) $value, 1) . ('fahrenheit' === $unit ? ' °F' : ' °C');
}

function wp2_weer_shortcode($atts = array(), $content = null, $tag = 'weer') {
    $options = shortcode_atts(wp2_weer_options(), $atts, $tag);
    if ('weer_actueel' === $tag) {
        $options['weergave'] = 'actueel';
    } elseif ('weer_verwachting' === $tag) {
        $options['weergave'] = 'verwachting';
    }
    $result = wp2_weer_get_weather($options);
    if (is_wp_error($result)) {
        return '<div class="wp2-weer wp2-weer--error" role="status"><p><strong>Weer niet beschikbaar</strong></p><p>' . esc_html($result->get_error_message()) . '</p></div>';
    }
    $options = $result['options'];
    $data = $result['data'];
    $unit = $options['eenheid'];
    $title_id = wp_unique_id('wp2-weer-title-');
    $title = 'actueel' === $options['weergave'] ? 'Actueel weer' : 'Weersverwachting';
    ob_start();
    ?>
    <section class="wp2-weer" aria-labelledby="<?php echo esc_attr($title_id); ?>">
        <h2 id="<?php echo esc_attr($title_id); ?>" class="wp2-weer__title"><?php echo esc_html($title); ?></h2>
        <p class="wp2-weer__location"><?php echo esc_html($result['location']['label']); ?></p>
        <?php if ('actueel' === $options['weergave']) :
            $current = $data['current'];
            $local_time = new DateTimeImmutable($current['time'], new DateTimeZone($data['timezone']));
            ?>
            <p class="wp2-weer__temperature"><?php echo esc_html(wp2_weer_temperature($current['temperature_2m'], $unit)); ?></p>
            <p><?php echo esc_html(wp2_weer_description($current['weather_code'])); ?></p>
            <dl class="wp2-weer__details">
                <div><dt>Gevoelstemperatuur</dt><dd><?php echo esc_html(wp2_weer_temperature($current['apparent_temperature'], $unit)); ?></dd></div>
                <div><dt>Wind</dt><dd><?php echo esc_html(number_format_i18n((float) $current['wind_speed_10m'], 1)); ?> km/u</dd></div>
            </dl>
            <p class="wp2-weer__note">Meetmoment: <time datetime="<?php echo esc_attr($local_time->format(DATE_ATOM)); ?>"><?php echo esc_html($local_time->format('d-m-Y H:i')); ?></time> (<?php echo esc_html($data['timezone']); ?>).</p>
        <?php else : ?>
            <div class="wp2-weer__table-wrap" role="region" aria-label="Weersverwachting per dag" tabindex="0">
                <table class="wp2-weer__table">
                    <caption>Verwachting voor <?php echo esc_html($options['dagen']); ?> <?php echo 1 === $options['dagen'] ? 'dag' : 'dagen'; ?>, inclusief vandaag</caption>
                    <thead><tr><th scope="col">Datum</th><th scope="col">Weer</th><th scope="col">Min.</th><th scope="col">Max.</th><th scope="col">Neerslagkans</th></tr></thead>
                    <tbody>
                    <?php foreach ($data['daily']['time'] as $index => $date) : ?>
                        <tr>
                            <th scope="row"><time datetime="<?php echo esc_attr($date); ?>"><?php echo esc_html(substr($date, 8, 2) . '-' . substr($date, 5, 2)); ?></time></th>
                            <td><?php echo esc_html(wp2_weer_description($data['daily']['weather_code'][$index])); ?></td>
                            <td><?php echo esc_html(wp2_weer_temperature($data['daily']['temperature_2m_min'][$index], $unit)); ?></td>
                            <td><?php echo esc_html(wp2_weer_temperature($data['daily']['temperature_2m_max'][$index], $unit)); ?></td>
                            <td><?php echo esc_html(number_format_i18n((float) $data['daily']['precipitation_probability_max'][$index], 0)); ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="wp2-weer__note">Lokale dagen in <?php echo esc_html($data['timezone']); ?>.</p>
        <?php endif; ?>
        <p class="wp2-weer__note">Weergegevens: <a href="https://open-meteo.com/">Open-Meteo</a> (CC BY 4.0). Maximaal 10 minuten in de cache.</p>
    </section>
    <?php
    return ob_get_clean();
}
