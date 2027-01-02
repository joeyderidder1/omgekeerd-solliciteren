# Flipwork in WordPress: installatie en aanpassen

Je krijgt twee zip-bestanden:

- **flipwork-core.zip** is de plugin. Die regelt alles wat "doet": rollen, inloggen en account maken, profielen, zoeken, het matchpercentage, aanbiedingen, "Ja, maar", projecten en e-mails. Ook alle blokken waarmee je de pagina's opbouwt zitten hierin.
- **flipwork-thema.zip** is het thema. Het zorgt voor de vormgeving: kleuren, lettertype, de kop met menu en de voet.

Je hebt **geen betaalde plugins** nodig. ACF is ook niet meer nodig.

## Wat je nodig hebt

- WordPress 6.6 of nieuwer.
- PHP 8.0 of nieuwer.
- Een gratis SMTP-plugin, bijvoorbeeld *WP Mail SMTP*. Zonder zo'n plugin komen e-mails vaak niet aan.

## Installeren (nieuwe site)

1. Ga naar **Plugins > Nieuwe plugin > Plugin uploaden**. Kies `flipwork-core.zip` en klik op *Activeren*.
   De plugin maakt dan deze pagina's aan: Inloggen, Account maken, Overzicht, Mijn profiel en Kandidaten zoeken.
2. Ga naar **Weergave > Thema's > Nieuw thema > Thema uploaden**. Kies `flipwork-thema.zip` en klik op *Activeren*.
   Het thema zet dan de menu's klaar en vult de homepage met alle secties uit het ontwerp.
   Het thema zet de pagina *Home* ook meteen als homepage (dat zie je bij **Instellingen > Lezen**).
3. Ga naar **Instellingen > Permalinks**, kies *Berichtnaam* en klik op *Opslaan*.
4. Ga naar **Instellingen > Flipwork** en kijk de instellingen na (zie hieronder).

**Via FTP?** Pak de zips uit. Zet de map `flipwork-core` in `wp-content/plugins/` en de map `Flipwork` in `wp-content/themes/`. Activeer ze daarna in wp-admin.

## Overstappen vanaf de oude versie (v1 met ACF)

Doe dit eerst op een testkopie van de site, of maak een volledige back-up.

1. Upload de nieuwe `flipwork-core.zip` en kies *Vervangen door geüploade versie*.
2. Upload de nieuwe `flipwork-thema.zip` en kies ook *Vervangen*.
3. Ga naar **Instellingen > Flipwork** en klik op *Ontbrekende pagina's aanmaken* en *Ontbrekende menu's aanmaken*. Bestaande pagina's die alleen een oude shortcode hadden, worden automatisch omgezet naar de nieuwe blokken.
4. Klik daar ook op *Homepage opnieuw vullen*. Je oude homepage wordt dan vervangen door de nieuwe homepage met alle secties. De oude versie blijft bewaard als revisie.
5. Werkt alles, dan kun je ACF uitzetten.

Wat blijft er bewaard: gebruikers, rollen, kandidaatprofielen, bedrijven en aanbiedingen met hun status. De oude shortcodes blijven ook werken. De blokken die je in de oude versie met ACF had ingevuld, komen niet vanzelf over. Die vul je opnieuw in met de nieuwe blokken.

## Pagina's aanpassen

Elke pagina bestaat uit **blokken**. Elk deel van het ontwerp is een eigen blok, bijvoorbeeld "Homepage: hero", "Homepage: prijzen", "Overzicht (aanbiedingen)" of "Kandidaten zoeken".

1. Ga naar **Pagina's** en open de pagina, bijvoorbeeld *Home*.
2. Klik op een blok. Rechts verschijnen alle velden van dat blok: teksten, knoppen met links, afbeeldingen en lijstjes (zoals de vragen of de prijzen).
3. Pas aan wat je wilt. Je ziet het blok meteen veranderen.
4. Klik op *Bijwerken*.

Handig om te weten:

- **Volgorde veranderen** doe je met de pijltjes boven een blok, of door te slepen.
- **Een blok weghalen** kan via de drie puntjes boven het blok. Je kunt het later weer toevoegen via de **+**.
- **Wie ziet deze sectie?** Per blok kies je of iedereen het ziet, of alleen bezoekers, kandidaten of werkgevers.
- **Achtergrond** kies je per blok (standaard, zacht, accentkleur of donker).
- **Ruimte boven dit blok** en **Ruimte onder dit blok** (onder *Opmaak*): kies *Geen*, *Klein*, *Middel*, *Groot* of *Extra groot* voor meer of minder witruimte tussen blokken. *Standaard* houdt de ruimte uit het ontwerp.
- **Voorbeeld in de editor bekijken als**: veel blokken tonen iets anders voor een bezoeker, een kandidaat of een werkgever. Met dit veld zie je in de editor hoe het blok eruitziet voor elke rol. Op de site zelf ziet iedereen gewoon zijn eigen versie.
- Je kunt ook gewone WordPress-blokken (tekst, afbeelding, knoppen) tussen de Flipwork-blokken zetten.
- Kandidaatprofielen gebruiken het blok *Kandidaatprofiel*. Dat pas je aan via **Weergave > Editor > Templates**, bij het template voor één kandidaat.

## Menu's aanpassen

Ga naar **Weergave > Menu's**. Er is een menu per rol:

| Menu | Wie ziet het |
|---|---|
| Menu bezoeker | Iedereen die niet is ingelogd |
| Menu kandidaat | Ingelogde kandidaten |
| Menu werkgever | Ingelogde werkgevers |
| Accountmenu kandidaat | Het menuutje onder de initialen van een kandidaat |
| Accountmenu werkgever | Het menuutje onder de initialen van een werkgever |
| Links onderaan | De voet van elke pagina |

**Hooguit zes links.** Het hoofdmenu toont standaard hooguit zes links naast elkaar. Staan er meer in een menu, dan komen de laatste onder *Meer* (Inloggen blijft altijd zichtbaar). De grens stel je in bij **Instellingen > Flipwork > Menu** (0 = geen grens). Liever zelf indelen? Maak een uitklapmenu door in **Weergave > Menu's** een link een stap naar rechts te slepen, onder een andere link. Wat niet in de kop past, staat ook in de footer.

De knoppen in de kop (zoals "Inloggen" en "Account maken") en de teksten in de voet pas je aan door in een pagina op de kop of de voet te klikken. Je kunt ook gaan naar **Weergave > Editor > Patronen**, onder *Template-onderdelen*: *Kop met menu* en *Voet*.

## Kleuren en lettertype

