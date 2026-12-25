/* The pages work without this file. It matches the theme's colours, reads messages out first
   and stops a second click from sending a form twice. Loads nothing. */
(function () {
  // The colour a browser really paints, as [r, g, b], or null when it is see-through.
  function rgb(colour) {
    var pen = document.createElement('canvas');
    pen.width = pen.height = 1;
    pen = pen.getContext('2d');
    if (!pen || !colour) return null;
    pen.fillStyle = 'transparent';
    pen.fillStyle = colour;
    pen.fillRect(0, 0, 1, 1);
    var c = pen.getImageData(0, 0, 1, 1).data;
    return c[3] > 127 ? [c[0], c[1], c[2]] : null;
  }

  function paint(root) {
    var probe = document.createElement('span'), ground = null, el = root, style;
    probe.className = 'btn btn-primary';
    probe.style.cssText = 'position:absolute;visibility:hidden;transition:none';
    root.appendChild(probe);
    style = getComputedStyle(probe);
    if (rgb(style.backgroundColor)) {
      root.style.setProperty('--d-accent', style.backgroundColor);
      root.style.setProperty('--d-on', style.color);
    }
    root.removeChild(probe);
    while (el && !ground) { ground = rgb(getComputedStyle(el).backgroundColor); el = el.parentElement; }
    ground = ground || [255, 255, 255];
    root.setAttribute('data-tone', (ground[0] * 299 + ground[1] * 587 + ground[2] * 114) / 1000 < 110 ? 'dark' : 'light');
  }

  function start(root) {
    if (root.getAttribute('data-ready')) return;
    root.setAttribute('data-ready', '1');
    paint(root);

    // A theme can switch between light and dark while the page is open.
    if (window.MutationObserver) {
      var watch = new MutationObserver(function () { paint(root); });
      [document.documentElement, document.body].forEach(function (page) {
        watch.observe(page, { attributes: true, attributeFilter: ['class', 'style', 'data-theme', 'data-bs-theme'] });
      });
    }

    // On a phone the tabs slide sideways: show the current one.
    var row = root.querySelector('.dnsm-tabs'), tab = row && row.querySelector('[aria-current]');
    if (tab) row.scrollLeft = tab.offsetLeft - row.offsetLeft - 40;

    var message = root.querySelector('[data-dnsm-message]');
    if (message) message.focus({ preventScroll: true });

    // A form that opens a new window can be used again; any other is sent once.
    root.addEventListener('submit', function (e) {
      if (e.defaultPrevented || e.target.target === '_blank') return;
      if (e.target.getAttribute('data-sent')) { e.preventDefault(); return; }
      e.target.setAttribute('data-sent', '1');
    });
    window.addEventListener('pageshow', function () {
      [].forEach.call(root.querySelectorAll('form[data-sent]'), function (form) { form.removeAttribute('data-sent'); });
    });
  }

  [].forEach.call(document.querySelectorAll('.dnsm'), start);
}());
