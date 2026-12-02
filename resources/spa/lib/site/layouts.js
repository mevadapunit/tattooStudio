// Ready-made section layouts for the page editor's "Add section" library (port of tattoome-next components/admin/site-pages/layouts.ts).
const LAYOUT_GROUPS = ["Basic", "Text & image", "Columns", "Media", "Other"];
const INK = "rgb(13, 13, 13)";
const WHITE = "rgb(255, 255, 255)";
const LIGHT = "rgb(246, 246, 246)";
const LOREM = "Write a short paragraph here. Tell visitors what this part of the page is about and why it matters to them.";
function heading(html, opts = {}) {
  return { t: "h", l: opts.l ?? 2, html, s: { fontFamily: "Yeseva One", fontSize: `${opts.size ?? 38}px`, textAlign: opts.align ?? "center", color: opts.color ?? INK } };
}
function text(html, s) {
  return { t: "rich", html: html.startsWith("<") ? html : `<p>${html}</p>`, ...s ? { s } : {} };
}
function image(opts = {}) {
  const w = opts.w ?? 800;
  const h = opts.h ?? 600;
  return {
    t: "img",
    src: "",
    alt: opts.alt ?? "",
    w,
    h,
    dw: opts.dw ?? w,
    ...opts.align !== void 0 ? { align: opts.align } : { align: "center" },
    ...opts.full ? { full: true } : {},
    ...opts.square ? { square: true } : {},
    ...opts.radius ? { radius: opts.radius } : {},
    ...opts.cap ? { cap: opts.cap } : {}
  };
}
function button(label, opts = {}) {
  return { t: "buttons", items: [{ label, href: "/", ...opts.s ? { s: opts.s } : {} }], align: opts.align ?? "center", ...opts.link ? { link: true } : {} };
}
function section(label, c, opts = {}) {
  const inner = opts.inner ?? "boxed";
  const pad = `${opts.pad ?? 60}px`;
  return {
    t: "section",
    label,
    boxed: inner === "boxed",
    ...inner !== "boxed" ? { inner } : {},
    s: { paddingTop: pad, paddingBottom: pad, ...opts.s },
    ...opts.align ? { align: opts.align } : {},
    ...opts.minH ? { minH: opts.minH } : {},
    ...opts.vAlign ? { vAlign: opts.vAlign } : {},
    c
  };
}
function col(w, c, opts = {}) {
  return { t: "col", w, c, ...opts.v ? { v: opts.v } : {}, ...opts.align ? { align: opts.align } : {}, ...opts.s ? { s: opts.s } : {}, ...opts.pad !== void 0 ? { pad: opts.pad } : {} };
}
function row(cols, opts = {}) {
  return { t: "row", c: cols, ...opts.items ? { items: opts.items } : {}, ...opts.colGap ? { colGap: opts.colGap } : {}, ...opts.reverseMobile ? { reverseMobile: true } : {} };
}
function sideBySide(label, imageFirst) {
  const pic = col(50, [image({ full: true })], { v: "center" });
  const words = col(50, [heading("Tell your story", { align: "left" }), text(LOREM), button("Learn more", { align: "flex-start" })], { v: "center" });
  return section(label, [row(imageFirst ? [pic, words] : [words, pic], { items: "center", colGap: 24, reverseMobile: !imageFirst })]);
}
const third = 33.333;
const SECTION_LAYOUTS = [
  // Basic
  {
    id: "text",
    group: "Basic",
    name: "Text only",
    hint: "A heading and a paragraph",
    thumb: { rows: [[{ k: "head" }], [{ k: "text" }]] },
    build: () => section("Text only", [heading("Section heading"), text(LOREM, { textAlign: "center" })], { inner: "narrow" })
  },
  {
    id: "heading",
    group: "Basic",
    name: "Heading only",
    hint: "A title to open a part of the page",
    thumb: { rows: [[{ k: "head" }]], center: true },
    build: () => section("Heading only", [heading("Section heading")], { pad: 40 })
  },
  {
    id: "image",
    group: "Basic",
    name: "Image only",
    hint: "One picture, centered in the page width",
    thumb: { rows: [[{ k: "space", w: 1 }, { k: "img", w: 4 }, { k: "space", w: 1 }]] },
    build: () => section("Image only", [image({ w: 1e3, h: 600, dw: 1e3 })])
  },
  {
    id: "image-full",
    group: "Basic",
    name: "Full-width image",
    hint: "Edge-to-edge banner picture",
    thumb: { rows: [[{ k: "img" }]], bg: "plain" },
    build: () => {
      const pic = Object.assign(image({ w: 1920, h: 700, dw: 1920, full: true }), { m: [0, 0] });
      return section("Full-width image", [pic], { inner: "edge", pad: 0 });
    }
  },
  {
    id: "cta",
    group: "Basic",
    name: "Call to action",
    hint: "Coloured band with a heading, text and a button",
    thumb: { bg: "dark", rows: [[{ k: "head" }], [{ k: "text" }], [{ k: "btn" }]], center: true },
    build: () => section(
      "Call to action",
      [
        heading("Ready to get started?", { color: WHITE }),
        text("One sentence that tells visitors what they get when they click the button.", { color: WHITE, textAlign: "center", fontSize: "18px" }),
        button("Get started", { s: { backgroundColor: WHITE, color: INK, padding: "14px 32px", borderRadius: "4px", fontWeight: "600" } })
      ],
      { inner: "narrow", pad: 70, align: "center", s: { backgroundColor: INK, color: WHITE } }
    )
  },
  // Text & image
  {
    id: "img-left",
    group: "Text & image",
    name: "Image left, text right",
    hint: "Picture beside a heading, text and button",
    thumb: { rows: [[{ k: "img", w: 1 }, { k: "text", w: 1 }]] },
    build: () => sideBySide("Image left, text right", true)
  },
  {
    id: "img-right",
    group: "Text & image",
    name: "Text left, image right",
    hint: "On phones the picture shows first",
    thumb: { rows: [[{ k: "text", w: 1 }, { k: "img", w: 1 }]] },
    build: () => sideBySide("Text left, image right", false)
  },
  {
    id: "img-above",
    group: "Text & image",
    name: "Image above text",
    hint: "Picture, then a heading and a paragraph",
    thumb: { rows: [[{ k: "img" }], [{ k: "head" }], [{ k: "text" }]] },
    build: () => section("Image above text", [image({ full: true, w: 800, h: 450 }), heading("Section heading"), text(LOREM, { textAlign: "center" })], { inner: "narrow" })
  },
  {
    id: "text-above",
    group: "Text & image",
    name: "Text above image",
    hint: "Heading and paragraph, then a picture",
    thumb: { rows: [[{ k: "head" }], [{ k: "text" }], [{ k: "img" }]] },
    build: () => section("Text above image", [heading("Section heading"), text(LOREM, { textAlign: "center" }), image({ full: true, w: 800, h: 450 })], { inner: "narrow" })
  },
  {
    id: "text-over-image",
    group: "Text & image",
    name: "Text over image",
    hint: "Background photo, dark overlay, centered text",
    thumb: { bg: "photo", rows: [[{ k: "head" }], [{ k: "text" }], [{ k: "btn" }]], center: true },
    build: () => section(
      "Text over image",
      [
        heading("A bold headline", { size: 52, color: WHITE }),
        text("A short line under the headline. Choose the background picture in this section's settings.", { color: WHITE, textAlign: "center", fontSize: "20px" }),
        button("Find out more", { s: { backgroundColor: WHITE, color: INK, padding: "14px 32px", borderRadius: "4px", fontWeight: "600" } })
      ],
      // Dark fallback colour so the white text reads before a picture is chosen.
      { inner: "narrow", pad: 80, align: "center", minH: 520, vAlign: "center", s: { backgroundColor: "rgb(40, 40, 40)", overlay: "rgb(0, 0, 0)/0.5", color: WHITE } }
    )
  },
  {
    id: "img-caption",
    group: "Text & image",
    name: "Image with caption",
    hint: "Picture with a short line under it",
    thumb: { rows: [[{ k: "space", w: 1 }, { k: "img", w: 4 }, { k: "space", w: 1 }], [{ k: "line" }]] },
    build: () => section("Image with caption", [image({ w: 900, h: 600, dw: 900, cap: "Caption: what the picture shows" })])
  },
  // Columns
  {
    id: "cols-2-text",
    group: "Columns",
    name: "2 columns of text",
    hint: "Two headings with a paragraph each",
    thumb: { rows: [[{ k: "text", w: 1 }, { k: "text", w: 1 }]] },
    build: () => section("2 columns of text", [
      row(
        [0, 1].map((i) => col(50, [heading(i ? "Second point" : "First point", { l: 3, size: 28, align: "left" }), text(LOREM)])),
        { colGap: 24 }
      )
    ])
  },
  {
    id: "cols-3-cards",
    group: "Columns",
    name: "3 cards",
    hint: "Image, heading, text and a link in each",
    thumb: { bg: "tint", rows: [[{ k: "card", w: 1 }, { k: "card", w: 1 }, { k: "card", w: 1 }]] },
    build: () => section(
      "3 cards",
      [
        heading("Our services"),
        row(
          ["First card", "Second card", "Third card"].map(
            (t) => col(third, [image({ full: true, w: 600, h: 400 }), heading(t, { l: 3, size: 24, align: "left" }), text("A sentence or two about this card."), button("Read more \u2192", { align: "flex-start", link: true })], {
              s: { backgroundColor: WHITE, borderRadius: "8px", boxShadow: "0 4px 16px rgba(0, 0, 0, 0.08)", paddingTop: "16px", paddingBottom: "16px", paddingLeft: "16px", paddingRight: "16px" }
            })
          ),
          { colGap: 12 }
        )
      ],
      { s: { backgroundColor: LIGHT } }
    )
  },
  {
    id: "scroll-slides",
    group: "Columns",
    name: "Slides with scroll",
    hint: "Full-screen slides that move sideways as visitors scroll (swipe on phones)",
    thumb: { bg: "dark", rows: [[{ k: "head" }], [{ k: "card", w: 3 }, { k: "card", w: 3 }, { k: "card", w: 1 }]] },
    build: () => {
      const b = section(
        "Slides with scroll",
        [
          heading("Your tattoo journey", { color: WHITE }),
          row(
            [
              ["1. Find your artist", "Browse licensed artists by style, subject and city."],
              ["2. Request a quote", "Share your idea and placement; the artist replies with a price."],
              ["3. Book & pay the deposit", "Pick a time that suits you and secure it online."],
              ["4. Get inked", "Aftercare tips and reminders follow you home."]
            ].map(
              ([t, d]) => col(25, [image({ full: true, w: 1200, h: 700, radius: "12px" }), heading(t, { l: 3, size: 34, align: "left" }), text(d, { fontSize: "18px" })], {
                s: { backgroundColor: WHITE }
              })
            )
          )
        ],
        { s: { backgroundColor: INK } }
      );
      return { ...b, fx: "slides" };
    }
  },
  {
    id: "cols-4",
    group: "Columns",
    name: "4 columns",
    hint: "Small picture or icon with a short text",
    thumb: { rows: [[{ k: "icon", w: 1 }, { k: "icon", w: 1 }, { k: "icon", w: 1 }, { k: "icon", w: 1 }]] },
    build: () => section("4 columns", [
      row(
        ["Quality", "Safety", "Style", "Care"].map((t) => col(25, [image({ w: 240, h: 240, dw: 120, radius: "50%", square: true }), heading(t, { l: 3, size: 22 }), text("A short line about it.", { textAlign: "center" })], { align: "center" }))
      )
    ])
  },
  {
    id: "cols-2-img",
    group: "Columns",
    name: "2 images",
    hint: "Two pictures side by side",
    thumb: { rows: [[{ k: "img", w: 1 }, { k: "img", w: 1 }]] },
    build: () => section("2 images", [row([col(50, [image({ full: true })]), col(50, [image({ full: true })])], { colGap: 24 })])
  },
  // Media
  {
    id: "video-text",
    group: "Media",
    name: "Video and text",
    hint: "Uploaded video beside a heading and text",
    thumb: { rows: [[{ k: "video", w: 1 }, { k: "text", w: 1 }]] },
    build: () => section("Video and text", [
      row(
        [col(50, [{ t: "video", src: "", controls: true }], { v: "center" }), col(50, [heading("Watch how it works", { align: "left" }), text(LOREM)], { v: "center" })],
        { items: "center", colGap: 24 }
      )
    ])
  },
  {
    id: "embed",
    group: "Media",
    name: "YouTube video",
    hint: "Embedded video, centered",
    thumb: { rows: [[{ k: "head" }], [{ k: "space", w: 1 }, { k: "play", w: 4 }, { k: "space", w: 1 }]] },
    build: () => section("YouTube video", [heading("Watch the video"), { t: "embed", src: "", w: 800, h: 450 }], { inner: "narrow" })
  },
  {
    id: "gallery",
    group: "Media",
    name: "Gallery grid",
    hint: "A grid of pictures",
    thumb: {
      rows: [
        [{ k: "img", w: 1 }, { k: "img", w: 1 }, { k: "img", w: 1 }],
        [{ k: "img", w: 1 }, { k: "img", w: 1 }, { k: "img", w: 1 }]
      ]
    },
    build: () => section("Gallery grid", [heading("Gallery"), { t: "gallery", cols: 3, template: "modern-cards", items: [] }])
  },
  // Other
  {
    id: "faq",
    group: "Other",
    name: "FAQ",
    hint: "Questions that open on click",
    thumb: { rows: [[{ k: "head" }], [{ k: "faq" }], [{ k: "faq" }], [{ k: "faq" }]] },
    build: () => section("FAQ", [
      heading("Frequently asked questions"),
      {
        t: "faq",
        items: ["How do I book an appointment?", "How long does it take?", "What should I bring?"].map((q) => ({ q, qSize: 20, c: [text("Write the answer here.")] }))
      }
    ])
  },
  {
    id: "quote",
    group: "Other",
    name: "Quote",
    hint: "Testimonial in large italic text with a name",
    thumb: { bg: "tint", rows: [[{ k: "quote" }], [{ k: "line" }]], center: true },
    build: () => section(
      "Quote",
      [
        text("<p>\u201CThe best experience I\u2019ve had. Friendly, professional and the result is exactly what I wanted.\u201D</p>", { fontFamily: "Playfair Display", fontSize: "28px", lineHeight: "42px", fontStyle: "italic", textAlign: "center", color: INK }),
        text("\u2014 Customer name, City", { fontWeight: "600", textAlign: "center", color: "rgb(90, 90, 90)" })
      ],
      { inner: "narrow", pad: 70, s: { backgroundColor: LIGHT } }
    )
  },
  {
    id: "divider",
    group: "Other",
    name: "Divider",
    hint: "A thin line between parts of the page",
    thumb: { rows: [[{ k: "line" }]], center: true },
    build: () => section("Divider", [{ t: "hr", color: "#dddddd", thick: 1 }], { pad: 20 })
  },
  {
    id: "spacer",
    group: "Other",
    name: "Spacer",
    hint: "Empty space",
    thumb: { rows: [[{ k: "space" }]], center: true },
    build: () => section("Spacer", [{ t: "space", h: 60 }], { pad: 0 })
  }
];
const layoutById = (id) => SECTION_LAYOUTS.find((l) => l.id === id);
export {
  LAYOUT_GROUPS,
  SECTION_LAYOUTS,
  layoutById
};