Ga naar **Weergave > Editor > Stijlen** (het halve-maan-icoon). Onder *Kleuren* staan alle kleuren van Flipwork, zoals Achtergrond, Inkt (tekst), Accent (oranje) en Nacht (de donkere vlakken). Verander je een kleur, dan verandert die op de hele site.

### Achtergronden en nieuwe blokken (versie 2.1)

- Elke sectie met een kleurvlak heeft rechts onder **Opmaak > Achtergrond** de keuzes *Standaard*, *Zacht blok*, *Accentkleur*, *Donker blok met gloed*, *Geel blok* en *Licht blok met gloed*. De gloed (zachte ronde kleurverlopen) volgt automatisch je kleuren uit Stijlen.
- De hero is nu een donker vlak met gloed. Bovenaan staat een klein label (veld *Label boven de kop*), en de kleine tekst onder de knop verschijnt als losse labels: scheid ze met een punt (·).
- **Kandidaten in een boog**: anonieme kandidaatkaarten in een boog die meedraait als je scrolt, met kop, tekst en knop in het midden. De kaarten hebben dezelfde stijl als de voorbeeldkaart in de hero, zonder afbeelding. Per kaart vul je code, functie, ervaring, regio, salaris en tools in. Met *Kaarten draaien mee als je scrolt* zet je de beweging aan of uit. Handig op de homepage en op een pagina om kandidaten te ontdekken.
- **Quotes met foto's**: ervaringen met naam, functie en een foto. De foto's liggen als een stapel naast de quote en schuiven mee als je bladert.
- Heb je de homepage al? Dan voeg je deze blokken toe met de **+** in de editor (categorie *Flipwork*). Of gebruik *Homepage opnieuw vullen* hieronder; dan staan ze er meteen in, maar gaan eigen teksten terug naar de standaard.

## Een kandidaatprofiel aanpassen of verbergen (versie 2.2)

Staat er gevoelige of onjuiste informatie in een profiel? Bijvoorbeeld een telefoonnummer in *Over mij*, of de naam van de huidige werkgever?

1. Ga naar **Kandidaten** en klik bij het profiel op *Profiel aanpassen*.
2. Pas de velden aan in het blok **Profiel aanpassen**. Je kunt ook een werkervaring, project of resultaat weghalen, of het cv verwijderen.
3. Wil je het profiel (tijdelijk) offline halen? Vink rechts bij **Zichtbaarheid** *Verberg dit profiel voor werkgevers* aan. Vul eventueel een reden in: de kandidaat ziet die op *Mijn profiel* en het overzicht.
4. Schrijf onderaan bij **Notitie bij deze wijziging** kort wat je aanpaste en waarom. Vink aan of de kandidaat een mail krijgt.
5. Klik op **Bijwerken**.

Een verborgen profiel staat niet meer in Ontdekken, bij Kandidaten zoeken of in de beste matches. Werkgevers kunnen de profielpagina niet openen en geen nieuw aanbod sturen. Lopende aanbiedingen blijven bestaan. In de lijst **Kandidaten** zie je *Verborgen door beheer*, en met de snelle link *Verbergen voor werkgevers* of *Weer tonen aan werkgevers* zet je het in één klik om.

Elke wijziging komt rechts in het **Logboek**: wanneer, door wie, welke velden en je notitie.

## Vooraanmelding voor de testfase (versie 2.3)

Wil je eerst zien wie mee wil doen, zonder dat mensen al een account maken? Gebruik dan de vooraanmelding.

1. Na het bijwerken van de plugin staat er een nieuwe pagina **Doe mee met de test** (adres `/vooraanmelden/`). Staat die er niet, klik dan bij **Instellingen > Flipwork** op *Ontbrekende pagina's aanmaken*.
2. Deel de link. Met `/vooraanmelden/?voor=werkgever` staat de keuze *Ik zoek personeel* al aan, met `?voor=kandidaat` de keuze *Ik zoek werk*.
3. Wil je het formulier ergens anders, bijvoorbeeld op de homepage? Voeg dan het blok **Vooraanmelding (zonder account)** toe. Alle teksten, de knop, de punten ernaast en de tekst bij het toestemmingsvakje pas je rechts aan.

Mensen vullen in: wat ze zoeken (werk of personeel), naam, e-mailadres en optioneel bedrijf en functie. Ze moeten een vakje aanvinken om toestemming te geven. De tekst die ze zagen en het moment van toestemming worden bewaard. Er wordt geen IP-adres bewaard.

In wp-admin staat links **Aanmeldingen**. Daar zie je:

- de aantallen: totaal, werkzoekenden, werkgevers, de laatste 7 dagen en hoeveel je er al hebt uitgenodigd;
- per persoon *Uitgenodigd: Ja/Nee*. Klik erop om het om te zetten. Met de vinkjes en *Actie voor aangevinkte rijen* doe je dat voor meerdere tegelijk;
- *Download als CSV*: opent meteen goed in Excel. Kies je eerst *Werkzoekenden* of *Werkgevers*, dan download je alleen die groep;
- *Stuur mij een mail bij elke nieuwe aanmelding* (werkt pas met een SMTP-plugin);
- *Na de test: alles verwijderen*. Typ VERWIJDER om te bevestigen.

Vraagt iemand om zijn gegevens? Bij **Extra > Persoonsgegevens exporteren** en **Persoonsgegevens wissen** worden de aanmeldingen ook gevonden.

Iemand die zich twee keer aanmeldt met hetzelfde e-mailadres, staat er één keer in, met de nieuwste gegevens.

## Beveiliging (versie 2.4)

Versie 2.4 dicht een paar lekken en maakt de site lastiger aan te vallen. Het volledige overzicht staat in `BEVEILIGING.md`. Wat je merkt:

- **Nieuwe accounts bevestigen hun e-mailadres.** Na *Account maken* krijgt iemand een mail met een link. Pas daarna kan die persoon inloggen. Daardoor verraadt het formulier niet meer welke adressen al een account hebben, en kan niemand een account maken op het adres van een ander. Dit werkt alleen als de site mail kan versturen. **Regel eerst WP Mail SMTP** (zie `TESTKLAAR.md`), of zet dit tijdelijk uit bij **Instellingen > Flipwork > Accounts**.
- **Te veel pogingen worden afgeremd.** Na 10 foute wachtwoorden voor hetzelfde adres, of 20 vanaf hetzelfde IP-adres, kan er een kwartier niet worden ingelogd. Ook registreren (10 per uur per IP), *Wachtwoord vergeten* (maximaal 3 mails per uur per adres) en nieuwe aanbiedingen (25 per dag per werkgever) hebben een grens. Een plugin als *Limit Login Attempts* is daardoor niet meer nodig.
- **Overal dezelfde foutmelding** bij een onbekend adres of een fout wachtwoord, ook op wp-login.php en bij *Wachtwoord vergeten*.
- **Cv's staan in een eigen map** (`wp-content/uploads/flipwork-cv/`) met een willekeurige bestandsnaam. Ze zijn alleen te downloaden via de beveiligde link op de site.
- **Auteurspagina's, /?author=1, de gebruikerslijst in de REST API en XML-RPC staan uit.**
- **Beveiligingsheaders**: de site kan niet meer in een iframe op een andere site worden geladen (clickjacking), en browsers krijgen HSTS en nosniff mee.

