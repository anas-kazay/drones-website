import React from 'react';
import i18n from '../../data/i18n';
import CTABanner from '../components/common/CTABanner';
import useImages from '../utils/useImages';

export default function Contact() {
  const [lang, setLang] = React.useState(i18n.locale);
  
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

  const { images: contactImages } = useImages('Contact');
  const beachImage = (contactImages && contactImages[0]) ? contactImages[0].url : '';
  const twinImage = (contactImages && contactImages[1]) ? contactImages[1].url : '';

  return (
    <div>
      {/* Page Header */}
      <div 
        className="relative flex items-end justify-center bg-black text-white" 
        style={{ height: '640px' }}
      >
        <div 
          className="absolute inset-0 bg-cover bg-center"
          style={{ 
            backgroundImage: `url(${beachImage})`
          }}
        />
        <div className="relative z-10 container mx-auto px-4 pb-12">
          <h1 className="text-4xl md:text-5xl font-bold text-center mb-10 md:mb-12 pb-4">
            {i18n.t(lang, "pages.contact.banner_title")}
          </h1>
        </div>
      </div>

     

      {/* Contact Section */}
      <div className="bg-gray-100 py-20">
        <div className="container mx-auto px-4">
          <div 
            className="relative bg-cover bg-center rounded-lg overflow-hidden"
            style={{ 
              backgroundImage: `url(${twinImage})`
            }}
          >
            {/* Increased vertical padding and minHeight so the card stays well inside the
                rounded background even when translations grow in size. The card is
                constrained with left/right margins so it won't overflow the container. */}
            <div className="relative py-20 md:py-28 px-6 md:px-16" style={{ minHeight: '480px' }}>
                <div className="bg-white p-6 md:p-12 rounded-lg max-w-xl shadow-lg absolute left-4 right-4 md:left-16 md:right-auto top-1/2 transform -translate-y-1/2">
                <h2 className="text-3xl font-bold mb-6">
                  {i18n.t(lang, "pages.contact.subtitle")}
                </h2>
                <p className="mb-6 text-gray-700 max-w-md">
                  {i18n.t(lang, "pages.contact.description")}
                </p>
                
                {/* WhatsApp Contact */}
                <div className="mb-4">
                  <a 
                    href="tel:+212661617049" 
                    className="flex items-center gap-3 text-lg hover:underline group"
                    target="_blank"
                    rel="nofollow"
                  >
                    <i className="fa fa-whatsapp text-xl"></i>
                    <span className="group-hover:translate-x-1 transition-transform">
                      212661617049+
                    </span>
                  </a>
                </div>

                {/* Email Contact */}
                <div>
                  <a 
                    href="mailto:contact@ifrikialive.ma" 
                    className="flex items-center gap-3 text-lg hover:underline group"
                    target="_blank"
                    rel="nofollow"
                  >
                    <i className="fa fa-envelope-o text-xl"></i>
                    <span className="group-hover:translate-x-1 transition-transform">
                      contact@ifrikialive.ma
                    </span>
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <CTABanner />
    </div>
  );
}