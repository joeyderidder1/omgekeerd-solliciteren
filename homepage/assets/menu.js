/*
  Flipwork: één vast menu per rol.

  Gebruik op een pagina:
    <div data-menu data-rol="kandidaat" data-pagina="overzicht"></div>
    <script src="assets/menu.js"></script>
    ...
    <div data-voet data-rol="kandidaat"></div>

  Rollen: bezoeker, kandidaat (de werkzoekende), werkgever.
  data-rol="auto" leest de rol uit het adres: index.html?rol=kandidaat of ?rol=werkgever.
  Zonder rol in het adres is het de bezoeker. Zo is er één homepage voor iedereen.

  Wil je een menu aanpassen? Dan pas je alleen MENUS hieronder aan.
  Alle pagina's van die rol krijgen dan hetzelfde menu.
*/
(function () {
  'use strict';

  var MENUS = {
    bezoeker: {
      thuis: 'index.html',
      links: [
        { id: 'zo-werkt-het', tekst: 'Zo werkt het', href: 'index.html#zo-werkt-het' },
        { id: 'privacy', tekst: 'Privacy', href: 'index.html#privacy' },
        { id: 'prijzen', tekst: 'Prijzen', href: 'index.html#prijzen' },
        { id: 'vragen', tekst: 'Vragen', href: 'index.html#vragen' },
        { id: 'inloggen', tekst: 'Inloggen', href: 'inloggen.html' }
      ],
      knop: { id: 'aanmelden', tekst: 'Account maken', href: 'inloggen.html#aanmelden' }
    },
    kandidaat: {
      thuis: 'index.html?rol=kandidaat',
      links: [
        { id: 'home', tekst: 'Home', href: 'index.html?rol=kandidaat' },
        { id: 'overzicht', tekst: 'Aanbiedingen', href: 'kandidaat-overzicht.html', teller: 2 },
        { id: 'vragen', tekst: 'Vragen', href: 'index.html?rol=kandidaat#vragen' }
      ],
      wie: { naam: 'Sanne', letters: 'S', rol: 'kandidaat' },
      account: [
        { id: 'profiel', tekst: 'Mijn profiel', href: 'mijn-profiel.html' },
        { id: 'blokkeerlijst', tekst: 'Blokkeerlijst', href: 'mijn-profiel.html#blokkeerlijst' }
      ]
    },
    werkgever: {
      thuis: 'index.html?rol=werkgever',
      links: [
        { id: 'home', tekst: 'Home', href: 'index.html?rol=werkgever' },
        { id: 'overzicht', tekst: 'Overzicht', href: 'werkgever-overzicht.html' },
        { id: 'zoeken', tekst: 'Kandidaten zoeken', href: 'kandidaten-zoeken.html' },
        { id: 'vragen', tekst: 'Vragen', href: 'index.html?rol=werkgever#vragen' }
      ],
      wie: { naam: 'Groenwerk Utrecht', letters: 'GU', rol: 'werkgever' },
      account: [
        { id: 'bedrijf', tekst: 'Bedrijfsprofiel', href: 'werkgever-overzicht.html#bedrijfsprofiel' }
      ]
    }
  };

  function rolUitAdres() {
    var m = /[?&]rol=(kandidaat|werkgever)\b/.exec(location.search);
    return m ? m[1] : 'bezoeker';
  }
  function echteRol(r) { return r === 'auto' ? rolUitAdres() : (MENUS[r] ? r : 'bezoeker'); }

  function esc(s) {
    return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; });
  }

  // Het logo uit de huisstijl (horizontaal, kleur). De kaart staat er twee keer in: voor- en achterkant zijn
  // gelijk, zodat het logo na het omdraaien (bij scrollen) precies hetzelfde is. Zie menu.css.
  var KAART = '<svg viewBox="0 0 256 256" focusable="false"><path fill="#2842E0" transform="rotate(9 128 128)" d="M70 70H198A22 22 0 0 1 220 92V174A22 22 0 0 1 198 196H70A22 22 0 0 1 48 174V92A22 22 0 0 1 70 70Z"/><g transform="rotate(-7 128 128)"><path fill="#fff" d="M56 67H184A19 19 0 0 1 203 86V168A19 19 0 0 1 184 187H56A19 19 0 0 1 37 168V86A19 19 0 0 1 56 67Z"/><path fill="#0F1A3D" fill-rule="evenodd" d="M56 64H184A22 22 0 0 1 206 86V168A22 22 0 0 1 184 190H56A22 22 0 0 1 34 168V86A22 22 0 0 1 56 64Z M56 77H184A9 9 0 0 1 193 86V168A9 9 0 0 1 184 177H56A9 9 0 0 1 47 168V86A9 9 0 0 1 56 77Z"/><path fill="#0F1A3D" d="M71 104H165A7 7 0 0 1 172 111V125A7 7 0 0 1 165 132H71A7 7 0 0 1 64 125V111A7 7 0 0 1 71 104Z"/><path fill="#0F1A3D" d="M71 144H117A7 7 0 0 1 124 151V157A7 7 0 0 1 117 164H71A7 7 0 0 1 64 157V151A7 7 0 0 1 71 144Z"/></g></svg>';
  var MERK = '<span class="logo-kaart" aria-hidden="true"><span class="logo-kaart__draai">' +
    '<span class="logo-kaart__vlak">' + KAART + '</span>' +
    '<span class="logo-kaart__vlak logo-kaart__vlak--achter">' + KAART + '</span>' +
    '</span></span>' +
    '<svg class="logo-woord" viewBox="256 0 599 256" aria-hidden="true" focusable="false"><path fill="currentColor" d="M257.5 176V68H280.6V176ZM268.3 134.15V116.45H330.25V134.15ZM268.3 85.7V68H333.7V85.7Z M342.25 176V68H364.75V176Z M377.5 176V99.5H400V176ZM376.75 89.3V65H400.75V89.3Z M459.4 177.5Q448.45 177.5 441.85 172.4Q435.25 167.3 434.05 158.45L435.25 158.3V206.75H412.75V99.5H434.8V116.45L433.45 116.15Q435.1 107.75 442.45 102.88Q449.8 98 460.6 98Q470.95 98 478.52 102.88Q486.1 107.75 490.23 116.6Q494.35 125.45 494.35 137.45Q494.35 149.6 490 158.6Q485.65 167.6 477.85 172.55Q470.05 177.5 459.4 177.5ZM453.1 159.5Q461.05 159.5 466 153.8Q470.95 148.1 470.95 137.6Q470.95 127.1 465.92 121.55Q460.9 116 452.8 116Q445 116 439.98 121.62Q434.95 127.25 434.95 137.75Q434.95 148.25 439.98 153.88Q445 159.5 453.1 159.5Z M517.6 176 494.2 99.5H517.9L529.6 152.9H529L543.7 99.5H564.7L579.55 152.9H578.95L590.5 99.5H613.6L590.2 176H568.6L553.6 122.75H554.2L539.2 176Z M655.15 177.5Q642.55 177.5 633.03 172.47Q623.5 167.45 618.17 158.38Q612.85 149.3 612.85 137.45Q612.85 125.6 618.17 116.75Q623.5 107.9 633.03 102.95Q642.55 98 655.15 98Q667.9 98 677.42 102.95Q686.95 107.9 692.2 116.75Q697.45 125.6 697.45 137.45Q697.45 149.3 692.12 158.38Q686.8 167.45 677.28 172.47Q667.75 177.5 655.15 177.5ZM655.15 159.8Q660.4 159.8 664.67 157.1Q668.95 154.4 671.5 149.38Q674.05 144.35 674.05 137.3Q674.05 126.95 668.58 121.33Q663.1 115.7 655.15 115.7Q647.2 115.7 641.73 121.4Q636.25 127.1 636.25 137.3Q636.25 144.35 638.8 149.38Q641.35 154.4 645.62 157.1Q649.9 159.8 655.15 159.8Z M704.2 176V99.5H726.25V117.5H726.7V176ZM726.7 136.1 724.75 117.95Q727.45 108.2 733.6 103.1Q739.75 98 748.9 98Q751.75 98 753.1 98.6V119.6Q752.35 119.3 751 119.23Q749.65 119.15 747.7 119.15Q736.9 119.15 731.8 122.98Q726.7 126.8 726.7 136.1Z M758.65 176V68H781.15V176ZM807.7 176 775.9 136.25 806.95 99.5H832.9L796.45 139.7L797.5 132.65L834.4 176Z"/></svg>';

  function kop(rol, pagina) {
    var m = MENUS[rol];
    var h = '';
    h += '<a class="skip" href="#inhoud">Naar de inhoud</a>';
    h += '<header class="site-header" id="site-header" data-rol="' + esc(rol) + '">';
    h += '<div class="wrap header-row">';
    h += '<a class="logo logo--merk" href="' + m.thuis + '" aria-label="Flipwork, naar de homepage">' + MERK + '</a>';
    h += '<button class="menu-toggle" id="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav">';
    h += '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>Menu</button>';
    h += '<nav class="site-nav" id="site-nav" aria-label="Hoofdmenu">';
    m.links.forEach(function (l) {
      var huidig = l.id === pagina ? ' aria-current="page"' : '';
      var teller = l.teller ? '<span class="nav-badge"><span class="visually-hidden">, </span>' + l.teller + '<span class="visually-hidden"> nieuw</span></span>' : '';
      h += '<a href="' + l.href + '"' + huidig + '>' + esc(l.tekst) + teller + '</a>';
    });
    if (m.knop) {
      h += '<a class="btn btn--primary btn--small nav-cta" href="' + m.knop.href + '">' + esc(m.knop.tekst) + '</a>';
    }
    if (m.wie) {
      var inAccount = m.account.some(function (a) { return a.id === pagina; });
      h += '<div class="acct' + (inAccount ? ' is-current' : '') + '">';
      h += '<button type="button" class="who" id="acct-knop" aria-expanded="false" aria-controls="acct-menu">';
      h += '<span><span class="visually-hidden">Account van </span>' + esc(m.wie.naam) + '</span><b aria-hidden="true">' + m.wie.letters + '</b>';
      h += '<svg class="chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>';
      h += '<ul class="acct-menu" id="acct-menu">';
      h += '<li class="acct-wie">' + esc(m.wie.naam) + ', ingelogd als ' + m.wie.rol + '</li>';
      m.account.forEach(function (a) {
        h += '<li><a href="' + a.href + '"' + (a.id === pagina ? ' aria-current="page"' : '') + '>' + esc(a.tekst) + '</a></li>';
      });
      h += '<li><a class="nav-out" href="index.html">Uitloggen</a></li>';
      h += '</ul></div>';
    }
    h += '</nav></div></header>';
    return h;
  }

  function voet(rol) {
    var m = MENUS[rol];
    var h = '<footer class="site-footer"><div class="wrap footer-row">';
    h += '<a class="logo" href="' + m.thuis + '">Flipwork<i aria-hidden="true"></i></a>';
    h += '<span>&copy; 2026 Flipwork. Ontwerp met fictieve gegevens.</span>';
    h += '<nav class="rolwissel" aria-label="Bekijk het ontwerp als"><span>Bekijk als:</span>';
    [['bezoeker', 'Bezoeker', 'index.html'], ['kandidaat', 'Kandidaat', 'index.html?rol=kandidaat'], ['werkgever', 'Werkgever', 'index.html?rol=werkgever']].forEach(function (r) {
      h += '<a href="' + r[2] + '"' + (r[0] === rol ? ' aria-current="true"' : '') + '>' + r[1] + '</a>';
    });
    h += '<a href="overzicht.html">Alle pagina\'s</a></nav>';
    h += '</div></footer>';
    return h;
  }

  function vervang(el, html) {
    var t = document.createElement('div');
    t.innerHTML = html;
    var p = el.parentNode;
    while (t.firstChild) p.insertBefore(t.firstChild, el);
    p.removeChild(el);
  }

  function bouw() {
    var plek = document.querySelector('[data-menu]');
    if (!plek) return;
    var rol = echteRol(plek.getAttribute('data-rol'));
    document.documentElement.setAttribute('data-rol', rol);
    vervang(plek, kop(rol, plek.getAttribute('data-pagina')));

    var toggle = document.getElementById('menu-toggle');
    var nav = document.getElementById('site-nav');
    var header = document.getElementById('site-header');
    function sluitNav() { toggle.setAttribute('aria-expanded', 'false'); nav.classList.remove('is-open'); }
    toggle.addEventListener('click', function () {
      var open = toggle.getAttribute('aria-expanded') !== 'true';
      toggle.setAttribute('aria-expanded', String(open));
      nav.classList.toggle('is-open', open);
    });
    nav.addEventListener('click', function (e) { if (e.target.closest('a')) { sluitNav(); sluitAcct(); } });

    // Accountmenu onder de initialen
    var knop = document.getElementById('acct-knop');
    var acct = knop && knop.parentNode;
    function sluitAcct() { if (knop) { knop.setAttribute('aria-expanded', 'false'); acct.classList.remove('is-open'); } }
    if (knop) {
      knop.addEventListener('click', function () {
        var open = knop.getAttribute('aria-expanded') !== 'true';
        knop.setAttribute('aria-expanded', String(open));
        acct.classList.toggle('is-open', open);
      });
      document.addEventListener('click', function (e) { if (!acct.contains(e.target)) sluitAcct(); });
    }
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      if (knop && acct.classList.contains('is-open')) { sluitAcct(); knop.focus(); }
      else if (nav.classList.contains('is-open')) { sluitNav(); toggle.focus(); }
    });

    var zet = function () {
      header.classList.toggle('is-scrolled', window.scrollY > 8);
      // Bovenaan staat het logo stil; een stukje naar beneden draait de kaart om (en terug als je weer bovenaan bent).
      header.classList.toggle('is-omgedraaid', window.scrollY > 40);
    };
    window.addEventListener('scroll', zet, { passive: true });
    zet();
  }

  function bouwVoet() {
    var v = document.querySelector('[data-voet]');
    if (v) vervang(v, voet(echteRol(v.getAttribute('data-rol'))));
  }

  window.flipworkMenus = MENUS;
  window.flipworkRol = rolUitAdres;
  // Het script staat direct onder de plaatshouder, dus het menu staat er meteen.
  bouw();
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bouwVoet);
  else bouwVoet();
})();
