"use client";

import { useEffect, useRef, useState } from "react";
import type { CSSProperties } from "react";
import type { GalleryPhoto, Language } from "@/lib/portal-types";

const tileRatio = (item: GalleryPhoto): number => {
  if (!item.width || !item.height) return 4 / 3;
  return Math.min(2.1, Math.max(0.67, item.width / item.height));
};

export function PhotoGallery({ photos, name, lang }: { photos: GalleryPhoto[]; name: string; lang: Language }) {
  const [active, setActive] = useState(0);
  const [open, setOpen] = useState(false);
  const dialog = useRef<HTMLDialogElement>(null);
  const trigger = useRef<HTMLButtonElement | null>(null);
  const id = lang === "id";
  const label = id ? "Galeri foto" : "Photo gallery";
  const photo = photos[active];
  const alt = (item: GalleryPhoto, index: number) => item.caption || `${name} · ${id ? "Foto" : "Photo"} ${index + 1}`;
  const step = (offset: number) => setActive(value => (value + offset + photos.length) % photos.length);
  const close = () => dialog.current?.close();

  useEffect(() => {
    if (!open) return;
    const previous = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    return () => { document.body.style.overflow = previous; };
  }, [open]);

  return <section id="galeri" className="gallery-section"><div className="site-wrap section">
    <div className="section-heading"><div><p className="eyebrow">{name}</p><h2>{label}</h2></div><p>{id ? "Kenali suasana sebelum memulai perjalanan." : "Discover the atmosphere before your journey."}</p></div>
    {photos.length ? <div className={`photo-grid${photos.length === 1 ? " photo-grid-single" : ""}`}>{photos.map((item, index) => {
      const ratio = tileRatio(item);
      const orientation = ratio < 0.95 ? "portrait" : ratio > 1.15 ? "landscape" : "square";
      return <button key={item.id} type="button" className="photo-tile" data-orientation={orientation} style={{ "--photo-ratio": ratio } as CSSProperties} onClick={event => { trigger.current = event.currentTarget; setActive(index); dialog.current?.showModal(); setOpen(true); }} aria-label={`${id ? "Perbesar foto" : "Enlarge photo"}: ${alt(item, index)}`}>
        {/* Same-origin delivery deliberately bypasses shared image caches. */}
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={`/media/gallery/${item.id}`} alt={alt(item, index)} width={item.width} height={item.height} loading="lazy" />
        <span className="photo-tile-overlay"><span>{item.caption || name}</span><span aria-hidden="true">↗</span></span>
      </button>;
    })}</div> : <p className="empty-state">{id ? "Foto basecamp belum ditambahkan." : "Basecamp photos have not been added yet."}</p>}
    <dialog ref={dialog} className="photo-dialog" aria-labelledby="gallery-dialog-title" onClose={() => { setOpen(false); trigger.current?.focus(); }} onClick={event => { if (event.target === event.currentTarget) close(); }} onKeyDown={event => { if (event.key === "ArrowRight") { event.preventDefault(); step(1); } if (event.key === "ArrowLeft") { event.preventDefault(); step(-1); } }}>
      <div className="photo-dialog-header"><h2 id="gallery-dialog-title">{label}</h2><span aria-live="polite">{active + 1} / {photos.length}</span><button type="button" onClick={close} aria-label={id ? "Tutup galeri" : "Close gallery"}>×</button></div>
      {photo && <figure>
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={`/media/gallery/${photo.id}`} alt={alt(photo, active)} width={photo.width} height={photo.height} />
        <figcaption aria-live="polite">{alt(photo, active)}</figcaption>
      </figure>}
      {photos.length > 1 && <div className="photo-dialog-controls"><button type="button" onClick={() => step(-1)}>← {id ? "Sebelumnya" : "Previous"}</button><button type="button" onClick={() => step(1)}>{id ? "Berikutnya" : "Next"} →</button></div>}
    </dialog>
  </div></section>;
}
