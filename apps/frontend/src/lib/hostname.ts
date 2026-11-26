export function resolvePublicLabel(host: string, baseDomain: string, localDomain = ""): string | null {
  const match = /^([a-z0-9][a-z0-9.-]*\.?)(?::([0-9]{1,5}))?$/i.exec(host);
  if (!match || host.length > 259 || match[1].includes("..")) return null;
  if (match[2] && (+match[2] < 1 || +match[2] > 65535)) return null;
  const name = match[1].replace(/\.$/, "").toLowerCase();
  for (const domain of [baseDomain, localDomain].filter(Boolean).map(d => d.toLowerCase().replace(/^\.|\.$/g, ""))) {
    if (!name.endsWith("." + domain)) continue;
    const label = name.slice(0, -(domain.length + 1));
    if (/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/.test(label) && !["admin", "api", "www", "mail", "static"].includes(label)) return label;
  }
  return null;
}
