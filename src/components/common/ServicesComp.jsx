import React, { useState } from 'react';
import { Plane, Film, Camera, Home, Shield } from 'lucide-react';

const ServicesComp = () => {
  const [hoveredCard, setHoveredCard] = useState(null);

  const services = [
    {
      id: 1,
      title: 'Drones',
      icon: Plane,
      image: 'https://fly-drones.com/wp-content/uploads/2025/02/services-drones.jpg',
      link: '/drones/'
    },
    {
      id: 2,
      title: 'Production audiovisuelle',
      icon: Film,
      image: 'https://fly-drones.com/wp-content/uploads/2025/02/services-production-audiovisuelle.jpg',
      link: '/production-audiovisuelle/'
    },
    {
      id: 3,
      title: 'Photographie par drone',
      icon: Camera,
      image: 'https://fly-drones.com/wp-content/uploads/2025/02/services-photographie.jpg',
      link: '/photographie-par-drone/'
    },
    {
      id: 4,
      title: 'Visite virtuelle',
      icon: Home,
      image: 'https://fly-drones.com/wp-content/uploads/2025/02/services-visites-virtuelles.jpg',
      link: '/visite-virtuelle-360/'
    },
    {
      id: 5,
      title: 'Sécurité par drones',
      icon: Shield,
      image: 'https://fly-drones.com/wp-content/uploads/2025/02/services-securite.jpg',
      link: '/securite-par-drones/'
    }
  ];

  return (
    <div className="w-full bg-gradient-to-b from-gray-900 to-gray-800 py-16 px-4">
      <div className="max-w-7xl mx-auto">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6">
          {services.map((service) => {
            const Icon = service.icon;
            const isHovered = hoveredCard === service.id;
            
            return (
              <div
                key={service.id}
                className="relative group cursor-pointer overflow-hidden rounded-lg shadow-xl transition-all duration-300 hover:scale-105"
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
                    {service.title}
                  </h3>
                  
                  {/* Link indicator */}
                  <div 
                    className="mt-4 opacity-0 group-hover:opacity-100 transition-opacity duration-300"
                  >
                    <span className="text-sm border-b border-white pb-1">
                      En savoir plus
                    </span>
                  </div>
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