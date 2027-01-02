/* Flipwork: gedeelde onderdelen op elke pagina.
   - Kop: menuknop op mobiel, accountmenu onder de initialen, lijntje onder de kop bij scrollen.
   - Pop-ups: een knop met data-open="id" opent <dialog id="id">. data-vul (JSON) vult velden op naam,
     data-tekst-vul (JSON) vult [data-tekst="sleutel"]. data-close sluit.
   - Formulieren met data-ajax versturen zonder de pagina te verlaten (zonder JavaScript werkt alles ook):
       data-ajax           in een pop-up: daarna het blok [data-klaar]
       data-ajax="vervang" daarna het blok [data-ajax-doel] opnieuw ophalen
       data-ajax="toggle"  bewaren aan/uit
   - Elementen met class="reveal" komen in beeld als je ernaartoe scrollt.
   UI-details (versie 2.5):
   - Uitklapmenu's ([data-uitklap]) openen met hover, met een "veilige driehoek" naar het menu toe, of met klikken.
   - Snel naar (Ctrl K / Cmd K): spring naar elke pagina uit het menu, of zoek meteen kandidaten.
   - Elk formulier krijgt een eenmalige sleutel mee (_flipwork_sleutel), zodat dubbel versturen nooit dubbel uitvoert.
   - Bewaren reageert meteen (optimistic update) en "Niet meer bewaard" kun je ongedaan maken.
   - Pop-ups op de telefoon (onderaan het scherm) veeg je naar beneden weg.
   - Overgangen (View Transitions) en animaties staan uit bij "minder beweging".
   Design-hacks (versie 3.4):
   - Verstuurknoppen worden uitgeschakeld en krijgen een ander label zolang het verzoek loopt.
   - Formulieren met novalidate controleren een veld als je het verlaat (of bij versturen), niet bij elke
     toets. Staat er een fout, dan verdwijnt die live zodra het klopt.
   - Een verzoek dat blijft hangen stopt na een tijd en geeft een melding met "Opnieuw proberen".
   - Meldingen (toasts) pauzeren met de muis erop en als het tabblad verborgen is.
   - Ankerlinks landen onder de vaste kop: de hoogte van de kop staat in --fw-kop-h.
   Foutenbalk en vinkjes (versie 4.5):
   - Klopt er iets niet in een formulier, dan staat onderin een vaste melding met elke fout. Een klik op een
     fout brengt je naar dat veld (ook in een andere stap of een dichtgeklapt blok) en zet de cursor erin.
   - Achter een veld dat goed is ingevuld staat een groen vinkje (met de tekst "Klopt" voor schermlezers).
     Lege optionele velden krijgen geen vinkje. */