Wat je zelf op de server regelt (vraag het je hoster als je er niet zelf bij kunt):

1. **De cv-map afschermen.** Bij Apache doet de plugin dat zelf met een `.htaccess`. joey-ridder.nl draait op nginx, en daar moet deze regel in de serverconfiguratie:
   ```
   location ^~ /wp-content/uploads/flipwork-cv/ { deny all; }
   ```
   Test het daarna: een cv-bestand openen via het directe adres moet *403 Forbidden* geven. Downloaden via de site blijft werken.
2. **Cv's van voor versie 2.4** staan nog in de gewone uploadmap. Vraag kandidaten hun cv opnieuw te uploaden, of verwijder de oude testbestanden bij **Media**.
3. **Je beheerdersaccount heet `admin`.** Maak een nieuwe beheerder met een andere gebruikersnaam en een sterk wachtwoord, log daarmee in en verwijder `admin` (geef de inhoud aan de nieuwe beheerder). Zet er tweestapsverificatie op met de gratis plugin **Two Factor**.
4. **`readme.html` en `license.txt`** in de hoofdmap verraden de WordPress-versie. Verwijder ze of laat de hoster ze blokkeren. Ze komen terug bij een WordPress-update.
5. **Komt er later een CDN of proxy (zoals Cloudflare) voor de site?** Dan ziet de plugin voor iedereen hetzelfde IP-adres. Gebruik dan het filter `flipwork_ip` om het echte adres door te geven, anders delen alle bezoekers één teller.

## UI-details en typografie (versie 2.5)

Versie 2.5 (plugin) en 2.2 (thema) voegen veel kleine details toe, zoals skeletons bij het zoeken, *Ongedaan maken* na het weghalen, **Ctrl K** om snel naar een pagina te gaan, pop-ups die je op de telefoon wegveegt, uitklapmenu's met een "veilige driehoek" en nette Nederlandse woordafbreking. Het volledige overzicht per punt staat in `UI-DETAILS.md`. Wat je zelf kunt doen:

- **Uitklapmenu maken:** sleep in **Weergave > Menu's** een link een stukje naar rechts, onder een andere link. Die bovenste link wordt dan een uitklapmenu. Het werkt voor één laag.
- **Sitetaal op Nederlands** (**Instellingen > Algemeen > Taal van de site**). Dan breekt de browser lange woorden af volgens de Nederlandse regels.
- **Update het thema ook** (versie 2.2). Daarin zit `viewport-fit=cover`, zodat de site op een iPhone met notch tot de rand doorloopt.

## Voor elk vak: vakgebieden, functies en vaardigheden (versie 3.0)

Flipwork is niet meer alleen voor marketeers. Versie 3.0 (plugin) en 2.4 (thema) maken alle teksten, voorbeeldprofielen en filters algemeen, zodat een hovenier, accountant of webdesigner er net zo goed terecht kan.

**Vakgebieden en functies.** In wp-admin heet de lijst nu **Kandidaten > Vakgebieden en functies**. Bovenaan staan vakgebieden (zoals *Groen en buitenruimte* of *Financiën en administratie*). Functies hang je eronder door bij *Hoofdterm* het vakgebied te kiezen. Je kunt zelf vakgebieden en functies toevoegen, hernoemen of verwijderen. De plugin zet bij het bijwerken 13 vakgebieden met functies klaar. Bestaande termen blijven staan; de oude marketingfuncties worden onder *Marketing en communicatie* gehangen.

**Vaardigheden en tools.** Onder **Kandidaten > Vaardigheden en tools** kies je per vaardigheid voor welke vakgebieden die bedoeld is (vinkjes onderaan het formulier). Laat je alles leeg, dan geldt de vaardigheid voor iedereen. Een kandidaat ziet eerst de vaardigheden die bij het gekozen vakgebied horen en kan met *Toon alle vaardigheden* de rest openen. Bij zoeken werkt het filter op dezelfde manier.

**Resultaten zijn optioneel.** Bij een project hoeft een kandidaat geen resultaat (cijfer of percentage) in te vullen. Het blok heet nu *Resultaat (optioneel)* en start leeg. Een project zonder resultaat ziet er op het profiel gewoon netjes uit.

**Matchpercentage.** Het deel voor functie (30 punten) werkt nu met vakgebieden:
- Zelfde functie, of de werkgever zoekt "alle functies" in het vakgebied van de kandidaat: 30 punten.
- Andere functie in hetzelfde vakgebied: 15 punten.
- Ander vakgebied: 0 punten.

De rest blijft gelijk: vaardigheden 25, salaris 20, regio 15 en werkplek 10.

**Zoeken.** Werkgevers filteren op *Vakgebied*, *Functie*, *Vaardigheden en tools* en *Regio*. In de link staat het vakgebied als `vak[]`, naast het bestaande `spec[]` voor de functie.

**Voor ontwikkelaars.** De standaardlijsten pas je aan met de filters `flipwork_standaard_vakgebieden` en `flipwork_standaard_vaardigheden`. Ze worden alleen gebruikt om ontbrekende termen aan te maken.

## Nieuwe pagina's, footer en openbaar kandidatenoverzicht (versie 3.1)

Na de update (plugin 3.1.0, thema 2.5.0) gebeurt dit vanzelf:

