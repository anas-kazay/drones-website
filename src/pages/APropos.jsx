import React from "react";
import i18n from '../../data/i18n';
import CTABanner from "../components/common/CTABanner";
import useImages from '../utils/useImages';


export default function APropos() {
  const [lang, setLang] = React.useState(i18n.locale);
  
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

  const { images: aProposImages } = useImages('APropos');
  const imagesMap = (aProposImages || []).reduce((acc, it) => { acc[it.file] = it.url; return acc; }, {});
  const droneImage = imagesMap['aProposBanner.png'] || aProposImages && aProposImages[0] ? (aProposImages[0].url) : '';
  const aPropos1 = imagesMap['aPropos1.jpg'] || aProposImages && aProposImages[1] ? aProposImages[1].url : '';
  const aPropos2 = imagesMap['aPropos2.jpg'] || aProposImages && aProposImages[2] ? aProposImages[2].url : '';

  return (
    <>
        {/* Page Header */}
        <div className="relative h-[640px] overflow-hidden mb-8" dir="ltr">
          <div
            className="absolute inset-0 bg-cover bg-center"
            style={{
              backgroundImage: `url(${droneImage})`,
            }}
          />
          <div className="absolute inset-0  bg-opacity-40" />
          <div className="relative h-full w-full px-6 flex items-end justify-center pb-12">
            <div className="text-white text-center max-w-4xl">
          <h1 className="text-4xl md:text-5xl font-bold text-center mb-10 md:mb-12 pb-4">
            {i18n.t(lang, "pages.aPropos.headerTitle")}
          </h1>
            </div>
          </div>
        </div>

        <section className="w-full mt-16">
          {/* Hero Section */}
      <div className="grid md:grid-cols-2 gap-8 mb-16 p-6" dir="ltr">
        <div className="flex flex-col justify-center space-y-6">
          <h1 className="text-4xl font-bold">
            {i18n.t(lang, "pages.aPropos.title")}
          </h1>
          <div className="space-y-4 text-black">
            <p>
              {i18n.t(lang, "pages.aPropos.intro")}
            </p>
            <p>
              {i18n.t(lang, "pages.aPropos.technologies")}
            </p>
          </div>
          <div>
            <a 
              href="/services" 
              className="inline-flex items-center gap-2 px-6 py-3 border-2 border-black hover:bg-black hover:text-white transition-colors"
            >
              <span>{i18n.t(lang, "pages.aPropos.ctaButton")}</span>
              <span>→</span>
            </a>
          </div>
        </div>
        
        <div className="h-96 md:h-full min-h-[400px] bg-gray-200 rounded-lg overflow-hidden">
          <img 
            src={aPropos1} 
            alt="Drone photography"
            className="w-full h-full object-cover"
          />
        </div>
      </div>

      {/* Team Section */}
      <div className="grid md:grid-cols-2 gap-8 mb-16 p-6" dir="ltr">
        <div className="h-96 md:h-full min-h-[500px] bg-gray-200 rounded-lg overflow-hidden order-2 md:order-1">
          <img 
            src={aPropos2} 
            alt="Topographie"
            className="w-full h-full object-cover"
          />
        </div>
        
        <div className="flex flex-col justify-center space-y-6 bg-white p-8 rounded-lg order-1 md:order-2">
          <div className="space-y-4 text-black">
            <p>
              {i18n.t(lang, "pages.aPropos.intro2")}
            </p>
            <p>
              {i18n.t(lang, "pages.aPropos.intro3")}
            </p>
          </div>
          <div>
            <a 
              href="/contact" 
              className="inline-flex items-center gap-2 px-6 py-3 border-2 border-black hover:bg-black hover:text-white transition-colors"
            >
              <span>{i18n.t(lang, "pages.aPropos.contactButton")}</span>
              <span>→</span>
            </a>
          </div>
        </div>
      </div>

      <CTABanner />
      </section>
    </>
  );
}