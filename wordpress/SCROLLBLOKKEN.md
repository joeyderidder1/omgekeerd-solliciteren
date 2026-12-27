# Blokken met scrolleffecten (plugin 4.6.0)

Vier blokken uit het ontwerp van homepage versie 11. Ze gebruiken de huisstijl van de site: dezelfde koppen, kleurvlakken, kaarten en knoppen als de andere homepage-blokken. Je vindt ze in de blokeditor onder **Flipwork**.

| Blok | Wat het doet | Standaard achtergrond | Anker |
| --- | --- | --- | --- |
| Homepage: zo draait het om (scrollen) | Blijft staan terwijl je scrolt. Een vacature draait om naar een anoniem profiel, drie aanbiedingen komen binnen (elk met het label *Aanbod van werkgever* en onderaan het profiel een teller *3 aanbiedingen van werkgevers*), en na ja gaan de balken over naam, contact en cv open. De stappen links zijn knoppen die naar dat moment scrollen. | Donker | `zo-werkt-het` |
| Homepage: voor elk vak (scrollen) | Twee rijen grote beroepen met foto's ertussen, die bij het scrollen tegen elkaar in schuiven. | Standaard | geen |
| Homepage: je naam blijft van jou (scrollen) | Kop en blokkeerlijst links, rechts grote regels ("Je leeftijd", ...) die één voor één worden doorgestreept. | Donker | `privacy` |
| Homepage: prijzen als liniaal (scrollen) | De prijzen als balken op een liniaal van 0 tot 25% van het jaarsalaris. Het bedrag per contact komt uit de instellingen van Flipwork. | Zacht blok | `prijzen` |

## Gebruiken

1. Open de homepage in de editor en voeg een blok toe met **+** (zoek op "scrollen").
2. Vervang je het oude blok (bijvoorbeeld *Homepage: zo werkt het*), verwijder dat dan, want beide gebruiken hetzelfde anker. Of geef een van de twee een ander anker onder **Opmaak**.
3. Alle teksten, regels, aanbiedingen en foto's pas je rechts aan in de instellingen van het blok.

## Goed om te weten

- In de editor zie je de eindstand. Het afspelen zie je pas op de site, als je scrolt.
- Wie op zijn apparaat "minder beweging" heeft aangezet, ziet alles stil in de eindstand. Dan zijn ook alle stappen meteen te lezen.
- Het blok *Voor elk vak*: per regel een woord, `*woord*` voor de omlijnde letter, `[foto1]` tot `[foto4]` voor een foto, of een regel die begint met `€` voor een geel salarislabel.
- De code staat in `includes/blokken/scrollen.php`, de stijl onderaan `assets/css/home.css` en de beweging onder punt 13 in `assets/js/home.js`.
