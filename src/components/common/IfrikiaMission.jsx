import React from 'react';
import { ArrowLeft } from 'lucide-react';
import { Link } from 'react-router-dom';
import i18n from '../../../data/i18n';
import useImages from '../../utils/useImages';

export default function IfrikiaMission() {
    const [lang, setLang] = React.useState(i18n.locale);
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);
  const { images: ifrikiaImage } = useImages('Accueil/ifrikiaMission.png', true);
  return (
    <div className="min-h-[85vh] bg-white flex items-center justify-center p-6 readex-pro-main" dir="rtl">
      <div className="max-w-6xl w-full bg-white rounded-3xl shadow-2xl overflow-hidden">
        <div className="grid md:grid-cols-2 gap-8 p-10 md:p-16">
          {/* Content Section */}
          <div className="flex flex-col justify-center space-y-6">
            <h2 className="text-4xl md:text-5xl font-bold text-black mb-2" dir={lang === 'ar' ? 'rtl' : 'ltr'}>
              {i18n.t(i18n.locale, "pages.accueil.ifrikiaMission.title")}
            </h2>

            <div className="space-y-4 text-black leading-relaxed text-lg">
              <p
                dir={lang === 'ar' ? 'rtl' : 'ltr'}
              >
                {i18n.t(i18n.locale, "pages.accueil.ifrikiaMission.paragraph1")}
              </p>

              <p
                dir={lang === 'ar' ? 'rtl' : 'ltr'}
              >
                {i18n.t(i18n.locale, "pages.accueil.ifrikiaMission.paragraph2")}
              </p>
            </div>

            <div className="pt-4">
              <Link
                to="/equipe"
                className="inline-flex items-center gap-3 bg-black text-white px-8 py-4 rounded-none font-semibold text-lg hover:bg-white hover:text-black hover:shadow-xl transition-all duration-300"
                aria-label="اكتشف فريقنا"
              >
                <ArrowLeft className="w-5 h-5" />
                <span>{i18n.t(i18n.locale, "pages.accueil.ifrikiaMission.discoverTeamButton")}</span>
              </Link>
            </div>
          </div>

          {/* Image Section */}
          <div className="flex items-center justify-center">
            <div className="relative">
              <div className="absolute inset-0 bg-gradient-to-br from-blue-400 to-sky-300 rounded-full blur-3xl opacity-30 animate-pulse"></div>
              <img
                src={ifrikiaImage || ''}
                alt="IFRIKIA LIVE Mission"
                className="relative w-full max-w-lg drop-shadow-2xl hover:scale-105 transition-transform duration-500"
              />
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}