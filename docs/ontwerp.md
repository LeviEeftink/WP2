# Eenvoudig ontwerp

De bezoeker wil het weer voor een plaats lezen. De beheerder wil de filters wijzigen
zonder code te bewerken. Daarom blijven het standaard WordPress-menu en -formulier behouden.

## Instellingenpagina

```text
WP2 Weer
Locatie en weergegevens
Plaats                 [ Nijmegen                     ]
Weergave               [ Actueel / Verwachting         ]
Temperatuureenheid      [ Celsius / Fahrenheit         ]
Aantal dagen           [ 3 ]  (1-7, alleen verwachting)
[ Instellingen opslaan ]

Shortcodes + voorbeelden
Informatie over de externe dienst
```

## Weerblok

```text
Actueel weer
Plaats, regio, land

Temperatuur + eenheid
Weerbeschrijving
Gevoelstemperatuur       Wind
Meetmoment en tijdzone
Bronvermelding
```

De verwachting gebruikt een tabel met datum, weer, minimum, maximum en neerslagkans.
Op kleine schermen kan alleen de tabel horizontaal schuiven. De container kan via
het toetsenbord focus krijgen. Tabelkoppen, een caption en unieke sectietitels
geven betekenis aan de inhoud voor hulpsoftware.

De CSS gebruikt het lettertype van het thema, donkere tekst, een witte achtergrond,
een dunne rand en normale witruimte. Links zijn onderstreept. Er zijn geen animaties,
decoratieve afbeeldingen, gradients of extra lettertypen. De foutweergave benoemt
de oorzaak in tekst en gebruikt daarnaast een rode rand.

Alle CSS-selectoren beginnen met `wp2-weer`. De rest van het thema wordt niet aangepast.
Het kleine stylesheet wordt op de voorkant geladen, zodat shortcodes ook in widgets
en templates hun stijl behouden. Er is geen JavaScript nodig.
