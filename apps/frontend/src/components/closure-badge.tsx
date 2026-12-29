import type { DirectoryTrail, Language } from "@/lib/portal-types";
import { countLabel, text } from "@/lib/copy";
import { countClosures } from "@/lib/directory";

/** Says how many trails are affected, so one closed trail does not read as a closed mountain. */
export function ClosureBadge({ trails, lang }: { trails: DirectoryTrail[]; lang: Language }) {
  const c = text(lang);
  const { closed, scheduled } = countClosures(trails);
  if (!closed && !scheduled) return null;

  return (
    <span className="closure-badges">
      {closed > 0 && (
        <span className="tag-warning">{countLabel(closed, c.dirTrailUnit, c.dirTrailsUnit)} {c.dirTrailsClosed}</span>
      )}
      {scheduled > 0 && (
        <span className="tag-warning">{countLabel(scheduled, c.dirTrailUnit, c.dirTrailsUnit)} {c.dirTrailsScheduled}</span>
      )}
    </span>
  );
}