- **Nieuwe pagina's**: *Contact*, *Over ons*, *Blog* en *Nieuws*, gevuld met de blokken uit het ontwerp. Bestaat er al een pagina met dezelfde naam in de URL (bijvoorbeeld `/contact/`), dan blijft die staan en wordt er niets overschreven.
- **SEO-landingspagina** *Vacatures waarbij het salaris al vaststaat* (`/vacatures/`) als **concept**. Pas de teksten aan op jouw vak of zoekterm en publiceer hem. Wil je er meer, dupliceer de pagina (bijvoorbeeld *Hovenier vacatures*, *Accountant vacatures*). De blokken: *Landingspagina: kop* (kruimelpad, H1, meta-omschrijving voor Google onder *Zoekmachines*), *Punten* (genummerd en stappen), *Lange tekst met inhoudsopgave*, *Veelgestelde vragen* met het vinkje *FAQ-gegevens voor Google* en *Meer lezen*.
- **Categorie Nieuws**: berichten in die categorie staan op *Nieuws*, alle andere op *Blog*. Je schrijft ze bij **Berichten > Nieuw**. Een uitgelichte afbeelding wordt de foto op de kaart en boven het artikel.
- **Blogartikel**: het sjabloon *Enkel bericht* van het thema toont nu het ontwerp (terug-link, categorie, leestijd, foto, tekst, oproep en *Meer lezen*). De teksten van de oproep pas je aan via **Weergave > Editor > Sjablonen > Enkel bericht**.
- **Bezoekersmenu**: *Nieuws*, *Blog*, *Over ons* en *Contact* worden één keer toegevoegd, vóór *Inloggen*. Te veel in de balk? Haal er iets uit bij **Weergave > Menu's**.
- **Nieuwe footer**: een donker blok met oproep en knop (alleen voor bezoekers), logo, kolommen *Platform*, *Over Flipwork* en *Juridisch*, en een regel met het jaartal. De kolommen maak je zelf in **Weergave > Menu's > Links onderaan (footer)**: een link met links eronder wordt een kolom met kop. Is dat menu leeg, dan staan er standaardkolommen. *Juridisch* toont alleen pagina's die bestaan (privacyverklaring, `/algemene-voorwaarden/`, `/cookies/`).
- **Contactformulier**: stuurt een mail naar het adres bij **Instellingen > Flipwork > Contact** (leeg = het beheerdersadres). Er wordt niets in de database bewaard. Maximaal 5 berichten per uur per adres, met een onzichtbaar veld tegen spam.

### Openbaar kandidatenoverzicht

Bezoekers zonder account zien op *Kandidaten zoeken* een greep uit de kandidaten als anonieme kaarten. Je kunt het overzicht ook op andere pagina's zetten met het blok *Kandidaten voor bezoekers*.

- **Alleen met toestemming**: een kandidaat staat er pas in als die bij *Mijn profiel > Wat zoek je > Openbaar overzicht* het vinkje aanzet. Standaard staat het uit. Daar ziet de kandidaat ook hoe de eigen kaart eruitziet.
- **Op een kaart**: vakgebied, functie (uit de vaste lijst), provincie of landsdeel, ervaring in een band (tot 2, 2 tot 5, 5 tot 10, meer dan 10 jaar), hooguit drie vaardigheden die veel kandidaten hebben, en beschikbaarheid. Nooit naam, initialen, profielcode, werkgever, salaris of eigen tekst.
- **Detailpagina alleen met een tweede toestemming** (vanaf 4.1): zet je bij **Instellingen > Flipwork > Profielen openen** het vinkje aan, dan krijgen kandidaten bij *Openbaar overzicht* een tweede vinkje: *Bezoekers mogen ook mijn profiel openen*. Hun kaart linkt dan naar hun profiel. Bezoekers zien daar de publieke weergave, nog strenger dan bedrijven: geen naam, profielcode, werkgevers, klanten, contactgegevens, cv of salaris, ervaring als band en regio als provincie. Kaarten zonder dat vinkje openen nog steeds het venster met *Account maken als werkgever* en *Inloggen*.
- **Filters**: op vakgebied en op regio, alleen met waarden die op minstens 3 kaarten staan. Kaarten met een openbaar profiel staan vooraan.
- **Zeldzame combinaties**: een kaart verschijnt alleen als minstens 3 kandidaten precies dezelfde kaart zouden krijgen. Anders tonen we hem globaler (landsdeel in plaats van provincie, vakgebied in plaats van functie) of niet.
- **Instellingen > Flipwork > Openbaar overzicht**: aan of uit, de minimale groep (standaard 3) en het aantal pagina's (standaard 3 pagina's van 12).

Zolang er weinig kandidaten zijn, staan er dus maar een paar kaarten (of geen). Dat is de bedoeling.

### Alle profielen openbaar en gewone pagina's in het menu (4.3)

- **Instellingen > Flipwork > Wie staat erin**: met het vinkje *Alle kandidaten die online staan* hoeft een kandidaat niets meer aan te zetten. Bezoekers zonder account zien op *Kandidaten zoeken* en bij *Uitgelichte profielen* iedereen die online staat, en openen elk profiel in de anonieme weergave (geen naam, profielcode, werkgevers, klanten, contactgegevens, cv of salaris). De kaarten worden dan niet meer veralgemeend. **Pas je privacyverklaring aan** en laat kandidaten het weten; bij *Mijn profiel* zien ze het meteen.
- **Nog niemand online?** Dan staan er vier kaarten met het label *Voorbeeld*, in plaats van een lege pagina.
- **Menu**: *Privacy*, *Prijzen* en *Vragen* zijn nu gewone pagina's (`/jouw-privacy/`, `/prijzen/`, `/vragen/`), net als *Zo werkt het* (`/werkwijze/`). Menu-links naar `#zo-werkt-het`, `#privacy`, `#prijzen` en `#vragen` worden bij de update één keer omgezet naar die pagina's, in alle Flipwork-menu's. De tekst van je links blijft staan.

### Uitgelichte profielen en een compacte homepage (4.1)

- **Blok *Homepage: uitgelichte profielen***: drie (instelbaar) kandidaten met een openbaar profiel, elke dag in een andere volgorde, met een knop *Bekijk alle kandidaten*. Wil je iemand vast tonen, vul dan de profielcode in (bijvoorbeeld K-1040). Zijn er te weinig openbare profielen, dan vult het blok aan met anonieme kaarten, en als er nog niets is met voorbeeldkaarten (uit te zetten in het blok).
- ~~**Homepage inkorten**~~: deze knop haalde lange blokken weg en is in 4.2 vervangen (zie hieronder). Heb je erop geklikt, gebruik dan **Homepage van vóór het inkorten terugzetten**.
- **Menu voor bezoekers**: *Kandidaten* (naar *Kandidaten zoeken*) wordt één keer vooraan toegevoegd.

### Pagina Zo werkt het en een compactere homepage (4.2 en 4.2.1)

