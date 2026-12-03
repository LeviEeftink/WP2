=== WP2 Weer ===
Contributors: levieeftink
Tags: weather, shortcode, open-meteo
Requires at least: 6.4
Tested up to: 7.1.5
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Actueel weer en verwachtingen met vier instellingen en drie shortcodes.

== Description ==

Een compacte plug-in voor WordPress Custom 2. Het dashboard gebruikt de WordPress
Settings API. De website toont eenvoudige weerblokken die bij het thema aansluiten.

Instellingen: plaats, weergave (actueel/verwachting), eenheid (Celsius/Fahrenheit)
en aantal dagen (1-7, inclusief vandaag). Geen API-sleutel nodig voor het
niet-commerciële schoolproject. Geen JavaScript, trackers of externe lettertypen.

== Installation ==

1. Ga naar Plug-ins > Nieuwe plug-in > Plug-in uploaden.
2. Selecteer wp2-weer-1.0.0.zip, installeer en activeer.
3. Open Instellingen > WP2 Weer en sla de gewenste instellingen op.
4. Voeg [weer] toe in een shortcodeblok op een pagina of in een bericht.

== Shortcodes ==

[weer]
[weer plaats="Amsterdam" weergave="verwachting" dagen="5" eenheid="celsius"]
[weer_actueel plaats="Rotterdam" eenheid="fahrenheit"]
[weer_verwachting plaats="Nijmegen" dagen="3"]

Attributen overschrijven de dashboardinstellingen voor die shortcode. De specifieke
shortcodes bepalen altijd hun eigen weergave. Meerdere instanties zijn toegestaan.

== External services ==

Deze plug-in gebruikt Open-Meteo. Bij het renderen van een shortcode worden vanuit
de WordPress-server een plaatsnaam en vervolgens de gevonden coördinaten verstuurd.
De weeraanvraag bevat ook de eenheid, weervariabelen en het aantal dagen.
Er wordt geen locatie van de bezoeker verzameld en er is geen tracking.

Geocoding: https://geocoding-api.open-meteo.com/v1/search
Weer: https://api.open-meteo.com/v1/forecast
Documentatie: https://open-meteo.com/en/docs
Locatie-documentatie: https://open-meteo.com/en/docs/geocoding-api
Voorwaarden: https://open-meteo.com/en/terms
Privacy: https://open-meteo.com/en/privacy
Weerdata: CC BY 4.0, met zichtbare bronvermelding bij de gegevens.
De gratis endpoint is bedoeld voor niet-commercieel gebruik; controleer de
voorwaarden voordat je deze schoolplug-in voor een commerciële site gebruikt.

Locaties worden 24 uur gecachet, weergegevens 10 minuten en fouten 1 minuut.
Bij meerdere locaties met dezelfde naam kiest de plug-in de eerste match. De
gevonden plaats, regio en het land worden zichtbaar vermeld.

== Frequently Asked Questions ==

= Wat gebeurt er bij een API-storing? =
Er verschijnt een leesbare melding. Er worden geen verzonnen metingen getoond.
Controleer de internetverbinding en probeer het na een minuut opnieuw.

= Verwijdert deactiveren mijn instellingen? =
Nee. Verwijderen via WordPress wist de eigen opties en databasetransients.
Een externe objectcache laat de eigen cachegegevens verlopen volgens hun TTL.
De plug-in is getest op een gewone single-site-installatie, niet op Multisite.

== Changelog ==

= 1.0.0 =
* Eerste versie met Settings API, Open-Meteo, shortcodes, validatie en caching.
