import React, { useState } from 'react';
import { Plane, Film, Camera, Home, Shield } from 'lucide-react';
import i18n from '../../../data/i18n';


const ServicesComp = () => {
  const [hoveredCard, setHoveredCard] = useState(null);

  const services = [
    {
      id: 1,
      icon: Plane,
      image: 'https://fly-drones.com/wp-content/uploads/2025/02/services-drones.jpg',
      link: '/drones/',
      text_path: 'components.servicesComp.services.drones'
    },
    {
      id: 2,
      icon: Film,
      image: 'https://fly-drones.com/wp-content/uploads/2025/02/services-production-audiovisuelle.jpg',
      link: '/production-audiovisuelle/',
      text_path: 'components.servicesComp.services.production'
    },
    {
      id: 3,
      icon: Camera,
      image: 'https://fly-drones.com/wp-content/uploads/2025/02/services-photographie.jpg',
      link: '/photographie-par-drone/',
      text_path: 'components.servicesComp.services.photographie'
    },
    {
      id: 4,
      icon: Home,
      image: 'https://fly-drones.com/wp-content/uploads/2025/02/services-visites-virtuelles.jpg',
      link: '/visite-virtuelle-360/',
      text_path: 'components.servicesComp.services.visite'
    },
    {
      id: 5,
      icon: Shield,
      image: 'https://fly-drones.com/wp-content/uploads/2025/02/services-securite.jpg',
      link: '/securite-par-drones/',
      text_path: 'components.servicesComp.services.securite'
    }
  ];

  return (
    <div className="w-full bg-white py-16 px-0">
      <div className="max-w-full mx-auto">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-0" dir="ltr">
          {services.map((service) => {
            const Icon = service.icon;
            const isHovered = hoveredCard === service.id;
            
            return (
              <div
                key={service.id}
                className={`relative group cursor-pointer overflow-hidden rounded-none shadow-xl transition-all duration-300 hover:scale-105 mb-8 ${isHovered ? 'z-50' : 'z-0'}`}
                onMouseEnter={() => setHoveredCard(service.id)}
                onMouseLeave={() => setHoveredCard(null)}
                style={{ minHeight: '400px' }}
              >
                {/* Background Image */}
                <div 
                  className="absolute inset-0 bg-cover bg-center transition-transform duration-500"
                  style={{ 
                    backgroundImage: `url(${service.image})`,
                    transform: isHovered ? 'scale(1.1)' : 'scale(1)'
                  }}
                />
                
                {/* Overlay */}
                <div 
                  className="absolute inset-0 bg-black transition-opacity duration-300"
                  style={{ opacity: isHovered ? 0.2 : 0.6 }}
                />
                
                {/* Content */}
                <div className="relative h-full flex flex-col items-center justify-center p-6 text-white z-10">
                  <div 
                    className="mb-4 p-4 bg-white bg-opacity-10 rounded-full backdrop-blur-sm transition-all duration-300"
                    style={{
                      transform: isHovered ? 'translateY(-10px)' : 'translateY(0)'
                    }}
                  >
                    <Icon size={50} strokeWidth={1.5} className="text-black" />
                  </div>
                  
                  <h3 
                    className="text-xl font-bold text-center transition-all duration-300"
                    style={{
                      transform: isHovered ? 'translateY(-5px)' : 'translateY(0)'
                    }}
                  >
                    {i18n.t(i18n.locale, service.text_path) || service.text_path}
                  </h3>
                  
                </div>
              </div>
            );
          })}
        </div>
      </div>
    </div>
  );
};

export default ServicesComp;