import Link from "next/link";
import { Mark } from "@/components/portal-shell";
export default function NotFound(){return <main className="site-wrap portal-message"><Mark className="message-mark"/><p className="eyebrow">404 · AKUMENDAKI</p><h1>Basecamp atau jalur tidak ditemukan.</h1><p>Periksa alamat subdomain dan jalur yang Anda buka.</p><Link className="button dark" href="/">Kembali</Link></main>;}
