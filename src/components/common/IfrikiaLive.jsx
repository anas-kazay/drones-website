import React from 'react';
import { ArrowLeft } from 'lucide-react';
import { Link } from 'react-router-dom';
import i18n from '../../../data/i18n';
import useImages from '../../utils/useImages';
export default function IfrikiaLive() {
    const [lang, setLang] = React.useState(i18n.locale);
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);
  const { images: ifrikiaLiveImage } = useImages('p1-removebg-preview-1.png', true);
  return (
    <div className="min-h-[85vh] bg-white flex items-center justify-center p-6 readex-pro-main" dir="rtl">
      <div className="max-w-6xl w-full bg-white rounded-3xl shadow-2xl overflow-hidden">
        <div className="grid md:grid-cols-2 gap-8 p-10 md:p-16">
          {/* Content Section */}
          <div className="flex flex-col justify-center space-y-6">
            <h1 className="text-4xl md:text-5xl font-bold text-black mb-2" dir={lang === 'ar' ? 'rtl' : 'ltr'}>
              IFRIKIA LIVE
            </h1>
            
            <div className="space-y-4 text-black leading-relaxed text-lg">
              <p 
              dir={lang === 'ar' ? 'rtl' : 'ltr'}
              >
                {i18n.t(i18n.locale, "components.ifrikiaLive.banner_description1")}
              </p>
              
              <p
              dir={lang === 'ar' ? 'rtl' : 'ltr'}
              >
                {i18n.t(i18n.locale, "components.ifrikiaLive.banner_description2")}
              </p>
              
              <p
              dir={lang === 'ar' ? 'rtl' : 'ltr'}
              >
                {i18n.t(i18n.locale, "components.ifrikiaLive.banner_description3")}
              </p>
            </div>
            
            <div className="pt-4">
              <Link
                to="/services"
                className="inline-flex items-center gap-3 bg-black text-white px-8 py-4 rounded-none font-semibold text-lg hover:bg-white hover:text-black hover:shadow-xl transition-all duration-300"
                aria-label="اكتشف خدماتنا"
              >
                <ArrowLeft className="w-5 h-5" />
                <span>
                  {i18n.t(i18n.locale, "components.ifrikiaLive.discoverServicesButton")}
                </span>
              </Link>
            </div>
          </div>
          
          {/* Image Section */}
          <div className="flex items-center justify-center">
            <div className="relative">
              <div className="absolute inset-0 bg-gradient-to-br from-blue-400 to-sky-300 rounded-full blur-3xl opacity-30 animate-pulse"></div>
              <img 
                src={ifrikiaLiveImage || ''}
                alt="IFRIKIA LIVE Drone"
                className="relative w-full max-w-lg drop-shadow-2xl hover:scale-105 transition-transform duration-500"
              />
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}