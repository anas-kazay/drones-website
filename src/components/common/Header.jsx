import React from "react";
import { Link, useLocation } from "react-router-dom";
import i18n from '../../../data/i18n';
import LanguageSwitcher from "./LanguageSwitcher";
import OrnamentSvg from "./OrnamentSvg";
import useImages from '../../utils/useImages';

export default function Header() {
  const location = useLocation();
  const [lang, setLang] = React.useState(i18n.locale);
  const headerRef = React.useRef(null);
  const [headerHeight, setHeaderHeight] = React.useState(0);
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);
  const { images: logoUrl } = useImages('logo.png', true);
  // NOTE: removed scroll-based transparency behavior. Header is now always opaque.

  // measure header height so we can position the ornament directly below it
  React.useEffect(() => {
    const updateHeight = () => {
      if (headerRef.current) setHeaderHeight(headerRef.current.offsetHeight);
    };
    updateHeight();
    window.addEventListener("resize", updateHeight);
    return () => window.removeEventListener("resize", updateHeight);
  }, []);
  const t = (path) => i18n.t(lang, path) || "";

  // header is always opaque (white) and text is black
  const headerClass = `fixed top-0 left-0 right-0 z-[9999] bg-white`;
  const titleClass = `text-xl font-bold text-black`;
  const linkColorClass = "text-black text-lg font-bold";

  return (
    <>
    <header ref={headerRef} className={headerClass}>
  <div className="max-w-screen-2xl mx-auto flex items-center p-6 relative">
        {/* Left: site title - visually fixed on the left but keep an in-flow spacer so header keeps its height */}
        {/*
          Strategy: render an absolutely positioned visible title (aria-hidden) and
          keep the original title rendered in-flow with `opacity-0` so it occupies
          layout space for the header height and remains available to screen readers.
        */}
  <div className="absolute left-12 top-1/2 transform -translate-y-1/2" aria-hidden="true">
          {/* Visible logo for sighted users — hidden from assistive tech via aria-hidden on the container */}
          <Link to="/">
            <img src={logoUrl || ''} alt="" className="h-16 w-auto" />
          </Link>
        </div>

        {/* in-flow spacer/title (invisible) — preserves header height and remains accessible */}
        <div className="shrink-0 opacity-0">
          <h1 className={titleClass}>
            {/* Accessible link: this invisible image (with alt) is what screen readers will announce */}
            <Link to="/">
              <img src={logoUrl || ''} alt="Ifrikia Live" className="h-12 w-auto" />
            </Link>
          </h1>
        </div>
        {/* Center: navigation absolutely centered within the max-width container so it's visually centered regardless of left/right content */}
  <nav className="absolute left-1/2 top-1/2 transform -translate-x-1/2 -translate-y-1/2 flex space-x-20">
          <Link className={`${linkColorClass} ${location.pathname === "/" ? "underline" : ""}`} to="/">{t("nav.accueil")}</Link>
          <Link className={`${linkColorClass} whitespace-nowrap ${location.pathname === "/a-propos" ? "underline" : ""}`} to="/a-propos">{t("nav.aPropos")}</Link>
          <Link className={`${linkColorClass} ${location.pathname === "/services" ? "underline" : ""}`} to="/services">{t("nav.services")}</Link>
          <Link className={`${linkColorClass} ${location.pathname === "/blog" ? "underline" : ""}`} to="/blog">{t("nav.blog")}</Link>
          <Link className={`${linkColorClass} ${location.pathname === "/equipe" ? "underline" : ""}`} to="/equipe">{t("nav.equipe")}</Link>
          <Link className={`${linkColorClass} ${location.pathname === "/contact" ? "underline" : ""}`} to="/contact">{t("nav.contact")}</Link>
        </nav>

        {/* NOTE: LanguageSwitcher moved out of the centered container so it can be fixed to the header's right edge */}
      </div>

      {/* Fixed right: language switcher positioned at the far right of the header */}
      <div className="absolute right-4 top-1/2 transform -translate-y-1/2 z-[9999]">
        <LanguageSwitcher />
      </div>
    </header>
    {/* Ornament: always render directly beneath the header (uses measured headerHeight) */}
    <div
      className="ornament-fixed ornament-shadow pointer-events-none"
      style={{ position: "fixed", top: Math.max(0, Math.ceil(headerHeight) - 1), left: 0, right: 0, zIndex: 9998 }}
      aria-hidden="true"
    >
      <OrnamentSvg className="w-full h-14 text-gray-100" />
    </div>
    </>
  );
}
