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
  t(lang, path) {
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

export default i18n;
