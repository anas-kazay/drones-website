import React from 'react';
import i18n from '../../../data/i18n';

const CTABanner = () => {
    const [lang, setLang] = React.useState(i18n.locale);
  
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);
  return (
    <div className="bg-[#3b3603] py-28 text-white">
      <div className="container mx-auto px-4">
        <div className="flex flex-col md:flex-row items-center justify-between gap-8">
          <div className="flex-1">
            <h3 className="text-3xl font-bold mb-3">
              {i18n.t(i18n.locale, "components.ctaBanner.banner_title")}
            </h3>
            <p className="text-lg">
              {i18n.t(i18n.locale, "components.ctaBanner.banner_description")}
            </p>
          </div>
          <div className="text-center md:text-right">
            <a
              href="/contact/"
              className="inline-flex items-center gap-3 px-8 py-4 border-2 border-white/75 text-white font-semibold rounded hover:bg-white hover:text-black transition-all duration-300"
            >
              <span>{i18n.t(i18n.locale, "components.ctaBanner.contactButton")}</span>
              <i className="icon-button-arrow">→</i>
            </a>
          </div>
        </div>
      </div>
    </div>
  );
};

export default CTABanner;