- **Nieuwe pagina *Zo werkt het*** (`/werkwijze/`): de uitgebreide uitleg van beide routes. Bovenaan twee kaarten (*Ik zoek werk*, *Ik zoek personeel*) die naar de route springen, dan per route zes stappen met uitleg en *Goed om te weten*, de tijdlijn *Van profiel tot kennismaking*, de vragen en de afsluiting. Alles pas je aan in de editor, met de blokken *Werkwijze: kop met de twee routes* en *Werkwijze: route met stappen*.
- **Menu voor bezoekers**: de link *Zo werkt het* ging naar het blok op de homepage en gaat nu naar deze pagina (één keer, alleen als de link nog naar `#zo-werkt-het` wees). De footer linkt er ook naar.
- **Homepage compacter, zonder iets weg te halen**: alle blokken blijven staan. Grote koppen een stap kleiner (nog steeds groot, ook de bewegende kop bovenaan en *Laat je vinden*), minder witruimte tussen de blokken, de grote foto scrollt korter mee. *Zo werkt het, stap voor stap* staat nu met kop en stappen links en de telefoon rechts, zodat het op één scherm past, met onderaan de link *Lees de hele werkwijze*. Ook *Snel kandidaten zoeken* is compacter, en de tijdlijn *Van profiel tot kennismaking* staat met de kop links en de lijn rechts.
- **Homepage van vóór het inkorten terugzetten** (Instellingen > Flipwork, onderaan): verschijnt alleen als je in 4.1 op *Homepage inkorten* hebt geklikt. Zet de laatste versie met de lange blokken en je eigen teksten terug. De knop *Homepage inkorten* is weg.
- **Nieuwe installaties** krijgen weer alle homepage-blokken, met *Uitgelichte profielen* op de plek van *Voorbeeldprofielen*.
- **Fix**: alinea's in de blokken *Tekst met foto* op de homepage werden bij het automatisch vullen "nn" in plaats van een witregel. Opgelost.
- **Lopende band**: de woorden met alleen een omlijning (zoals *Elektricien*) hadden lijnen dwars door de letters. Ze gebruiken nu een eigen versie van de letter zonder overlappende vormen, dus de omlijning is overal netjes. Hetzelfde geldt voor het omlijnde vergelijkingsbedrag bij *Prijzen*.

## Instellingen > Flipwork

- **Pagina's**: welke pagina het inloggen, het overzicht, het profiel, het zoeken en de vooraanmelding toont.
- **Werkgevers eerst goedkeuren**: staat aan. Een nieuwe werkgever kan pas zoeken als jij het account goedkeurt. Dat doe je bij **Gebruikers**, met de link *Goedkeuren*.
- **Reactietermijn**: hoeveel dagen een kandidaat heeft om op een aanbod te reageren.
- **Wie keek mee**: laat kandidaten zien hoe vaak hun profiel is bekeken. Dit is optioneel.
- **E-mailadres bevestigen**: staat aan. Nieuwe accounts krijgen eerst een bevestigingslink. Zet het alleen uit als de site (nog) geen mail kan versturen.
- **Standaard opnieuw klaarzetten**: knoppen om ontbrekende pagina's of menu's opnieuw aan te maken. Bestaande pagina's worden niet overschreven. De knop *Homepage opnieuw vullen* zet de homepage wel terug naar de standaardteksten.

## Hoe het werkt

**Rollen**
- *Kandidaat* (werkzoekende): heeft één anoniem profiel en krijgt aanbiedingen.
- *Werkgever*: heeft een bedrijfsprofiel, zoekt kandidaten en stuurt aanbiedingen.

Beide rollen komen niet in wp-admin. Alles gaat via de pagina's op de site.

**De flow**
1. Een kandidaat maakt een account en vult het profiel in vijf stappen in. Daarna zet de kandidaat het profiel online.
2. Een werkgever maakt een account en vult het bedrijfsprofiel in, ook "Wie je zoekt". Jij keurt het account goed.
3. De werkgever ziet matches met een matchpercentage, of zoekt zelf met filters. De werkgever bewaart kandidaten en stuurt een aanbod met salaris.
4. De kandidaat kiest *Ja*, *Ja, maar* (met een tegenvoorstel) of *Nee*. Bij *Ja, maar* kan de werkgever akkoord gaan, een nieuw voorstel doen of stoppen.
5. Na een ja ziet de werkgever naam en contactgegevens. Daarna kan de werkgever melden dat de kandidaat is aangenomen. Jij krijgt dan een mail.

**Privacy**
- Werkgevers zien een code (zoals K-1010) en geen naam, tot de kandidaat ja zegt.
- Kandidaatprofielen staan niet in de zoekfunctie van WordPress, de REST API, feeds of de sitemap.
- Een kandidaat kan bedrijven blokkeren. Die vinden het profiel dan niet.

## Wat niet getest is

Zie ook `TESTKLAAR.md`: wat er nog moet gebeuren voordat je de site door echte mensen laat testen.

Alles is getest in een lokale WordPress 6.6 met alle rollen: account maken, profiel invullen, zoeken, bewaren, een aanbod sturen, "Ja, maar", akkoord, ja en aangenomen. Wat nog niet getest is:

- **De blok-editor** is in versie 2.2 alleen kort getest: blokken kiezen en het paneel *Opmaak* met de nieuwe ruimte-velden. Probeer grote wijzigingen eerst op een testkopie.
- **E-mails**. Er was geen mailserver. Test dit na het installeren van de SMTP-plugin.
- **Overstappen met de echte gegevens** van joey-ridder.nl. Doe dit eerst op een kopie.

### Kortere menubalk (4.4)

- **Menu voor bezoekers** gaat van tien naar vijf links, plus de knop *Account maken*:
  *Kandidaten* · *Zo werkt het* ▾ (*Zo werkt het*, *Privacy*, *Vragen*) · *Prijzen* · *Over ons* ▾ (*Over ons*, *Blog*, *Nieuws*, *Contact*) · *Inloggen*.
- **Bestaande sites**: dit gebeurt één keer bij de update, en alleen als het bezoekersmenu meer dan zes links naast elkaar heeft. Er wordt niets verwijderd of hernoemd: de links schuiven alleen onder *Zo werkt het* en *Over ons*. Links die je zelf al onder een andere link had gezet, blijven staan. Ontbreekt *Zo werkt het* of *Over ons* in je menu, dan blijven de links van dat groepje naast elkaar staan.
- **Terugzetten**: bij **Instellingen > Flipwork > Standaard opnieuw klaarzetten** staat de knop *Bezoekersmenu van vóór versie 4.4 terugzetten*. Die zet de links weer naast elkaar in de oude volgorde en zet de grens van zes links uit.
- **Grens van zes**: zie *Menu's aanpassen* hierboven. Geldt ook voor de menu's van kandidaten en werkgevers (die hebben er standaard vier).
- **Footer**: de standaardkolom *Platform* heeft er *Jouw privacy* en *Vragen* bij, zodat alles uit de uitklapmenu's ook onderaan staat.


### KvK-nummer bij werkgevers (4.7)

