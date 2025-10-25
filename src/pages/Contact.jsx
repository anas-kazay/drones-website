import React from 'react';
import i18n from '../i18n';
import CTABanner from '../components/common/CTABanner';

export default function Contact() {
  const [lang, setLang] = React.useState(i18n.locale);
  
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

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
            backgroundImage: "url(https://fly-drones.com/wp-content/uploads/2025/02/beach-4206785v2-scaled.jpg)"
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
              backgroundImage: "url(https://fly-drones.com/wp-content/uploads/2025/02/DJI_20240201155252_0178_D-scaled.jpg)"
            }}
          >
            <div className="flex justify-start items-center py-16 px-8 md:px-16">
              <div className="bg-white p-8 md:p-12 rounded-lg max-w-xl shadow-lg">
                <h2 className="text-3xl font-bold mb-6">Contact</h2>
                <p className="mb-6 text-gray-700 max-w-md">
                  N'hésitez pas à nous contactez dès maintenant pour toute question, demande ou collaboration, nous sommes disponibles pour répondre à vos besoins, discuter de projets potentiels ou toute autre demande que vous pourriez avoir.
                </p>
                
                {/* WhatsApp Contact */}
                <div className="mb-4">
                  <a 
                    href="tel:+212641312627" 
                    className="flex items-center gap-3 text-lg hover:underline group"
                    target="_blank"
                    rel="nofollow"
                  >
                    <i className="fa fa-whatsapp text-xl"></i>
                    <span className="group-hover:translate-x-1 transition-transform">
                      +212 (0) 6 41 31 26 27
                    </span>
                  </a>
                </div>

                {/* Email Contact */}
                <div>
                  <a 
                    href="mailto:hello@fly-drones.com" 
                    className="flex items-center gap-3 text-lg hover:underline group"
                    target="_blank"
                    rel="nofollow"
                  >
                    <i className="fa fa-envelope-o text-xl"></i>
                    <span className="group-hover:translate-x-1 transition-transform">
                      hello@fly-drones.com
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