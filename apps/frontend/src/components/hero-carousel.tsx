"use client";

import "./hero-carousel.css";

import { useRef, useState } from "react";
import type { ReactNode } from "react";
import type { GalleryPhoto, Language } from "@/lib/portal-types";

export function HeroCarousel({ photos, name, lang, children }: {
  photos: GalleryPhoto[]; name: string; lang: Language; children: ReactNode;
}) {
  const [active, setActive] = useState(0);
  const [failed, setFailed] = useState<number[]>([]);
  const touch = useRef<{ x: number; y: number } | null>(null);
  const slides = photos.filter(photo => !failed.includes(photo.id));
  const index = slides.length ? active % slides.length : 0;
  const photo = slides[index];
  const id = lang === "id";
  const step = (offset: number) => setActive((index + offset + slides.length) % slides.length);

  return <section className="hero hero-carousel" aria-label={id ? "Sorotan basecamp" : "Basecamp highlights"}
    aria-roledescription={id ? "karusel" : "carousel"}
    onTouchStart={event => { const point = event.touches[0]; touch.current = { x: point.clientX, y: point.clientY }; }}
    onTouchEnd={event => {
      const start = touch.current; touch.current = null;
      if (!start || slides.length < 2) return;
      const dx = event.changedTouches[0].clientX - start.x;
      const dy = event.changedTouches[0].clientY - start.y;
      if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy)) step(dx < 0 ? 1 : -1);
    }} onTouchCancel={() => { touch.current = null; }}>
    <div className="hero-landscape" aria-hidden="true" />
    {photo && <div className="hero-photo" key={photo.id} role="group"
      aria-roledescription={id ? "slide" : "slide"} aria-label={`${index + 1} / ${slides.length}`}>
      {/* Same-origin delivery preserves the hostname-based basecamp authorization. */}
      {/* eslint-disable-next-line @next/next/no-img-element */}
      <img src={`/media/carousel/${photo.id}`} alt={photo.caption || name} width={photo.width} height={photo.height}
        fetchPriority="high" onError={() => setFailed(value => [...value, photo.id])} />
    </div>}
    <div className="hero-shade" />
    {children}
    <div className="hero-carousel-bar site-wrap">
      <p className="hero-photo-caption" aria-live="polite" aria-atomic="true">{photo?.caption || name}</p>
      {slides.length > 1 && <div className="hero-carousel-controls"
        onKeyDown={event => {
          if (event.key === "ArrowLeft" || event.key === "ArrowRight") {
            event.preventDefault(); step(event.key === "ArrowLeft" ? -1 : 1);
          }
        }}>
        <span className="hero-slide-count" aria-hidden="true">{String(index + 1).padStart(2, "0")} / {String(slides.length).padStart(2, "0")}</span>
        <button type="button" className="hero-carousel-arrow" onClick={() => step(-1)} aria-label={id ? "Foto sebelumnya" : "Previous photo"}>←</button>
        <div className="hero-carousel-dots" role="group" aria-label={id ? "Pilih foto" : "Choose photo"}>
          {slides.map((item, position) => <button type="button" key={item.id}
            aria-label={`${id ? "Tampilkan foto" : "Show photo"} ${position + 1}`} aria-pressed={position === index}
            onClick={() => setActive(position)}><span /></button>)}
        </div>
        <button type="button" className="hero-carousel-arrow" onClick={() => step(1)} aria-label={id ? "Foto berikutnya" : "Next photo"}>→</button>
      </div>}
    </div>
  </section>;
}
