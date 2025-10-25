import React from "react";
import i18n from "../i18n";
import CTABanner from "../components/common/CTABanner";

export default function APropos() {
  const [lang, setLang] = React.useState(i18n.locale);
  
  React.useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

  return (
    <>
      {/* Page Header */}
      <div className="relative h-[640px] bg-black overflow-hidden">
        <div 
          className="absolute inset-0 bg-cover bg-center"
          style={{
            backgroundImage: "url(https://fly-drones.com/wp-content/uploads/2025/02/P1244488-scaled.jpg)"
          }}
        />
        <div className="absolute inset-0 bg-black bg-opacity-40" />
  <div className="relative h-full w-full px-6 flex items-end pb-16">
          <div className="text-white">
            <h1 className="text-5xl md:text-6xl font-bold">
              A propos de Fly-Drones
            </h1>
          </div>
        </div>
      </div>

  <section className="w-full p-6 mt-16">
      {/* Hero Section */}
      <div className="grid md:grid-cols-2 gap-8 mb-16">
        <div className="flex flex-col justify-center space-y-6">
          <h1 className="text-4xl font-bold">
            {i18n.t(lang, "pages.aPropos.title")}
          </h1>
          <div className="space-y-4 text-gray-700">
            <p>
              Fondée en 2021 Au Maroc par Adnane Zemmama, un photographe passionné de drone, 
              Fly-Drones est dédiée à l'art de la capture aérienne.
            </p>
            <p>
              Déterminés à fournir des services de qualité supérieure, nous utilisons des drones 
              équipés de technologies de pointe pour capturer des images exceptionnelles : 
              DJI Mavic 3 pro, Inspire 3, FPV.
            </p>
          </div>
          <div>
            <a 
              href="/services" 
              className="inline-flex items-center gap-2 px-6 py-3 border-2 border-black hover:bg-black hover:text-white transition-colors"
            >
              <span>Découvrir nos services</span>
              <span>→</span>
            </a>
          </div>
        </div>
        
        <div className="h-96 md:h-full min-h-[400px] bg-gray-200 rounded-lg overflow-hidden">
          <img 
            src="https://fly-drones.com/wp-content/uploads/2025/02/DJI_0077-scaled.jpg" 
            alt="Drone photography"
            className="w-full h-full object-cover"
          />
        </div>
      </div>

      {/* Team Section */}
      <div className="grid md:grid-cols-2 gap-8 mb-16">
        <div className="h-96 md:h-full min-h-[500px] bg-gray-200 rounded-lg overflow-hidden order-2 md:order-1">
          <img 
            src="https://fly-drones.com/wp-content/uploads/2025/02/fly-drones-a-propos-topographie.jpg" 
            alt="Topographie"
            className="w-full h-full object-cover"
          />
        </div>
        
        <div className="flex flex-col justify-center space-y-6 bg-white p-8 rounded-lg order-1 md:order-2">
          <div className="space-y-4 text-gray-700">
            <p>
              Passionné par notre métier, notre équipe est composée de professionnels talentueux, 
              comprenant des télépilotes, des vidéastes, des photographes et des monteurs expérimentés.
            </p>
            <p>
              Que vous soyez un professionnel de la publicité à la recherche de visuels accrocheurs, 
              un organisateur d'événements souhaitant capturer des moments mémorables, ou un architecte 
              désireux de mettre en valeur vos créations, nous sommes là pour vous accompagner et 
              donner vie à votre vision avec notre <strong>visite virtuelle</strong> partout au Maroc.
            </p>
          </div>
          <div>
            <a 
              href="/contact" 
              className="inline-flex items-center gap-2 px-6 py-3 border-2 border-black hover:bg-black hover:text-white transition-colors"
            >
              <span>Nous contacter</span>
              <span>→</span>
            </a>
          </div>
        </div>
      </div>

      <CTABanner />
      </section>
    </>
  );
}