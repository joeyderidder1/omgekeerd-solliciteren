# UI-details, typografie, design-hacks en design-wetten (plugin 2.5.0 en 3.4.0, thema 2.2.0)

Twee lijstjes met tips ("20 UI tips" en "10 typography hacks"), per punt beoordeeld voor Flipwork. Veel tips komen uit apps voor iPhone en Android. Op een WordPress-site werkt een deel daarvan niet, of het levert te weinig op. **Ja** = gebouwd, **deels** = de webversie of een kleinere versie gebouwd, **nee** = bewust niet gedaan.

Alles werkt ook zonder JavaScript en in oudere browsers: die krijgen de site zoals hij was. Wie op zijn telefoon of computer "minder beweging" aan heeft, krijgt geen animaties en overgangen. De bestaande knoppen (ook de CTA-knop) en de bewerkbaarheid van de blokken in de editor zijn niet veranderd.

## 20 UI-tips

| # | Tip | Oordeel | Wat het nu doet |
|---|-----|---------|-----------------|
| 1 | Skeleton loaders | Ja | Bij *Kandidaten zoeken* verschijnen grijze kaarten in de vorm van de resultaten als laden langer dan 0,2 seconde duurt. Ze glanzen zacht, behalve bij "minder beweging". |
| 2 | Optimistic updates | Ja | *Bewaren* (het bladwijzertje) wisselt meteen, en de server volgt op de achtergrond. Lukt het niet, dan springt de knop terug met een melding. Bij de beste matches op de homepage gaat *Bewaren* en *Niet nu* meteen door naar de volgende kaart. |
| 3 | Command menu | Deels | **Ctrl K** (Mac: **⌘K**) opent *Snel naar*: typ en spring naar elke pagina uit je menu. Werkgevers kunnen er meteen kandidaten mee zoeken. Alleen voor ingelogde gebruikers, want bezoekers hebben maar een paar links. |
| 4 | Shortcut hints | Ja | De sneltoetsen staan erbij, alleen als je een muis en toetsenbord hebt: *Snel naar… Ctrl K* in het accountmenu, **/** in het zoekveld (springt naar zoeken) en **Ctrl Z** in de melding na het weghalen. Een Mac ziet ⌘. |
| 5 | Undo toasts | Ja | Na *Niet meer bewaard*, *Niet nu*, en na het weghalen van een werkervaring, project, resultaat of naam op de blokkeerlijst verschijnt een melding met **Ongedaan maken** (ook met Ctrl Z). Met de muis erop blijft de melding staan. |
| 6 | Stale-while-revalidate | Deels | Bij zoeken staat een zoekopdracht die je eerder deed (een filter aan en weer uit, terug naar pagina 1) meteen in beeld. Op de achtergrond komt de verse versie, die alleen neergezet wordt als er iets veranderd is. Pagina's met persoonlijke gegevens bewaren we niet. |
| 7 | Pre-rendering | Deels | Vanaf WordPress 6.8: voor bezoekers bouwt de browser de volgende pagina alvast als je met de muis op een link blijft staan, dus een klik opent meteen. Voor ingelogde gebruikers blijft het bij de veilige standaard van WordPress. Kandidaatprofielen worden nooit vooraf geladen, en een vooraf geladen pagina telt nooit als *bekeken*. |
| 8 | BlurHash placeholders | Deels | Echte BlurHash moet bij elke upload een code berekenen, en dat is te veel voor een paar foto's. Foto's tonen nu een zacht kleurvlak in de kleuren van de site en komen wazig-naar-scherp in beeld als ze geladen zijn. |
| 9 | View transitions | Ja | Tussen pagina's gaat een zachte overgang terwijl de kop blijft staan (Chrome, Edge, Safari 18.2+). Nieuwe zoekresultaten schuiven ook rustig in beeld. Andere browsers wisselen gewoon direct. |
| 10 | Swipe-to-dismiss sheets | Ja | Op de telefoon staan pop-ups (zoals *Aanbod sturen*) als een blad onderaan, met een greepje bovenin. Veeg naar beneden en het blad gaat dicht. Laat je te vroeg los, dan veert het terug. |
| 11 | Interruptible animations | Ja | Het accountmenu, de uitklapmenu's, het mobiele menu en de pop-ups openen en sluiten met overgangen in plaats van vaste animaties. Klik je halverwege nog eens, dan draait de beweging vloeiend om. |
| 12 | Predictive back | Deels | Waar de browser het kent (Chrome op Android), sluit de terug-veeg eerst een open menu of pop-up in plaats van de pagina te verlaten. Daarvoor gebruiken we CloseWatcher. Op een computer doet Escape hetzelfde. |
| 13 | Hit slop | Ja | Kleine knoppen (bewaren, sluiten, × op de blokkeerlijst, weghalen) hebben een groter onzichtbaar tikvlak. Op touchscreens zijn links in filters, de voet en kruimelpaden minstens 48 pixels hoog. |
| 14 | Safe area insets | Ja | Het thema zet `viewport-fit=cover`. De kop, het mobiele menu, de voet, pop-ups en meldingen blijven weg van de notch, de afgeronde hoeken en de thuisbalk. |
| 15 | One-time code autofill | Nee | Flipwork gebruikt geen sms-codes. Bevestigen gaat met een link in de mail. Inlog- en aanmeldvelden hadden al de juiste `autocomplete`, dus wachtwoordmanagers vullen ze goed in. |
| 16 | Tabular numbers | Ja | Salarissen, percentages, tellers, statistieken en paginanummers hebben cijfers die allemaal even breed zijn, dus er verspringt niets als een getal verandert. Het lettertype ondersteunt dit. |
| 17 | Balanced headlines | Ja | Alle koppen verdelen hun woorden gelijk over de regels. Lopende tekst krijgt `text-wrap: pretty` (geen los woord op de laatste regel). |
| 18 | Continuous corners | Deels | In browsers die het kennen (nieuwe Chrome) krijgen kaarten, pop-ups, menu's en invoervelden zachte "squircle"-hoeken zoals op de iPhone. Knoppen en ronde labels blijven zoals ze zijn. |
| 19 | Idempotency keys | Ja | Elk formulier krijgt een eenmalige sleutel mee. Komt hetzelfde verzoek twee keer binnen (dubbelklik, een haperende verbinding, opnieuw versturen), dan voert de server het één keer uit en krijgt de tweede keer hetzelfde antwoord. Dit vult de sloten tegen race conditions uit versie 2.4 aan. Gewone formulieren kun je ook maar één keer versturen. Inloggen is uitgezonderd. |
| 20 | Amazon safe triangle | Ja | Het accountmenu en nieuwe uitklapmenu's openen op een computer met hover. Beweeg je schuin van de knop naar een link in het menu, dan blijft het open zolang de muis in de "driehoek" naar het menu toe beweegt. Klikken en de pijltjestoetsen werken ook. **Nieuw:** sleep in *Weergave > Menu's* een link onder een andere, dan wordt dat een uitklapmenu (op de telefoon klapt het in het menu open). |

## 10 typografie-tips

| # | Tip | Oordeel | Wat het nu doet |
|---|-----|---------|-----------------|
| 1 | Reserved bold width | Ja | De actieve stap in *Mijn profiel* is vet, maar de stappen ernaast schuiven niet op: de breedte van de vette tekst is vooraf gereserveerd. |
| 2 | Text-box trim | Deels | In browsers die het kennen staat de tekst in knoppen, labels en tellers optisch precies in het midden. De knoppen zelf worden niet hoger of lager. |
| 3 | Underline offset | Ja | Onderstreepte links hebben de lijn iets lager en dunner, met ruimte voor letters als g en j. Bij hover wordt de lijn iets dikker. |
| 4 | Superscript spacing | Ja | Een ¹ of ² in tekst (bijvoorbeeld op de privacypagina) duwt de regels niet meer uit elkaar. |
| 5 | Fluid type | Deels | De grote koppen schaalden al mee. Nu doen kleinere koppen en de titels op kandidaatkaarten dat ook. |
| 6 | Small caps acronyms | Deels | Het lettertype heeft geen echte kleinkapitalen, en nep-kleinkapitalen van de browser zien er slecht uit. Afkortingen in `<abbr>` worden iets kleiner en ruimer gezet. |
| 7 | Curly quotes | Ja | In het quote-blok en in berichten bij een aanbod worden rechte aanhalingstekens typografisch: "zo" wordt “zo” en 's avonds wordt ’s avonds. Citaten hangen netjes buiten de tekstkolom. |
| 8 | Middle truncation | Ja | Een lange cv-bestandsnaam wordt in het midden ingekort (`cv-sam-jan…2026.pdf`), zodat begin en extensie zichtbaar blijven. De hele naam staat in de tooltip. |
| 9 | Auto hyphenation | Ja | Lange Nederlandse woorden breken af met een koppelteken in plaats van uit het scherm te lopen. Dat geldt voor lopende tekst en op de telefoon ook voor koppen. Zet de sitetaal op Nederlands (Instellingen > Algemeen), dan gebruikt de browser de Nederlandse afbreekregels. |
| 10 | Line-clamped titles | Ja | Functietitels op kandidaatkaarten, matchkaarten en aanbiedingen stoppen na twee regels met "…". De hele titel blijft in de link staan voor schermlezers. |

## Getest

In een lokale WordPress (6.7, SQLite) met Chromium, op een computer (1280 pixels) en een telefoon (Pixel 7):

- Het accountmenu opent met hover en blijft open als je schuin naar de linkerkant van het menu beweegt. Ga je zijwaarts weg, dan sluit het.
- Een submenu werkt met hover op de computer en klapt op de telefoon open in het menu.
- Ctrl K opent *Snel naar*. Typen filtert de lijst, en een werkgever kan meteen zoeken.
- Bewaren wisselt meteen, ook bij een trage server. *Niet meer bewaard* met *Ongedaan maken* werkt, net als *Niet nu* op de homepage met ongedaan maken (blijft zo na het verversen).
- Er verschijnen skeletons bij trage zoekresultaten, en een eerdere zoekopdracht staat meteen in beeld.
- Hetzelfde verzoek twee keer met dezelfde sleutel (eerst *uit*, dan *aan*) geeft twee keer het antwoord van de eerste en wordt maar één keer uitgevoerd.
- Een pop-up op de telefoon sluit als je hem naar beneden veegt.
- De stappen in *Mijn profiel* blijven even breed als de actieve stap vet wordt. Ctrl Z zet een weggehaalde werkervaring terug.
- De viewport-tag heeft `viewport-fit=cover`.

Pre-rendering is niet getest, want daarvoor is WordPress 6.8 nodig. Zonder WordPress 6.8 gebeurt er niets.

---

# Design-hacks en design-wetten (plugin 3.4.0)

Nog twee lijstjes, van Charles Liu: "10 Niche Design Hacks (Part 2)" en "20 Design Laws". Ook deze zijn per punt beoordeeld voor Flipwork, met de nadruk op de flows van kandidaten en werkgevers: de profielwizard, *Aanbod sturen*, de vooraanmelding en het overzicht. **Ja** = gebouwd, **deels** = een deel gebouwd of het bestond al grotendeels, **bestond al** = er hoefde niets te gebeuren, **nee** = bewust niet gedaan.

Ook hier: alles werkt zonder JavaScript zoals voorheen, "minder beweging" wordt gerespecteerd, en de knopstijl en de bewerkbaarheid van de blokken zijn niet veranderd. Het thema is niet aangepast.

## 10 design-hacks

| # | Hack | Oordeel | Wat het nu doet, of waarom niet |
|---|------|---------|---------------------------------|
| 1 | Disable on submit | Ja | Zolang een formulier verstuurd wordt, is de knop uitgeschakeld en staat er *Versturen…*, *Opslaan…*, *Publiceren…* of *Inloggen…* op. De knop houdt zijn kleur, vorm en breedte. Dubbel versturen kon al niet (de eenmalige sleutel uit 2.5.0); nu zie je ook dat er iets gebeurt. Komt er na 20 seconden nog niets, dan kun je opnieuw drukken, met dezelfde sleutel, dus het gebeurt nooit twee keer. |
| 2 | Grotere hit areas | Bestond al | Gedaan in 2.5.0 (*hit slop*, tip 13 hierboven): kleine knoppen hebben een onzichtbaar tikvlak van minstens 44 pixels. Het ronde pauzeknopje uit 3.3.0 heeft er ook een. |
| 3 | Geen theme flash | Deels | Flipwork heeft geen donkere modus, dus een verkeerd thema kan niet flitsen. Wel had Flipwork dezelfde soort flits: het script dat de pagina zijn vorm geeft, staat onderaan. Daardoor zag je in *Mijn profiel* heel even alle vijf stappen onder elkaar voordat er één overbleef, en sprong tekst die in beeld schuift eerst even zichtbaar. Nu zet één regel script bovenin de pagina dat meteen goed, nog voordat er iets getekend wordt. |
| 4 | Image aspect ratios | Ja | Foto's uit de mediabibliotheek hadden al een breedte en hoogte. De standaardfoto's die in de plugin zitten nu ook, en alle foto's krijgen `height: auto`, zodat ze nooit uitgerekt worden. De fotovakken op de homepage en pagina's hadden al een vaste verhouding. De pagina verspringt dus niet meer als een foto binnenkomt. |
| 5 | Enter om te versturen | Bestond al | Alle velden staan in een echt formulier, dus Enter verstuurt. Waar Enter iets anders moet doen, doet het dat al: in de blokkeerlijst voegt Enter een bedrijf toe, in *Snel naar* opent Enter de gekozen pagina. |
| 6 | Scroll margin | Ja | Er was al een vaste ruimte van 88 pixels, maar die klopte niet als je ingelogd bent (de zwarte WordPress-balk komt erbij) of als de kop op de telefoon hoger is. Nu meet de site de echte hoogte van de kop. Een link naar `#vooraanmelden` of naar een kop in een lange pagina landt dus altijd net onder de kop. Bij "minder beweging" springt de pagina in plaats van te scrollen. |
| 7 | Valideren bij blur | Ja | In de vooraanmelding, inloggen, account maken, het contactformulier, *Aanbod sturen*, *Ja, maar…* en de profielwizard krijg je een melding als je een veld verlaat (bijvoorbeeld "Dit lijkt geen e-mailadres") of als je op versturen drukt, niet tijdens het typen. Staat er een melding, dan verdwijnt die zodra het klopt. De melding staat direct onder het veld. Typ je `www.bedrijf.nl` in een linkveld, dan zet Flipwork er zelf `https://` voor. In de profielwizard springt de site naar de stap waar iets niet klopt; eerder weigerde de browser stilletjes op te slaan als de fout in een verborgen stap zat. De server controleert alles nog steeds zelf. |
| 8 | Error states | Ja | Een verzoek kan niet meer eeuwig blijven hangen. Zoeken naar kandidaten stopt na 15 seconden en zegt dan: "De kandidaten konden niet worden geladen", met *Opnieuw proberen* (je filters blijven staan), in plaats van grijze kaarten die blijven staan. Lukt een formulier in een pop-up niet, dan zegt de melding dat wat je invulde er nog staat. Is een actie gelukt maar kon de pagina niet worden bijgewerkt, dan zegt een melding dat, met *Pagina verversen*. |
| 9 | Toasts pauzeren bij hover | Deels | Pauzeren met de muis erop of met de toetsenbordfocus erin bestond al (2.5.0). Nieuw: de tijd loopt ook niet door als het tabblad verborgen is. Kom je terug, dan staat de melding er nog en loopt de rest van de tijd verder. |
| 10 | Open Graph-afbeelding | Ja | Deel je een link naar Flipwork (WhatsApp, LinkedIn, Slack, mail), dan verschijnt er een voorbeeld met titel, tekst en een afbeelding van 1200 bij 630 pixels: "Bedrijven komen naar jou." met een voorbeeldkaart. Een blogbericht met een uitgelichte afbeelding gebruikt die afbeelding. Kandidaatprofielen tonen alleen hun code en een algemene tekst, nooit iets uit het profiel. Gebruik je later Yoast, Rank Math of een andere SEO-plugin, dan laat Flipwork het aan die plugin over, zodat er niets dubbel staat. Tip: vul bij **Instellingen > Algemeen** een *Ondertitel* in, dan wordt dat de tekst onder de titel. |

## 20 design-wetten

| # | Wet | Oordeel | Wat het nu doet, of waarom niet |
|---|-----|---------|---------------------------------|
| 1 | Aesthetic-usability effect | Bestond al | Daar ging een groot deel van de eerdere rondes over (huisstijl, typografie, overgangen). Geen apart werk nodig. |
| 2 | Law of proximity | Ja | Foutmeldingen staan nu direct onder het veld waar ze over gaan. In pop-ups als *Aanbod sturen* stonden ze eerst alleen bovenin. |
| 3 | Von Restorff effect | Bestond al | Elk scherm heeft één opvallende blauwe hoofdknop (*Verstuur aanbod*, *Profiel publiceren*, *Opslaan, volgende*), de rest is rustig. Het salaris valt op met de gele markering. Meer opvallende dingen maken het effect juist kleiner. |
| 4 | Zeigarnik effect | Ja | Bovenaan de profielwizard staat nu hoe compleet je profiel is en wat er nog openstaat, met een link naar het eerstvolgende punt. Een onaf profiel blijft zo in je hoofd zitten. Op het overzicht van kandidaten stond het percentage al. |
| 5 | Tesler's law | Ja | De app draagt nu meer werk. Heb je in stap 1 je huidige werkgever ingevuld en staat die nog niet op je blokkeerlijst, dan staat hij daar als voorstel klaar: één klik en hij staat erop. Linkvelden vullen zelf `https://` aan. Al bestaand: het salaris in *Aanbod sturen* is vooraf ingevuld vanuit de wens van de kandidaat, de standplaats uit je bedrijfsprofiel, en de regio volgt de provincie. |
| 6 | Law of Prägnanz | Bestond al | Kaarten, ronde labels en eenvoudige vormen. Niets aan veranderd. |
| 7 | Serial position effect | Bestond al | De belangrijkste knop staat steeds als laatste, rechts onderaan (versturen, volgende stap), en de eerste stap is je functie. In *Snel naar* staat Uitloggen bewust als laatste, zodat Enter nooit per ongeluk uitlogt. |
| 8 | Progressive disclosure | Bestond al | Werkervaring en projecten zijn inklapbaar, filters staan op de telefoon achter *Toon filters*, vaardigheden tonen eerst wat bij je vakgebied past (*Toon alle*), en het hele profiel zie je pas na een ja. |
| 9 | Law of common region | Bestond al | Bij elkaar horende velden staan in één kaart, en per veld zegt een label wie het ziet (*Iedereen*, *Na jouw ja*). |
| 10 | Goal-gradient effect | Ja | Zie Zeigarnik: de balk bovenin de wizard laat zien hoe dichtbij klaar is, en bij één punt te gaan staat er "Bijna klaar: nog één punt". De knoppen zeggen al wat de volgende stap is (*Opslaan, volgende: werkervaring*). |
| 11 | Law of similarity | Bestond al | Dezelfde knoppen, labels en kaarten betekenen overal hetzelfde. Nieuwe onderdelen (voorstel, foutmelding, voortgang) gebruiken de bestaande stijlen. |
| 12 | Recognition over recall | Bestond al | Je kiest je functie en vaardigheden uit een lijst in plaats van ze te typen, *Snel naar* toont alle pagina's, filters tonen hoeveel kandidaten er bij elke keuze zijn. Het nieuwe blokkeerlijst-voorstel past hier ook bij. |
| 13 | Pareto principle | Deels | Gebruikt als keuzeregel voor deze ronde: het werk zit in de vier flows die het meest gebruikt worden (profiel, aanbod, vooraanmelding, zoeken). Bijvoorbeeld wp-admin is niet aangepast. |
| 14 | Occam's razor | Deels | Ook een keuzeregel: één scroll-ruimte op de hele pagina in plaats van een regel per element, één validatie voor alle formulieren in plaats van per formulier, en het voorstel op de blokkeerlijst is een knop in plaats van automatisch toevoegen (dan blijft het jouw keuze). |
| 15 | Parkinson's law | Nee | De vooraanmelding is al zo kort mogelijk (naam, e-mail, vinkje) en de wizard vult veel vooraf in. Een tijdsindicatie als "duurt 5 minuten" kun je zelf in de inleiding van stap 1 zetten (blok *Mijn profiel*), maar het eerlijke getal weten we pas na echte tests. |
| 16 | Uniform connectedness | Bestond al | De stappenbalk van de wizard verbindt de stappen met een lijn, en wat bij een aanbod hoort staat in één kader. |
| 17 | Paradox of the active user | Bestond al | Geen handleiding of rondleiding: uitleg staat bij het veld zelf (hints, *wie ziet dit*), en het live voorbeeld rechts laat zien wat een bedrijf ziet terwijl je typt. Een rondleiding toevoegen zou het juist zwaarder maken. |
| 18 | Cognitive load | Deels | De wizard toont één stap tegelijk. Nieuw: fouten pas als je een veld verlaat, niet tijdens het typen, en zonder dat je zelf `https://` hoeft te onthouden. |
| 19 | Default effect | Bestond al | *Aanbod sturen* staat al vooraf ingevuld (functie, salaris vanaf de wens van de kandidaat, 36 tot 40 uur, standplaats), en de vooraanmelding kiest de doelgroep vanuit de link (`?voor=werkgever`). Bewust niet: privacy-instellingen standaard "open" zetten. Daar is de standaard juist zo besloten mogelijk. |
| 20 | Peak-end rule | Ja | Het moment dat je profiel online gaat, was een gewone groene melding terwijl je terugkwam op stap 1. Nu eindig je bij de laatste stap, onder een duidelijk blok "Je profiel staat online" met wat er nu gebeurt (bedrijven kunnen je vinden, je krijgt een mail bij een aanbod) en knoppen naar je overzicht en je publieke profiel. Voor werkgevers bestond zo'n afsluiting al (*Aanbod verstuurd*), net als voor de vooraanmelding. |

## Getest (3.4.0)

WordPress zelf kon in deze omgeving niet worden gedownload, dus de scripts en de opmaak zijn getest op een testpagina met dezelfde opbouw, in Chromium:

- Een veld verlaten zonder te typen geeft geen melding; tijdens het typen ook niet. Een fout e-mailadres geeft bij het verlaten "Dit lijkt geen e-mailadres", en de melding verdwijnt meteen als het klopt.
- Versturen met lege velden toont de meldingen onder de velden en zet de cursor in het eerste foute veld. Het formulier wordt dan niet verstuurd.
- Bij versturen staat er *Versturen…* op de knop (uitgeschakeld), en na het antwoord in een pop-up komt het oude label terug.
- Een ongeldige link in een verborgen stap van de wizard opent die stap en zet de cursor in het veld. `www.bedrijf.nl/werk` wordt `https://www.bedrijf.nl/werk`.
- Het voorstel op de blokkeerlijst zet de huidige werkgever erop en verdwijnt dan.
- Een melding blijft staan zolang het tabblad verborgen is, en verdwijnt daarna na de resterende tijd.
- Een mislukte zoekopdracht toont de foutmelding met *Opnieuw proberen*.
- De Open Graph-tags en de afmetingen van de plaatjes zijn met PHP gecontroleerd, en alle PHP-bestanden zijn zonder fouten.

Nog te doen op de echte site: na de update een link naar Flipwork in WhatsApp of LinkedIn plakken en kijken of het voorbeeld verschijnt (LinkedIn heeft daar de [Post Inspector](https://www.linkedin.com/post-inspector/) voor), en de profielwizard één keer doorlopen tot en met publiceren.

## Foutenbalk en vinkjes in formulieren (plugin 4.5.0)

Geldt voor aanmelden, contact, de voor-aanmelding, de profielwizard, het bedrijfsprofiel en de pop-ups *Aanbod sturen* en *Ja, maar...*.

- **Foutenbalk.** Klopt er iets niet, dan staat onderin het scherm een vaste melding met elke fout: de naam van het veld en wat er precies mis is. Klik op een fout en je gaat naar dat veld: de juiste stap van de profielwizard opent, een dichtgeklapt blok klapt open en de cursor staat in het veld. De balk blijft staan als je wegscrolt of van stap wisselt, en werkt live mee: los je een fout op, dan verdwijnt hij uit de lijst. Is alles goed, dan staat er even *Alles klopt nu.* en gaat de balk weg. In een pop-up staat de balk boven de knoppen. Met *Verberg* klap je de lijst in.
- De balk komt ook na een fout van de server (bijvoorbeeld als JavaScript het niet kon controleren) en bij fouten die pas na versturen blijken, zoals *Het salaris tot moet hoger zijn dan het salaris vanaf*.
- **Vinkjes.** Een veld dat goed is ingevuld krijgt een groen vinkje achterin, zodra je het verlaat of na versturen. Lege optionele velden, aanvinkvakjes, keuzelijsten en het inlogformulier krijgen geen vinkje.
- **Toegankelijk.** De fout staat altijd als tekst bij het veld, niet alleen als rode rand. Een schermlezer hoort hoeveel er nog niet klopt (rustige melding), bij een veld met vinkje hoort hij *Klopt.* Elke fout in de balk is een knop die met het toetsenbord werkt. Op de telefoon past de balk zich aan en blijft hij boven de thuisbalk.
- Het bedrijfsprofiel gebruikt nu dezelfde controle als de andere formulieren in plaats van de standaardmeldingen van de browser.
