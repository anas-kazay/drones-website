import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import i18n from '../../../data/i18n';

// Runtime-loaded blogs: fetch posts from a PHP endpoint so updates appear without rebuilding the frontend.
// The endpoint is: /server/blogs_api.php (returns array of posts) and supports ?slug=<slug> for single post.

const buildInitial = [];

// Helper to map API response items into the shape expected by the component
function normalizePost(item) {
  // If the API returned 'file', derive the slug
  const slug = item.file ? item.file.replace(/\.json$/, '') : undefined;
  // If image is already an absolute or root-relative URL, use it. Otherwise, leave as-is.
  const image = item.image || '';
  return { ...item, image, slug };
}

const Blogs = () => {
  const [lang, setLang] = useState(i18n.locale);
  const [blogPosts, setBlogPosts] = useState(buildInitial);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    // subscribe to locale changes so the component re-renders when language changes
    const unsub = i18n.subscribe((l) => setLang(l));
    return () => unsub();
  }, []);

  useEffect(() => {
    let cancelled = false;
    setLoading(true);
    fetch('/server/blogs_api.php')
      .then(async (res) => {
        // Read body as text so we can show helpful debug info if it's not valid JSON
        const text = await res.text();
        const contentType = (res.headers.get('content-type') || '').toLowerCase();

        if (!res.ok) {
          // include body (trimmed) in error for debugging server-side issues
          throw new Error(`HTTP ${res.status} - ${text.slice(0, 500)}`);
        }

        // If server didn't send JSON content-type, try to parse anyway but include response text on failure
        if (!contentType.includes('application/json')) {
          try {
            return JSON.parse(text);
          } catch (e) {
            throw new Error('Invalid JSON response (non-JSON content-type). Server response: ' + text.slice(0, 500));
          }
        }

        // Content-type claims JSON — parse safely and provide helpful error text on failure
        try {
          return JSON.parse(text);
        } catch (e) {
          throw new Error('JSON parse error: ' + e.message + '. Server response: ' + text.slice(0, 500));
        }
      })
      .then((data) => {
        if (cancelled) return;
        const posts = Array.isArray(data) ? data.map(normalizePost) : [];
        setBlogPosts(posts);
        setLoading(false);
      })
      .catch((err) => {
        if (cancelled) return;
        setError(err.message || String(err));
        setLoading(false);
      });
    return () => { cancelled = true; };
  }, []);

  return (
    <div className="min-h-screen bg-gray-50 py-12 px-4">
      <div className="max-w-7xl mx-auto">

        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8" dir="ltr">
          {loading && <p className="col-span-full">Loading posts…</p>}
          {error && <p className="col-span-full text-red-600">Error: {error}</p>}
          {!loading && !error && blogPosts.map((post, index) => {
            const title = lang === 'ar' ? (post.title_ar || post.title_fr) : (post.title_fr || post.title_ar);
            return (
            <article
              key={post.slug ?? post.title_fr ?? post.title_ar ?? index}
              className="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition-shadow duration-300"
            >
              <Link to={`/blog/${post.slug}`} className="block">
                <div className="relative overflow-hidden h-64">
                  <img
                    src={post.image}
                    alt={title || 'Blog image'}
                    className="w-full h-full object-cover hover:scale-105 transition-transform duration-300"
                  />
                </div>

                <div className="p-6">
                  <h3 className="text-xl font-bold text-black mb-2 hover:text-blue-600 transition-colors">
                    {title}
                  </h3>
                </div>
              </Link>
            </article>
            );
          })}
        </div>
      </div>
    </div>
  );
};

export default Blogs;