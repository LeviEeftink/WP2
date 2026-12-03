# Oplevering WP2 Weer

Datum: 3 december 2026. Auteursnaam in de plug-in: Levi Eeftink.

| Eis | Uitwerking |
| --- | --- |
| Installeerbare ZIP | `oplevering/wp2-weer-1.0.0.zip`, één map `wp2-weer` |
| Externe API-call | Open-Meteo Geocoding en Forecast via WordPress HTTP API |
| Instellingen beïnvloeden aanvraag | Plaats, weergave, eenheid en aantal dagen |
| Verschillende API-calls | `current` voor actueel, `daily` voor verwachting |
| Eigen instellingenpagina | Instellingen > WP2 Weer, WordPress Settings API |
| Minimaal drie opties | Vier filters, met validatie en duidelijke labels |
| Shortcodes en attributen | `[weer]`, `[weer_actueel]`, `[weer_verwachting]` |
| Robuuste foutafhandeling | Time-out, HTTP-fouten, limiet, JSON, onbekende plaats en ontbrekende metingen |
| Plug-inmetadata | Naam, auteur, versie, omschrijving, PHP/WP-vereisten en licentie |
| Passende vormgeving | Compact weerblok, leesbare tabel en standaard WordPress-admin; zie ontwerp |
| Git | Afzonderlijke commits per toevoeging op `main`, gepusht naar LeviEeftink/WP2 |

## Verificatie

- PHP-syntax van de plug-in gecontroleerd.
- Plug-in geactiveerd in de bestaande Local-installatie.
- 40 geautomatiseerde controles geslaagd, 0 mislukt (`tests/run.php`).
- Echte API-aanvragen: actueel Nijmegen/Celsius en vijfdaagse verwachting Amsterdam/Fahrenheit.
- Echte HTTP-controles: beheerformulier openen, vier waarden opslaan, ongeldige invoer afwijzen,
  een ongeldige nonce weigeren en anonieme wijzigingen blokkeren.
- Gesimuleerde controles: time-out, serverfout, API-limiet, ongeldige JSON, onbekende plaats,
  ontbrekende gegevens, cache, attributen en veilige HTML-uitvoer.
- Demopagina antwoordt met HTTP 200, drie weerblokken en geen API-foutmelding.
- De definitieve ZIP via de echte WordPress-installer geïnstalleerd en geactiveerd.
  Daarna alle 40 controles opnieuw geslaagd; de geïnstalleerde bestanden zijn gelijk aan de Git-bronnen.
- GitHub-repository staat openbaar en alle commits zijn gepusht; de code is zonder uitnodiging te bekijken.

ZIP SHA-256: `C6BB8EFED4ABB37FB7D12D8D68AA6E73D9658403CEFBF16F24948A4C6DD7911C`.

Omgeving: WordPress 7.1.5, PHP 8.2.29 in Local, standaard Twenty Twenty-Five-thema.
Andere WordPress-/PHP-versies en Multisite zijn niet runtime getest.

**Visuele beperking:** de browserkoppeling was niet beschikbaar. De native browserbediening
werd vervolgens automatisch gestopt omdat de actieve URL niet betrouwbaar vastgesteld
kon worden. Desktop- en mobiele weergave zijn daarom nog niet visueel bevestigd.

## Nog zelf afronden voor de beoordeling

- Neem de demonstratievideo op met je eigen toelichting; gebruik `demonstratie.md`.
- Oefen de code-uitleg en wijzigingen voor het interview.
- Geef de beoordelaar de openbare Git-link en een toegankelijke videolink.

De code is met AI-ondersteuning opgebouwd. De casus beschrijft eisen voor eigen begrip
en verantwoording. Het eindcijfer en het interview zijn niet door deze technische tests vastgesteld.
