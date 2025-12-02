import React from 'react';
import dronesVideo from '../../assets/videos/drones.mp4';

const Banner = () => {
    const baseStyle = {
        position: 'relative',
        minHeight: '640px',
        height: '640px',
        backgroundColor: '#3b3603ff', // fallback color
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        padding: '1rem',
        boxSizing: 'border-box',
        width: '100%',
        overflow: 'hidden',
    };

    const overlayStyle = {
        position: 'relative',
        zIndex: 2,
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        width: '100%',
        height: '100%',
        color: '#fff',
    };

    const videoStyle = {
        position: 'absolute',
        top: 0,
        left: 0,
        width: '100%',
        height: '100%',
        objectFit: 'cover',
        zIndex: 1,
    };

    return (
        <section style={{ ...baseStyle }} aria-hidden={false}>
            <video
                style={videoStyle}
                src={dronesVideo}
                autoPlay
                muted
                loop
                playsInline
                aria-hidden="true"
            />

            <div style={overlayStyle}>
                {/* Optional content slot: keep centered overlay in case other pages place text here */}
            </div>
        </section>
    );
};

export default Banner;