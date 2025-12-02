import React from "react";
import i18n from '../../data/i18n';
import Blogs from "../components/common/Blogs";
import useImages from '../utils/useImages';

export default function Blog() {
  const [lang, setLang] = React.useState(i18n.locale);
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

  const { images: blogBanner } = useImages('Blog', true);

  return (
   <>
             <div className="relative h-[640px] bg-black overflow-hidden mb-8">
         <div
           className="absolute inset-0 bg-cover bg-center"
           style={{
         backgroundImage:
           `url(${blogBanner || ''})`,
           }}
         />
          <div className="absolute inset-0  bg-opacity-40" />
          <div className="relative h-full w-full px-6 flex items-end justify-center pb-12">
            <div className="text-white text-center max-w-4xl">
          <h1 className="text-4xl md:text-5xl font-bold text-center mb-10 md:mb-12 pb-4">
            {i18n.t(lang, "pages.blog.title")}
          </h1>
            </div>
          </div>
        </div>
        <Blogs />
      </>
  );
}
