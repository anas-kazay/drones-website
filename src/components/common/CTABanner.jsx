import React from 'react';

const CTABanner = () => {
  return (
    <div className="bg-yellow-500 py-28">
      <div className="container mx-auto px-4">
        <div className="flex flex-col md:flex-row items-center justify-between gap-8">
          <div className="flex-1">
            <h3 className="text-3xl font-bold mb-3">Ne cherchez pas plus loin!</h3>
            <p className="text-lg">
              Contactez-nous pour en savoir plus sur nos services ou obtenir un devis…
            </p>
          </div>
          <div className="text-center md:text-right">
            <a
              href="/contact/"
              className="inline-flex items-center gap-3 px-8 py-4 border-2 border-black/75 text-black font-semibold rounded hover:bg-black hover:text-white transition-all duration-300"
            >
              <span>Nous contacter</span>
              <i className="icon-button-arrow">→</i>
            </a>
          </div>
        </div>
      </div>
    </div>
  );
};

export default CTABanner;