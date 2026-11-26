"use client";
import { useEffect, useRef, useState } from "react";
import type { Geometry, Language, MapProviders } from "@/lib/portal-types";
import { text } from "@/lib/copy";
import type { Map as LeafletMap, LatLngBounds } from "leaflet";

export function RouteMap({ geometry, lang, providers }: { geometry: Geometry; lang: Language; providers: MapProviders }) {
  const c=text(lang); const [mode,setMode]=useState<"topo"|"satellite"|"diagram">("topo"); const [failed,setFailed]=useState(false); const [attempt,setAttempt]=useState(0);
  const container=useRef<HTMLDivElement>(null); const map=useRef<LeafletMap|null>(null); const bounds=useRef<LatLngBounds|null>(null); const view=useRef<{center:[number,number];zoom:number}|null>(null);
  useEffect(()=>{
    if(mode==="diagram"||!container.current)return;
    let disposed=false; let active:LeafletMap|null=null;
    import("leaflet").then(L=>{
      if(disposed||!container.current)return;
      const provider=providers[mode];
      active=L.map(container.current,{zoomControl:false,preferCanvas:true,scrollWheelZoom:false,minZoom:2,maxZoom:provider.max_zoom});map.current=active;
      const lines=geometry.segments.map(segment=>segment.map(point=>[point[0],point[1]] as [number,number]));
      const box=L.latLngBounds(lines.flat());bounds.current=box;
      L.polyline(lines,{color:"#fff",weight:8,opacity:.9,interactive:false}).addTo(active);
      L.polyline(lines,{color:"#df733e",weight:4,interactive:false}).addTo(active);
      const points=lines.flat(); if(points.length){L.circleMarker(points[0],{radius:6,color:"#fff",weight:3,fillColor:"#16835d",fillOpacity:1}).addTo(active);L.circleMarker(points[points.length-1],{radius:6,color:"#fff",weight:3,fillColor:"#c5a46d",fillOpacity:1}).addTo(active);}
      L.tileLayer(provider.url,{minZoom:2,maxZoom:provider.max_zoom,attribution:provider.attribution,referrerPolicy:"strict-origin-when-cross-origin",keepBuffer:1,updateWhenIdle:true}).on("tileerror",()=>{if(!disposed)setFailed(true);}).addTo(active);
      L.control.scale({imperial:false}).addTo(active);active.attributionControl.setPrefix('<a href="https://leafletjs.com">Leaflet</a>');
      if(provider.logo_url){const logo=new L.Control({position:"bottomleft"});logo.onAdd=()=>{const link=L.DomUtil.create("a","provider-logo");link.href=provider.logo_link||"https://top-o-map.com";link.target="_blank";link.rel="noopener noreferrer";const img=L.DomUtil.create("img","",link);img.src=provider.logo_url!;img.alt="Top-O-Map";img.referrerPolicy="strict-origin-when-cross-origin";L.DomEvent.disableClickPropagation(link);return link;};logo.addTo(active);}
      if(view.current)active.setView(view.current.center,Math.min(view.current.zoom,provider.max_zoom));else if(box.isValid())active.fitBounds(box,{padding:[32,32],maxZoom:15});
    }).catch(()=>{if(!disposed)setFailed(true);});
    return()=>{disposed=true;if(active){const center=active.getCenter();view.current={center:[center.lat,center.lng],zoom:active.getZoom()};active.remove();}map.current=null;};
  },[geometry,mode,providers,attempt]);
  const choose=(value:typeof mode)=>{setFailed(false);setMode(value);};
  return <div className="route-explorer"><div className="map-toolbar"><div className="map-tabs">{(["topo","satellite","diagram"] as const).map(key=><button type="button" key={key} aria-pressed={mode===key} className={mode===key?"selected":""} onClick={()=>choose(key)}>{c[key]}</button>)}</div><div className="map-actions"><button type="button" aria-label={lang==="id"?"Perbesar peta":"Zoom in"} onClick={()=>map.current?.zoomIn()} disabled={mode==="diagram"}>+</button><button type="button" aria-label={lang==="id"?"Perkecil peta":"Zoom out"} onClick={()=>map.current?.zoomOut()} disabled={mode==="diagram"}>−</button><button type="button" onClick={()=>{if(bounds.current?.isValid())map.current?.fitBounds(bounds.current,{padding:[32,32],maxZoom:15});}} disabled={mode==="diagram"}>{c.fit}</button></div></div>
    {mode!=="diagram"?<div ref={container} className="public-map" role="region" aria-label={c.map}/>:<svg className="route-diagram" viewBox="-30 -30 1020 620" role="img" aria-label={c.diagram}><defs><pattern id="route-grid" width="40" height="40" patternUnits="userSpaceOnUse"><path d="M40 0H0V40" fill="none" stroke="#234b3c" strokeOpacity=".08"/></pattern></defs><rect x="-30" y="-30" width="1020" height="620" fill="#edf3e9"/><rect x="-30" y="-30" width="1020" height="620" fill="url(#route-grid)"/>{geometry.lines.map((line,index)=><g key={index}><polyline points={line} fill="none" stroke="white" strokeWidth="8" strokeLinejoin="round"/><polyline points={line} fill="none" stroke="#234b3c" strokeWidth="4" strokeLinejoin="round"/></g>)}</svg>}
    {failed&&<div className="map-warning" role="status">{c.mapError}<button type="button" onClick={()=>{setFailed(false);setAttempt(n=>n+1);}}>{c.retry}</button><button type="button" onClick={()=>choose("diagram")}>{c.diagram}</button></div>}
    <div className="map-legend"><span><i className="legend-start"/>{c.start}</span><span><i className="legend-finish"/>{c.finish}</span><small>{c.mapHint}</small></div>
  </div>;
}
