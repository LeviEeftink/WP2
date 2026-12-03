<?php
defined('ABSPATH') || exit;

function wp2_weer_defaults() {
    return array('plaats' => 'Nijmegen', 'weergave' => 'actueel', 'eenheid' => 'celsius', 'dagen' => 3);
}

/** Dezelfde validatie geldt voor dashboardinstellingen en shortcode-attributen. */
function wp2_weer_validate($input) {
    if (!is_array($input)) {
        return new WP_Error('wp2_input', 'De instellingen hebben een ongeldig formaat.');
    }
    $values = wp_parse_args($input, wp2_weer_defaults());
    foreach (wp2_weer_defaults() as $key => $unused) {
        if (!is_scalar($values[$key])) {
            return new WP_Error('wp2_input', 'Gebruik één waarde per instelling.');
        }
    }
    $plaats = trim(sanitize_text_field((string) $values['plaats']));
    if (strlen($plaats) < 2 || strlen($plaats) > 120) {
        return new WP_Error('wp2_plaats', 'Vul een plaatsnaam in van 2 tot 120 tekens.');
    }
    if (!in_array($values['weergave'], array('actueel', 'verwachting'), true)) {
        return new WP_Error('wp2_weergave', 'Kies actueel of verwachting als weergave.');
    }
    if (!in_array($values['eenheid'], array('celsius', 'fahrenheit'), true)) {
        return new WP_Error('wp2_eenheid', 'Kies celsius of fahrenheit als eenheid.');
    }
    $dagen = filter_var($values['dagen'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 7)));
    if (false === $dagen) {
        return new WP_Error('wp2_dagen', 'Het aantal dagen moet een geheel getal van 1 tot 7 zijn.');
    }
    return array('plaats' => $plaats, 'weergave' => $values['weergave'], 'eenheid' => $values['eenheid'], 'dagen' => $dagen);
}

function wp2_weer_options() {
    $options = wp2_weer_validate(get_option('wp2_weer_options', wp2_weer_defaults()));
    return is_wp_error($options) ? wp2_weer_defaults() : $options;
}

function wp2_weer_sanitize_settings($input) {
    $options = wp2_weer_validate($input);
    if (is_wp_error($options)) {
        add_settings_error('wp2_weer_options', $options->get_error_code(), $options->get_error_message());
        return wp2_weer_options();
    }
    return $options;
}

add_action('admin_menu', 'wp2_weer_admin_menu');
function wp2_weer_admin_menu() {
    add_options_page('WP2 Weer', 'WP2 Weer', 'manage_options', 'wp2-weer', 'wp2_weer_settings_page');
}

add_action('admin_init', 'wp2_weer_register_settings');
function wp2_weer_register_settings() {
    register_setting('wp2_weer_group', 'wp2_weer_options', array(
        'type' => 'array',
        'sanitize_callback' => 'wp2_weer_sanitize_settings',
        'default' => wp2_weer_defaults(),
    ));
    add_settings_section('wp2_weer_data', 'Locatie en weergegevens', 'wp2_weer_section_intro', 'wp2-weer');
    $fields = array('plaats' => 'Plaats', 'weergave' => 'Weergave', 'eenheid' => 'Temperatuureenheid', 'dagen' => 'Aantal dagen');
    foreach ($fields as $key => $label) {
        add_settings_field($key, $label, 'wp2_weer_field', 'wp2-weer', 'wp2_weer_data', array('label_for' => 'wp2-' . $key, 'key' => $key));
    }
}

function wp2_weer_section_intro() {
    echo '<p>Deze standaardwaarden gelden voor <code>[weer]</code>. Met shortcode-attributen kun je ze per pagina overschrijven.</p>';
}

function wp2_weer_field($args) {
    $options = wp2_weer_options();
    $key = $args['key'];
    $name = 'wp2_weer_options[' . $key . ']';
    $choices = array(
        'weergave' => array('actueel' => 'Actueel weer', 'verwachting' => 'Meerdaagse verwachting'),
        'eenheid' => array('celsius' => 'Celsius (°C)', 'fahrenheit' => 'Fahrenheit (°F)'),
    );
    if (isset($choices[$key])) {
        echo '<select id="' . esc_attr('wp2-' . $key) . '" name="' . esc_attr($name) . '">';
        foreach ($choices[$key] as $value => $label) {
            echo '<option value="' . esc_attr($value) . '" ' . selected($options[$key], $value, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
    } elseif ('dagen' === $key) {
        echo '<input id="wp2-dagen" name="' . esc_attr($name) . '" type="number" min="1" max="7" step="1" required value="' . esc_attr($options[$key]) . '" aria-describedby="wp2-dagen-help">';
        echo '<p id="wp2-dagen-help" class="description">1 tot 7 dagen, inclusief vandaag. Alleen van toepassing op de verwachting.</p>';
    } else {
        echo '<input id="wp2-plaats" class="regular-text" name="' . esc_attr($name) . '" type="text" minlength="2" maxlength="120" required value="' . esc_attr($options[$key]) . '" aria-describedby="wp2-plaats-help">';
        echo '<p id="wp2-plaats-help" class="description">Bijvoorbeeld Nijmegen. Bij meerdere resultaten wordt de eerste locatie gebruikt; de gevonden regio staat bij het weer.</p>';
    }
}

function wp2_weer_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <div class="wrap">
        <h1>WP2 Weer</h1>
        <p>Toon het weer op een pagina of in een bericht. Een API-sleutel is niet nodig voor dit niet-commerciële schoolproject.</p>
        <?php settings_errors('wp2_weer_options'); ?>
        <form action="options.php" method="post">
            <?php
            // WordPress voegt de nonce toe en controleert manage_options bij opslaan.
            settings_fields('wp2_weer_group');
            do_settings_sections('wp2-weer');
            submit_button('Instellingen opslaan');
            ?>
        </form>
        <h2>Shortcodes</h2>
        <p>Plaats een shortcodeblok in de WordPress-editor en gebruik bijvoorbeeld:</p>
        <ul>
            <li><code>[weer]</code> — de opgeslagen instellingen.</li>
            <li><code>[weer plaats="Amsterdam" weergave="verwachting" dagen="5" eenheid="celsius"]</code></li>
            <li><code>[weer_actueel plaats="Rotterdam" eenheid="fahrenheit"]</code></li>
            <li><code>[weer_verwachting plaats="Nijmegen" dagen="3"]</code></li>
        </ul>
        <p>Meerdere shortcodes kunnen samen op één pagina staan. De twee specifieke shortcodes bepalen altijd hun eigen weergave.</p>
        <h2>Externe dienst</h2>
        <p>Deze plug-in stuurt de ingestelde plaats naar Open-Meteo Geocoding en de gevonden coördinaten naar Open-Meteo Forecast.
        Dit gebeurt vanaf de server bij het tonen van een shortcode. Er wordt geen bezoekerslocatie opgevraagd.</p>
        <p>Weergegevens worden 10 minuten bewaard, locaties 24 uur en tijdelijke fouten 1 minuut.
        Nieuwe instellingen gebruiken direct een andere cache.</p>
        <p><a href="https://open-meteo.com/en/docs">API-documentatie</a> ·
        <a href="https://open-meteo.com/en/terms">Gebruiksvoorwaarden</a> ·
        <a href="https://open-meteo.com/en/privacy">Privacy Open-Meteo</a></p>
    </div>
    <?php
}
