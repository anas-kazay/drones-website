import React from "react";
import { Link, useLocation } from "react-router-dom";
import i18n from "../../i18n";
import LanguageSwitcher from "./LanguageSwitcher";

export default function Header() {
  const location = useLocation();
  const [lang, setLang] = React.useState(i18n.locale);
  const [isAtTop, setIsAtTop] = React.useState(true);
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);
  React.useEffect(() => {
    const onScroll = () => {
      // header is 'at top' when scrollY === 0
      setIsAtTop(window.scrollY === 0);
    };
    // run once to initialize state
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);
  const t = (path) => i18n.t(lang, path) || "";

  // conditional classes depending on whether the page is scrolled
  const headerClass = `fixed top-0 left-0 right-0 z-50 transition-colors duration-300 ease-in-out ${
    isAtTop ? "bg-transparent" : "bg-white shadow"
  }`;
  const titleClass = `text-xl font-bold transition-colors duration-300 ${
    isAtTop ? "text-white" : "text-black"
  }`;
  const linkColorClass = isAtTop ? "text-white" : "text-black";

  return (
    <header className={headerClass}>
      <div className="max-w-6xl mx-auto flex justify-between items-center p-4">
        <h1 className={titleClass}>{t("siteTitle")}</h1>
        <div className="flex items-center">
          <nav className="space-x-4">
            <Link className={`${linkColorClass} ${location.pathname === "/" ? "underline" : ""}`} to="/">{t("nav.accueil")}</Link>
            <Link className={`${linkColorClass} ${location.pathname === "/a-propos" ? "underline" : ""}`} to="/a-propos">{t("nav.aPropos")}</Link>
            <Link className={`${linkColorClass} ${location.pathname === "/services" ? "underline" : ""}`} to="/services">{t("nav.services")}</Link>
            <Link className={`${linkColorClass} ${location.pathname === "/blog" ? "underline" : ""}`} to="/blog">{t("nav.blog")}</Link>
            <Link className={`${linkColorClass} ${location.pathname === "/contact" ? "underline" : ""}`} to="/contact">{t("nav.contact")}</Link>
          </nav>
          <LanguageSwitcher />
        </div>
      </div>
    </header>
  );
}
