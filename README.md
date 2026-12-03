# WP2

WordPress Custom 2: **WP2 Weer**, een kleine WordPress-plug-in van Levi Eeftink.
Toont actueel weer of een meerdaagse verwachting via Open-Meteo.

## Project

- Plug-in: `app/public/wp-content/plugins/wp2-weer/`
- Lokale website: <http://wp2.local>
- Instellingen: **Instellingen > WP2 Weer**
- Repository: <https://github.com/LeviEeftink/WP2>

Alleen de eigen plug-in, documentatie en hulpmiddelen staan in Git.
WordPress, lokale configuratie, database, logbestanden en wachtwoorden worden niet meegestuurd.

## Functies

- Installeerbare ZIP met volledige plug-inmetadata.
- WordPress Settings API: plaats, weergave, temperatuureenheid en aantal dagen.
- Verschillende API-aanvragen voor actueel weer en verwachting.
- Shortcodes met attributen, ook meerdere op één pagina.
- Validatie, veilige uitvoer, caching en foutafhandeling.
- Eenvoudige, leesbare weergave die aansluit bij het actieve thema.

## Installeren en gebruiken

Download [`oplevering/wp2-weer-1.0.0.zip`](oplevering/wp2-weer-1.0.0.zip).
Ga in WordPress naar **Plug-ins > Nieuwe plug-in > Plug-in uploaden**, kies de ZIP,
installeer en activeer. Open daarna **Instellingen > WP2 Weer**.

| Filter in WP-admin | Invloed |
| --- | --- |
| Plaats | Bepaalt de geocoding-aanvraag en de coördinaten voor het weer |
| Weergave | Vraagt actuele metingen of dagelijkse verwachtingen op |
| Temperatuureenheid | Stuurt `celsius` of `fahrenheit` naar de API |
| Aantal dagen | Vraagt 1-7 dagen op bij de verwachting, inclusief vandaag |

Voeg een **Shortcode**-blok toe in een pagina:

```text
[weer]
[weer plaats="Amsterdam" weergave="verwachting" dagen="5" eenheid="celsius"]
[weer_actueel plaats="Rotterdam" eenheid="fahrenheit"]
[weer_verwachting plaats="Nijmegen" dagen="3"]
```

`[weer]` volgt het dashboard. Attributen overschrijven de instellingen per blok.
De specifieke shortcodes kiezen altijd hun eigen weergave. Je kunt meerdere blokken
op dezelfde pagina plaatsen. Lokale demo: <http://wp2.local/weer-demo/>.

## Ontwikkelen en testen

Start de WP2-site in Local. De PowerShell-helper zoekt automatisch de PHP-versie en
databasepoort van deze projectmap op. Hij wijzigt geen Local-configuratie.

```powershell
./tools/wp.ps1 -WpArgs @('plugin', 'activate', 'wp2-weer')
./tools/wp.ps1 -WpArgs @('eval-file', 'tools/create-demo.php')
./tools/wp.ps1 -WpArgs @('eval-file', 'tests/run.php')
./tools/build.ps1
```

De tests gebruiken echte WordPress-functies. Storingen worden gecontroleerd met
HTTP-fixtures; aparte controles doen echte API-aanvragen en echte HTTP-verzoeken
naar het instellingenformulier. Voer ze uit op een lokale ontwikkelsite: instellingen
worden tijdens de test kort gewijzigd en daarna hersteld.

## Oplevering

- [Eisen en verificatie](docs/oplevering.md)
- [Code-uitleg voor het interview](docs/code-uitleg.md)
- [Demonstratiescript](docs/demonstratie.md)
- [Eenvoudig ontwerp](docs/ontwerp.md)

Bronnen voor de implementatie: [Open-Meteo Forecast](https://open-meteo.com/en/docs),
[Open-Meteo Geocoding](https://open-meteo.com/en/docs/geocoding-api) en de
[WordPress Settings API](https://developer.wordpress.org/plugins/settings/settings-api/).
De gratis Open-Meteo-dienst is gebruikt voor dit niet-commerciële schoolproject.
Zie `readme.txt` in de plug-in voor de externe dienst, gegevensstromen en voorwaarden.

Dit project wordt met AI-ondersteuning opgebouwd. Bestudeer en pas de code zelf aan
zodat je de werking tijdens het interview kunt uitleggen. De demonstratievideo en
toegang voor de beoordelaar horen ook bij de uiteindelijke oplevering.
