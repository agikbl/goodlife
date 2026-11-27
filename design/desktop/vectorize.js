/* vectorize.js — DOM -> SVG (editable text + vector shapes) untuk mockup Good Life
   Dipakai lewat browser_exec: js(open('vectorize.js').read()) */
(() => {
  const W = Math.max(Math.ceil(document.documentElement.scrollWidth), 1440);
  const H = Math.ceil(document.documentElement.scrollHeight);
  const parts = [], defs = [];
  const shadowCache = new Map();
  const imgCache = new Map();
  const canvas = document.createElement('canvas').getContext('2d');
  const mCache = new Map();
  const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const n = v => Math.round(v * 100) / 100;

  const hex2 = v => ('0' + Math.max(0, Math.min(255, Math.round(v))).toString(16)).slice(-2);

  function parseColor(c) {
    if (!c) return null;
    c = c.trim();
    if (c === 'transparent' || c === 'none') return null;
    let m = c.match(/^rgba?\(([^)]+)\)$/);
    if (m) {
      const p = m[1].split(/[,\s/]+/).filter(Boolean).map(Number);
      const a = p.length > 3 ? p[3] : 1;
      if (a === 0) return null;
      return { hex: '#' + hex2(p[0]) + hex2(p[1]) + hex2(p[2]), a: a };
    }
    m = c.match(/^#([0-9a-fA-F]{3,8})$/);
    if (m) {
      let h = m[1];
      if (h.length === 3) h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
      return { hex: '#' + h.slice(0, 6).toLowerCase(), a: h.length === 8 ? parseInt(h.slice(6), 16) / 255 : 1 };
    }
    return { hex: c, a: 1 };
  }

  function paint(col, extraOpacity) {
    const c = parseColor(col);
    if (!c) return '';
    const a = (c.a === undefined ? 1 : c.a) * (extraOpacity === undefined ? 1 : extraOpacity);
    return ' fill="' + c.hex + '"' + (a < 0.999 ? ' fill-opacity="' + n(a) + '"' : '');
  }

  function fetchData(url) {
    // gambar sudah di-preload sebagai data URI oleh preloadImages() (window.__IMG)
    let abs = url;
    try { abs = new URL(url, document.baseURI).href; } catch (e) { }
    if (window.__IMG && window.__IMG[abs]) return window.__IMG[abs];
    if (imgCache.has(abs)) return imgCache.get(abs);
    return null;
  }

  function fetchDataLegacy(url) {
    if (imgCache.has(url)) return imgCache.get(url);
    let d = null;
    try {
      const xhr = new XMLHttpRequest();
      xhr.open('GET', url, false);
      xhr.overrideMimeType('text/plain; charset=x-user-defined');
      xhr.send();
      const bin = xhr.responseText;
      let b64 = null;
      try { b64 = btoa(bin); } catch (e) { b64 = null; }
      if (b64) {
        const ext = (url.split('?')[0].split('.').pop() || '').toLowerCase();
        const mime = ext === 'png' ? 'image/png' : ext === 'svg' ? 'image/svg+xml' : 'image/jpeg';
        d = 'data:' + mime + ';base64,' + b64;
      }
    } catch (e) { d = null; }
    imgCache.set(url, d);
    return d;
  }

  function shadowFilter(cs) {
    const s = cs.boxShadow;
    if (!s || s === 'none') return null;
    if (shadowCache.has(s)) return shadowCache.get(s);
    const cm = s.match(/rgba?\([^)]*\)|#[0-9a-fA-F]{3,8}/);
    const nm = s.match(/(-?[\d.]+)px\s+(-?[\d.]+)px\s+([\d.]+)px(?:\s+(-?[\d.]+)px)?/);
    let id = null;
    if (cm && nm) {
      const col = parseColor(cm[0]) || { hex: '#000000', a: 0.15 };
      const dx = +nm[1], dy = +nm[2], blur = +nm[3];
      id = 'sh' + (shadowCache.size + 1);
      defs.push('<filter id="' + id + '" x="-40%" y="-40%" width="180%" height="180%"><feDropShadow dx="' + dx + '" dy="' + dy +
        '" stdDeviation="' + n(blur / 2) + '" flood-color="' + col.hex + '" flood-opacity="' + n(col.a) + '"/></filter>');
    }
    shadowCache.set(s, id);
    return id;
  }

  function metrics(font) {
    if (mCache.has(font)) return mCache.get(font);
    canvas.font = font;
    const t = canvas.measureText('Hxg');
    const m = { asc: t.fontBoundingBoxAscent || 0, desc: t.fontBoundingBoxDescent || 0 };
    if (!m.asc) { m.asc = 0.78; m.desc = 0.22; }
    mCache.set(font, m);
    return m;
  }

  function emitTextNode(node, cs) {
    const raw = node.nodeValue;
    if (!raw || !raw.trim()) return;
    const size = parseFloat(cs.fontSize);
    const fam = cs.fontFamily.split(',')[0].replace(/["']/g, '').trim();
    const weight = cs.fontWeight;
    const italic = cs.fontStyle === 'italic';
    const fill = cs.color;
    const ls = cs.letterSpacing === 'normal' ? 0 : parseFloat(cs.letterSpacing);
    const transform = cs.textTransform;
    const align = cs.textAlign;
    const font = (italic ? 'italic ' : '') + weight + ' ' + size + 'px "' + fam + '", serif';
    const met = metrics(font);

    const tokens = [];
    const re = /\S+/g; let mm;
    while ((mm = re.exec(raw)) !== null) {
      const r = document.createRange();
      r.setStart(node, mm.index); r.setEnd(node, mm.index + mm[0].length);
      const rects = r.getClientRects();
      if (!rects.length) continue;
      const rr = rects[0];
      tokens.push({ text: mm[0], left: rr.left, right: rr.right, top: rr.top, h: rr.height });
    }
    if (!tokens.length) return;

    const lines = [];
    tokens.forEach(t => {
      let line = lines.find(l => Math.abs(l.top - t.top) < Math.max(3, t.h * 0.4));
      if (!line) { line = { top: t.top, h: t.h, left: t.left, right: t.right, words: [] }; lines.push(line); }
      line.left = Math.min(line.left, t.left);
      line.right = Math.max(line.right, t.right);
      line.words.push(t.text);
    });

    lines.forEach(line => {
      let txt = line.words.join(' ');
      if (transform === 'uppercase') txt = txt.toUpperCase();
      else if (transform === 'lowercase') txt = txt.toLowerCase();
      const baseline = line.top + (line.h - (met.asc + met.desc)) / 2 + met.asc;
      let x = line.left, anchor = 'start';
      if (align === 'center') { x = (line.left + line.right) / 2; anchor = 'middle'; }
      else if (align === 'right' || align === 'end') { x = line.right; anchor = 'end'; }
      parts.push('<text x="' + n(x) + '" y="' + n(baseline) + '" font-family="' + esc(fam) + '" font-size="' + n(size) +
        '" font-weight="' + weight + '"' + (italic ? ' font-style="italic"' : '') +
        (ls ? ' letter-spacing="' + n(ls) + '"' : '') + paint(fill) + ' text-anchor="' + anchor + '">' + esc(txt) + '</text>');
    });
  }

  const GROUP_TAGS = { ASIDE: 1, NAV: 1, HEADER: 1, SECTION: 1, FOOTER: 1, MAIN: 1, ARTICLE: 1, TABLE: 1, FORM: 1, OL: 1, UL: 1 };

  function walk(el, depth) {
    if (!(el instanceof Element)) return;
    const cs = getComputedStyle(el);
    if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) === 0) return;
    const r = el.getBoundingClientRect();

    let groupId = null;
    if (GROUP_TAGS[el.tagName] && depth <= 5) {
      const nm = (typeof el.className === 'string' && el.className.trim()) ? '.' + el.className.trim().split(/\s+/)[0] : '';
      groupId = el.tagName.toLowerCase() + nm;
      parts.push('<g id="' + esc(groupId) + '">');
    }

    const rad = Math.min(parseFloat(cs.borderTopLeftRadius) || 0, r.width / 2, r.height / 2);
    const op = parseFloat(cs.opacity);

    if (r.width >= 0.5 && r.height >= 0.5) {
      // background colour
      const bg = cs.backgroundColor;
      if (bg && bg !== 'rgba(0, 0, 0, 0)') {
        const sh = shadowFilter(cs);
        parts.push('<rect x="' + n(r.left) + '" y="' + n(r.top) + '" width="' + n(r.width) + '" height="' + n(r.height) + '"' +
          (rad ? ' rx="' + n(rad) + '"' : '') + paint(bg, op) + (sh ? ' filter="url(#' + sh + ')"' : '') + '/>');
      }
      // background image
      const bi = cs.backgroundImage;
      if (bi && bi !== 'none') {
        const um = bi.match(/url\(["']?([^"')]+)["']?\)/);
        if (um) {
          const data = fetchData(um[1]);
          if (data) {
            const clip = 'cb' + Math.round(r.left) + '_' + Math.round(r.top) + '_' + Math.round(r.width);
            defs.push('<clipPath id="' + clip + '"><rect x="' + n(r.left) + '" y="' + n(r.top) + '" width="' + n(r.width) + '" height="' + n(r.height) + '"' + (rad ? ' rx="' + n(rad) + '"' : '') + '/></clipPath>');
            parts.push('<g clip-path="url(#' + clip + ')"><image x="' + n(r.left) + '" y="' + n(r.top) + '" width="' + n(r.width) + '" height="' + n(r.height) + '" preserveAspectRatio="xMidYMid slice" xlink:href="' + data + '"/></g>');
          }
        }
        // gradient overlay on top of image (mis. sidebar)
        const gm = bi.match(/linear-gradient\(\s*(rgba?\([^)]*\)|#[0-9a-fA-F]{3,8})/);
        if (gm) {
          const c = parseColor(gm[1].trim());
          if (c) parts.push('<rect x="' + n(r.left) + '" y="' + n(r.top) + '" width="' + n(r.width) + '" height="' + n(r.height) + '" fill="' + c.hex + '" fill-opacity="' + n(c.a) + '"/>');
        }
      }
      // borders (single stroke rect — sudut membulat tetap rapi)
      const bw = ['borderTopWidth', 'borderRightWidth', 'borderBottomWidth', 'borderLeftWidth'].map(k => parseFloat(cs[k]) || 0);
      if (bw[0] > 0 && cs.borderTopStyle !== 'none' && bw.every(v => Math.abs(v - bw[0]) < 0.01)) {
        const col = parseColor(cs.borderTopColor);
        if (col) {
          const i = bw[0] / 2;
          const rr = Math.max(0, rad - i);
          parts.push('<rect x="' + n(r.left + i) + '" y="' + n(r.top + i) + '" width="' + n(r.width - bw[0]) + '" height="' + n(r.height - bw[0]) + '"' +
            (rr ? ' rx="' + n(rr) + '"' : '') + ' fill="none" stroke="' + col.hex + '" stroke-opacity="' + n(col.a) + '" stroke-width="' + n(bw[0]) + '"/>');
        }
      } else if (bw.some(v => v > 0)) {
        // sisi berbeda: garis per sisi
        const sides = [['Top', r.left, r.top, r.width, bw[0]], ['Right', r.right - bw[1], r.top, bw[1], r.height],
                       ['Bottom', r.left, r.bottom - bw[2], r.width, bw[2]], ['Left', r.left, r.top, bw[3], r.height]];
        sides.forEach(s => {
          if (s[4] > 0) {
            const c = parseColor(cs['border' + s[0] + 'Color']);
            if (c) parts.push('<rect x="' + n(s[1]) + '" y="' + n(s[2]) + '" width="' + n(s[3]) + '" height="' + n(s[4]) + '" fill="' + c.hex + '" fill-opacity="' + n(c.a) + '"/>');
          }
        });
      }
      // images
      if (el.tagName === 'IMG') {
        const data = fetchData(el.currentSrc || el.src);
        if (data) {
          const fit = cs.objectFit === 'contain' ? 'xMidYMid meet' : cs.objectFit === 'cover' ? 'xMidYMid slice' : 'none';
          parts.push('<image x="' + n(r.left) + '" y="' + n(r.top) + '" width="' + n(r.width) + '" height="' + n(r.height) + '" preserveAspectRatio="' + fit + '" xlink:href="' + data + '"/>');
        }
      }
    }

    // clip children bila elemen punya overflow hidden/auto/scroll
    let clipId = null;
    if (r.width >= 0.5 && r.height >= 0.5 && (cs.overflowX !== 'visible' || cs.overflowY !== 'visible')) {
      clipId = 'ov' + Math.round(r.left) + '_' + Math.round(r.top) + '_' + Math.round(r.width) + '_' + Math.round(r.height);
      defs.push('<clipPath id="' + clipId + '"><rect x="' + n(r.left) + '" y="' + n(r.top) + '" width="' + n(r.width) + '" height="' + n(r.height) + '"' + (rad ? ' rx="' + n(rad) + '"' : '') + '/></clipPath>');
      parts.push('<g clip-path="url(#' + clipId + ')">');
    }

    Array.prototype.forEach.call(el.childNodes, c => {
      if (c.nodeType === 3) emitTextNode(c, cs);
      else if (c.nodeType === 1) walk(c, depth + 1);
    });
    if (clipId) parts.push('</g>');
    if (groupId) parts.push('</g>');
  }

  walk(document.body, 0);

  return '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="' + W + '" height="' + H + '" viewBox="0 0 ' + W + ' ' + H + '">' +
    '<style>@import url("https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&amp;family=Karla:wght@400;500;700&amp;display=swap");</style>' +
    '<defs>' + defs.join('') + '</defs>' +
    '<rect width="' + W + '" height="' + H + '" fill="#FFFFFF"/>' +
    parts.join('\n') + '</svg>';
})()
