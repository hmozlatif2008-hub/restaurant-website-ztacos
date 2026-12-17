import React, { useState } from 'react';
import { Utensils } from 'lucide-react';

export default function FoodImage({ src, alt, className = '', loading = 'lazy' }) {
  const [failed, setFailed] = useState(!src);
  return <div className={`food-image ${failed ? 'food-image--fallback' : ''} ${className}`} aria-label={alt}>
    {!failed ? <img src={src} alt={alt} loading={loading} onError={() => setFailed(true)} /> : <div className="image-fallback"><Utensils size={23} /><span>Z-TACOS</span></div>}
  </div>;
}