- **Account maken**: kies je *Werkgever*, dan verschijnt het veld *KvK-nummer*. Het is verplicht en moet 8 cijfers zijn (spaties en punten mogen, die halen we weg). Werkzoekenden zien het veld niet.
- **Goedkeuren**: bij **Gebruikers** staat in de kolom *Flipwork* het KvK-nummer als link naar het KvK-register op KVK.nl. Ook op de pagina van de gebruiker en in het *Bedrijfsprofiel* in wp-admin. Ontbreekt het nummer (oudere accounts), dan staat er in rood *Geen KvK-nummer ingevuld*.
- **Mail aan jou**: de mail *Nieuwe werkgever om goed te keuren* noemt het KvK-nummer, met dezelfde link. Heb je die mailtekst zelf aangepast, dan komt de regel *KvK-nummer: …* er vanzelf onder. Je kunt ook `{kvk}` in je eigen tekst zetten.
- **Bedrijfsprofiel**: het KvK-nummer is verplicht en kan de werkgever zelf wijzigen. Klopt het niet, dan wordt de rest wel opgeslagen. Kandidaten zien het nummer nooit.
- **Vooraanmelding**: werkgevers vullen ook hier hun KvK-nummer in. In het blok kun je het veld uitzetten of optioneel maken. Het nummer staat in **Aanmeldingen** (met link) en in de CSV.
- **Privacyverklaring**: de standaardtekst noemt nu het KvK-nummer. Een privacyverklaring die al op je site staat, past de update niet aan. Zet daar zelf bij *Als werkgever* in de regel over je account: *bedrijfsnaam, KvK-nummer, e-mailadres en wachtwoord (versleuteld). Het KvK-nummer is verplicht: daarmee controleren we in het openbare Handelsregister van de KVK of je bedrijf bestaat. Kandidaten zien je KvK-nummer niet.*

### Voorbeelden in de blokkenkiezer (4.8)

- Zweef je in de editor bij **+** (Blokken) over een Flipwork-blok, dan zie je rechts een voorbeeld van het blok met de standaardteksten in plaats van *Geen voorbeeld beschikbaar*. Dat geldt voor alle 42 blokken, ook de vier scrollblokken.
- Blokken die normaal een echt bericht, profiel of ingevulde instellingen nodig hebben (*Artikel*, *Kandidaatprofiel*, *Mijn profiel*, *Bedrijfsgegevens*), tonen een fictief voorbeeld als er nog niets is. Staan er al profielen of gegevens op de site, dan zie je die.
- Blokken voor één rol tonen het voorbeeld voor die rol: *Kandidaten voor bezoekers* als bezoeker, *Welkom*, *Overzicht* en *Mijn profiel* als werkzoekende.
- Het voorbeeld wordt nooit opgeslagen. Voeg je het blok toe, dan krijg je gewoon de standaardteksten.
- Voorbeeldwaarden aanpassen of toevoegen: `wordpress/plugin/flipwork-core/includes/voorbeelden.php`.

### Overzichtelijker kandidaatprofiel (4.10)

- Het profiel van een kandidaat staat nu op een iets donkerdere achtergrond, met elk onderwerp in een eigen witte kaart: de kop, *Over mij*, *Werkervaring*, *Projecten*, *Opleiding en certificaten* en *Contactgegevens*.
- De kop heeft een gekleurde band (zonder profielfoto) en de kerngegevens (vakgebied, ervaring, regio, werkplek, beschikbaar) staan in een rij met scheidingslijntjes eronder.
- Elke kaart heeft een kop met een icoon en een lijn eronder. Werkervaring staat als tijdlijn, projecten als lichte tegels en opleiding en contactgegevens naast elkaar.
- Wat verborgen blijft tot een ja, is niet veranderd. Heb je `kandidaat.php` in je eigen thema overschreven, neem de nieuwe opzet dan over uit `wordpress/plugin/flipwork-core/templates/kandidaat.php`.

### Aanbiedingen duidelijker in "Zo draait het om" (4.8.1)

- Elke kaart die binnenvliegt heeft nu bovenaan een blauw label **Aanbod van werkgever** met een envelopje, en daaronder *van Groenwerk Utrecht*. Zo zie je meteen dat het aanbiedingen van bedrijven zijn.
- Onderaan het profiel telt een balk mee terwijl de kaarten binnenkomen: *1 aanbod van een werkgever*, *2 aanbiedingen van werkgevers*, *3 aanbiedingen van werkgevers*. Op mobiel staat alleen het label (er is geen ruimte voor de teller).
- De teksten pas je aan in het blok, bij *Moment 3 en 4: de aanbiedingen*. Maak het label leeg om het weg te halen. Blokken die al op je site staan, krijgen het label en de teller vanzelf na de update.

### Zoeken op functie: alleen echt gelijke beroepen (4.10.2)

- Zoekt een werkgever op een functie, dan vindt hij ook andere namen voor **hetzelfde** vak: *hovenier* vindt *tuinman*, *leraar* vindt *docent*, *boekhouder* vindt *financieel administrateur*. Naburige vakken tellen niet meer mee.
- Webdesigner, webdeveloper en websitespecialist (WordPress, WooCommerce, beheer en controles) zijn nu drie aparte groepen. Ook accountant en boekhouder, verpleegkundige en verzorgende, kok en keukenmedewerker, vrachtwagenchauffeur en bezorger, recruiter en HR-adviseur, klantenservice en servicedesk zijn uit elkaar gehaald.
- Losse onderwerpen en tools ("website", "wordpress", "marketing") zijn uit de lijst. Die stonden in veel profielen die niets met het vak te maken hebben. Op een tool zoek je met het filter *Vaardigheden*.
- Een andere naam telt alleen als los woord: *chef-kok* vindt *kok*, maar niet *kokosnoot*, en *programmeur* vindt geen *projectontwikkelaar*. Meervouden werken wel (*tuinmannen*, *leraren*, *koks*).
- De zin op de pagina *Zo werkt het* is aangepast: "zoek je een hovenier, dan vind je ook een tuinman." Stond de oude zin nog ongewijzigd op een pagina, dan wordt die bij de update vervangen.
- De lijst staat in `wordpress/plugin/flipwork-core/includes/zoeken.php` (`flipwork_zoek_synoniemen`). Aanvullen kan met het filter `flipwork_zoek_synoniemen`.

### Logo dat omdraait bij scrollen (4.11)

- In de kop staat nu het logo uit de huisstijl: de profielkaart met het woordmerk Flipwork.
- Bovenaan de pagina staat het logo stil. Scrol je een stukje naar beneden (40 pixels), dan draait de kaart om. De achterkant is precies gelijk aan de voorkant, dus het logo ziet er daarna hetzelfde uit. Scrol je weer helemaal naar boven, dan draait hij terug.
- Staat bij de bezoeker "beweging beperken" aan, dan draait er niets.
- Kies je in het blok *Kop met menu* een logo als afbeelding, dan staat die afbeelding er (zonder animatie). Vul je bij *Logo als tekst* iets anders in dan Flipwork, dan staat die tekst naast de kaart.
- De voet houdt het tekstlogo.

