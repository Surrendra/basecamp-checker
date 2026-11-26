let cached;
export function config() {
  if (!cached)
    cached = JSON.parse(
      document.getElementById("admin-ui-config")?.textContent || "{}",
    );
  return cached;
}
export function message(key) {
  return config().messages?.[key] || config().messages?.server_error || "";
}
