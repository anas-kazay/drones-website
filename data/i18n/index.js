import fr from "./fr";
import ar from "./ar";

const LOCALE_KEY = "locale";

const locales = { fr, ar };

function getSavedLocale() {
  try {
    const l = localStorage.getItem(LOCALE_KEY);
    if (l && locales[l]) return l;
  } catch (e) {}
  return "fr";
}

function saveLocale(lang) {
  try {
    localStorage.setItem(LOCALE_KEY, lang);
  } catch (e) {}
}

function applyLocale(lang) {
  const html = document.documentElement;
  if (!html) return;
  if (lang === "ar") {
    html.setAttribute("dir", "rtl");
    html.setAttribute("lang", "ar");
  } else {
    html.setAttribute("dir", "ltr");
    html.setAttribute("lang", "fr");
  }
}

let _subscribers = [];

const i18n = {
  get locale() {
    return getSavedLocale();
  },
  set locale(lang) {
    if (!locales[lang]) return;
    saveLocale(lang);
    applyLocale(lang);
    // notify subscribers
    _subscribers.forEach((cb) => {
      try {
        cb(lang);
      } catch (e) {
        // ignore
      }
    });
  },
  // expose the current locale's top-level keys (nav, pages, footer, etc.)
  get pages() {
    const lang = getSavedLocale();
    const loc = locales[lang] || locales.fr;
    return loc.pages;
  },
  // translation helper
  // supports two call signatures:
  // - t(path) -> uses current saved locale
  // - t(lang, path) -> uses explicit locale
  t(arg1, arg2) {
    // determine (lang, path)
    let lang = null;
    let path = null;
    if (typeof arg2 === "undefined") {
      // single-argument form: arg1 is the path
      path = typeof arg1 === "string" ? arg1 : null;
      lang = getSavedLocale();
    } else {
      // two-argument form: (lang, path)
      lang = arg1;
      path = typeof arg2 === "string" ? arg2 : null;
    }

    if (!path) return undefined;

    const parts = path.split(".");
    let node = locales[lang] || locales[getSavedLocale()];
    for (const p of parts) {
      if (!node) return undefined;
      node = node[p];
    }
    return node;
  },
  // subscribe to locale changes: cb(locale)
  subscribe(cb) {
    _subscribers.push(cb);
    return () => {
      _subscribers = _subscribers.filter((c) => c !== cb);
    };
  },
};

// Initialize on load
applyLocale(getSavedLocale());

// Background refresh: fetch latest translations from server if available and update locales
(async function refreshTranslations() {
  try {
    const res = await fetch('/server/translations_api.php');
    const text = await res.text();
    const contentType = (res.headers.get('content-type') || '').toLowerCase();

    let data = null;
    if (!contentType.includes('application/json')) {
      try {
        data = JSON.parse(text);
      } catch (e) {
        // non-JSON response - ignore
      }
    } else {
      try {
        data = JSON.parse(text);
      } catch (e) {
        // parse error - ignore
      }
    }

    if (data && typeof data === 'object') {
      if (data.fr && typeof data.fr === 'object') locales.fr = data.fr;
      if (data.ar && typeof data.ar === 'object') locales.ar = data.ar;
      // Notify subscribers that translations may have changed
      const current = getSavedLocale();
      _subscribers.forEach((cb) => {
        try { cb(current); } catch (e) {}
      });
    }
  } catch (e) {
    // ignore network errors — keep the bundled translations as fallback
  }
})();

export default i18n;
