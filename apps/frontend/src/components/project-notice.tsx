import type { Language } from "@/lib/portal-types";
import { text } from "@/lib/copy";

/** Non-affiliation disclaimer shown above the footer on every public page. */
export function ProjectNotice({ lang }: { lang: Language }) {
  const c = text(lang);
  return (
    <aside className="project-notice" aria-labelledby="project-notice-title">
      <div className="site-wrap project-notice-inner">
        <div className="project-notice-text">
          <p id="project-notice-title" className="project-notice-title">{c.projectNoticeTitle}</p>
          <p>{c.projectNotice}</p>
        </div>
        <svg className="project-notice-art" viewBox="0 0 320 110" fill="none" aria-hidden="true">
          <circle className="project-notice-sun" cx="226" cy="34" r="15" />
          <path className="project-notice-cloud" d="M8 30h38a8 8 0 0 0 0-16 7 7 0 0 0-4 1 12 12 0 0 0-23 1 7 7 0 0 0-11 14Z" />
          <path className="project-notice-cloud is-late" d="M8 54h38a8 8 0 0 0 0-16 7 7 0 0 0-4 1 12 12 0 0 0-23 1 7 7 0 0 0-11 14Z" />
          <path className="project-notice-ridge is-far" pathLength={1} d="M70 108 128 56l22 18 44-44 40 40 18-14 58 52" />
          <path className="project-notice-ridge" pathLength={1} d="M6 108 74 44l20 22 38-50 46 58 22-20 66 54" />
          <g className="project-notice-trek">
            <g className="project-notice-hiker">
              <g className="project-notice-step">
                <circle cx="0" cy="-15" r="2.6" />
                <path d="M0-12v6M0-6l-3 6M0-6l3 6M0-10l5 3M5-9v9" />
                <path className="project-notice-pack" d="M-2-11v4" />
              </g>
            </g>
          </g>
        </svg>
      </div>
    </aside>
  );
}
