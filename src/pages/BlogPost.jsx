import React, { useEffect, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import i18n from '../../data/i18n';

// Fetch blog post at runtime from the server API so edits show immediately.
// Endpoint: /server/blogs_api.php?slug=<slug>

function paragraphsFromText(text) {
  if (!text) return [];
  // Split on double newlines (handles \r\n and \n)
  return text.split(/(?:\r?\n){2,}/).map((p) => p.trim()).filter(Boolean);
}

export default function BlogPost() {
  const { slug } = useParams();
  const [post, setPost] = useState(null);
  const [lang, setLang] = useState(i18n.locale);

  useEffect(() => {
    const unsub = i18n.subscribe((l) => setLang(l));
    return unsub;
  }, []);

  useEffect(() => {
    if (!slug) return;
    let cancelled = false;
    setPost(null);
    fetch(`/server/blogs_api.php?slug=${encodeURIComponent(slug)}`)
      .then((res) => {
        if (!res.ok) throw new Error('Post not found');
        return res.json();
      })
      .then((data) => {
        if (cancelled) return;
        // data is expected to be the post object
        const imagePath = data.image || '';
        setPost({ ...data, image: imagePath });
      })
      .catch(() => {
        if (cancelled) return;
        setPost(null);
      });
    return () => { cancelled = true; };
  }, [slug]);

  if (!post) {
    return (
      <div className="max-w-4xl mx-auto py-20 px-4">
        <p className="text-center text-xl">Article introuvable.</p>
        <div className="text-center mt-6">
          <Link to="/blog" className="text-blue-600">Retour au blog</Link>
        </div>
      </div>
    );
  }

  const title = lang === 'ar' ? (post.title_ar || post.title_fr) : (post.title_fr || post.title_ar);
  const content = lang === 'ar' ? (post.content_ar || post.content_fr) : (post.content_fr || post.content_ar);
  const paragraphs = paragraphsFromText(content);

  return (
    <>
      {/* Full-bleed hero image */}
      {post.image && (
        <div
          className="relative w-full overflow-hidden"
          style={{ width: '100vw', marginLeft: 'calc(50% - 50vw)' }}
        >
          <img
            src={post.image}
            alt={title}
            className="w-full h-[40vh] md:h-[55vh] object-cover"
          />

          {/* overlay with back link and title */}
          <div className="absolute inset-0 bg-gradient-to-b from-black/40 to-black/15" />
          <div className="absolute inset-0 flex flex-col justify-end p-6 md:p-12">
            <div className="mb-4">
              <Link
                to="/blog"
                className="inline-block bg-white/80 text-black py-1 px-3 rounded-lg backdrop-blur-sm text-sm"
              >&larr; {i18n.t ? i18n.t('Retour au blog') : 'Retour au blog'}</Link>
            </div>
            <h1 className="text-white text-2xl md:text-4xl font-extrabold drop-shadow-lg max-w-3xl">
              {title}
            </h1>
          </div>
        </div>
      )}

      {/* Content container */}
      <div className="max-w-4xl mx-auto px-4 mt-6 md:mt-10 mb-16">
        <div className="bg-white rounded-xl shadow-lg py-8 px-6 md:py-12 md:px-10">
          <div className="mb-6 text-sm text-black">
            {/* optional metadata if present */}
            {post.author && <span className="mr-3">{post.author}</span>}
            {post.date && <span>{post.date}</span>}
          </div>

          <div className="prose prose-lg max-w-none text-gray-800">
            {paragraphs.map((p, i) => (
              <p key={i} className="mb-6">{p}</p>
            ))}
          </div>
        </div>
      </div>
    </>
  );
}
