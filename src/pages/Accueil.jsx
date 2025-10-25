import React from "react";
import i18n from "../i18n";
import Banner from "../components/common/Banner";
import Partners from "../components/common/Partners";

export default function Accueil() {
  const [lang, setLang] = React.useState(i18n.locale);
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

  return (
    <>
      <Banner/>
      <h2>{i18n.pages.accueil.partners}</h2>
      <Partners/>
    </>
  );
}