### Logo dat omdraait, ook met een eigen logo-afbeelding (4.11.1)

- Staat er in het blok *Kop met menu* een logo als afbeelding, dan draait nu ook daarvan de kaart om als je scrolt. Alleen het linkerdeel van de afbeelding draait, de naam en de tagline staan stil.
- Nieuw in het blok, onder *Logo*: **Kaart in het logo draait om als je scrolt** (standaard aan) en **Breedte van de kaart in de logo-afbeelding** (standaard 31 procent, dat past bij het Flipwork-logo met tagline). Draait er een stukje tekst mee, maak het getal dan kleiner.
- Bij "minder beweging" staat het logo stil.

### Knoppen op smalle schermen (4.11.2)

- Op telefoons (tot 480 pixels breed) mag de tekst van een grote knop nu over twee regels lopen. Zo past bijvoorbeeld *Account maken als werkgever* onderaan *Kandidaten zoeken* weer in beeld.

### Testfeedback op de teksten (4.12.0)

Bij de update past de plugin één keer de teksten op je pagina's aan (de oude versie blijft als revisie bewaard). Alleen letterlijke oude standaardteksten worden vervangen; teksten die je zelf schreef blijven staan.

- Kapotte regeleinden zoals "ja-maar.nnGeen brieven" en "gesprek.nnGeen stapels" worden weer een lege regel.
- De privacybelofte klopt nu met de veelgestelde vragen: "Blokkeer je werkgever, dan ziet die je profiel niet" in plaats van "Je werkgever kijkt niet mee" (homepage en Over ons).
- Over ons zegt niet meer "geen matches", want ingelogd zie je een matchpercentage. Nu: "Geen swipen en geen likes. Een bedrijf stuurt een echt aanbod, met functie en salaris."
- Nieuwe koppen die iets beweren: "10% bij aanname, of €195 per kandidaat die ja zegt" (prijzen) en "Zonder salaris kan een bedrijf geen aanbod sturen" (verschil). Het fotoblok "Het aanbod komt naar jou toe" heet nu "Geen brieven, geen vacaturelijsten", omdat de hero dat verhaal al vertelt. Pas je je prijzen aan, pas dan ook de kop van het prijzenblok aan.
- Koppen eindigen niet meer met een punt, ook koppen die al op je pagina's staan ("Zo werkt het, stap voor stap" in plaats van "... stap voor stap."). Een punt midden in een kop blijft staan. De vormgeving van de koppen verandert niet.
- Eén slogan: **Bedrijven vinden jou**, zoals in het logo en de sitetitel. De grote kop op de homepage wordt "Bedrijven vinden jou", net als de kop op Zo werkt het en de tekst onder het logo in de footer. De oproep in de footer heet nu kort "Laat je vinden", net als het slot van de homepage.
- De werkplek "Op kantoor" heet nu "Op locatie", zodat het ook klopt bij een hovenier of elektricien.
- De optellende cijfers beginnen niet meer even onder nul.
- Op een pagina met het blok *Homepage: slot met grote kop* staat onderaan geen tweede oproep meer ("Laat je vinden door bedrijven die bij je passen").
- De testfase-melding noemt het echte aantal profielen dat online staat. Het blok *Snel kandidaten zoeken* toont voortaan standaard echte aantallen in plaats van voorbeeldaantallen.
- Een nieuwe homepage krijgt geen blok met ervaringen (quotes) meer, omdat er tijdens de test nog geen echte ervaringen zijn.

### Pagina Voor bedrijven (4.13.0)

Er is een nieuwe pagina **Voor bedrijven** (`/voor-bedrijven/`): alles wat een werkgever moet weten op één pagina, gemaakt van de bestaande blokken. Elke tekst pas je aan in de editor.

- Op de pagina: hoe het werkt voor werkgevers (van aanmelden met KvK-nummer tot aannemen), wat je wel en niet ziet van een kandidaat, de vaste regels (zonder salaris geen aanbod, geen filter op leeftijd of geslacht, alleen gecontroleerde bedrijven, de blokkeerlijst), de prijzen, veelgestelde vragen van werkgevers en een slot met de knoppen *Maak een werkgeversaccount* en *Bekijk kandidaten*.
- De knop *Maak een werkgeversaccount* opent het aanmeldformulier met "Werkgever" al gekozen. In een linkveld kan dat ook zelf: `pagina:registreren?rol=werkgever`.
- In het bezoekersmenu wordt de link **Prijzen** de link **Voor bedrijven**, op dezelfde plek. Het menu blijft vijf links naast elkaar. Had je al een link "Voor werkgevers" of "Voor bedrijven", dan gaat die naar de nieuwe pagina en verdwijnt de losse link Prijzen. In de footer staat *Voor bedrijven* op de plek van *Prijzen*.
- Van de homepage gaat het prijzenblok af (ook de versie als liniaal). De homepage is voor werkzoekenden; de verwijzingen naar werkgevers blijven: de link *Bekijk de prijzen* in de hero (bij "Ik zoek personeel") gaat naar de prijzen op Voor bedrijven, en de knop van het fotoblok *Voor werkgevers* heet *Alles voor bedrijven*, als je die knop niet zelf had aangepast.
- De oude pagina Prijzen (`/prijzen/`) stuurt door naar de prijzen op Voor bedrijven, zodat oude links blijven werken. Zet je Voor bedrijven offline, dan toont Prijzen weer zichzelf.
- Dit gebeurt één keer, bij de update. De oude homepage blijft als revisie bewaard.

### Lagere tarieven: €24,95 per ja, 5% bij aanname (4.16.0)

Het model blijft hetzelfde als in 4.15, alleen de bedragen zakken: **€24,95 per kandidaat die ja zegt**, en bij een aanname **5% van het bruto jaarsalaris, min de €24,95**. Bij €4.000 per maand is dat €24,95 bij de ja, €2.375,05 bij de aanname en €2.400 in totaal.

Bij de update gebeurt één keer:

- **Instellingen > Flipwork > Kosten**: stond het bedrag per ja op 49,95 (of nog op 195) en het percentage op 7,5 (of nog op 10), dan worden dat 24,95 en 5. Heb je zelf andere bedragen ingevuld, dan verandert er niets.
- **Algemene voorwaarden, artikel 7**: de bedragen worden de nieuwe, als de tekst nog die van de plugin is. De datum bovenaan wordt die van de update.
- **Vragen op Voor bedrijven** (*Wanneer betaal ik?*, het rekenvoorbeeld en *Wat als meer kandidaten ja zeggen?*) krijgen de nieuwe bedragen, als je ze niet zelf had aangepast.
- Het prijzenblok, de calculator, het aanbodformulier en *Kandidaat aangenomen melden* nemen de bedragen altijd uit de instellingen.

