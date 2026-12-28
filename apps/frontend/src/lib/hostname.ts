const RESERVED_SUBDOMAINS = ["admin", "api", "www", "mail", "static"];

function parseHost(host: string): { name: string; port: string } | null {
  const match = /^([a-z0-9][a-z0-9.-]*\.?)(?::([0-9]{1,5}))?$/i.exec(host);
  if (!match || host.length > 259 || match[1].includes("..")) return null;
  if (match[2] && (+match[2] < 1 || +match[2] > 65535)) return null;
  return { name: match[1].replace(/\.$/, "").toLowerCase(), port: match[2] || "" };
}

function normalizeDomain(domain: string): string {
  return domain.toLowerCase().replace(/^\.|\.$/g, "");
}

export function resolvePublicLabel(host: string, baseDomain: string, localDomain = ""): string | null {
  const parsed = parseHost(host);
  if (!parsed) return null;
  for (const domain of [baseDomain, localDomain].filter(Boolean).map(normalizeDomain)) {
    if (!parsed.name.endsWith("." + domain)) continue;
    const label = parsed.name.slice(0, -(domain.length + 1));
    if (/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/.test(label) && !RESERVED_SUBDOMAINS.includes(label)) return label;
  }
  return null;
}

export function isBaseDomainHost(host: string, baseDomain: string, localDomain = ""): boolean {
  const parsed = parseHost(host);
  if (!parsed) return false;
  const base = normalizeDomain(baseDomain);
  const allowed = [base, base ? `www.${base}` : ""].filter(Boolean);
  const local = normalizeDomain(localDomain);
  if (local) {
    allowed.push(local, "127.0.0.1");
  }
  return allowed.includes(parsed.name);
}

export function displayBasecampHost(subdomain: string, host: string, baseDomain: string, localDomain = ""): string {
  const parsed = parseHost(host);
  const base = normalizeDomain(baseDomain);
  const local = normalizeDomain(localDomain);
  const useLocal = Boolean(parsed && local && (parsed.name === local || parsed.name === "127.0.0.1"));
  const targetDomain = useLocal ? local : base;
  const port = parsed?.port ? `:${parsed.port}` : "";
  return `${subdomain}.${targetDomain}${port}`;
}

export function buildBasecampUrl(subdomain: string, host: string, baseDomain: string, localDomain = "", path = "/"): string {
  const targetHost = displayBasecampHost(subdomain, host, baseDomain, localDomain);
  const normalizedPath = path.startsWith("/") ? path : `/${path}`;
  return `//${targetHost}${normalizedPath}`;
}

export function buildBaseDomainUrl(host: string, baseDomain: string, localDomain = "", path = "/"): string {
  const parsed = parseHost(host);
  const base = normalizeDomain(baseDomain);
  const local = normalizeDomain(localDomain);
  const useLocal = Boolean(parsed && local && (parsed.name === local || parsed.name.endsWith("." + local) || parsed.name === "127.0.0.1"));
  const targetDomain = useLocal ? local : base;
  const port = parsed?.port ? `:${parsed.port}` : "";
  const normalizedPath = path.startsWith("/") ? path : `/${path}`;
  return `//${targetDomain}${port}${normalizedPath}`;
}
