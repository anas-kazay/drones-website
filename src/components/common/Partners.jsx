import { useState, useEffect } from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
// Use runtime-loaded partners API (similar to Blogs) so logos can be updated without rebuilding

const API_BASE = import.meta.env.VITE_API_BASE || '';

function normalizePartner(item) {
  // item is expected to be { file, url, title }
  return {
    file: item.file,
    src: item.url || item.src || '',
    title: item.title || item.file || 'Partner',
    slug: item.file ? item.file.replace(/\.[^.]+$/, '') : undefined,
  };
}

export default function PartnersCarousel() {
  const [currentIndex, setCurrentIndex] = useState(0);
  const [isAutoPlaying, setIsAutoPlaying] = useState(true);
  const [partnersData, setPartnersData] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  const totalPartners = partnersData.length;

  const nextSlide = () => {
    if (totalPartners === 0) return;
    setCurrentIndex((prev) => (prev + 1) % totalPartners);
  };

  const prevSlide = () => {
    if (totalPartners === 0) return;
    setCurrentIndex((prev) => (prev - 1 + totalPartners) % totalPartners);
  };

  useEffect(() => {
    if (!isAutoPlaying || totalPartners === 0) return;

    const interval = setInterval(() => {
      setCurrentIndex((prev) => (prev + 1) % totalPartners);
    }, 3000);
    return () => clearInterval(interval);
  }, [isAutoPlaying, totalPartners]);

  useEffect(() => {
    let cancelled = false;
    setLoading(true);
    setError(null);
    fetch(`${API_BASE}/server/partners_api.php`)
      .then(async (res) => {
        const text = await res.text();
        const contentType = (res.headers.get('content-type') || '').toLowerCase();

        if (!res.ok) {
          throw new Error(`HTTP ${res.status} - ${text.slice(0, 500)}`);
        }

        if (!contentType.includes('application/json')) {
          try {
            return JSON.parse(text);
          } catch (e) {
            throw new Error('Invalid JSON response (non-JSON content-type). Server response: ' + text.slice(0, 500));
          }
        }

        try {
          return JSON.parse(text);
        } catch (e) {
          throw new Error('JSON parse error: ' + e.message + '. Server response: ' + text.slice(0, 500));
        }
      })
      .then((data) => {
        if (cancelled) return;
        const items = Array.isArray(data) ? data.map(normalizePartner) : [];
        setPartnersData(items);
        setLoading(false);
      })
      .catch((err) => {
        if (cancelled) return;
        setError(err.message || String(err));
        setLoading(false);
      });

    return () => { cancelled = true; };
  }, []);

  const getVisiblePartners = () => {
    const visible = [];
    if (totalPartners === 0) return visible;

    const count = Math.min(5, totalPartners);
    for (let i = 0; i < count; i++) {
      const index = (currentIndex + i) % totalPartners;
      visible.push({ ...partnersData[index], key: `${index}-${i}` });
    }
    return visible;
  };

  return (
    <div className="w-full max-w-6xl mx-auto px-4 py-12 mb-16">
      
      <div className="relative">
        {/* Carousel Container */}
        <div 
          className="flex items-center justify-center gap-6 overflow-hidden"
          onMouseEnter={() => setIsAutoPlaying(false)}
          onMouseLeave={() => setIsAutoPlaying(true)}
        >
          {getVisiblePartners().map((partner) => (
            <a
              key={partner.key}
              href={partner.href}
              target="_blank"
              rel="noopener noreferrer"
              className="flex-shrink-0 w-[180px] flex items-center justify-center transition-transform duration-300 hover:scale-110 p-0"
            >
              <img
                src={partner.src}
                alt={partner.title}
                className="block w-[180px] h-auto object-contain"
              />
            </a>
          ))}
        </div>

        {/* Navigation Buttons */}
        <button
          onClick={prevSlide}
          className="absolute left-0 top-1/2 -translate-y-1/2 -translate-x-4 bg-white rounded-full p-3 shadow-lg hover:bg-gray-100 transition-colors"
          aria-label="Previous partners"
        >
          <ChevronLeft className="w-6 h-6 text-gray-700" />
        </button>
        
        <button
          onClick={nextSlide}
          className="absolute right-0 top-1/2 -translate-y-1/2 translate-x-4 bg-white rounded-full p-3 shadow-lg hover:bg-gray-100 transition-colors"
          aria-label="Next partners"
        >
          <ChevronRight className="w-6 h-6 text-gray-700" />
        </button>
      </div>

      {/* Dots Indicator */}
      <div className="flex justify-center gap-2 mt-8">
        {partnersData.map((_, index) => (
          <button
            key={index}
            onClick={() => setCurrentIndex(index)}
            className={`w-2 h-2 rounded-full transition-all ${
              index === currentIndex 
                ? 'bg-blue-600 w-8' 
                : 'bg-gray-300 hover:bg-gray-400'
            }`}
            aria-label={`Go to partner ${index + 1}`}
          />
        ))}
      </div>
    </div>
  );
}