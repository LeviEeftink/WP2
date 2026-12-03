# Code-uitleg

## Van shortcode naar weer

1. WordPress laadt `wp2-weer.php`. De metadata maakt de plug-in herkenbaar in het dashboard.
2. `includes/settings.php` registreert het instellingenmenu en de Settings API.
3. Op `init` worden de drie shortcodes geregistreerd in `includes/shortcodes.php`.
4. `wp2_weer_shortcode()` combineert dashboardinstellingen met shortcode-attributen.
5. `wp2_weer_get_weather()` valideert de invoer en zoekt de plaats op.
6. `wp2_weer_location()` vraagt coördinaten op bij de geocoding-API, tenzij ze nog gecachet zijn.
7. `wp2_weer_forecast_url()` bouwt een aanvraag op basis van weergave, eenheid en dagen.
8. `wp2_weer_request()` gebruikt de WordPress HTTP API en verwerkt HTTP-fouten en JSON.
9. `wp2_weer_validate_weather()` controleert dat alle benodigde gegevens bestaan.
10. De shortcode bouwt veilige HTML en **retourneert** die op de juiste plek in de pagina.

## Bestanden

| Bestand | Verantwoordelijkheid |
| --- | --- |
| `wp2-weer.php` | Metadata, bestanden laden, activeren en instellingenlink |
| `includes/settings.php` | Standaardwaarden, validatie, menu en formulier |
| `includes/api.php` | Locatie zoeken, aanvraag samenstellen, HTTP, foutafhandeling, cache |
| `includes/shortcodes.php` | Shortcodes, weerbeschrijvingen en HTML |
| `assets/weer.css` | Afgeschermde, eenvoudige vormgeving |
| `uninstall.php` | Eigen opgeslagen opties en databasetransients opruimen |
| `readme.txt` | Installatie, gebruik, externe dienst en versiegeschiedenis |

## De vier filters

De opgeslagen optie heet `wp2_weer_options`. Deze bevat één array met `plaats`,
`weergave`, `eenheid` en `dagen`. `wp2_weer_defaults()` geeft de beginwaarden.
`register_setting()` koppelt de optie aan een validatiefunctie.
`add_settings_section()` en `add_settings_field()` maken het formulier aan.

`wp2_weer_validate()` gebruikt dezelfde regels voor het dashboard en shortcodes.
Onbekende eenheden en weergaven worden geweigerd. Dagen moeten een geheel getal van
1 tot 7 zijn. De plaats wordt opgeschoond en moet 2-120 bytes lang zijn.
Een ongeldig dashboardformulier bewaart de eerdere waarden en toont een melding.
Een ongeldige shortcode toont een melding op de pagina.

De eerste match van de geocoding-API wordt gebruikt. Daarom toont de plug-in ook
regio en land. Een uitgebreidere locatiekiezer is bewust geen onderdeel van deze versie.

## Verschillende API-calls

Voor actueel weer bevat de query `current=temperature_2m,apparent_temperature,weather_code,wind_speed_10m`.
Voor de verwachting bevat die `daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max`.
De tweede aanvraag bevat bovendien het gekozen `forecast_days`. Beide gebruiken
de gekozen `temperature_unit` en de coördinaten van de gekozen plaats.

`add_query_arg()` encodeert de waarden in de URL. De gebruiker mag geen API-host
instellen. Alleen twee vaste Open-Meteo-hosts via HTTPS worden toegelaten.

## Beveiliging

- `ABSPATH` voorkomt dat een PHP-bestand buiten WordPress wordt uitgevoerd.
- `manage_options` beperkt het instellingenmenu tot bevoegde beheerders.
- `settings_fields()` maakt een nonce; `options.php` controleert nonce en rechten.
- `sanitize_text_field()` ruimt de plaatsnaam op; waardenlijsten en getalgrenzen valideren de filters.
- `esc_html()`, `esc_attr()` en `esc_url()` beschermen de HTML-uitvoer in de juiste context.
- `wp_safe_remote_get()` gebruikt de WordPress HTTP-laag. SSL-controle blijft aan; redirects zijn uitgeschakeld.
- Er is geen eigen SQL voor het opslaan. Alleen bij opruimen wordt een voorbereide, begrensde query gebruikt.

Een nonce is geen vervanging voor toegangscontrole: de twee controles hebben verschillende doelen.

## Fouten en cache

Elke aanvraag heeft maximaal 8 seconden en een antwoordlimiet van 256 KiB.
Netwerkfouten, status 429, andere HTTP-statussen, ongeldige JSON en ontbrekende
gegevens krijgen een leesbare `WP_Error`. Interne serverdetails worden niet getoond.
Een echte temperatuur van nul is geldig; `null` of een ontbrekende temperatuur niet.

Locaties worden 24 uur bewaard, weerdata 10 minuten en fouten 1 minuut.
De cachesleutel bevat een hash van de plaats of de volledige aanvraag-URL.
Een andere plaats, weergave, eenheid of aantal dagen krijgt dus de juiste eigen cache.
De hash dient voor een compacte sleutel, niet voor het beveiligen van persoonsgegevens.

Deactiveren behoudt instellingen. De plug-in verwijderen wist de optie en eigen
databasetransients. In een externe objectcache verlopen gegevens na hun TTL.
De plug-in is getest op single-site, niet als netwerkplug-in voor Multisite.

## Zelf kunnen toelichten

Dit project is met AI-ondersteuning gemaakt. De opdracht vraagt dat je de code zelf
begrijpt, kunt aanpassen en je werkwijze kunt verantwoorden. Deze uitleg is daarvoor
een hulpmiddel; zij vervangt het zelf oefenen en de beoordeling niet.

Oefen bijvoorbeeld met deze wijzigingen:

1. Verander de standaardplaats en leg uit waarom bestaande opgeslagen opties blijven bestaan.
2. Voeg een nieuwe weermeting toe aan zowel de API-aanvraag, validatie als HTML.
3. Verander de cacheduur en leg uit wat dat betekent voor actualiteit en API-belasting.
4. Leg het verschil uit tussen sanitizen, valideren en escapen.
5. Laat zien waarom `[weer]` de instellingen volgt en een shortcode met attributen daarvan afwijkt.
