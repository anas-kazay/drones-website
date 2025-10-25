import React from "react";
import i18n from "../i18n";
import ServicesComp from "../components/common/ServicesComp";
import CTABanner from "../components/common/CTABanner";

export default function Services() {
  const [lang, setLang] = React.useState(i18n.locale);
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

  return (
    <>
    <ServicesComp />
    <CTABanner />
    </>
    
  );
}
