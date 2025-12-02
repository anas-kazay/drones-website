import React from "react";
import i18n from '../../data/i18n';
import Banner from "../components/common/Banner";
import Partners from "../components/common/Partners";
import IfrikiaMission from "../components/common/IfrikiaMission";
import GallerySection from "../components/common/GallerySection";

export default function Accueil() {
  const [lang, setLang] = React.useState(i18n.locale);
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

  return (
    <>
      <Banner/>
      <IfrikiaMission/>
      <GallerySection/>
      <h2 className="text-center text-4xl my-8 font-extrabold">{i18n.pages.accueil.partners}</h2>
      <Partners/>
    </>
  );
}
