import React from "react";
import i18n from '../../data/i18n';
import useImages from '../utils/useImages';

export default function Equipe() {
  const [lang, setLang] = React.useState(i18n.locale);
  
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

  // load team members from the server API (fallback to translations)
  const [rawMembers, setRawMembers] = React.useState([]);
  const [loadingMembers, setLoadingMembers] = React.useState(true);
  const [membersError, setMembersError] = React.useState(null);

  React.useEffect(() => {
    let cancelled = false;
    setLoadingMembers(true);
    setMembersError(null);
    fetch('/server/equipe_api.php')
      .then(async (res) => {
        const txt = await res.text();
        if (!res.ok) throw new Error(`HTTP ${res.status} - ${txt.slice(0, 500)}`);
        try { return JSON.parse(txt); } catch (e) { throw new Error('Invalid JSON from equipe API'); }
      })
      .then((data) => {
        if (cancelled) return;
        if (Array.isArray(data)) setRawMembers(data);
        else setRawMembers([]);
        setLoadingMembers(false);
      })
      .catch((err) => {
        if (cancelled) return;
        setMembersError(err.message || String(err));
        // fallback to translations if available
        setRawMembers([]);
        setLoadingMembers(false);
      });
    return () => { cancelled = true; };
  }, []);

  // Load banner image dynamically via the images API. Use the single-file mode of useImages.
  // This ensures the banner can be changed on the server after the site is built.
  const { images: bannerImage } = useImages('Equipe/equipe-banner.jpg', true);

  // Compose localized members: prefer API, fallback to i18n translation objects
  const sourceMembers = (rawMembers && rawMembers.length > 0) ? rawMembers : (i18n.t('pages.equipe.teamMembers') || []);
  const teamMembers = sourceMembers.map((m) => {
    // If the source already has 'name' (legacy translation shape), keep it.
    if (m.name && m.position && m.description) return m;
    // Otherwise map from the JSON keys (name_fr/name_ar, role_*, bio_*)
    const name = (lang === 'ar') ? (m.name_ar || m.name_fr) : (m.name_fr || m.name_ar || m.name);
    const position = (lang === 'ar') ? (m.role_ar || m.role_fr) : (m.role_fr || m.role_ar || m.position);
    const description = (lang === 'ar') ? (m.bio_ar || m.bio_fr) : (m.bio_fr || m.bio_ar || m.description);
    // image might be an absolute path like '/data/images/Equipe/xxx.jpg' or a filename
    const image = m.image || m.img || m.picture || undefined;
    return { name, position, description, image };
  });

  // Map of filename -> imported image module. Add new imports here when you add new images.
  // Load images for equipe from the images API
  const { images: equipeImages } = useImages('Equipe');

  // Build a map filename -> url for quick lookup
  const imagesMap = (equipeImages || []).reduce((acc, it) => {
    acc[it.file] = it.url;
    return acc;
  }, {});

  // Create a copy of team members where image props are replaced by resolved URLs
  // Prefer explicit images named "equipe1" and "equipe2" as fallbacks
  const defaultImageFiles = ['equipe1.jpg', 'equipe2.jpg'];
  const resolvedTeamMembers = teamMembers.map((m, index) => {
    const resolved = m.image ? (imagesMap[m.image.split('/').pop()] || m.image) : null;
    // fallback: use named defaults (equipe1/equipe2) instead of relying on the API ordering
    const defaultFile = defaultImageFiles[index] || defaultImageFiles[index % defaultImageFiles.length];
    const fallbackFromNamed = imagesMap[defaultFile] || null;
    // keep existing fallback to fetched image if named file not available
    const fallbackFromIndex = (equipeImages && equipeImages[index]) ? equipeImages[index].url : null;
    return { ...m, image: resolved || fallbackFromNamed || fallbackFromIndex || undefined };
  });
  const isRtl = lang === 'ar';

  return (
    <div className="min-h-screen bg-gradient-to-b from-gray-50 to-white readex-pro-main">
      {/* Banner Section */}
      <div className="relative overflow-hidden" style={{ height: '640px' }}>
        {bannerImage ? (
          <img
            src={bannerImage}
            alt="IFRIKIA LIVE Team Banner"
            className="w-full h-full object-cover"
          />
        ) : (
          <div className="w-full h-full bg-gradient-to-br from-blue-200 to-indigo-200" />
        )}
        <div className="absolute inset-0 bg-black/40 flex items-end justify-center">
          <div className="relative z-10 container mx-auto px-4 pb-12 text-center text-white">
            <h1 className="text-4xl md:text-5xl font-bold text-center mb-10 md:mb-12 pb-4 drop-shadow-lg">
              {i18n.t('pages.equipe.title')}
            </h1>
            <p className="text-2xl drop-shadow-lg">
              {i18n.t('pages.equipe.intro')}
            </p>
          </div>
        </div>
      </div>

      <div className="max-w-7xl mx-auto px-4 py-16">

        {/* Team Members Grid */}
        <div className="grid md:grid-cols-2 gap-8 lg:gap-12" dir="ltr">
          {resolvedTeamMembers.map((member, index) => (
            <div
              key={member.name}
              className="bg-white rounded-2xl shadow-lg overflow-hidden transition-transform duration-300 hover:scale-105 hover:shadow-xl"
            >
              {/* Image Container */}
              <div className="relative h-[28rem] bg-gradient-to-br from-blue-100 to-purple-100 overflow-hidden">
                <img
                  src={member.image}
                  alt={member.name}
                  className="w-full h-full object-cover"
                />
                <div className="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent"></div>
              </div>

              {/* Content */}
              <div className="p-8" dir={isRtl ? 'rtl' : 'ltr'}>
                <h3 className={`text-2xl font-bold text-black mb-2 ${isRtl ? 'text-right' : 'text-left'}`}>
                  {member.name}
                </h3>
                <h4 className={`text-lg text-blue-600 font-semibold mb-4 ${isRtl ? 'text-right' : 'text-left'}`}>
                  {member.position}
                </h4>
                <p className={`text-gray-700 leading-relaxed ${isRtl ? 'text-right' : 'text-left'}`}>
                  {member.description}
                </p>
              </div>
            </div>
          ))}
        </div>

        {/* Bottom Decorative Element */}
        <div className="mt-20 text-center">
          <div className="inline-block px-8 py-3 bg-black text-white rounded-full shadow-lg hover:bg-white hover:text-black transition-colors duration-200 border border-black">
            <p className="text-lg font-semibold">
              {i18n.t('pages.equipe.teamProfessionalService')}
            </p>
          </div>
        </div>
      </div>
    </div>
  );
}