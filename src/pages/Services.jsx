import React from "react";
import i18n from '../../data/i18n';
import ServicesComp from "../components/common/ServicesComp";
import CTABanner from "../components/common/CTABanner";
import useImages from '../utils/useImages';

export default function Services() {
  const [lang, setLang] = React.useState(i18n.locale);
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

  const { images: servicesImages } = useImages('Services');
  const twinImage = (servicesImages && servicesImages[0]) ? servicesImages[0].url : '';

  return (
    <>
            <div className="relative h-[640px] bg-black overflow-hidden mb-8">
          <div
            className="absolute inset-0 bg-cover bg-center"
            style={{
                  backgroundImage: `url(${twinImage})`,
            }}
          />
          <div className="absolute inset-0 bg-opacity-40" />
          <div className="relative h-full w-full px-6 flex items-end justify-center pb-12">
            <div className="text-white text-center max-w-4xl">
          <h1 className="text-4xl md:text-5xl font-bold text-center mb-10 md:mb-12 pb-4">
            {i18n.t(lang, "pages.services.title")}
          </h1>
            </div>
          </div>
        </div>
        <div className="max-w-6xl mx-auto px-5 my-20 py-10 text-gray-700">
          {i18n.t(lang, "pages.services.description1")}
          <br /> <br />
          {i18n.t(lang, "pages.services.description2")}
        </div>
    <ServicesComp />
    <CTABanner />
    </>
    
  );
}
