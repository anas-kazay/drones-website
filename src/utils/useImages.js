import { useState, useEffect } from 'react';

// Hook to load images for a given path under data/images via the server API
export default function useImages(path, single = false) {
  const [images, setImages] = useState(single ? null : []);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    if (!path) {
      setLoading(false);
      return;
    }
    let cancelled = false;
    setLoading(true);
    setError(null);
    fetch(`/server/images_api.php?path=${encodeURIComponent(path)}`)
      .then(async (res) => {
        const text = await res.text();
        const contentType = (res.headers.get('content-type') || '').toLowerCase();
        if (!res.ok) throw new Error(`HTTP ${res.status} - ${text.slice(0,500)}`);
        if (!contentType.includes('application/json')) {
          try { return JSON.parse(text); } catch (e) { throw new Error('Invalid JSON response from images API'); }
        }
        return JSON.parse(text);
      })
      .then((data) => {
        if (cancelled) return;
        const arr = Array.isArray(data) ? data : [];
        if (single) {
          setImages(arr.length > 0 ? arr[0].url : null);
        } else {
          setImages(arr.map((d) => ({ file: d.file, url: d.url })));
        }
        setLoading(false);
      })
      .catch((err) => {
        if (cancelled) return;
        setError(err.message || String(err));
        setLoading(false);
      });
    return () => { cancelled = true; };
  }, [path]);

  return { images, loading, error };
}