Kom je van 4.14, dan gaat de site in één keer naar de nieuwe tarieven.

### Eén prijsmodel voor werkgevers, met calculator (4.15.0)

Werkgevers kiezen niet meer tussen twee tarieven. Voor iedereen geldt: **€49,95 per kandidaat die ja zegt**, en bij een aanname **7,5% van het bruto jaarsalaris, min de €49,95** die voor die ja al betaald is. Voor een aanname betaal je dus nooit meer dan 7,5%. Bedragen exclusief btw.

Bij de update gebeurt één keer:

- **Instellingen > Flipwork > Kosten**: het tarief heet *Gratis (testfase)* of *Betaald*. Stond het op Per contact of Per aanname, dan wordt het Betaald; Gratis blijft Gratis. Stond het bedrag nog op 195 en het percentage op 10, dan worden dat 49,95 en 7,5. Een eigen bedrag blijft staan. Het bedrag per ja mag centen hebben.
- **Algemene voorwaarden, artikel 7**: de twee tarieven worden *Bij een ja* en *Bij een aanname* (min het bedrag per ja), met wanneer je welke factuur krijgt. Alleen als de tekst nog die van de plugin is; heb je artikel 7 zelf aangepast, pas het dan met de hand aan. De datum bovenaan wordt die van de update. Laat de wijziging meenemen in de controle door een jurist.
- **Prijzenblok op Voor bedrijven**: kop *€49,95 per ja, 7,5% bij aanname*, de rijen *Bij een ja* en *Bij aanname*, en eronder een **calculator**: vul een bruto maandsalaris in en je ziet wat de ja kost, wat er bij de aanname nog bij komt, het totaal, en een bureau ter vergelijking. De calculator zet je uit in de blokinstellingen. In de teksten van het blok worden `{ja}` en `{pct}` de bedragen uit de instellingen, zodat ze altijd kloppen.
- **Vragen op Voor bedrijven**: *Wanneer betaal ik?* wordt drie vragen: wanneer je betaalt, een rekenvoorbeeld (€4.000 per maand: €49,95 bij de ja, €3.550,05 bij de aanname, €3.600 in totaal) en wat er gebeurt als meer kandidaten ja zeggen.
- **Overal**: "per contact of per aanname" wordt "een klein bedrag per ja, de rest bij een aanname". Het kostenkader in het aanbodformulier en bij *Kandidaat aangenomen melden* legt de aftrek uit.

Alleen letterlijke oude standaardteksten worden vervangen; eigen teksten blijven staan. Oude versies blijven als revisie bewaard.

### Privacy, voorwaarden en testpunten (4.14.0)

Bij de update past de plugin één keer je pagina's en menu's aan. Oude versies blijven als revisie bewaard. In Flipwork-blokken worden alleen letterlijke oude standaardteksten vervangen; eigen teksten blijven staan.

- **Openbaar profiel is een keuze van de kandidaat.** Stond *Instellingen > Flipwork > Wie staat erin* aan, dan was tot nu toe iedereen die online stond openbaar. Nu krijgt de kandidaat bij *Mijn profiel* (stap 4) één vinkje: "Toon mijn profiel ook aan bezoekers zonder account". Standaard uit, ook voor bestaande kandidaten: wie openbaar wil blijven, zet het vinkje zelf aan. Tot dan staan er minder of geen profielen op *Kandidaten zoeken* voor bezoekers.
- **Blokkeerlijst**: de teksten beloven geen "nooit" meer. Een geblokkeerd bedrijf ziet je profiel niet als het is ingelogd en kan je geen aanbod sturen; bij een openbaar profiel kan het uitgelogd wel kijken, zonder naam. Dat staat bij de blokkeerlijst, in de vragen, het privacyblok en de privacyverklaring.
- **Salaris op de profielpagina**: bovenaan staat niet meer dat het salaris verborgen blijft tot een ja. Werkgevers met een account zien een bandbreedte, bezoekers niet.
- **Wat een bedrijf na een ja ziet** is overal dezelfde lijst (profielpagina en privacyverklaring komen uit één functie): voor- en achternaam; e-mail, telefoon en LinkedIn; cv; namen van werkgevers; klanten bij projecten en links naar werk. Korte teksten zeggen "naam, contactgegevens en cv, en de namen van je werkgevers en klanten". Het veld *Huidige werkgever* ziet geen enkel bedrijf (het label zegt nu "Alleen jij").
- **Algemene voorwaarden**: de pagina krijgt volledige voorwaarden voor werkzoekenden en werkgevers, met de tarieven uit *Instellingen > Flipwork > Kosten*, en wordt gepubliceerd. Bij account maken ga je akkoord met de voorwaarden én de privacyverklaring; we bewaren wanneer en welke versie (gebruikersmeta `flipwork_akkoord`).
- **Voornaam**: overal staat dat de voornaam verplicht is en dat een bedrijf hem pas na een ja ziet.
- **Wie ziet wie**: "Pas als de kandidaat ja zegt, zien ze elkaar" wordt "De kandidaat ziet bij een aanbod meteen welk bedrijf het is. Zegt de kandidaat ja, dan krijgen ze elkaars naam en contactgegevens."
- **Werkgeversaccount**: het aanmeldformulier vraagt de naam van de contactpersoon (verplicht, alleen voor werkgevers). Die staat in het bedrijfsprofiel en de kandidaat ziet hem na een ja.
- **Tijdlijn**: "Zo kan een eerste week eruitzien" wordt "Zo kunnen de eerste dagen eruitzien, van profiel tot kennismaking".
- **Eén privacypagina**: de privacyverklaring is de enige privacypagina, met bovenaan "Kort gezegd". Menulinks naar *Jouw privacy* gaan naar de privacyverklaring en heten *Privacy*; de link in de footer verdwijnt; `/jouw-privacy/` stuurt door. De privacyverklaring krijgt de nieuwe tekst als het nog de tekst van de plugin was.

**Laat een jurist nalopen** (dit is geen juridisch advies): of Flipwork als handelsnaam bij de KVK staat; de definitie van jaarsalaris en de termijn van twaalf maanden voor een aanname na een ja; btw (exclusief, of geen btw bij de kleineondernemersregeling); de betaaltermijn van 14 dagen; de beperking van aansprakelijkheid (en de uitzondering voor consumenten); de opzegtermijn van 30 dagen bij wijzigingen; een minimumleeftijd voor werkzoekenden; de grondslag toestemming voor het openbare profiel en de bewaartermijnen in de privacyverklaring.
