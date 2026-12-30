import type { Language } from "./portal-types";

type Item = { title: string; body: string };
type LandingContent = {
  elevationTitle: string; elevationHint: string;
  gpxTitle: string; gpxHint: string; gpxAction: string;
  prepTitle: string; prepHint: string; prep: Item[];
  faqTitle: string; faqHint: string; faq: Item[];
};

const content: Record<Language, LandingContent> = {
  id: {
    elevationTitle: "Seberapa tinggi\npuncaknya?",
    elevationHint: "Ketinggian di atas permukaan laut. Angka dapat sedikit berbeda antar sumber.",
    gpxTitle: "Lihat jalurnya\nsebelum mendaki.",
    gpxHint: "Jalur berikut memiliki rekaman GPX, jadi Anda bisa melihat rutenya di peta dan profil elevasinya.",
    gpxAction: "Buka peta jalur",
    prepTitle: "Siapkan diri\nsebelum berangkat.",
    prepHint: "Daftar umum untuk memulai. Sesuaikan dengan jalur, musim, dan ketentuan basecamp.",
    prep: [
      { title: "Perlengkapan", body: "Bawa jaket hangat, jas hujan, sepatu bersol kasar, senter kepala dengan baterai cadangan, serta air dan makanan yang cukup." },
      { title: "Kondisi fisik", body: "Berlatih beberapa minggu sebelumnya dan tidur cukup. Tunda pendakian jika sedang sakit, dan bawa obat pribadi." },
      { title: "Cuaca dan status gunung", body: "Periksa prakiraan cuaca BMKG. Untuk gunung api, periksa juga tingkat aktivitasnya di PVMBG." },
      { title: "Izin dan rencana", body: "Tanyakan izin dan aturan ke basecamp. Beri tahu keluarga jalur yang dipilih dan perkiraan waktu pulang." },
      { title: "Etika di gunung", body: "Bawa turun semua sampah, tetap di jalur, dan hormati kawasan suci serta adat setempat." },
    ],
    faqTitle: "Yang sering\nditanyakan.",
    faqHint: "Belum menemukan jawabannya? Hubungi pengelola melalui yaha-labs.com.",
    faq: [
      { title: "Apakah ini situs resmi basecamp?", body: "Bukan. AkuMendaki adalah fun project yang berbagi informasi pendakian dan tidak bekerja sama secara langsung dengan basecamp yang tercantum." },
      { title: "Dari mana datanya?", body: "Data awal gunung dan titik pendakian dihimpun dari sumber yang terbuka untuk umum, lalu dilengkapi pengelola situs. Data bisa belum lengkap atau sudah berubah." },
      { title: "Apakah saya bisa memesan pendakian di sini?", body: "Belum bisa. Situs ini hanya memberi informasi. Untuk mendaftar, hubungi basecamp atau pengelola kawasan secara langsung." },
      { title: "Apakah status jalur di sini pasti terbaru?", body: "Tidak selalu. Jalur bisa ditutup mendadak karena cuaca, aktivitas gunung, atau upacara. Pastikan lagi ke basecamp sebelum berangkat." },
      { title: "Bagaimana jika ada data yang salah?", body: "Sampaikan koreksi, atau permintaan penghapusan konten dan kontak, melalui yaha-labs.com." },
    ],
  },
  en: {
    elevationTitle: "How high are\nthe summits?",
    elevationHint: "Elevation above sea level. Figures can differ slightly between sources.",
    gpxTitle: "See the trail\nbefore you hike.",
    gpxHint: "These trails have a GPX recording, so you can view the route on a map along with its elevation profile.",
    gpxAction: "Open trail map",
    prepTitle: "Get ready\nbefore you go.",
    prepHint: "A general list to start from. Adapt it to the trail, the season, and the basecamp's rules.",
    prep: [
      { title: "Gear", body: "Pack a warm jacket, rain gear, shoes with good grip, a headlamp with spare batteries, and enough food and water." },
      { title: "Fitness", body: "Train for a few weeks beforehand and sleep well. Postpone the hike if you are ill, and bring your own medication." },
      { title: "Weather and volcano status", body: "Check the BMKG weather forecast. For volcanoes, check the current activity level from PVMBG too." },
      { title: "Permits and plans", body: "Ask the basecamp about permits and rules. Tell your family which trail you chose and when you expect to return." },
      { title: "Mountain etiquette", body: "Carry all your rubbish down, stay on the trail, and respect sacred sites and local customs." },
    ],
    faqTitle: "Frequently\nasked questions.",
    faqHint: "Can't find your answer? Contact the site's maintainers via yaha-labs.com.",
    faq: [
      { title: "Is this an official basecamp website?", body: "No. AkuMendaki is a fun project that shares hiking information and does not work directly with the basecamps listed." },
      { title: "Where does the data come from?", body: "The initial mountain and trailhead data was gathered from publicly available sources, then extended by the site's maintainers. It may be incomplete or out of date." },
      { title: "Can I book a hike here?", body: "Not yet. This site only provides information. To register, contact the basecamp or the area's management directly." },
      { title: "Is the trail status always current?", body: "Not always. Trails can close suddenly because of weather, volcanic activity, or ceremonies. Confirm with the basecamp before you leave." },
      { title: "What if something is wrong?", body: "Send corrections, or requests to remove content and contact details, via yaha-labs.com." },
    ],
  },
};

export const landingContent = (lang: Language) => content[lang];
