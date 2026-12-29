# Testbevindingen 21 december 2026 (plugin 3.5.0)

Elk punt uit de test, gecontroleerd tegen de code en tegen joey-ridder.nl. Let op: joey-ridder.nl draaide tijdens de test nog plugin **3.2.0**. Installeer eerst 3.5.0 (Dashboard > Updates).

## Bezoeker

| Prio | Punt | Klopt het? | Wat er nu is |
|---|---|---|---|
| P1 | Merknaam ontbreekt | **Instelling.** De sitetitel is leeg (Instellingen > Algemeen). | Vul de sitetitel in. Tot die tijd tonen het logo en de paginatitel "Flipwork", en staat er een melding op het dashboard. |
| P1 | Privacyverklaring ontbreekt | **Bevestigd.** Er was geen gepubliceerde privacypagina, dus geen link. | Pagina *Privacyverklaring* gemaakt (eerste versie op basis van wat de site echt doet) en gekozen bij Instellingen > Privacy. Link bij aanmelden, contact, vooraanmelding en in de footer, ook met een eigen footermenu. **Laat de tekst nakijken.** |
| P1 | Bedrijfsgegevens ontbreken | **Bevestigd.** | Velden onder Instellingen > Flipwork > Bedrijfsgegevens, pagina *Bedrijfsgegevens*, blok *Bedrijfsgegevens*, een regel onderaan elke pagina. Pagina *Algemene voorwaarden* staat als **concept** met de kopjes. |
| P1 | Testfase niet duidelijk | **Bevestigd.** | Gele band bovenaan de homepage en de vooraanmelding, melding in het formulier Account maken, en bij Prijzen "Tijdens de testfase betaal je niets". Aan/uit en tekst onder Instellingen > Flipwork > Testfase. |
| P1 | Tegenstrijdige teksten | **Bevestigd.** "Betaal alleen bij een aanname" stond op 4 plekken naast "Per contact €195"; "echte vakmens" naast "fictieve gegevens". | Overal "pas bij resultaat: per contact of per aanname". Het voorbeeldblok zegt nu "Zo ziet een profiel eruit". Heb je deze teksten zelf al aangepast in de editor, dan blijven jouw teksten staan. |
| P2 | Lege pagina's in het menu | **Bevestigd** voor Nieuws (geen berichten). | Blog en Nieuws staan pas in menu en footer zodra er een bericht op staat. |

## Werkzoekende

| Prio | Punt | Klopt het? | Wat er nu is |
|---|---|---|---|
| P1 | Contactgegevens lekken | **Bevestigd.** Vrije tekst werd niet gecontroleerd. | E-mail (ook "naam at domein punt nl"), telefoonnummers en LinkedIn/WhatsApp-links worden bij opslaan weggehaald uit alle velden die bedrijven vóór het ja zien (ook een "Ja, maar"-bericht), met een melding. Bij bestaande profielen worden ze nooit meer getoond; **Kandidaten > Contactgegevens-check** laat zien welke profielen het zijn en schoont ze met één knop op. |
| P1 | Controle stap 5 klopt niet | **Bevestigd.** Het vinkje stond er altijd. | Stap 5 controleert nu echt en waarschuwt met de velden waar het in staat. |
| P1 | Beantwoord aanbod niet te openen | **Bevestigd.** | Elk beantwoord aanbod klapt open: bericht, datums, contactpersoon (na een ja) en de volgende stap. |
| P1 | Exacte salariswens zichtbaar | **Bevestigd.** Er werd afgerond op honderdtallen, dus €3.500 bleef €3.500. | Bedrijven zien een band van €750 waar de wens in valt, nooit op de rand (€3.500 wordt €3.250–4.000). Ook in het live voorbeeld en het aanbodformulier. |
| P2 | Status na aanname | **Bevestigd.** | Na een gemelde aanname vraagt het overzicht van de kandidaat: profiel offline, of blijven zoeken. |
| P2 | Mijn profiel in het menu | **Bevestigd.** | Staat nu in het hoofdmenu van kandidaten (ook op een bestaande site, één keer toegevoegd). |

## Personeelszoekende

| Prio | Punt | Klopt het? | Wat er nu is |
|---|---|---|---|
| P1 | Kosten onduidelijk | **Bevestigd.** | Het aanbodformulier noemt het tarief dat geldt en wanneer je betaalt. Instellen onder Instellingen > Flipwork > Kosten. Standaard: **Gratis (testfase)**. |
| P1 | Aangenomen melden noemt geen kosten | **Bevestigd.** Er was geen bevestiging: één klik meldde de aanname direct. | Pop-up met kandidaat, aanbod, de kosten en een verplicht vinkje. Het tarief op dat moment wordt bij het aanbod bewaard. |
| P1 | Aangenomen kandidaat blijft beschikbaar | **Bevestigd.** | Label "Aangenomen via Flipwork" in de zoekresultaten, waarschuwing op het profiel en in het aanbodformulier. Zet de kandidaat zichzelf weer online, dan vervalt dat. |
| P2 | Zoeken te letterlijk | **Bevestigd.** | Andere namen voor hetzelfde vak tellen mee ("hovenier" vindt ook "tuinman"). Sinds 4.10.1 staan alleen echt gelijke beroepen bij elkaar: een webdesigner vindt geen websitespecialist meer. De lijst staat in `includes/zoeken.php` (filter `flipwork_zoek_synoniemen`). |
| P2 | Verstuurd aanbod niet terug te lezen | **Bevestigd.** | "Bekijk het volledige aanbod" onder elke rij, met bericht en verloop. |
| P2 | Geen vervolg na een ja | **Bevestigd.** | Nog niet gebouwd (zie vervolg). De kandidaat ziet wel de contactpersoon en de volgende stap. |
| P2 | Matchpercentage zonder uitleg | **Bevestigd** in de zoekresultaten en de matchkaarten. | "Waarom 72%?" klapt open met wat wel en niet past. |

## Wat jij moet invullen of beslissen

1. **Instellingen > Algemeen > Sitetitel**: bijvoorbeeld "Flipwork".
2. **Instellingen > Flipwork > Bedrijfsgegevens**: bedrijfsnaam, KvK-nummer, adres, postcode en plaats, e-mail (btw en telefoon optioneel).
3. **Privacyverklaring** nalezen (Pagina's > Privacyverklaring). Klopt de bewaartermijn van de e-maillog (standaard 30 dagen) met je instelling?
4. **Algemene voorwaarden** schrijven of laten opstellen, en publiceren.
5. **Instellingen > Flipwork > Kosten**: welk tarief geldt na de test (per contact of per aanname, of mag de werkgever kiezen?), de bedragen, en de betaaltermijn. Zijn de bedragen inclusief of exclusief btw? Dat staat nergens.
6. Na de update: **Kandidaten > Contactgegevens-check** openen en opschonen.

## Vervolg (niet gebouwd)

- Gesprek plannen na een ja (bijvoorbeeld een voorstel met datums, of een agendalink van de werkgever).
- Een tarief per werkgever (nu geldt één tarief voor iedereen).
