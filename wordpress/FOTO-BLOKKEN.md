# Foto's en het ronde pauzeknopje (plugin 3.3.0)

## Blok Tekst met foto

In de editor staat onder **Flipwork** het blok *Tekst met foto*, in twee varianten:

- **Foto en tekst**: foto links, tekst rechts.
- **Tekst en foto**: tekst links, foto rechts.

Je wisselt later met de schakelaar *Foto rechts* in de zijbalk, of via *Transformeren* in de blokwerkbalk. Op mobiel staat de foto altijd boven de tekst.

Velden in de zijbalk: foto (met beschrijving voor schermlezers), vorm van de foto (liggend, breed, vierkant, staand), label boven de kop, kop (woorden tussen `*sterretjes*` worden grijs), tekst (een lege regel is een nieuwe alinea), en een knop met link. Laat de knop leeg voor geen knop. Onder *Opmaak* staan, zoals bij elk Flipwork-blok, de achtergrond, wie de sectie ziet, het anker en de ruimte boven en onder.

## Nieuwe foto's

Vier foto's staan in de plugin als WebP, in twee maten (1400 en 800 pixels breed, samen ongeveer 300 KB). De browser kiest zelf de kleinste die scherp genoeg is.

| Bestand | Waar | Beschrijving (alt-tekst) |
|---|---|---|
| `kandidaat-telefoon.webp` | Homepage, blok voor werkzoekenden | Een jonge man in een geruit overhemd kijkt lachend naar zijn telefoon |
| `werkgever-handdruk.webp` | Homepage, blok voor werkgevers | Een werkgever en een nieuwe collega geven elkaar een hand in een licht kantoor |
| `kennismaking-gesprek.webp` | Over ons (standaardfoto van het blok) | Een kandidaat geeft lachend een hand aan twee mensen van een bedrijf tijdens een kennismakingsgesprek |
| `kandidaat-telefoon-stad.webp` | Landingspagina (nieuwe sites) | Een vrouw leest 's avonds in een winkelstraat een bericht op haar telefoon |

**Bij de update naar 3.3.0** zet de plugin één keer de twee fotoblokken op de bestaande homepage: het blok voor werkzoekenden na *Voorbeeldprofielen*, het blok voor werkgevers na *Snel kandidaten zoeken*. Ontbreekt zo'n blok, dan komt de foto vóór *Veelgestelde vragen*. Staat er al een blok *Tekst met foto* op de homepage, dan verandert er niets. De vorige versie van de homepage blijft bewaard als revisie, en je kunt de blokken gewoon verplaatsen of verwijderen.

Op *Over ons* krijgt het blok de nieuwe standaardfoto, tenzij je daar zelf al een foto had gekozen. De landingspagina krijgt het extra fotoblok alleen als die pagina nog niet bestaat; voeg het anders zelf toe.

## Rond pauzeknopje

De lopende band en *Zo werkt het* hebben nu een klein rond knopje: een pauze-icoon zolang het beweegt, en een play-icoon als het stilstaat.

- Schermlezers horen "Pauzeer de lopende band" of "Speel de lopende band af" (en bij *Zo werkt het*: "... de animatie ..."). Met de muis zie je dezelfde tekst als tooltip.
- Het knopje werkt met Tab en Enter of spatie, en heeft de gewone focusrand.
- Bij "minder beweging" beweegt er niets en is het knopje er niet.
