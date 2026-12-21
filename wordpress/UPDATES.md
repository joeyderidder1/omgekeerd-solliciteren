# Updates via wp-admin

## Overstap naar de naam Flipwork (plugin 4.0.0, thema 3.0.0)

Vanaf plugin 4.0.0 heet alles Flipwork: de plugin (map `flipwork-core`), het thema (map `flipwork`), de blokken, de instellingen en de rollen. Een site op 3.5 of ouder zet je zo over:

1. Maak eerst een back-up van de database en van `wp-content` (bij je hostingpartij of met een back-upplugin).
2. Ga naar **Dashboard > Updates** en klik op **Opnieuw controleren**. De plugin staat er met versie 4.0.0. Klik op **Plugins bijwerken**. Bij het thema verschijnt geen update; dat is goed, dat gaat vanzelf mee.
3. Open daarna een willekeurige pagina van de site of van wp-admin. Bij dat eerste bezoek gebeurt in een paar seconden:
   - Flipwork Core en het Flipwork-thema komen op hun nieuwe plek te staan en worden actief;
   - instellingen, gebruikers en rollen, kandidaatprofielen, aanbiedingen, pagina's, menu's, blokken, shortcodes, je aanpassingen in de Site-editor, de e-maillog en de vooraanmeldingen worden omgezet naar de nieuwe namen. Er gaat niets verloren;
   - in lopende tekst (ook de sitetitel en je mailteksten) wordt de oude naam *Flipwork*.
4. In wp-admin staat daarna een groene melding met wat je zelf nog moet nakijken: webadressen of e-mailadressen met de oude naam (die laat de overstap staan, omdat ze nog kunnen werken) en pagina's die een andere vacaturesite bij naam noemen. De oude plugin- en themamap worden vanzelf opgeruimd; lukt dat niet, dan staat in de melding welke map je zelf weghaalt.

Heb je in `wp-config.php` een token of het uitzetten van updates ingesteld, hernoem die regels dan naar `FLIPWORK_GITHUB_TOKEN` en `FLIPWORK_UPDATES_UIT`.

Liever met de hand? Upload eerst `flipwork-thema-3.0.0.zip` bij **Weergave > Thema's** (activeren hoeft niet), daarna `flipwork-core-4.0.0.zip` bij **Plugins** en activeer Flipwork Core. De oude plugin wordt dan vanzelf uitgezet en je gegevens worden omgezet; de oude plugin verwijder je daarna zelf onder **Plugins**.

Voor de ontwikkelaar: de overstap staat in `wordpress/plugin/flipwork-core/includes/overstap.php` en `wordpress/overstap/`. De release bevat daarvoor één extra zip met de oude pluginnaam, omdat sites op 3.5 alleen naar die naam zoeken. Als elke site op 4.0.0 of hoger staat, mogen die twee en de regel in `.github/workflows/wordpress-release.yml` weg.

Vanaf plugin **Flipwork Core 2.6.0** en thema **Flipwork 2.3.0** hoef je geen zips meer te uploaden. WordPress haalt nieuwe versies zelf op uit GitHub, en je installeert ze onder **Dashboard > Updates** met één klik, net als bij elke andere plugin.

## Eenmalig: de nieuwe versie installeren

De versie die nu op je site staat, weet nog niet dat er updates op GitHub staan. Daarom upload je één keer nog met de hand:

1. Ga naar de releases van de repository: https://github.com/joeyderidder1/omgekeerd-solliciteren/releases
2. Download bij de nieuwste release `flipwork-core-2.6.0.zip` en `flipwork-thema-2.3.0.zip` (onder *Assets*).
3. In WordPress: **Plugins > Nieuwe plugin > Plugin uploaden**, kies `flipwork-core-2.6.0.zip` en klik op **Vervangen door geüpload bestand**.
4. **Weergave > Thema's > Nieuw thema > Thema uploaden**, kies `flipwork-thema-2.3.0.zip` en klik weer op **Vervangen**.

Je instellingen, pagina's, profielen en menu's blijven gewoon staan.

## Daarna: updates in wp-admin

Komt er een nieuwe versie, dan zie je die binnen zes uur bij **Dashboard > Updates** en in de lijst bij **Plugins** of **Thema's**. Wil je niet wachten, klik dan op **Opnieuw controleren** bovenaan **Dashboard > Updates**. Werkt dat bij jou nog niet in één keer (plugin ouder dan 3.0.1), wacht dan een minuut en klik nog een keer.

Wil je dat updates vanzelf worden geïnstalleerd, klik dan bij **Plugins** naast Flipwork Core op **Automatische updates inschakelen** (en bij het thema hetzelfde). Advies: laat dat uit zolang Flipwork in de testfase is, zodat je een update eerst bekijkt.

## Hoe een nieuwe versie ontstaat

Je hoeft hier zelf niets voor te doen:

1. Een wijziging aan de plugin of het thema verhoogt het versienummer (bij de plugin op twee plekken in `flipwork-core.php`, bij het thema in `style.css`).
2. Zodra die wijziging op `main` staat (de pull request is samengevoegd), maakt GitHub automatisch een release met de twee zips. Dat doet `.github/workflows/wordpress-release.yml`. Je ziet het onder het tabblad **Actions** van de repository.
3. Zonder hoger versienummer komt er geen release, en dus ook geen update in WordPress.

Maak zelf geen losse releases op GitHub zonder deze zips: WordPress kijkt alleen naar de nieuwste release.

## Is er een toegangstoken nodig?

**Nee.** De repository is openbaar, dus WordPress kan de releases zonder wachtwoord ophalen. (Gecontroleerd op 21 november 2026.)

Maak je de repository later privé, dan stoppen de updates totdat je een token instelt:

1. Maak op GitHub een token: **Settings > Developer settings > Personal access tokens > Fine-grained tokens > Generate new token**.
   - *Repository access*: alleen `omgekeerd-solliciteren`.
   - *Permissions*: alleen **Contents: Read-only**.
   - Kies een vervaldatum (bijvoorbeeld een jaar) en zet een herinnering om hem te vernieuwen.
2. Zet hem in `wp-config.php` op de server, boven de regel `/* That's all, stop editing! */`:

   ```php
   define( 'FLIPWORK_GITHUB_TOKEN', 'github_pat_...' );
   ```

Waarom zo: `wp-config.php` staat niet in de database, niet in de code op GitHub en is niet via de browser te openen. Zet het token dus nooit in de plugin, het thema, een instelling in wp-admin of een bericht. Het token wordt alleen meegestuurd naar `api.github.com`, nooit naar de browser of een andere website, en heeft alleen leesrechten op deze ene repository.

## Veiligheid

- WordPress accepteert alleen zips uit de releases van precies deze repository. Een andere downloadlink wordt genegeerd.
- Alleen beheerders kunnen updates installeren. Kandidaten en werkgevers komen niet in wp-admin.
- Is GitHub even onbereikbaar, dan gebeurt er niets: je ziet dan gewoon geen update, en wp-admin wordt er niet traag van.
- Updates via GitHub tijdelijk uitzetten kan in `wp-config.php` met `define( 'FLIPWORK_UPDATES_UIT', true );`
