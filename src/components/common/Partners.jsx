import React, { useEffect, useRef, useState } from 'react';

const partnersData = [
  {
    href: 'https://visitbenimellalkhenifra.ma',
    src: 'https://visitbenimellalkhenifra.ma/wp-content/uploads/2025/01/Morocco-partner-300x300.png',
    title: 'Morocco Partner',
  },
  {
    href: 'https://www.benimellalkhenifra.ma',
    src: 'https://visitbenimellalkhenifra.ma/wp-content/uploads/2025/01/Coat_of_arms_of_Morocco987455-277x300.png',
    title: 'Partner 05',
  },
  {
    href: 'https://www.indh.ma/',
    src: 'https://visitbenimellalkhenifra.ma/wp-content/uploads/2025/01/Coat_of_arms_of_Mbbff-277x300.png',
    title: 'Partner 03',
  },
  {
    href: 'https://mtaess.gov.ma/ar/',
    src: 'https://visitbenimellalkhenifra.ma/wp-content/uploads/2025/01/Coat_of_arms_of_Morocco-277x300.png',
    title: 'Partner 01',
  },
  {
    href: 'https://www.visitbenimellal.com/',
    src: 'https://visitbenimellalkhenifra.ma/wp-content/uploads/2020/08/Beni-Mellal-Khenifra-300x282.png',
    title: 'Partner 04',
  },
  {
    href: 'https://onmt.com/',
    src: 'https://visitbenimellalkhenifra.ma/wp-content/uploads/2025/01/calm-255-277x300.png',
    title: 'Partner 02',
  },
  {
    href: 'https://www.benimellalkhenifra.ma',
    src: 'https://visitbenimellalkhenifra.ma/wp-content/uploads/2025/01/Coat_of_arms_of_Moroccoffsss-277x300.png',
    title: 'Partner 06',
  },
];

const Partners = () => {
  const containerRef = useRef(null);
  const trackRef = useRef(null);
  const [index, setIndex] = useState(0);
  const [isPaused, setIsPaused] = useState(false);
  const [perView, setPerView] = useState(5);
  const autoplayDelay = 2000;
  const transitionMs = 500;

  // duplicate items so we can loop smoothly
  const items = [...partnersData, ...partnersData];

  useEffect(() => {
    const updatePerView = () => {
      const w = window.innerWidth;
      if (w < 640) setPerView(2);
      else if (w < 1024) setPerView(3);
      else setPerView(5);
    };
    updatePerView();
    window.addEventListener('resize', updatePerView);
    return () => window.removeEventListener('resize', updatePerView);
  }, []);

  // autoplay
  useEffect(() => {
    if (isPaused) return;
    const id = setInterval(() => {
      setIndex((i) => i + 1);
    }, autoplayDelay);
    return () => clearInterval(id);
  }, [isPaused]);

  // when index advances beyond original length, reset to start seamlessly
  useEffect(() => {
    const len = partnersData.length;
    if (index === len) {
      // after transition ends, jump back to 0 without transition
      const t = setTimeout(() => {
        if (!trackRef.current) return;
        trackRef.current.style.transition = 'none';
        setIndex(0);
        // force reflow then restore transition
        // eslint-disable-next-line no-unused-expressions
        trackRef.current && trackRef.current.offsetHeight;
        trackRef.current.style.transition = `transform ${transitionMs}ms ease`;
      }, transitionMs + 20);
      return () => clearTimeout(t);
    }
    // also handle negative wrap (if user clicks prev past 0)
    if (index < 0) {
      const t2 = setTimeout(() => {
        if (!trackRef.current) return;
        trackRef.current.style.transition = 'none';
        setIndex(len - 1);
        trackRef.current && trackRef.current.offsetHeight;
        trackRef.current.style.transition = `transform ${transitionMs}ms ease`;
      }, transitionMs + 20);
      return () => clearTimeout(t2);
    }
  }, [index]);

  const handlePrev = () => {
    setIndex((i) => i - 1);
  };
  const handleNext = () => {
    setIndex((i) => i + 1);
  };

  const onMouseEnter = () => setIsPaused(true);
  const onMouseLeave = () => setIsPaused(false);

  // compute translate
  const getTransform = () => {
    if (!containerRef.current) return 'translateX(0px)';
    const containerW = containerRef.current.clientWidth;
    const cardW = containerW / perView;
    return `translateX(-${index * cardW}px)`;
  };

  // inline styles kept minimal and scoped
  const styles = {
  root: { width: '100%', boxSizing: 'border-box', padding: '1rem 0', position: 'relative' },
  // add horizontal padding so cards don't touch edges
  viewport: { overflow: 'hidden', width: '100%', padding: '0 2rem', boxSizing: 'border-box' },
    track: {
      display: 'flex',
      gap: '20px',
      alignItems: 'center',
      transition: `transform ${transitionMs}ms ease`,
      willChange: 'transform',
    },
    card: {
      flex: '0 0 auto',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      background: 'transparent',
    },
    img: { maxWidth: '100%', height: 'auto', display: 'block' },
    navBtn: {
      background: '#9CA3AF', // gray-400
      color: '#111827', // gray-900 for contrast
      border: 'none',
      padding: '8px',
      borderRadius: '9999px',
      cursor: 'pointer',
      display: 'inline-flex',
      alignItems: 'center',
      justifyContent: 'center',
      height: '44px',
      width: '44px',
      boxShadow: '0 1px 3px rgba(0,0,0,0.15)',
    },
    navWrap: {
      position: 'absolute',
      top: 0,
      left: 0,
      right: 0,
      bottom: 0,
      pointerEvents: 'none',
    },
    sideBtn: {
      position: 'absolute',
      top: '50%',
      transform: 'translateY(-50%)',
      zIndex: 6,
      pointerEvents: 'auto',
    },
    leftBtn: { left: '8px' },
    rightBtn: { right: '8px' },
  };

  return (
    <div className="partners-root" style={styles.root}>
      <div
        ref={containerRef}
        className="partners-viewport"
        style={styles.viewport}
        onMouseEnter={onMouseEnter}
        onMouseLeave={onMouseLeave}
      >
        <div
          ref={trackRef}
          className="partners-track"
          style={{ ...styles.track, transform: getTransform() }}
        >
          {items.map((p, idx) => (
            <div
              key={`${p.title}-${idx}`}
              className="partners-card"
              style={{
                ...styles.card,
                width: containerRef.current ? `${100 / perView}%` : '20%',
              }}
            >
              {p.href ? (
                <a href={p.href} target="_blank" rel="noopener noreferrer">
                  <img src={p.src} alt={p.title} title={p.title} style={styles.img} />
                </a>
              ) : (
                <img src={p.src} alt={p.title} title={p.title} style={styles.img} />
              )}
            </div>
          ))}
        </div>
      </div>

      {/* side positioned navigation buttons */}
      <div style={styles.navWrap} className="partners-nav">
        <button
          aria-label="Previous partner"
          onClick={handlePrev}
          style={{ ...styles.navBtn, ...styles.sideBtn, ...styles.leftBtn }}
        >
          ‹
        </button>
        <button
          aria-label="Next partner"
          onClick={handleNext}
          style={{ ...styles.navBtn, ...styles.sideBtn, ...styles.rightBtn }}
        >
          ›
        </button>
      </div>
    </div>
  );
};

export default Partners;