(function () {
  'use strict';
  var minder = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.documentElement.classList.add('js');

  var fijn = window.matchMedia ? matchMedia('(hover: hover) and (pointer: fine)') : { matches: false };
  var smal = window.matchMedia ? matchMedia('(max-width: 960px)') : { matches: false };

  /* ---------- Sluiten met Escape of de terugknop (predictive back op Android) ----------
     Wat open staat (menu, uitklapmenu) sluit met Escape. Waar de browser CloseWatcher kent, sluit
     dezelfde gebaar ook met de terug-veeg van Android, in plaats van de pagina te verlaten. */
  var openLijst = [];
  function bijOpen(item) {
    if (openLijst.indexOf(item) < 0) openLijst.push(item);
    if (window.CloseWatcher && !item.w) {
      try { item.w = new CloseWatcher(); item.w.onclose = function () { item.w = null; item.sluit(true); }; } catch (e) { item.w = null; }
    }
  }
  function bijDicht(item) {
    var i = openLijst.indexOf(item);
    if (i >= 0) openLijst.splice(i, 1);
    if (item.w) { var w = item.w; item.w = null; w.destroy(); }
  }
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape' || !openLijst.length || document.querySelector('dialog[open]')) return;
    var item = openLijst[openLijst.length - 1];
    if (item.w) return; // CloseWatcher handelt Escape zelf af
    e.preventDefault();
    item.sluit(true);
  });

  /* ---------- Uitklapmenu's met een veilige driehoek ----------
     Je gaat met de muis van de knop naar het menu. Ga je daarbij schuin over een stukje buiten het menu
     (de driehoek tussen je muis en de bovenkant van het menu), dan blijft het menu open. Zo sluit het
     niet per ongeluk als je diagonaal naar een link verderop beweegt (de "Amazon safe triangle"). */
  function inDriehoek(p, a, b, c) {
    function kant(p1, p2, p3) { return (p1.x - p3.x) * (p2.y - p3.y) - (p2.x - p3.x) * (p1.y - p3.y); }
    var d1 = kant(p, a, b), d2 = kant(p, b, c), d3 = kant(p, c, a);
    var neg = d1 < 0 || d2 < 0 || d3 < 0, pos = d1 > 0 || d2 > 0 || d3 > 0;
    return !(neg && pos);
  }
  function driehoek(start, r) {
    var m = 6; // een paar pixels speling rond het menu
    if (start.y <= r.top) return [start, { x: r.left - m, y: r.top }, { x: r.right + m, y: r.top }];
    if (start.y >= r.bottom) return [start, { x: r.left - m, y: r.bottom }, { x: r.right + m, y: r.bottom }];
    if (start.x <= r.left) return [start, { x: r.left, y: r.top - m }, { x: r.left, y: r.bottom + m }];
    return [start, { x: r.right, y: r.top - m }, { x: r.right, y: r.bottom + m }];
  }
  var uitklappers = [];
  function uitklap(box) {
    var knop = box.querySelector('.uitklap-knop'), menu = box.querySelector('.uitklap-menu');
    if (!knop || !menu || box._uitklap) return;
    box._uitklap = true;
    var item = { sluit: function (focus) { zet(false); if (focus) knop.focus(); } };
    var viaHover = false, hoverTijd = 0, timer = null, start = null;
    uitklappers.push(item);
    function zet(open) {
      if ((knop.getAttribute('aria-expanded') === 'true') === open) return;
      knop.setAttribute('aria-expanded', String(open));
      box.classList.toggle('is-open', open);
      if (open) {
        uitklappers.forEach(function (o) { if (o !== item) o.sluit(false); });
        bijOpen(item);
      } else {
        viaHover = false; start = null;
        document.removeEventListener('mousemove', volg);
        bijDicht(item);
      }
    }
    function hoverMag() { return fijn.matches && !smal.matches; }
    function volg(e) {
      if (!start) return;
      var p = { x: e.clientX, y: e.clientY };
      if (box.contains(e.target)) { clearTimeout(timer); return; }
      var t = driehoek(start, menu.getBoundingClientRect());
      clearTimeout(timer);
      if (inDriehoek(p, t[0], t[1], t[2])) {
        // Op weg naar het menu: open houden. Blijft de muis stilstaan in de driehoek, dan sluit het na even.
        timer = setTimeout(function () { zet(false); }, 350);
        start = p; // de driehoek schuift mee, zodat hij steeds smaller wordt richting het menu
      } else {
        timer = setTimeout(function () { zet(false); }, 90);
      }
    }
    knop.addEventListener('click', function () {
      var open = knop.getAttribute('aria-expanded') === 'true';
      // Net met de muis geopend? Dan maakt een klik het menu vast in plaats van het te sluiten.
      if (open && viaHover && Date.now() - hoverTijd < 600) { viaHover = false; return; }
      viaHover = false;
      zet(!open);
    });
    knop.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') {
        e.preventDefault(); zet(true);
        var eerste = menu.querySelector('a, button:not([hidden])'); if (eerste) eerste.focus();
      }
    });
    menu.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
      var links = Array.prototype.filter.call(menu.querySelectorAll('a, button'), function (el) { return el.offsetParent !== null; });
      var i = links.indexOf(document.activeElement);
      if (i < 0) return;
      e.preventDefault();
      links[(i + (e.key === 'ArrowDown' ? 1 : links.length - 1)) % links.length].focus();
    });
    box.addEventListener('mouseenter', function () {
      if (!hoverMag()) return;
      clearTimeout(timer);
      document.removeEventListener('mousemove', volg);
      start = null;
      if (knop.getAttribute('aria-expanded') !== 'true') {
        timer = setTimeout(function () { viaHover = true; hoverTijd = Date.now(); zet(true); }, 70);
      }
    });
    box.addEventListener('mouseleave', function (e) {
      if (!hoverMag()) return;
      clearTimeout(timer);
      if (knop.getAttribute('aria-expanded') !== 'true') return;
      if (!viaHover && box.contains(document.activeElement)) return; // met klikken of toetsen geopend: blijft open
      start = { x: e.clientX, y: e.clientY };
      document.addEventListener('mousemove', volg);
      timer = setTimeout(function () { zet(false); }, 350);
    });
    document.addEventListener('click', function (e) { if (!box.contains(e.target)) zet(false); });
    box.addEventListener('focusout', function (e) { if (e.relatedTarget && !box.contains(e.relatedTarget)) zet(false); });
  }

  /* ---------- Kop ---------- */
  function kop() {
    var header = document.getElementById('site-header');
    if (!header) return;
    var toggle = document.getElementById('menu-toggle');
    var nav = document.getElementById('site-nav');
    if (toggle && nav) {
      var navItem = { sluit: function (focus) { zet(false); if (focus) toggle.focus(); } };
      var zet = function (open) {
        toggle.setAttribute('aria-expanded', String(open));
        nav.classList.toggle('is-open', open);
        if (open) bijOpen(navItem); else bijDicht(navItem);
      };
      toggle.addEventListener('click', function () { zet(toggle.getAttribute('aria-expanded') !== 'true'); });
    }
    header.querySelectorAll('[data-uitklap]').forEach(uitklap);
    // Hoogte van de vaste kop, voor scroll-padding-top: een kop die naar #anker springt, valt er nooit onder.
    var kopH = function () { document.documentElement.style.setProperty('--fw-kop-h', header.offsetHeight + 'px'); };
    kopH();
    if (window.ResizeObserver) new ResizeObserver(kopH).observe(header); else window.addEventListener('resize', kopH);
    var lijn = function () {
      header.classList.toggle('is-scrolled', window.scrollY > 8);
      // Bovenaan staat het logo stil; een stukje naar beneden draait de kaart om (en terug als je weer bovenaan bent).
      header.classList.toggle('is-omgedraaid', window.scrollY > 40);
    };
    window.addEventListener('scroll', lijn, { passive: true });
    lijn();
  }

  /* ---------- Pop-ups ---------- */
  function vulFormulier(d, data) {
    Object.keys(data || {}).forEach(function (naam) {
      var v = data[naam] == null ? '' : String(data[naam]);
      d.querySelectorAll('[name="' + naam + '"]').forEach(function (el) {
        if (el.type === 'radio' || el.type === 'checkbox') el.checked = el.value === v;
        else el.value = v;
      });
    });
  }
  function vulTekst(d, data) {
    Object.keys(data || {}).forEach(function (k) {
      d.querySelectorAll('[data-tekst="' + k + '"]').forEach(function (el) { el.textContent = data[k]; });
    });
    // Een tekst die alleen soms nodig is (data-tekst-verberg): verborgen als hij leeg is.
    d.querySelectorAll('[data-tekst-verberg]').forEach(function (el) {
      var k = el.getAttribute('data-tekst');
      el.textContent = (data && data[k]) || '';
      el.hidden = !el.textContent;
    });
  }
  function json(el, attr) {
    try { return JSON.parse(el.getAttribute(attr) || '{}'); } catch (e) { return {}; }
  }
  function zetKlaar(d, klaar) {
    var f = d.querySelector('form');
    var k = d.querySelector('[data-klaar]');
    if (f && k) { f.hidden = klaar; k.hidden = !klaar; }
  }
  function toonFouten(form, errors) {
    var box = form.querySelector('[data-fouten]');
    var lijst = [], eerste = null;
    // Fouten die bij een veld horen, komen bij dat veld en in de foutenbalk. De rest komt bovenin.
    Object.keys(errors || {}).forEach(function (k) {
      var el = veldBijSleutel(form, k);
      if (el) { toonVeldFout(el, tekstVan(errors[k])); if (!eerste) eerste = el; } else lijst.push(errors[k]);
    });
    form._losseFouten = lijst.map(tekstVan);
    if (eerste || lijst.length) { form._gecontroleerd = true; vinkjesNa(form); }
    werkBalkBij(form);
    if (!lijst.length && eerste) { if (box) { box.innerHTML = ''; box.hidden = true; } gaNaarVeld(eerste); return; }
    if (!box) { if (lijst.length) alertRegio(lijst.join(' ')); return; }
    box.innerHTML = '';
    if (!lijst.length) { box.hidden = true; return; }
    var ul = document.createElement('ul');
    lijst.forEach(function (t) { var li = document.createElement('li'); li.innerHTML = t; ul.appendChild(li); });
    box.appendChild(ul);
    box.hidden = false;
    box.setAttribute('tabindex', '-1');
    box.focus();
  }

  /* ---------- Toetsen tonen (shortcut hints) ----------
     <kbd class="toets" data-toets="k"> wordt "⌘K" op een Mac en "Ctrl K" elders. Alleen zichtbaar met een muis. */
  var mac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
  function toetsTekst(t) { return t === 'esc' ? 'Esc' : (t.length === 1 && t !== '/' ? (mac ? '⌘' : 'Ctrl ') + t.toUpperCase() : t); }
  function toetsen(root) {
    (root || document).querySelectorAll('[data-toets]').forEach(function (k) { if (!k.textContent) k.textContent = toetsTekst(k.getAttribute('data-toets')); });
  }

  /* ---------- Korte melding onderin (toast), met "Ongedaan maken" ----------
     De tijd loopt niet door zolang de muis erop staat, de focus erin zit of het tabblad verborgen is.
     Daarna gaat hij verder met de tijd die nog over was (minstens 2 seconden). */
  var regio, laatsteHerstel = null;
  function toastVast() { return document.hidden || regio.matches(':hover') || regio.contains(document.activeElement); }
  function toastPauze() {
    if (regio._start) { regio._rest = Math.max(0, regio._rest - (Date.now() - regio._start)); regio._start = 0; }
    clearTimeout(regio._t);
  }
  function toastVerder() {
    clearTimeout(regio._t);
    if (!regio.classList.contains('is-zichtbaar') || toastVast()) return;
    regio._rest = Math.max(2000, regio._rest);
    regio._start = Date.now();
    regio._t = setTimeout(function () { regio._start = 0; regio.classList.remove('is-zichtbaar'); laatsteHerstel = null; }, regio._rest);
  }
  function alertRegio(tekst, opties) {
    opties = opties || {};
    if (!regio) {
      regio = document.createElement('div');
      regio.className = 'fw-toast';
      regio.setAttribute('role', 'status');
      regio.innerHTML = '<span class="fw-toast-tekst"></span>';
      document.body.appendChild(regio);
      regio.addEventListener('mouseenter', toastPauze);
      regio.addEventListener('focusin', toastPauze);
      regio.addEventListener('mouseleave', function () { setTimeout(toastVerder, 0); });
      regio.addEventListener('focusout', function () { setTimeout(toastVerder, 0); });
      document.addEventListener('visibilitychange', function () { if (document.hidden) toastPauze(); else toastVerder(); });
    }
    regio.querySelector('.fw-toast-tekst').textContent = tekst;
    var oud = regio.querySelector('.fw-toast-actie');
    if (oud) oud.remove();
    laatsteHerstel = null;
    if (opties.herstel) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'fw-toast-actie';
      b.textContent = opties.actie || 'Ongedaan maken';
      if (fijn.matches && opties.toets !== false) { var k = document.createElement('kbd'); k.className = 'toets'; k.textContent = toetsTekst('z'); b.appendChild(k); }
      var fn = function () { laatsteHerstel = null; b.disabled = true; regio.classList.remove('is-zichtbaar'); opties.herstel(); };
      // Ctrl Z alleen voor echte "ongedaan maken"-acties, niet voor bijvoorbeeld "Opnieuw proberen".
      if (opties.toets !== false) laatsteHerstel = fn;
      b.addEventListener('click', fn);
      regio.appendChild(b);
    }
    regio._rest = opties.duur || (opties.herstel ? 7000 : 4000);
    regio._start = 0;
    regio.classList.add('is-zichtbaar');
    toastVerder();
  }
  function typtInVeld(el) { return el && (el.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName)); }
  document.addEventListener('keydown', function (e) {
    if (laatsteHerstel && (e.metaKey || e.ctrlKey) && !e.shiftKey && e.key.toLowerCase() === 'z' && !typtInVeld(e.target)) {
      e.preventDefault();
      laatsteHerstel();
    }
  });

  /* ---------- Overgangen (View Transitions) ---------- */
  function overgang(fn) {
    if (minder || !document.startViewTransition) { fn(); return; }
    document.startViewTransition(fn);
  }

  document.addEventListener('click', function (e) {
    var open = e.target.closest('[data-open]');
    if (open) {
      var d = document.getElementById(open.getAttribute('data-open'));
      if (d && typeof d.showModal === 'function') {
        e.preventDefault();
        zetKlaar(d, false);
        var f = d.querySelector('form');
        if (f && f.hasAttribute('data-ajax')) {
          var box = f.querySelector('[data-fouten]'); if (box) box.hidden = true;
          // Opnieuw geopend: oude meldingen weg, en velden tellen pas weer als je erin typt.
          f._gecontroleerd = false; f._losseFouten = [];
          Array.prototype.forEach.call(f.elements, function (el) { el._aangeraakt = false; if (el.getAttribute('aria-invalid')) toonVeldFout(el, ''); zetVinkje(el, false); });
          if (d._balk) { d._balk.hidden = true; d._balk._form = null; d._balk._n = 0; }
        }
        vulFormulier(d, json(open, 'data-vul'));
        vulTekst(d, json(open, 'data-tekst-vul'));
        d.dispatchEvent(new CustomEvent('flipwork:open', { detail: { opener: open } }));
        d.showModal();
        d._opener = open;
      }
      return;
    }
    var close = e.target.closest('[data-close]');
    if (close) { var dl = close.closest('dialog'); if (dl) { e.preventDefault(); dl.close(); } return; }

    var chip = e.target.closest('button.chip');
    if (chip) {
      var groep = chip.closest('[data-een]');
      if (groep) groep.querySelectorAll('button.chip').forEach(function (c) { c.setAttribute('aria-pressed', String(c === chip)); });
      else chip.setAttribute('aria-pressed', String(chip.getAttribute('aria-pressed') !== 'true'));
      chip.dispatchEvent(new CustomEvent('chip', { bubbles: true }));
    }
  });

  function dialogen() {
    document.querySelectorAll('dialog.modal').forEach(function (d) {
      if (d._klaar) return;
      d._klaar = true;
      d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
      veegWeg(d);
      d.addEventListener('close', function () {
        d.style.transform = ''; d.style.transition = '';
        if (d._opener && d._opener.focus) d._opener.focus();
        // Na een gelukte actie: pagina verversen, zodat alles klopt (status, tellers).
        if (d._herladen) { d._herladen = false; window.location.reload(); }
      });
    });
  }

  /* ---------- Pop-up wegvegen (swipe to dismiss) ----------
     Op de telefoon staat een pop-up als blad onderaan het scherm. Trek de bovenkant naar beneden om hem te
     sluiten; laat je eerder los, dan veert hij terug. */
  var alsBlad = window.matchMedia ? matchMedia('(max-width: 560px)') : { matches: false };
  function veegWeg(d) {
    var greep = d.querySelector('.modal-head') || d.querySelector('.modal-done');
    if (!greep) return;
    var y0 = 0, t0 = 0, dy = 0, bezig = false, id = null;
    greep.addEventListener('pointerdown', function (e) {
      if (e.pointerType !== 'touch' || !alsBlad.matches || e.target.closest('button, a, input, select, textarea, label')) return;
      bezig = true; id = e.pointerId; y0 = e.clientY; t0 = Date.now(); dy = 0;
      d.style.transition = 'none';
    });
    greep.addEventListener('pointermove', function (e) {
      if (!bezig || e.pointerId !== id) return;
      dy = Math.max(0, e.clientY - y0);
      if (dy > 4 && !greep.hasPointerCapture(id)) greep.setPointerCapture(id);
      // Iets weerstand, zodat het als een echt blad aanvoelt.
      d.style.transform = 'translateY(' + (dy < 40 ? dy : 40 + (dy - 40) * 0.9) + 'px)';
    });
    function los(e) {
      if (!bezig || e.pointerId !== id) return;
      bezig = false;
      var snelheid = dy / Math.max(1, Date.now() - t0);
      d.style.transition = minder ? 'none' : 'transform .26s cubic-bezier(.2, .8, .2, 1)';
      if (dy > Math.min(140, d.offsetHeight * 0.3) || (dy > 30 && snelheid > 0.6)) {
        d.style.transform = 'translateY(100%)';
        setTimeout(function () { d.close(); }, minder ? 0 : 200);
      } else {
        d.style.transform = '';
      }
    }
    greep.addEventListener('pointerup', los);
    greep.addEventListener('pointercancel', los);
  }

  /* ---------- Formulieren zonder herladen ---------- */
  /* Idempotency key: elke keer dat iemand bewust op Versturen drukt, een nieuwe sleutel. Gaat hetzelfde
     verzoek nog eens (dubbelklik, opnieuw proberen na een haperende verbinding), dan is de sleutel gelijk
     en voert de server het niet opnieuw uit. */
  function nieuweSleutel() {
    if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
    var s = ''; for (var i = 0; i < 4; i++) s += Math.random().toString(36).slice(2, 10);
    return (Date.now().toString(36) + '-' + s).slice(0, 60);
  }
  function zetSleutel(form) {
    if (!form.querySelector('[name="flipwork_action"]')) return;
    var veld = form.querySelector('input[name="_flipwork_sleutel"]');
    if (!veld) { veld = document.createElement('input'); veld.type = 'hidden'; veld.name = '_flipwork_sleutel'; form.appendChild(veld); }
    veld.value = nieuweSleutel();
  }
  /* ---------- Disable on submit: knop uit en ander label zolang het verzoek loopt ----------
     De knop houdt zijn stijl en breedte; alleen de tekst wordt "Versturen…" of "Opslaan…". aria-disabled in
     plaats van disabled, zodat de knop bij een gewoon formulier nog als "submitter" meegaat. */
  function bezigTekst(knop) {
    if (knop.hasAttribute('data-bezig')) return knop.getAttribute('data-bezig');
    var t = knop.textContent.toLowerCase();
    if (/inlog/.test(t)) return 'Inloggen…';
    if (/publiceren/.test(t)) return 'Publiceren…';
    if (/offline/.test(t)) return 'Offline halen…';
    if (/opslaan|bewaar/.test(t)) return 'Opslaan…';
    if (/verstuur|stuur|aanmeld|meld/.test(t)) return 'Versturen…';
    return 'Even geduld…';
  }
  function zetBezig(form, knop) {
    form.setAttribute('aria-busy', 'true');
    if (!knop || knop.tagName !== 'BUTTON' || knop._bezig) return function () { form.removeAttribute('aria-busy'); };
    knop._bezig = true;
    knop.setAttribute('aria-disabled', 'true');
    knop.classList.add('is-bezig-knop');
    var oud = null;
    if (!knop.children.length && knop.textContent.trim()) {
      oud = knop.textContent;
      knop.style.minWidth = knop.offsetWidth + 'px';
      knop.textContent = bezigTekst(knop);
    }
    return function () {
      knop._bezig = false;
      knop.removeAttribute('aria-disabled');
      knop.classList.remove('is-bezig-knop');
      if (oud !== null) { knop.textContent = oud; knop.style.minWidth = ''; }
      form.removeAttribute('aria-busy');
    };
  }

  /* ---------- Valideren bij verlaten van een veld of bij versturen, niet bij elke toets ----------
     Voor formulieren met novalidate (die zelf hun fouten tonen). Een veld krijgt pas een melding als je
     erin getypt hebt en het verlaat, of als je op versturen drukt. Staat er een melding, dan controleren we
     live bij elke toets, zodat hij verdwijnt zodra het klopt. De server controleert altijd nog een keer. */
  function controleert(form) {
    return form && form.hasAttribute('novalidate') && !form.hasAttribute('data-geen-controle') && form.method.toLowerCase() === 'post';
  }
  function telt(el) {
    return el.willValidate && el.type !== 'radio' && !el.closest('[hidden]');
  }
  function veldFout(el) {
    var v = el.validity;
    if (v.valueMissing || (el.required && el.type !== 'checkbox' && el.type !== 'file' && !String(el.value).trim())) {
      return el.type === 'checkbox' ? 'Vink dit aan om verder te gaan.' : (el.tagName === 'SELECT' ? 'Maak een keuze.' : 'Vul dit veld in.');
    }
    if (v.valid) return '';
    if (v.typeMismatch) return el.type === 'email' ? 'Dit lijkt geen e-mailadres. Bijvoorbeeld naam@bedrijf.nl.' : (el.type === 'url' ? 'Dit lijkt geen link. Begin met https://' : 'Controleer wat je hebt ingevuld.');
    if (v.tooShort) return 'Gebruik minstens ' + el.minLength + ' tekens.';
    if (v.badInput) return 'Vul alleen een getal in.';
    if (v.rangeUnderflow) return 'Vul ' + el.min + ' of meer in.';
    if (v.rangeOverflow) return 'Vul ' + el.max + ' of minder in.';
    if (v.stepMismatch) return 'Vul een heel getal in.';
    if (v.patternMismatch) return el.title || 'Controleer wat je hebt ingevuld.';
    return el.validationMessage || 'Controleer wat je hebt ingevuld.';
  }
  function foutVak(el, maak) {
    var ids = (el.getAttribute('aria-describedby') || '').split(/\s+/);
    for (var i = 0; i < ids.length; i++) {
      var x = ids[i] && document.getElementById(ids[i]);
      if (x && x.classList.contains('field-error')) return x;
    }
    if (!maak) return null;
    var span = document.createElement('span');
    span.className = 'field-error';
    span.id = (el.id || el.name || 'veld').replace(/[^\w-]/g, '-') + '-fout-js';
    var label = (el.type === 'checkbox') && el.closest('label');
    var veld = el.closest('.field');
    var groep = (el.type === 'checkbox' || el.type === 'radio') && el.closest('.chips');
    if (groep) groep.insertAdjacentElement('afterend', span);
    else if (label) label.insertAdjacentElement('afterend', span);
    else if (veld) veld.appendChild(span);
    else (el.closest('.euro') || el).insertAdjacentElement('afterend', span);
    el.setAttribute('aria-describedby', (ids.join(' ') + ' ' + span.id).trim());
    return span;
  }
  function toonVeldFout(el, tekst) {
    var vak = foutVak(el, !!tekst);
    if (tekst) {
      el.setAttribute('aria-invalid', 'true');
      vak.textContent = tekst;
      vak.hidden = false;
    } else {
      el.removeAttribute('aria-invalid');
      if (vak) { vak.textContent = ''; vak.hidden = true; }
    }
    if (tekst) zetVinkje(el, false);
    if (el.form) werkBalkBij(el.form);
  }
  /* Tesler: "www.bedrijf.nl" is gewoon een link. Ontbreekt https://, dan zetten wij het ervoor, in plaats van
     een foutmelding te geven. */
  function vulAan(el) {
    var v = el.type === 'url' ? el.value.trim() : '';
    if (v && !/^[a-z][a-z0-9+.-]*:/i.test(v) && /^[^\s]+\.[a-z]{2,}(\/|$)/i.test(v)) el.value = 'https://' + v;
  }
  function controleerVeld(el) { if (telt(el)) { vulAan(el); toonVeldFout(el, veldFout(el)); zetVinkje(el); } }
  document.addEventListener('focusout', function (e) {
    var el = e.target;
    if (!el.form || !controleert(el.form) || !el._aangeraakt) return;
    controleerVeld(el);
  });
  ['input', 'change'].forEach(function (soort) {
    document.addEventListener(soort, function (e) {
      var el = e.target;
      if (!el.form || !controleert(el.form)) return;
      el._aangeraakt = true;
      if (el.getAttribute('aria-invalid') === 'true') controleerVeld(el);
      // Een vinkje blijft alleen staan zolang het veld klopt; een nieuwe fout zie je pas als je het veld verlaat.
      else if (el.classList.contains('is-ok')) zetVinkje(el);
    });
  });
  /** Alle velden nalopen. Geeft het eerste foute veld terug, of null. */
  function controleerFormulier(form) {
    var eerste = null;
    form._gecontroleerd = true;
    form._losseFouten = [];
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!telt(el)) return;
      vulAan(el);
      var t = veldFout(el);
      toonVeldFout(el, t);
      if (t && !eerste) eerste = el;
    });
    vinkjesNa(form);
    if (eerste) {
      var box = form.querySelector('[data-fouten]');
      if (box) box.hidden = true;
      werkBalkBij(form, true);
      gaNaarVeld(eerste);
    }
    return eerste;
  }

  /** Naar een veld gaan: de stap van de profielwizard tonen, dichtgeklapte blokken openen, en de cursor erin. */
  function gaNaarVeld(el) {
    var d = el.parentNode;
    for (; d && d !== document; d = d.parentNode) { if (d.tagName === 'DETAILS' && !d.open) d.open = true; }
    function zet() {
      var doel = el.closest('.field, .check, .check-label, fieldset') || el;
      if (doel.scrollIntoView) doel.scrollIntoView({ block: 'center', behavior: minder ? 'auto' : 'smooth' });
      try { el.focus({ preventScroll: true }); } catch (e) { el.focus(); }
    }
    // In de profielwizard kan het foute veld in een andere stap staan: eerst die stap tonen.
    var stap = el.closest('.stap');
    if (stap && !stap.classList.contains('is-actief') && stap.id.indexOf('stap-') === 0) {
      location.hash = stap.id.slice(5);
      setTimeout(zet, 80);
    } else {
      zet();
    }
  }

  /* ---------- Foutenbalk: een vaste melding onderin met elke fout, en een knop naar het veld ----------
     Blijft staan zolang er iets niet klopt, ook als je wegscrolt of naar een andere stap gaat. In een pop-up
     staat hij boven de knoppen. Is alles opgelost, dan zegt hij dat even en verdwijnt hij. */
  function tekstVan(html) { var t = document.createElement('div'); t.innerHTML = String(html); return t.textContent.trim(); }
  function veldBijSleutel(form, k) {
    var extra = /^fw_extra_(.+)$/.exec(k);
    var namen = extra ? ['fw_extra[' + extra[1] + ']', 'fw_extra[' + extra[1] + '][]'] : [k, k + '[]', k + '_min'];
    if (k === 'tegen_salaris') namen.unshift('tegen_min');
    for (var i = 0; i < namen.length; i++) {
      var el = form.querySelector('[name="' + namen[i].replace(/"/g, '') + '"]:not([type="hidden"])');
      if (el && !el.closest('[hidden]')) return el;
    }
    return null;
  }
  function veldNaam(el) {
    var l = el.id && document.querySelector('label[for="' + el.id + '"]');
    if (!l && (el.type === 'checkbox' || el.type === 'radio')) {
      var fs = el.closest('fieldset');
      l = (fs && fs.querySelector('legend')) || el.closest('label');
    }
    if (!l) l = el.closest('label');
    var t = '';
    if (l) {
      var c = l.cloneNode(true);
      c.querySelectorAll('.tag, .fine, .va-opt, .visually-hidden, input, a.tag').forEach(function (x) { x.remove(); });
      t = c.textContent.replace(/\s+/g, ' ').trim();
    }
    t = t || el.getAttribute('aria-label') || el.placeholder || el.name;
    return t.length > 60 ? t.slice(0, 57).trim() + '…' : t;
  }
  function foutTekst(el) {
    var vak = foutVak(el, false);
    if (!vak && (el.type === 'checkbox' || el.type === 'radio')) {
      var fs = el.closest('fieldset'), fv = fs && fs.querySelector('.field-error');
      if (fv) vak = fv;
    }
    return vak && !vak.hidden ? vak.textContent.trim() : '';
  }
  function foutenVan(form) {
    var uit = [], gezien = {};
    Array.prototype.forEach.call(form.elements, function (el) {
      if (el.getAttribute('aria-invalid') !== 'true' || el.closest('[hidden]') || el.type === 'hidden') return;
      var sleutel = el.type === 'checkbox' || el.type === 'radio' ? 'n:' + el.name : 'e:' + (el.id || el.name);
      if (gezien[sleutel]) return;
      gezien[sleutel] = 1;
      uit.push({ el: el, naam: veldNaam(el), tekst: foutTekst(el) || 'Controleer wat je hebt ingevuld.' });
    });
    (form._losseFouten || []).forEach(function (t) { if (t) uit.push({ el: null, naam: '', tekst: t }); });
    return uit;
  }
  var paginaBalk = null;
  function maakBalk(inPopup) {
    var b = document.createElement('div');
    b.className = 'fw-foutbalk' + (inPopup ? ' fw-foutbalk--popup' : '');
    b.setAttribute('role', 'region');
    b.setAttribute('aria-label', 'Wat er nog niet klopt');
    b.hidden = true;
    b.innerHTML = '<div class="fw-foutbalk-kop"><span class="fw-foutbalk-ico" aria-hidden="true"></span><strong class="fw-foutbalk-titel"></strong>' +
      '<button type="button" class="fw-foutbalk-klap" aria-expanded="true">Verberg</button></div>' +
      '<ul class="fw-foutbalk-lijst"></ul><span class="visually-hidden" role="status" aria-live="polite" aria-atomic="true"></span>';
    var lijstId = 'fw-foutbalk-' + Math.random().toString(36).slice(2, 8);
    b.querySelector('.fw-foutbalk-lijst').id = lijstId;
    var klap = b.querySelector('.fw-foutbalk-klap');
    klap.setAttribute('aria-controls', lijstId);
    klap.addEventListener('click', function () {
      var open = klap.getAttribute('aria-expanded') !== 'true';
      klap.setAttribute('aria-expanded', String(open));
      klap.textContent = open ? 'Verberg' : 'Toon';
      b.classList.toggle('is-ingeklapt', !open);
      balkHoogte();
    });
    b.addEventListener('click', function (e) {
      var k = e.target.closest('[data-naar-veld]');
      if (k && k._el) gaNaarVeld(k._el);
    });
    return b;
  }
  function balkVoor(form) {
    var d = form.closest('dialog');
    if (d) {
      if (!d._balk) {
        d._balk = maakBalk(true);
        var voet = d.querySelector('.modal-foot');
        if (voet && voet.closest('form') === form) voet.insertBefore(d._balk, voet.firstChild); else form.appendChild(d._balk);
      }
      return d._balk;
    }
    if (!paginaBalk) {
      paginaBalk = maakBalk(false);
      document.body.appendChild(paginaBalk);
      if (window.ResizeObserver) new ResizeObserver(balkHoogte).observe(paginaBalk);
    }
    return paginaBalk;
  }
  function balkHoogte() {
    var aan = paginaBalk && !paginaBalk.hidden;
    document.body.classList.toggle('heeft-foutbalk', !!aan);
    document.documentElement.style.setProperty('--fw-balk-h', aan ? paginaBalk.offsetHeight + 'px' : '0px');
  }
  function aantalTekst(n) { return n === 1 ? '1 ding klopt nog niet' : n + ' dingen kloppen nog niet'; }
  /** De foutenbalk van dit formulier bijwerken (een keer per beurt, ook als veel velden tegelijk veranderen). */
  function werkBalkBij(form, aankondigen) {
    if (!form || !controleert(form) && !form.hasAttribute('data-ajax')) return;
    if (aankondigen) form._aankondigen = true;
    if (form._balkGepland) return;
    form._balkGepland = true;
    Promise.resolve().then(function () { form._balkGepland = false; tekenBalk(form); });
  }
  function tekenBalk(form) {
    var b = balkVoor(form);
    var fouten = document.contains(form) && !form.hidden ? foutenVan(form) : [];
    var hoort = b._form === form;
    var meld = b.querySelector('[role="status"]');
    clearTimeout(b._weg);
    if (!fouten.length) {
      if (!hoort || b.hidden) { if (hoort) b._n = 0; return; }
      b._n = 0;
      if (form._verstuurd || !document.contains(form) || form.hidden) { b.hidden = true; b._form = null; balkHoogte(); return; }
      b.classList.add('is-klaar');
      b.querySelector('.fw-foutbalk-titel').textContent = 'Alles klopt nu.';
      b.querySelector('.fw-foutbalk-lijst').innerHTML = '';
      clearTimeout(b._meldT);
      meld.textContent = 'Alles klopt nu.';
      b._weg = setTimeout(function () { b.hidden = true; b._form = null; b.classList.remove('is-klaar'); balkHoogte(); }, 2500);
      balkHoogte();
      return;
    }
    if (!hoort && b._form && b._form !== form && b._n && !form._aankondigen && !form._gecontroleerd) return; // Ander formulier heeft voorrang.
    b._form = form;
    b.classList.remove('is-klaar');
    b.querySelector('.fw-foutbalk-titel').textContent = aantalTekst(fouten.length);
    var ul = b.querySelector('.fw-foutbalk-lijst');
    ul.innerHTML = '';
    fouten.forEach(function (f) {
      var li = document.createElement('li');
      if (f.el) {
        var k = document.createElement('button');
        k.type = 'button';
        k.className = 'fw-foutbalk-item';
        k.setAttribute('data-naar-veld', '');
        k._el = f.el;
        k.innerHTML = '<span class="fw-foutbalk-naam"></span><span class="fw-foutbalk-tekst"></span><span class="fw-foutbalk-ga">Ga naar veld</span>';
        k.querySelector('.fw-foutbalk-naam').textContent = f.naam;
        k.querySelector('.fw-foutbalk-tekst').textContent = f.tekst;
        li.appendChild(k);
      } else {
        li.className = 'fw-foutbalk-los';
        li.textContent = f.tekst;
      }
      ul.appendChild(li);
    });
    var was = b.hidden;
    b.hidden = false;
    if (was || b._n !== fouten.length || form._aankondigen) {
      meld.textContent = '';
      var tekst = aantalTekst(fouten.length) + '. De lijst staat onderaan' + (form.closest('dialog') ? ', boven de knoppen.' : ' het scherm.');
      clearTimeout(b._meldT);
      b._meldT = setTimeout(function () { meld.textContent = tekst; }, 60);
    }
    form._aankondigen = false;
    b._n = fouten.length;
    balkHoogte();
  }

  /* ---------- Vinkjes achter velden die goed zijn ingevuld ----------
     Alleen in formulieren die we zelf controleren, na het verlaten van een veld of na versturen. Niet bij
     lege velden, aanvinkvakjes, keuzelijsten, bestanden of het inlogformulier (daar weten we het niet). */
  function kanVinkje(el) {
    if (!el.form || !controleert(el.form) || el.form.hasAttribute('data-geen-vinkjes') || el.closest('[data-geen-vinkje]')) return false;
    if (el.readOnly || el.disabled || !telt(el)) return false;
    return el.tagName === 'TEXTAREA' || (el.tagName === 'INPUT' && /^(text|email|url|tel|number|password|search)$/.test(el.type));
  }
  function okVak(el, maak) {
    var id = (el.id || el.name || 'veld').replace(/[^\w-]/g, '-') + '-ok';
    var s = document.getElementById(id);
    if (!s && maak) {
      s = document.createElement('span');
      s.id = id;
      s.className = 'visually-hidden fw-ok-tekst';
      s.textContent = 'Klopt.';
      (el.closest('.field') || el.parentNode).appendChild(s);
    }
    return s;
  }
  /** Vinkje zetten als het veld klopt en iets bevat; aan = false haalt het altijd weg. */
  function zetVinkje(el, aan) {
    if (!el || !el.classList || el.tagName === 'FORM') return;
    var ok = aan !== false && kanVinkje(el) && String(el.value).trim() !== '' && el.getAttribute('aria-invalid') !== 'true' && !veldFout(el);
    var had = el.classList.contains('is-ok');
    if (ok === had) return;
    el.classList.toggle('is-ok', ok);
    var vak = okVak(el, ok);
    var ids = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (x) { return x && (!vak || x !== vak.id); });
    if (ok) ids.push(vak.id);
    if (ids.length) el.setAttribute('aria-describedby', ids.join(' ')); else el.removeAttribute('aria-describedby');
  }
  function vinkjesNa(form) {
    Array.prototype.forEach.call(form.elements, function (el) { zetVinkje(el); });
  }

  /* Na een gewone POST met fouten (zonder JavaScript gecontroleerd door de server): velden met een rode tekst
     koppelen, de foutenbalk tonen en vinkjes zetten bij wat wel klopt. */
  function foutenVanServer(root) {
    (root || document).querySelectorAll('form').forEach(function (form) {
      if (!controleert(form)) return;
      var gevonden = false;
      form.querySelectorAll('.field-error').forEach(function (s, i) {
        if (s.hidden || !s.textContent.trim()) return;
        var el = null;
        var veld = s.closest('.field');
        if (veld) el = veld.querySelector('input:not([type="hidden"]), select, textarea');
        if (!el) { var vorig = s.previousElementSibling; el = vorig && (vorig.matches('input, select, textarea') ? vorig : vorig.querySelector('input:not([type="hidden"]), select, textarea')); }
        if (!el) { var fs = s.closest('fieldset'); el = fs && fs.querySelector('input:not([type="hidden"]), select, textarea'); }
        if (!el) return;
        if (!s.id) s.id = (el.id || el.name || 'veld').replace(/[^\w-]/g, '-') + '-fout-' + i;
        var ids = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
        if (ids.indexOf(s.id) < 0) { ids.push(s.id); el.setAttribute('aria-describedby', ids.join(' ')); }
        el.setAttribute('aria-invalid', 'true');
        gevonden = true;
      });
      if (!gevonden && !form.querySelector('[aria-invalid="true"]')) return;
      form._gecontroleerd = true;
      vinkjesNa(form);
      werkBalkBij(form, true);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { foutenVanServer(); });
  else foutenVanServer();

  /* Versturen: eerst controleren. Gewone formulieren (zonder data-ajax) maar één keer versturen; de server
     vangt de rest op met de sleutel. */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var submitter = e.submitter || null;
    if (controleert(form) && !(submitter && submitter.hasAttribute('formnovalidate')) && controleerFormulier(form)) {
      e.preventDefault();
      return;
    }
    if (form.hasAttribute('data-ajax') && window.fetch) return;
    if (!form.querySelector('[name="flipwork_action"]')) return;
    if (form._verstuurd) { e.preventDefault(); return; }
    form._verstuurd = true;
    // Na een vastgelopen poging (zie hieronder) gaat dezelfde sleutel mee, zodat het niet dubbel gebeurt.
    if (!form._herhaal) zetSleutel(form);
    var klaar = zetBezig(form, submitter || form.querySelector('button[type="submit"], button:not([type])'));
    form._klaar = function () { clearTimeout(form._hang); klaar(); };
    // Komt er na 20 seconden nog niets, dan mag je het opnieuw proberen (met dezelfde sleutel).
    form._hang = setTimeout(function () { form._verstuurd = false; form._herhaal = true; klaar(); }, 20000);
  }, true);
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    document.querySelectorAll('form').forEach(function (f) { f._verstuurd = false; f._herhaal = false; if (f._klaar) f._klaar(); });
  });

  /** fetch die niet eeuwig blijft wachten: na ms milliseconden afbreken (dan volgt de foutmelding). */
  function haal(url, opties, ms) {
    opties = opties || {};
    if (!window.AbortController) return fetch(url, opties);
    var c = new AbortController(), t = setTimeout(function () { c.abort(); }, ms || 20000);
    opties.signal = c.signal;
    return fetch(url, opties).finally(function () { clearTimeout(t); });
  }

  function verstuur(form, submitter, fd, stil) {
    if (!fd) {
      try { fd = new FormData(form, submitter || undefined); } catch (err) {
        fd = new FormData(form);
        if (submitter && submitter.name) fd.append(submitter.name, submitter.value);
      }
    }
    if (!stil) form.classList.add('is-bezig');
    return haal(form.getAttribute('action') || window.location.href, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: { 'X-Flipwork-Ajax': '1', 'Accept': 'application/json' }
    }, 25000).then(function (r) { return r.json(); }).finally(function () { form.classList.remove('is-bezig'); });
  }

  /** Een stuk van de pagina opnieuw ophalen (na Ja, Nee of een reactie op een tegenvoorstel). */
  function ververs(el) {
    var metId = el.id ? el : el.closest('[id]');
    return haal(window.location.href, { credentials: 'same-origin' }, 15000)
      .then(function (r) { return r.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var nieuw = metId && doc.getElementById(metId.id);
        if (nieuw) {
          metId.replaceWith(nieuw);
          var kop = nieuw.querySelector('[role="status"], .offer-state, h3, h2');
          if (kop) { kop.setAttribute('tabindex', '-1'); kop.focus({ preventScroll: true }); }
          document.dispatchEvent(new CustomEvent('flipwork:ververst', { detail: { el: nieuw } }));
        } else if (metId) {
          metId.remove();
        }
        // Tellers in het menu en de tabs bijwerken
        ['.nav-badge', '[data-tab-teller]'].forEach(function (sel) {
          var oud = document.querySelectorAll(sel), vers = doc.querySelectorAll(sel);
          oud.forEach(function (o, i) { if (vers[i]) o.textContent = vers[i].textContent; });
        });
      })
      .catch(function () {
        // De actie is gelukt, alleen het bijwerken van de pagina niet. Zeg dat, met een knop om te verversen.
        alertRegio('Gelukt, maar deze pagina kon niet worden bijgewerkt.', { actie: 'Pagina verversen', toets: false, duur: 10000, herstel: function () { window.location.reload(); } });
      });
  }

  /* Bewaren aan/uit: de knop wisselt meteen (optimistic update). Lukt het niet, dan springt hij terug.
     Klik je snel een paar keer, dan gaan de verzoeken netjes na elkaar. */
  function bewaarMeteen(form) {
    var knop = form.querySelector('[aria-pressed]');
    var keuze = form.querySelector('[name="keuze"]');
    if (!knop || !keuze) return false;
    var was = knop.getAttribute('aria-pressed') === 'true';
    var aan = !was;
    zetSleutel(form);
    var fd = new FormData(form);
    fd.set('keuze', aan ? 'aan' : 'uit');
    function toon(staat) {
      knop.setAttribute('aria-pressed', String(staat));
      if (knop.hasAttribute('data-aan')) knop.textContent = staat ? knop.getAttribute('data-aan') : knop.getAttribute('data-uit');
      keuze.value = staat ? 'uit' : 'aan';
    }
    toon(aan);
    form._rij = (form._rij || Promise.resolve()).then(function () {
      return verstuur(form, null, fd, true).then(function (res) {
        if (!res || !res.ok) throw new Error('mislukt');
        toon(!!res.bewaard);
        if (!res.bewaard) alertRegio(res.melding || 'Niet meer bewaard.', { herstel: function () { form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true })); } });
        else if (res.melding) alertRegio(res.melding);
      }).catch(function () {
        toon(was);
        alertRegio('Dat lukte niet. Controleer je verbinding en probeer het opnieuw.');
      });
    });
    return true;
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    var soort = form.getAttribute('data-ajax');
    if (soort === null || !window.fetch || e.defaultPrevented) return;
    if (soort === 'toggle') { e.preventDefault(); if (!bewaarMeteen(form)) form.submit(); return; }
    // Al onderweg (Enter twee keer, dubbelklik): niet nog eens.
    if (form.classList.contains('is-bezig')) { e.preventDefault(); return; }
    var submitter = e.submitter || null;
    var alleenBewaren = submitter && submitter.hasAttribute('data-bewaar-knop');
    if (!alleenBewaren && form.hasAttribute('novalidate')) {
      // Eigen controle: verplichte velden
      var leeg = Array.prototype.filter.call(form.querySelectorAll('[required]'), function (el) { return !String(el.value).trim(); });
      if (leeg.length) {
        e.preventDefault();
        leeg.forEach(function (el) { el.setAttribute('aria-invalid', 'true'); });
        toonFouten(form, { leeg: 'Vul de verplichte velden in: ' + leeg.map(function (el) { var l = form.querySelector('label[for="' + el.id + '"]'); return l ? l.firstChild.textContent.trim() : el.name; }).join(', ') + '.' });
        leeg[0].focus();
        return;
      }
    }
    e.preventDefault();
    zetSleutel(form);
    var klaar = zetBezig(form, submitter || form.querySelector('button[type="submit"]:not([formnovalidate])'));
    verstuur(form, submitter).then(function (res) {
      klaar();
      if (!res || !res.ok) { toonFouten(form, (res && res.errors) || { form: 'Dat lukte niet. Wat je invulde staat er nog: probeer het opnieuw.' }); return; }
      if (soort === 'vervang') {
        var doel = form.closest('[data-ajax-doel]') || form;
        if (res.melding) alertRegio(res.melding);
        ververs(doel);
        return;
      }
      var d = form.closest('dialog');
      if (d) {
        var tekst = d.querySelector('[data-klaar-tekst]');
        if (alleenBewaren && tekst && res.melding) tekst.textContent = res.melding;
        var kop = d.querySelector('[data-klaar] h2');
        if (alleenBewaren && kop) kop.textContent = 'Bewaard';
        zetKlaar(d, true);
        d._herladen = true;
        var f = d.querySelector('[data-klaar] h2, [data-klaar] [tabindex]');
        if (f) f.focus();
        return;
      }
      if (res.url) { window.location.href = res.url; return; }
      if (res.melding) alertRegio(res.melding);
    }).catch(function () {
      // Lukt het niet via JavaScript (geen verbinding, te lang geen antwoord), dan gewoon versturen. Dezelfde
      // sleutel gaat mee, dus wat al gelukt was gebeurt niet nog een keer.
      form.removeAttribute('data-ajax');
      if (submitter && submitter.name) {
        var h = document.createElement('input'); h.type = 'hidden'; h.name = submitter.name; h.value = submitter.value; form.appendChild(h);
      }
      form.submit();
    });
  });
  document.addEventListener('input', function (e) { if (e.target.getAttribute && e.target.getAttribute('aria-invalid') === 'true' && !controleert(e.target.form) && String(e.target.value).trim()) e.target.removeAttribute('aria-invalid'); });

  /* ---------- In beeld schuiven ---------- */
  function reveal(root) {
    var items = (root || document).querySelectorAll('.reveal:not(.is-in)');
    if (minder || !('IntersectionObserver' in window)) { items.forEach(function (el) { el.classList.add('is-in'); }); return; }
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -10% 0px' });
    items.forEach(function (el) { io.observe(el); });
  }

  /* ---------- Snel naar (command menu): Ctrl K of Cmd K ---------- */
  var snel = null;
  function snelItems() {
    var gezien = {}, items = [];
    document.querySelectorAll('#site-nav a[href], #acct-menu a[href]').forEach(function (a) {
      var t = a.textContent.replace(/\s+/g, ' ').trim(), href = a.href;
      if (!t || gezien[href]) return;
      gezien[href] = true;
      items.push({ tekst: t, url: href, uit: a.classList.contains('nav-out') });
    });
    // Uitloggen als laatste, zodat Enter nooit per ongeluk uitlogt.
    return items.filter(function (i) { return !i.uit; }).concat(items.filter(function (i) { return i.uit; }));
  }
  function maakSnel() {
    var d = document.createElement('dialog');
    d.className = 'modal snel';
    d.setAttribute('aria-label', 'Snel naar');
    d.innerHTML = '<div class="snel-zoek"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>' +
      '<input type="text" role="combobox" aria-expanded="true" aria-controls="snel-lijst" aria-autocomplete="list" aria-label="Waar wil je heen?" placeholder="Waar wil je heen?" autocomplete="off" spellcheck="false">' +
      '<kbd class="toets" data-toets="esc"></kbd></div><ul class="snel-lijst" id="snel-lijst" role="listbox" aria-label="Pagina\'s"></ul>' +
      '<p class="snel-voet fine"><span><kbd class="toets">↑</kbd><kbd class="toets">↓</kbd> kiezen</span><span><kbd class="toets">Enter</kbd> openen</span></p>';
    document.body.appendChild(d);
    toetsen(d);
    var input = d.querySelector('input'), lijst = d.querySelector('ul'), header = document.getElementById('site-header');
    var zoekUrl = header && header.getAttribute('data-zoek-url');
    var alle = [], zichtbaar = [], actief = 0;
    function teken() {
      var q = input.value.trim().toLowerCase();
      zichtbaar = alle.filter(function (i) { return !q || i.tekst.toLowerCase().indexOf(q) >= 0; });
      if (zoekUrl && q) {
        zichtbaar.push({ tekst: 'Zoek kandidaten op “' + input.value.trim() + '”', url: zoekUrl + (zoekUrl.indexOf('?') < 0 ? '?' : '&') + 'q=' + encodeURIComponent(input.value.trim()), zoek: true });
      }
      actief = Math.min(actief, Math.max(0, zichtbaar.length - 1));
      lijst.innerHTML = '';
      zichtbaar.forEach(function (it, i) {
        var li = document.createElement('li');
        li.id = 'snel-' + i;
        li.setAttribute('role', 'option');
        li.setAttribute('aria-selected', String(i === actief));
        li.className = it.zoek ? 'is-zoek' : '';
        li.textContent = it.tekst;
        li.addEventListener('click', function () { ga(i); });
        li.addEventListener('mousemove', function () { if (actief !== i) { actief = i; markeer(); } });
        lijst.appendChild(li);
      });
      if (!zichtbaar.length) { var leeg = document.createElement('li'); leeg.className = 'snel-leeg'; leeg.textContent = 'Niets gevonden.'; lijst.appendChild(leeg); }
      markeer();
    }
    function markeer() {
      lijst.querySelectorAll('[role="option"]').forEach(function (li, i) { li.setAttribute('aria-selected', String(i === actief)); });
      var el = document.getElementById('snel-' + actief);
      if (el) { input.setAttribute('aria-activedescendant', el.id); el.scrollIntoView({ block: 'nearest' }); } else input.removeAttribute('aria-activedescendant');
    }
    function ga(i) { var it = zichtbaar[i]; if (it) { d.close(); window.location.href = it.url; } }
    input.addEventListener('input', function () { actief = 0; teken(); });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        if (zichtbaar.length) { actief = (actief + (e.key === 'ArrowDown' ? 1 : zichtbaar.length - 1)) % zichtbaar.length; markeer(); }
      } else if (e.key === 'Enter') { e.preventDefault(); ga(actief); }
    });
    d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
    d.addEventListener('close', function () { if (d._opener && d._opener.focus) d._opener.focus(); });
    return {
      open: function (opener) {
        if (d.open) return;
        uitklappers.forEach(function (o) { o.sluit(false); });
        alle = snelItems(); input.value = ''; actief = 0; teken();
        d._opener = opener || document.activeElement;
        d.showModal();
        input.focus();
      }
    };
  }
  function snelMenu() {
    if (!document.querySelector('#acct-menu')) return; // alleen voor ingelogde gebruikers
    if (fijn.matches) document.querySelectorAll('.snel-li').forEach(function (li) { li.hidden = false; });
    document.addEventListener('keydown', function (e) {
      if ((e.metaKey || e.ctrlKey) && !e.shiftKey && !e.altKey && e.key.toLowerCase() === 'k') {
        if (document.querySelector('dialog[open]:not(.snel)')) return;
        e.preventDefault();
        snel = snel || maakSnel();
        snel.open();
      }
    });
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-snel]');
      if (!b) return;
      snel = snel || maakSnel();
      snel.open(document.getElementById('acct-knop'));
    });
  }

  /* ---------- Foto's: rustige kleurvlakken tot ze geladen zijn (in plaats van BlurHash) ---------- */
  function fotos(root) {
    (root || document).querySelectorAll('.bigphoto img, .ph img, .priv-photo img, .q-foto img, .scr--beeld img').forEach(function (img) {
      if (img.complete && img.naturalWidth) return;
      img.classList.add('is-laden');
      var klaar = function () { img.classList.remove('is-laden'); };
      img.addEventListener('load', klaar, { once: true });
      img.addEventListener('error', klaar, { once: true });
    });
  }

  /* ---------- Middle truncation: lange bestandsnamen ingekort in het midden ----------
     "cv-sam-jansen-marketing-2026.pdf" wordt "cv-sam-jan…2026.pdf": begin en extensie blijven leesbaar.
     De volledige naam staat in de tooltip (title) en blijft voor schermlezers in aria-label. */
  function midden(root) {
    var els = (root || document).querySelectorAll('[data-midden]');
    if (!els.length) return;
    function kort(el) {
      var vol = el._vol || (el._vol = el.textContent);
      el.textContent = vol;
      if (el.scrollWidth <= el.clientWidth + 1) { el.removeAttribute('aria-label'); return; }
      el.setAttribute('aria-label', vol);
      var eind = Math.min(12, Math.floor(vol.length / 3)), lo = 1, hi = vol.length - eind - 1, beste = 1;
      while (lo <= hi) {
        var m = (lo + hi) >> 1;
        el.textContent = vol.slice(0, m) + '…' + vol.slice(vol.length - eind);
        if (el.scrollWidth <= el.clientWidth + 1) { beste = m; lo = m + 1; } else hi = m - 1;
      }
      el.textContent = vol.slice(0, beste) + '…' + vol.slice(vol.length - eind);
    }
    els.forEach(kort);
    if (window.ResizeObserver) {
      var ro = new ResizeObserver(function (rs) { rs.forEach(function (r) { kort(r.target); }); });
      els.forEach(function (el) { ro.observe(el); });
    }
  }

  function start() { kop(); dialogen(); reveal(); toetsen(); snelMenu(); fotos(); midden(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
  document.addEventListener('flipwork:ververst', function (e) { reveal(e.detail.el); });

  window.flipwork = { minderBeweging: minder, verstuur: verstuur, haal: haal, bezig: zetBezig, melding: alertRegio, reveal: reveal, overgang: overgang, sleutel: zetSleutel, toetsen: toetsen, fijn: fijn };
})();
