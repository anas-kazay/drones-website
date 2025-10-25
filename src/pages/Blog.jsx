import React from "react";
import i18n from "../i18n";

export default function Blog() {
  const [lang, setLang] = React.useState(i18n.locale);
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

  return (
    <section className="max-w-4xl mx-auto p-6 mt-6">
      <h2 className="text-2xl font-bold mb-4">{i18n.t(lang, "pages.blog.title")}</h2>
      <p>{i18n.t(lang, "pages.blog.intro")}</p>
    </section>
  );
}
