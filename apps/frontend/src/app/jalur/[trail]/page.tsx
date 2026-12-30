import { Suspense } from "react";
import Link from "next/link";
import { notFound } from "next/navigation";
import { portalHost, portalFetch, PortalFailure } from "@/lib/portal";
import { buildBaseDomainUrl } from "@/lib/hostname";
import type { Profile, TrailDetail, Availability, Language } from "@/lib/portal-types";
import { text } from "@/lib/copy";
import { PortalShell, PortalSkeleton, PortalUnavailable, localDateTime } from "@/components/portal-shell";
import { RouteMap } from "@/components/route-map";
type Props={params:Promise<{trail:string}>;searchParams:Promise<{lang?:string;from?:string}>};
export default function Page(props:Props){return <Suspense fallback={<PortalSkeleton/>}><TrailPage {...props}/></Suspense>;}
async function TrailPage({params,searchParams}:Props){
 const context=await portalHost();if(!context.label)notFound();const {trail}=await params;if(!/^\d+$/.test(trail))notFound();const query=await searchParams;const lang:Language=query.lang==="en"?"en":"id";const c=text(lang);
 let profile:Profile,detail:TrailDetail;
 try{[profile,detail]=await Promise.all([portalFetch<Profile>("/basecamp",context.host),portalFetch<TrailDetail>(`/trails/${trail}`,context.host)]);}catch(error){if(error instanceof PortalFailure&&error.status===404)notFound();return <PortalUnavailable lang={lang}/>;}
 const validFrom=query.from&&/^\d{4}-\d{2}-\d{2}$/.test(query.from)&&query.from>=profile.local_today?query.from:profile.local_today;
 let availability:Availability|null=null;
 try{availability=await portalFetch<Availability>(`/trails/${trail}/availability?from=${encodeURIComponent(validFrom)}&days=14`,context.host);}catch{/* Availability must not hide the trail when the date/upstream is unavailable. */}
 const geometry=detail.geometry;
 const directoryUrl=buildBaseDomainUrl(context.host,context.baseDomain,context.localDomain,`/?lang=${lang}`);
 return <PortalShell profile={profile} lang={lang} trailId={detail.trail.id} directoryUrl={directoryUrl}>
  <section className="trail-title site-wrap"><Link className="text-link" href={`/?lang=${lang}#jalur`}>{c.back}</Link><p className="eyebrow">{profile.basecamp.mountain.name} · {detail.trail.code}</p><h1>{detail.trail.name}</h1><p>{detail.trail.description||c.aboutHint}</p><div className="trail-tags"><span>{detail.trail.distance_km!==null?`${Number(detail.trail.distance_km).toLocaleString(lang)} km`:c.unavailable}</span><span>{c.timezone}</span>{geometry&&<span>{geometry.count.toLocaleString(lang)} GPS</span>}</div></section>
  <div className="site-wrap trail-content"><section className="map-section"><div className="section-heading"><h2>{c.map}</h2><span>{c.updated}</span></div>{geometry?<RouteMap geometry={geometry} providers={profile.map_providers} lang={lang}/>:<p className="empty-state">{c.noGpx}</p>}
   {geometry&&<><div className="elevation-cards">{([['gain',c.gain],['loss',c.loss],['minimum',c.low],['maximum',c.high]] as const).map(([key,label])=><div key={key}><span>{label}</span><strong>{geometry.elevation[key]!==null?geometry.elevation[key].toLocaleString(lang,{maximumFractionDigits:1}):"—"}<small> m</small></strong></div>)}</div>
   {geometry.elevation.readings>0?<div className="elevation-profile"><h3>{c.profile}</h3><svg viewBox="0 0 960 190" role="img" aria-label={c.profile}>{[35,95,155].map(y=><path d={`M45 ${y}H915`} stroke="#e4eae3" strokeDasharray="4 6" key={y}/>)}{geometry.elevation.profiles.map((points,index)=><polyline points={points} key={index} fill="none" stroke="#16835d" strokeWidth="3" strokeLinejoin="round"/>)}<g fill="#64766a" fontSize="14"><text x="45" y="20">{geometry.elevation.maximum} m</text><text x="45" y="180">0 km</text><text x="915" y="180" textAnchor="end">{geometry.elevation.distance_km} km</text></g></svg><p>{c.elevationHint}</p>{geometry.elevation.partial&&<p>{c.partial}</p>}</div>:<p className="empty-state">{c.noElevation}</p>}</>}
  </section>
  <section className="quota-section" id="kuota"><div className="section-heading"><div><p className="eyebrow">{c.check}</p><h2>{c.quota}</h2></div><form className="date-form" method="GET"><input type="hidden" name="lang" value={lang}/><label htmlFor="from">{c.selectDate}</label><input id="from" name="from" type="date" min={profile.local_today} defaultValue={validFrom} required/><button className="button dark">{c.show}</button></form></div><p className="muted quota-hint">{c.quotaHint}</p>
  {availability?<div className="quota-table-wrap"><table className="quota-table"><thead><tr><th>{c.date}</th><th>{c.capacity}</th><th>{c.left}</th><th>{c.notices}</th></tr></thead><tbody>{availability.dates.map(day=><tr key={day.date}><td>{new Intl.DateTimeFormat(lang==="id"?"id-ID":"en-GB",{dateStyle:"medium",timeZone:"Asia/Makassar"}).format(new Date(day.date+"T00:00:00+08:00"))}</td><td>{day.configured?day.capacity:c.unconfigured}</td><td>{!day.configured?"—":day.capacity===0?<span className="quota-empty">{c.zero}</span>:<strong>{day.remaining}</strong>}</td><td>{day.closure_affected?<span className="quota-warning">{c.affected}</span>:"—"}</td></tr>)}</tbody></table></div>:<p className="empty-state">{c.unavailableQuota}</p>}
  </section>
  {detail.closures.length>0&&<section className="trail-closures"><h2>{c.closures}</h2><div className="closure-list">{detail.closures.map((closure,index)=><article className="closure-card" key={index}><span className="closure-icon">!</span><div><p className="closure-date">{localDateTime(closure.starts_at,lang)} — {localDateTime(closure.ends_at,lang)}</p><p>{closure.reason}</p></div></article>)}</div></section>}
  {profile.reservations_enabled&&<aside className="booking-strip"><div><h3>{c.book}</h3><p>{c.bookHint}</p></div><Link className="button outline" href={`/?lang=${lang}#kontak`}>{c.phone}</Link></aside>}
  </div>
 </PortalShell>;
}
