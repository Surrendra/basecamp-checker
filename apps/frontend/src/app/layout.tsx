import type { Metadata } from "next";
import type { ReactNode } from "react";
import "./globals.css";

export const metadata: Metadata = {
  title: "AkuMendaki",
  description: "AkuMendaki — Direktori gunung, informasi basecamp, jalur pendakian, peta GPX, kuota, dan peraturan.",
  icons: {
    icon: [{ url: "/basecamp-logo.png?v=2", type: "image/png" }],
    shortcut: "/basecamp-logo.png?v=2",
    apple: "/basecamp-logo.png?v=2",
  },
};

export default function RootLayout({ children }: { children: ReactNode }) {
  return <html lang="id"><body>{children}</body></html>;
}
