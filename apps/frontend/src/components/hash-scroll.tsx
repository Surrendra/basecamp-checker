"use client";

import { useEffect } from "react";

/** Page content streams in after the browser has tried the URL hash, so scroll to it once mounted. */
export function HashScroll() {
  useEffect(() => {
    const id = window.location.hash.slice(1);
    if (id) document.getElementById(id)?.scrollIntoView();
  }, []);
  return null;
}
