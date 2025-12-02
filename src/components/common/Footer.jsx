import React from "react";
import { Link } from "react-router-dom";
import i18n from '../../../data/i18n';
import OrnamentSvg from "./OrnamentSvg";
import useImages from '../../utils/useImages';

export default function Footer() {
  const [lang, setLang] = React.useState(i18n.locale);
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

  const { images: logoUrl } = useImages('logo.png', true);

  const siteTitle = i18n.t(lang, "footer.siteTitle") || "Drones Website";
  const rights = i18n.t(lang, "footer.rights") || (lang === "ar" ? "جميع الحقوق محفوظة." : "Tous droits réservés.");

  const t = (path) => i18n.t(lang, path) || "";
  // Navigation menu items — use the same i18n keys as the header so labels match
  const navLinks = [
    { href: "https://ifrikialive.ma/", label: t("nav.accueil") || (lang === "ar" ? "الرئيسية" : "Accueil") },
    { href: "https://ifrikialive.ma/a-propos/", label: t("nav.aPropos") || (lang === "ar" ? "من نحن" : "À propos") },
    { href: "https://ifrikialive.ma/equipe/", label: t("nav.equipe") || (lang === "ar" ? "الفريق" : "Équipe") },
    { href: "https://ifrikialive.ma/contact/", label: t("nav.contact") || (lang === "ar" ? "تواصل معنا" : "Contact") }
  ];

  // Contact information
  const contactTitle = lang === "ar" ? "اتصل بنا الآن بخصوص أي أسئلة أو طلبات أو تعاون." : "Contactez-nous pour toute question ou collaboration.";
  const contactInfo = [
    { text: "+212661617049", href: "tel:+212661617049" },
    { text: "Contact@ifrikialive.ma", href: "mailto:Contact@ifrikialive.ma" }
  ];

  return (
    <>
    <OrnamentSvg />
  {/* Temporarily force SiteCustom on the footer to debug why it wasn't applied */}
  <footer className={`bg-gray-50 text-black mt-auto readex-pro-main text-base font-medium`} dir={lang === "ar" ? "rtl" : "ltr"}>
      <div className="footer-top py-10">
        <div className="container mx-auto px-4">
          <div className="flex flex-wrap -mx-4 gap-y-6">
            {/* Column 1 - Logo */}
            <div className="w-full md:w-1/2 lg:w-1/4 px-4 footer_one_Widget">
              <div className="footer-widget">
                <h2 className="mb-4">
                  <Link to="/">
                    <img src={logoUrl || ''} alt="Ifrikia Live" className="h-10 w-auto" />
                  </Link>
                </h2>
                <p className="text-base text-black">
                  © {new Date().getFullYear()} {siteTitle}.
                </p>
              </div>
            </div>

            {/* Column 2 - Navigation */}
            <div className="w-full md:w-1/2 lg:w-1/4 px-4 footer_two_Widget">
              <div className="footer-widget">
                <h4 className="widget-title text-lg font-semibold mb-3">
                  {lang === "ar" ? "الروابط" : "Liens"}
                </h4>
                <ul className="menu space-y-2 text-base">
                  {navLinks.map((link, idx) => (
                    <li key={idx} className="menu-item">
                      <a href={link.href} className="text-black hover:text-gray-700">
                        {link.label}
                      </a>
                    </li>
                  ))}
                </ul>
              </div>
            </div>

            {/* Column 3 - Contact Info */}
            <div className="w-full md:w-1/2 lg:w-1/4 px-4 footer_three_Widget">
              <div className="footer-widget">
                <h4 className="widget-title text-lg font-semibold mb-3">
                  {lang === "ar" ? "اتصل بنا" : "Contactez-nous"}
                </h4>
                <p className="text-base text-black mb-3">{contactTitle}</p>
                <ul className="space-y-2 text-base">
                  {contactInfo.map((info, idx) => (
                    <li key={idx}>
                      <a href={info.href} className="text-black hover:text-gray-700">
                        {info.text}
                      </a>
                    </li>
                  ))}
                </ul>
              </div>
            </div>

            {/* Column 4 - Social Media */}
            <div className="w-full md:w-1/2 lg:w-1/4 px-4 footer_four_Widget">
              <div className="footer-widget">
                <h4 className="widget-title text-lg font-semibold mb-3">
                  {lang === "ar" ? "تابعنا" : "Suivez-nous"}
                </h4>
                <div className="socials">
                  <ul className="flex gap-3">
                    <li>
                      <a href="https://www.facebook.com/share/1KNh2N9P5c/?mibextid=wwXIfr" aria-label="Facebook" className="text-black hover:text-gray-700" target="_blank" rel="noopener noreferrer">
                        <svg width="32" height="32" className="w-8 h-8" viewBox="0 0 24 24" fill="#1877F2" xmlns="http://www.w3.org/2000/svg" aria-hidden>
                          <path d="M12 2C6.5 2 2 6.5 2 12c0 5 3.7 9.1 8.4 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.3v7C18.3 21.1 22 17 22 12c0-5.5-4.5-10-10-10z"/>
                        </svg>
                      </a>
                    </li>
                    <li>
                      <a href="https://www.linkedin.com/in/africa-drone-004248397?originalSubdomain=ma" aria-label="LinkedIn" className="text-black hover:text-gray-700" target="_blank" rel="noopener noreferrer">
                        <svg width="32" height="32" className="w-8 h-8" viewBox="0 0 24 24" fill="#0A66C2" xmlns="http://www.w3.org/2000/svg" aria-hidden>
                          <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.32 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.79M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/>
                        </svg>
                      </a>
                    </li>
                    <li>
                      <a href="https://www.instagram.com/africadrone.officiel/" aria-label="Instagram" className="text-black hover:text-gray-700" target="_blank" rel="noopener noreferrer">
                        <svg width="32" height="32" className="w-8 h-8" viewBox="0 0 24 24" fill="#E4405F" xmlns="http://www.w3.org/2000/svg" aria-hidden>
                          <path d="M12,4.622c2.403,0,2.688,0.009,3.637,0.052c0.877,0.04,1.354,0.187,1.671,0.31c0.42,0.163,0.72,0.358,1.035,0.673 c0.315,0.315,0.51,0.615,0.673,1.035c0.123,0.317,0.27,0.794,0.31,1.671c0.043,0.949,0.052,1.234,0.052,3.637 s-0.009,2.688-0.052,3.637c-0.04,0.877-0.187,1.354-0.31,1.671c-0.163,0.42-0.358,0.72-0.673,1.035 c-0.315,0.315-0.615,0.51-1.035,0.673c-0.317,0.123-0.794,0.27-1.671,0.31c-0.949,0.043-1.233,0.052-3.637,0.052 s-2.688-0.009-3.637-0.052c-0.877-0.04-1.354-0.187-1.671-0.31c-0.42-0.163-0.72-0.358-1.035-0.673 c-0.315-0.315-0.51-0.615-0.673-1.035c-0.123-0.317-0.27-0.794-0.31-1.671C4.631,14.688,4.622,14.403,4.622,12 s0.009-2.688,0.052-3.637c0.04-0.877,0.187-1.354,0.31-1.671c0.163-0.42,0.358-0.72,0.673-1.035c0.315-0.315,0.615-0.51,1.035-0.673c0.317-0.123,0.794-0.27,1.671-0.31C9.312,4.631,9.597,4.622,12,4.622 M12,3 C9.556,3,9.249,3.01,8.289,3.054C7.331,3.098,6.677,3.25,6.105,3.472C5.513,3.702,5.011,4.01,4.511,4.511 c-0.5,0.5-0.808,1.002-1.038,1.594C3.25,6.677,3.098,7.331,3.054,8.289C3.01,9.249,3,9.556,3,12c0,2.444,0.01,2.751,0.054,3.711 c0.044,0.958,0.196,1.612,0.418,2.185c0.23,0.592,0.538,1.094,1.038,1.594c0.5,0.5,1.002,0.808,1.594,1.038 c0.572,0.222,1.227,0.375,2.185,0.418C9.249,20.99,9.556,21,12,21s2.751-0.01,3.711-0.054c0.958-0.044,1.612-0.196,2.185-0.418 c0.592-0.23,1.094-0.538,1.594-1.038c0.5-0.5,0.808-1.002,1.038-1.594c0.222-0.572,0.375-1.227,0.418-2.185 C20.99,14.751,21,14.444,21,12s-0.01-2.751-0.054-3.711c-0.044-0.958-0.196-1.612-0.418-2.185c-0.23-0.592-0.538-1.094-1.038-1.594 c-0.5-0.5-1.002-0.808-1.594-1.038c-0.572-0.222-1.227-0.375-2.185-0.418C14.751,3.01,14.444,3,12,3L12,3z M12,7.378 c-2.552,0-4.622,2.069-4.622,4.622S9.448,16.622,12,16.622s4.622-2.069,4.622-4.622S14.552,7.378,12,7.378z M12,15 c-1.657,0-3-1.343-3-3s1.343-3,3-3s3,1.343,3,3S13.657,15,12,15z M16.804,6.116c-0.596,0-1.08,0.484-1.08,1.08 s0.484,1.08,1.08,1.08c0.596,0,1.08-0.484,1.08-1.08S17.401,6.116,16.804,6.116z"/>
                        </svg>
                      </a>
                    </li>
                    <li>
                      <a href="https://youtube.com/@africadrone?si=6AS-U3RbXiFeG0S2" aria-label="YouTube" className="text-black hover:text-gray-700" target="_blank" rel="noopener noreferrer">
                        <svg width="32" height="32" className="w-8 h-8" viewBox="0 0 24 24" fill="#FF0000" xmlns="http://www.w3.org/2000/svg" aria-hidden>
                          <path d="M21.8,8.001c0,0-0.195-1.378-0.795-1.985c-0.76-0.797-1.613-0.801-2.004-0.847c-2.799-0.202-6.997-0.202-6.997-0.202 h-0.009c0,0-4.198,0-6.997,0.202C4.608,5.216,3.756,5.22,2.995,6.016C2.395,6.623,2.2,8.001,2.2,8.001S2,9.62,2,11.238v1.517 c0,1.618,0.2,3.237,0.2,3.237s0.195,1.378,0.795,1.985c0.761,0.797,1.76,0.771,2.205,0.855c1.6,0.153,6.8,0.201,6.8,0.201 s4.203-0.006,7.001-0.209c0.391-0.047,1.243-0.051,2.004-0.847c0.6-0.607,0.795-1.985,0.795-1.985s0.2-1.618,0.2-3.237v-1.517 C22,9.62,21.8,8.001,21.8,8.001z M9.935,14.594l-0.001-5.62l5.404,2.82L9.935,14.594z"/>
                        </svg>
                      </a>
                    </li>
                    <li>
                      <a href="https://www.tiktok.com/@africa.drone?_r=1&_t=ZS-912bv7bItlg" aria-label="TikTok" className="text-black hover:text-gray-700" target="_blank" rel="noopener noreferrer">
                        <svg width="32" height="32" className="w-8 h-8" viewBox="0 0 24 24" fill="#000000" xmlns="http://www.w3.org/2000/svg" aria-hidden>
                          <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"/>
                        </svg>
                      </a>
                    </li>
                  </ul>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div className="bg-gray-100 py-3">
        <div className="container mx-auto px-4 text-center text-base text-black">
          {rights} © Africa Drone
        </div>
      </div>
    </footer></>
  );
}