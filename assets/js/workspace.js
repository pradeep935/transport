/* Post-login workspace mockup: Transporter, Driver and Manufacturer screens. No backend. */
(function () {
  const store = window.WheeltrackWorkspaceData;
  const page = window.WHEELTRACK_WS;
  const app = document.getElementById("app");
  const params = new URLSearchParams(window.location.search);
  const role = page.role;
  // The driver screens show the person and vehicle from the driver registration.
  const saved = (() => {
    try { return JSON.parse(localStorage.getItem("wheeltrack_registration") || "{}"); } catch { return {}; }
  })();
  const person = saved.personal || {};
  const owner = {
    first: person.first || "Rajesh",
    name: `${person.first || "Rajesh"} ${person.last || "Kumar"}`,
    vehicle: (saved.vehicle && saved.vehicle.registration) || "MH12AB1234",
    phone: (saved.mobile && saved.mobile.number) || "9812345610"
  };
  const companyApproved = Boolean(saved.company && saved.company.submission && saved.company.submission.status === "approved");
  let db = store.read(owner);

  const ui = { lf: {}, sort: "low", filter: "", query: "", period: "Yearly", modal: "" };
  const TODAY = "2026-12-12";

  const ME = {
    transporter: { title: "Transporter", company: "ABC Transport", idLabel: "Transporter ID", id: "WTT-10021", person: "Rahul", bidder: "ABC Transport" },
    driver: { title: "Owner Driver", company: owner.name, idLabel: "Driver ID", id: saved.driverId || "WT-DRV-2048", person: owner.first, bidder: owner.name },
    manufacturer: { title: "Manufacturer / Supplier", company: "ABC Pvt Limited", idLabel: "Manufacturer ID", id: "WT-MFG-1024", person: "ABC", bidder: "" }
  }[role] || {};

  const NAV = {
    transporter: [["home", "Home", "home"], ["loads", "Loads", "box"], ["track", "Track", "pin"], ["fleet", "Fleet", "truck"], ["trips", "Trips", "route"], ["messages", "Messages", "chat"], ["analytics", "Analytics", "chart"], ["payments", "Payment & Invoice", "rupee"], ["community", "Community", "users"], ["more", "Settings & Invite", "gear"]],
    // Same order as the menu on the owner driver dashboard (app.js).
    driver: [["dashboard", "Dashboard", "grid", "driver/owner/dashboard.php"], ["loads", "Loads", "box"], ["track", "Track", "pin"], ["trips", "Trips", "route"], ["messages", "Messages", "chat"], ["payments", "Payment & Invoice", "rupee"], ["community", "Community", "users"], ["home", "Alerts & Feed", "bell"], ["profile", "My Profile", "person", "driver/personal-details.php"], ["vehicle", "My Vehicle", "truck", "driver/owner/dashboard.php#vehicle"], ["documents", "Documents", "idCard", "driver/owner/dashboard.php#documents"], ["status", "Status", "shield", "driver/owner/status.php"], ["more", "Settings & Invite", "gear"]],
    manufacturer: [["home", "Home", "home"], ["create-load", "Create Load", "plus"], ["loads", "Loads", "box"], ["track", "Track", "pin"], ["trips", "Trips", "route"], ["messages", "Messages", "chat"], ["analytics", "Analytics", "chart"], ["payments", "Payment & Invoice", "rupee"], ["community", "Community", "users"], ["more", "Settings & Invite", "gear"]]
  }[role] || [];
  if (role === "transporter" && companyApproved) NAV.unshift(["company", "Company Dashboard", "grid", "transporter/dashboard.php"]);

  const svg = (d) => `<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;
  const ICON = {
    home: svg('<path d="m3 11 9-8 9 8"/><path d="M5 10v11h14V10"/>'),
    box: svg('<path d="m21 8-9-5-9 5 9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>'),
    pin: svg('<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>'),
    truck: svg('<path d="M10 17H5V6h9v11"/><path d="M14 9h4l3 4v4h-3"/><circle cx="7" cy="17" r="2"/><circle cx="16" cy="17" r="2"/>'),
    route: svg('<circle cx="6" cy="19" r="3"/><circle cx="18" cy="5" r="3"/><path d="M9 19h8a3.5 3.5 0 0 0 0-7H7a3.5 3.5 0 0 1 0-7h8"/>'),
    chat: svg('<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/>'),
    chart: svg('<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/>'),
    rupee: svg('<path d="M6 3h12M6 8h12M6 13l9 8M6 13h3a5 5 0 0 0 0-10"/>'),
    users: svg('<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M16 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-4-6"/>'),
    gear: svg('<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M5 19l2-2M17 7l2-2"/>'),
    grid: svg('<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>'),
    person: svg('<circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>'),
    idCard: svg('<rect x="2" y="5" width="20" height="14" rx="2.5"/><circle cx="8" cy="12" r="2.5"/><path d="M14 10h4M14 14h4"/>'),
    shield: svg('<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>'),
    phone: svg('<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3-8.7A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.8.7 2.6a2 2 0 0 1-.5 2.1L8 9.7a16 16 0 0 0 6.3 6.3l1.3-1.3a2 2 0 0 1 2.1-.4c.8.3 1.7.5 2.6.6a2 2 0 0 1 1.7 2Z"/>'),
    plus: svg('<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>'),
    bell: svg('<path d="M6 9a6 6 0 0 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9"/><path d="M10 21h4"/>')
  };

  /* ---------- helpers ---------- */
  const esc = (v) => String(v ?? "").replace(/[&<>"']/g, (m) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;" }[m]));
  const href = (path) => `${page.root}${path}`;
  const link = (screen, query = "", who = role) => href(`app/${who}/${screen}.php${query}`);
  const money = (n) => (n === null || n === undefined || n === "" ? "Negotiable" : `₹${Number(n).toLocaleString("en-IN")}`);
  const day = (iso) => (iso ? new Date(`${iso}T00:00:00`).toLocaleDateString("en-GB", { day: "2-digit", month: "short", year: "numeric" }) : "—");
  const badge = (text, tone = "") => `<span class="badge ${tone}">${esc(text)}</span>`;
  const btn = (label, attrs = "", kind = "") => `<button type="button" class="btn co-small ${kind}" ${attrs}>${label}</button>`;
  const go = (label, url, kind = "") => `<a class="btn co-small ${kind}" href="${url}">${label}</a>`;
  const card = (title, body, head = "", cls = "") => `<section class="db-card co-card ${cls}"><header class="db-card-head"><h2>${title}</h2>${head}</header>${body}</section>`;
  const table = (headers, rows, empty = "Nothing here yet.") => rows.length
    ? `<div class="co-table-wrap"><table class="co-table op-table ${/Action|Deliver|Reject|Invoice|Mark delivered|GPS/.test(headers[headers.length - 1]) ? "op-sticky" : ""}"><thead><tr>${headers.map((h) => `<th>${h}</th>`).join("")}</tr></thead><tbody>${rows.map((r) => `<tr>${r.map((c) => `<td>${c}</td>`).join("")}</tr>`).join("")}</tbody></table></div>`
    : `<p class="co-empty">${empty}</p>`;
  const tabs = (screen, items, active) => `<nav class="co-filter op-tabs">${items.map(([key, label, count]) => `<a class="${key === active ? "active" : ""}" href="${link(screen, `?tab=${key}`)}">${label}${count === undefined ? "" : ` (${count})`}</a>`).join("")}</nav>`;
  const chips = (name, items, active) => `<div class="co-filter">${items.map((item) => `<button type="button" class="op-chip ${item === active ? "active" : ""}" data-set="${name}" data-value="${esc(item)}">${esc(item)}</button>`).join("")}</div>`;
  const kpi = (label, value, icon, url, tone = "") => `<a class="db-kpi op-kpi" href="${url}"><span class="db-kpi-icon ${tone}">${ICON[icon]}</span><span><small>${label}</small><strong>${value}</strong></span></a>`;
  const specs = (rows) => `<dl class="db-specs">${rows.map(([k, v]) => `<div><dt>${k}</dt><dd>${v}</dd></div>`).join("")}</dl>`;
  const input = (label, name, attrs = "", type = "text") => `<label class="op-field"><span>${label}</span><input type="${type}" name="${name}" ${attrs}></label>`;
  const select = (label, name, options, attrs = "") => `<label class="op-field"><span>${label}</span><select name="${name}" ${attrs}>${options.map((o) => `<option value="${esc(o)}">${esc(o || "Select")}</option>`).join("")}</select></label>`;
  const bar = (percent) => `<span class="op-bar"><i style="width:${percent}%"></i></span><small>${percent >= 100 ? "Reached" : `${percent}%`}</small>`;
  const pie = (percent, label) => `<figure class="op-pie-wrap"><span class="op-pie" style="--p:${percent}"><b>${percent}%</b></span><figcaption>${label}</figcaption></figure>`;

  const CITY = {
    Jaipur: [26.91, 75.79], Delhi: [28.61, 77.21], Mumbai: [19.08, 72.88], Lucknow: [26.85, 80.95], Guwahati: [26.14, 91.74], Gurugram: [28.46, 77.03], Ludhiana: [30.9, 75.86], Ahmedabad: [23.02, 72.57], Pune: [18.52, 73.86], Bengaluru: [12.97, 77.59], Surat: [21.17, 72.83], Indore: [22.72, 75.86], Kanpur: [26.45, 80.33], Nagpur: [21.15, 79.09], Kolkata: [22.57, 88.36], Chennai: [13.08, 80.27], Hyderabad: [17.39, 78.49]
  };
  // Straight-line distance × 1.3 as a stand-in for road distance until a maps service is connected.
  function distance(from, to) {
    const a = CITY[from], b = CITY[to];
    if (!a || !b) return 0;
    const rad = (d) => (d * Math.PI) / 180;
    const h = Math.sin(rad(b[0] - a[0]) / 2) ** 2 + Math.cos(rad(a[0])) * Math.cos(rad(b[0])) * Math.sin(rad(b[1] - a[1]) / 2) ** 2;
    return Math.round(12742 * Math.asin(Math.sqrt(h)) * 1.3);
  }
  const km = (l) => `${distance(l.from, l.to).toLocaleString("en-IN")} km`;

  /* ---------- data views ---------- */
  const loadById = (id) => db.loads.find((l) => l.id === id);
  const myBid = (l) => l.bids.find((b) => b.by === ME.bidder);
  const realBids = (l) => l.bids.filter((b) => !b.hidden);
  const mine = (l) => (role === "manufacturer" ? l.maker === ME.company : role === "driver" ? l.carrier === ME.bidder || l.driver === ME.bidder : l.carrier === ME.bidder);
  const openLoads = () => db.loads.filter((l) => l.status === "open" && (role !== "manufacturer" || l.maker === ME.company));
  const availableLoads = () => db.loads.filter((l) => l.status === "open" && !myBid(l));
  const biddedLoads = () => db.loads.filter((l) => l.status === "open" && myBid(l) && myBid(l).status !== "rejected");
  const byStatus = (...s) => db.loads.filter((l) => s.includes(l.status) && mine(l));
  // Loads that start where one of my trips ends.
  const returnLoads = () => {
    const ends = byStatus("assigned", "ontrip", "delivered").map((l) => l.to);
    return availableLoads().filter((l) => ends.includes(l.from));
  };
  const vehicleTrip = (no) => db.loads.find((l) => l.vehicleNo === no && ["assigned", "ontrip"].includes(l.status)) || db.loads.find((l) => l.vehicleNo === no);
  const driverByName = (name) => db.drivers.find((d) => d.name === name) || (name === owner.name ? { phone: owner.phone, duty: "Active", licence: true } : {});
  const outstanding = (l) => Math.max(0, l.amount - (l.paid || 0));
  const payState = (l) => (!outstanding(l) ? "Paid" : l.due && l.due < TODAY ? "Overdue" : l.paid ? "Partially Paid" : "Pending");
  const payTone = { Paid: "green", "Partially Paid": "yellow", Pending: "yellow", Overdue: "red" };
  const statusBadge = (l) => ({ open: badge("Open for bids", "yellow"), awarded: badge("Bid accepted", "green"), assigned: badge("Upcoming", "yellow"), ontrip: l.delayed ? badge("Delayed", "red") : badge("In transit", "green"), delivered: badge("Delivered", "green"), cancelled: badge("Cancelled", "red") }[l.status] || "");
  const routeText = (l) => `<strong>${esc(l.from)} → ${esc(l.to)}</strong><br><small>${esc(l.id)} · ${km(l)}</small>`;

  /* ---------- layout ---------- */
  function layout(title, body) {
    const active = page.screen === "bid" || page.screen === "load" || page.screen === "assign" ? "loads" : page.screen;
    return `<main class="dashboard db co-dash op-dash">
      <aside class="dash-nav db-nav">
        <a class="wt-logo wt-logo-sm" href="${href("index.php")}" aria-label="Wheeltrack home"><span class="wt-logo-row"><span class="wt-pin"></span><span class="wt-word"><span>Wheel</span><span class="brand-red">track</span></span></span><span class="wt-tagline">Smarter tracking. Safer roads.</span></a>
        <nav class="db-menu">${NAV.map(([key, label, icon, path]) => `<a class="${key === active ? "active" : ""}" href="${path ? href(path) : link(key)}">${ICON[icon]}<span>${label}</span></a>`).join("")}</nav>
        <label class="op-demo"><span>Demo view</span><select data-role-switch>${[["transporter", "Transporter"], ["driver", "Driver"], ["manufacturer", "Manufacturer"]].map(([v, t]) => `<option value="${v}" ${v === role ? "selected" : ""}>${t}</option>`).join("")}</select></label>
        <div class="db-user"><span class="db-avatar">${esc(ME.company.split(" ").map((w) => w[0]).join("").slice(0, 2))}</span><span><strong>${esc(ME.company)}</strong><small>${ME.title}</small></span></div>
      </aside>
      <section class="dash-main db-main">
        <header class="db-top">
          <div><p class="db-kicker">${ME.idLabel}: ${ME.id}</p><h1>${title}</h1></div>
          <div class="db-actions">
            <form class="op-search" data-form="search"><input name="q" placeholder="Search load, vehicle, driver" aria-label="Search"></form>
            <a class="op-icon-btn" href="${link("more", "?tab=notifications")}" aria-label="Notifications">${ICON.bell}<i>${alerts().length}</i></a>
            <a class="op-call" href="tel:+18005550199">${ICON.phone}<span>Call Us</span></a>
          </div>
        </header>
        <div class="db-body">${body}
          <p class="op-mock">Mockup with sample data. Nothing is sent to a server or database. <button type="button" data-act="reset">Reset sample data</button> <a href="${href("app/index.php")}">View full workflow</a></p>
          <footer class="op-foot"><a href="#">Connect us</a><a href="#">About us</a><a href="#">Business</a><a href="#">Help</a><a href="#">Instagram</a><a href="#">LinkedIn</a><a href="#">Company website</a><a href="#">Mail us</a></footer>
        </div>
      </section>
      ${ui.modal ? `<div class="op-modal" role="dialog" aria-modal="true"><div>${ui.modal}<button type="button" class="op-close" data-act="close" aria-label="Close">×</button></div></div>` : ""}
    </main>`;
  }

  /* Alert categories from the sheet: delayed, pickup missed, stationary, ETA changed, no suitable bid, POD pending. */
  function alerts() {
    const list = [];
    db.loads.filter((l) => mine(l) && l.status === "ontrip").forEach((l) => {
      if (l.delayed) list.push(["red", `${role === "manufacturer" ? `Load ${l.id}` : `Truck ${l.vehicleNo}`}`, `${l.from} → ${l.to}`, "Trip delayed by 3 hours · Revised ETA 8:30 PM", link("track", `?q=${l.id}`)]);
      else if (l.id === "WT10234") list.push(["yellow", role === "manufacturer" ? `Load ${l.id}` : `Truck ${l.vehicleNo}`, `${l.from} → ${l.to}`, "Vehicle stationary for 1h 45m", link("track", `?q=${l.id}`)]);
    });
    if (role === "manufacturer") openLoads().filter((l) => !l.bids.some((b) => b.status === "pending")).forEach((l) => list.push(["yellow", `Load ${l.id}`, `${l.from} → ${l.to}`, "No acceptable bids yet", link("load", `?load=${l.id}`)]));
    else if (role === "driver") list.push(["yellow", `RC · ${owner.vehicle}`, "", "Valid upto 15 Jan 2027, renew soon", href("driver/owner/dashboard.php#documents")]);
    else list.push(["yellow", "Driver Rahul Sharma", "", "Licence expires in 18 days", link("fleet", "?tab=drivers")]);
    db.loads.filter((l) => mine(l) && l.status === "delivered" && !l.pod).forEach((l) => list.push(["yellow", `Load ${l.id}`, `${l.from} → ${l.to}`, "POD pending", link("trips", "?tab=completed")]));
    return list;
  }

  /* ---------- community ---------- */
  const rankedPosts = () => db.posts.map((p, i) => ({ ...p, i })).sort((a, b) => Number(/Jaipur|NH48|Delhi|Lucknow/.test(b.place)) - Number(/Jaipur|NH48|Delhi|Lucknow/.test(a.place)) || Number(b.verified) - Number(a.verified) || a.i - b.i);
  function postCard(p) {
    return `<article class="op-post">
      <p class="op-post-type">${p.incident ? `⚠️ ${esc(p.type)} · ${esc(p.incident)}` : esc(p.type)}</p>
      <p><strong>${esc(p.user)}</strong> ${p.verified ? badge(`Verified ${p.role}`, "green") : badge(p.role)} <small>${esc(p.ago)}</small></p>
      ${p.place ? `<p><small>📍 ${esc(p.place)}</small></p>` : ""}
      <p>${esc(p.text)}</p>
      ${p.media ? `<p class="op-media">📎 ${esc(p.media)}</p>` : ""}
      <div class="op-post-actions">${btn(`👍 Useful ${p.likes}`, `data-act="like" data-id="${p.i}"`, "ghost")}${btn(`💬 ${p.comments.length} Comments`, `data-act="comments" data-id="${p.i}"`, "ghost")}${btn("↗ Share", `data-act="share" data-id="${p.i}"`, "ghost")}${btn("⚑ Report", `data-act="report" data-id="${p.i}"`, "ghost")}</div>
    </article>`;
  }
  function composer() {
    return `<form class="op-form" data-form="post">
      <h3>Create Post</h3>
      <div class="op-grid">${select("Post type", "type", ["Road Update", "Logistics Update", "Announcement", "General"])}${select("Incident (road updates)", "incident", ["", "Accident", "Breakdown", "Road Closure", "Traffic", "Weather", "Other"])}</div>
      <label class="op-field"><span>What would you like to share?</span><textarea name="text" rows="3" required placeholder="Write your update..."></textarea></label>
      <div class="op-grid">${input("📍 Add location", "place", 'placeholder="NH48 · Jaipur"')}<label class="op-field"><span>📷 Photo · 🎥 Video · 📎 Document</span><input type="file" name="media" accept="image/*,video/*,.pdf"></label></div>
      <button class="btn co-small" type="submit">Post</button>
    </form>`;
  }
  const roadAlert = () => {
    const p = rankedPosts().find((x) => x.incident);
    return p ? postCard(p) : "";
  };

  /* ---------- screens ---------- */
  const screens = {};

  screens.home = () => {
    // Home figures start at the sample values in the sheet and move with what you do in the mockup.
    const delta = (live, seeded, base) => (role === "driver" ? live : base + live - seeded);
    const onRoad = db.loads.filter((l) => mine(l) && l.status === "ontrip").length;
    const bids = role === "manufacturer" ? openLoads().reduce((n, l) => n + l.bids.filter((b) => b.status === "pending").length, 0) : biddedLoads().length;
    const atRisk = db.loads.filter((l) => mine(l) && l.delayed && l.status === "ontrip").length;
    const kpis = role === "manufacturer"
      ? [
        kpi("Active shipments", delta(onRoad, 2, 42), "truck", link("trips"), "green"),
        kpi("Pending bids", delta(bids, 3, 15), "box", link("loads", "?tab=bids"), "yellow"),
        kpi("At risk", delta(atRisk, 1, 7), "pin", link("track", "?filter=Delayed"), "red"),
        kpi("Upcoming pickup", delta(byStatus("assigned", "awarded").length, 0, 16), "route", link("trips", "?tab=upcoming")),
        kpi("Delivered today", delta(db.loads.filter((l) => mine(l) && l.deliveredOn === TODAY).length, 0, 190), "box", link("trips", "?tab=completed"), "green"),
        kpi("On-time delivery", "97.43%", "chart", link("analytics"), "green")
      ]
      : [
        kpi("Active trips", delta(onRoad, 2, role === "driver" ? 1 : 42), "route", link("trips"), "green"),
        kpi(role === "driver" ? "Available loads" : "Available / idle trucks", role === "driver" ? availableLoads().length : delta(db.vehicles.filter((v) => v.state === "idle").length, 1, 15), "truck", role === "driver" ? link("loads") : link("fleet", "?tab=vehicles&filter=Idle")),
        kpi("Pending bids", delta(bids, 0, role === "driver" ? 0 : 7), "box", link("loads", "?tab=bids"), "yellow"),
        kpi("Trips at risk", delta(atRisk, 1, role === "driver" ? 0 : 7), "pin", link("track", "?filter=Delayed"), "red"),
        kpi("Upcoming pickup", delta(byStatus("assigned").length, 0, role === "driver" ? 0 : 16), "route", link("trips", "?tab=upcoming")),
        kpi("Today's revenue", role === "driver" ? "₹0" : "₹84.5K", "rupee", link("payments"), "green")
      ];
    const attention = alerts().map(([tone, who, route, text, url]) => `<li class="op-alert ${tone}"><i></i><span><strong>${esc(who)}</strong>${route ? ` <small>${esc(route)}</small>` : ""}<br>${esc(text)}</span><a href="${url}">View</a></li>`).join("");
    // The owner driver already has a dashboard with figures, so this page is only alerts and the feed.
    return layout(role === "driver" ? "Alerts &amp; Feed" : `Welcome back, ${esc(role === "manufacturer" ? "ABC Pvt Ltd" : ME.person)}`, `
      <div class="op-cta">${role === "manufacturer" ? go("+ Create Load", link("create-load")) : role === "transporter" ? go("+ Available Post", link("post-truck")) : `${go("Find Loads", link("loads"))}${go("+ Available Post", link("post-truck"), "ghost")}`}${go("+ Create Post", link("community", "?compose=1"), "ghost")}</div>
      ${role === "driver" ? "" : `<div class="db-kpis op-kpis">${kpis.join("")}</div>`}
      <div class="db-grid">
        ${card("Needs attention", `<ul class="op-alerts">${attention || "<li>All clear.</li>"}</ul>`, `<a href="${link("more", "?tab=notifications")}">View all →</a>`)}
        ${role === "manufacturer" ? card("Trucks available", availabilityTable(), "", "op-wide") : ""}
        ${card("Community / News feed", rankedPosts().slice(0, 3).map(postCard).join(""), `<a href="${link("community")}">View all →</a>`)}
      </div>`);
  };

  const availabilityTable = () => table(["Vehicle", "Posted by", "From", "To", "Available from"], db.available.map((a) => [esc(a.vehicle), esc(a.by), esc(a.from), esc(a.to || "Anywhere"), day(a.date)]), "No trucks posted as available yet.");

  screens["post-truck"] = () => {
    const cities = ["", ...Object.keys(CITY).sort()];
    const own = role === "driver" ? [{ no: owner.vehicle }] : db.vehicles.filter((v) => ["idle", "delivered", "unloading"].includes(v.state));
    return layout("Post Available Truck", `${card("Truck availability", `<form class="op-form" data-form="post-truck"><div class="op-grid">${select("Vehicle", "vehicle", ["", ...own.map((v) => v.no)], "required")}${input("Available from (date)", "date", `required min="${TODAY}"`, "date")}${select("Current city", "from", cities, "required")}${select("Preferred destination", "to", cities)}</div><button class="btn co-small">Post Availability</button></form>`)}${card("Posted trucks", availabilityTable())}`);
  };

  const loadHeaders = ["Load ID / Route", "Pickup date", "Est. delivery", "Load type", "Material", "Payload (t)", "Vehicle / Body", "Advance", "Total amount"];
  const loadCells = (l) => [routeText(l), day(l.date), day(l.eta), esc(l.type), esc(l.material), esc(l.payload), `${esc(l.vehicle)}<br><small>${esc(l.body)}</small>`, money(l.advance), money(l.amount)];

  screens.loads = () => {
    if (role === "manufacturer") return makerLoads();
    const tab = params.get("tab") || "available";
    const won = byStatus("awarded", "assigned", "ontrip");
    const done = byStatus("delivered");
    const items = [["available", "Available Loads", availableLoads().length], ["bids", "My Bids", biddedLoads().length], ["won", "Accepted / Won", won.length], ["completed", "Completed", done.length], ["return", "Return Loads ⭐", returnLoads().length]];
    let body;
    if (tab === "bids") {
      body = table([...loadHeaders, "My bid", "Action"], biddedLoads().map((l) => {
        const b = myBid(l);
        return [...loadCells(l), `${money(b.amount)}<br><small>Advance: ${money(b.advance)}</small>`, `${go("Bid details", link("bid", `?load=${l.id}`), "ghost")}${l.maker === "ABC Pvt Limited" ? "" : btn("Simulate acceptance", `data-act="simulate" data-id="${l.id}"`, "ghost")}`];
      }), "You have not placed any bids.");
    } else if (tab === "won") {
      body = table([...loadHeaders, "Status", "Action"], won.map((l) => [...loadCells(l), statusBadge(l), l.status === "awarded" ? go("Start Assignment", link("assign", `?load=${l.id}`)) : go("Track", link("track", `?q=${l.id}`), "ghost")]), "Bids accepted by the manufacturer appear here.");
    } else if (tab === "completed") {
      body = table(["Load ID", "Delivered date & place", "Pickup date & place", "Vehicle number", "Driver / emp code", "Load type", "Advance", "Total", "POD", "Invoice"], done.map((l) => [esc(l.id), `${day(l.deliveredOn)}<br><small>${esc(l.to)}</small>`, `${day(l.date)}<br><small>${esc(l.from)}</small>`, esc(l.vehicleNo), `${esc(l.driver)}<br><small>${esc(driverByName(l.driver).emp || "")}</small>`, esc(l.type), money(l.advance), money(l.amount), l.pod ? badge("Received", "green") : btn("Upload POD", `data-act="pod" data-id="${l.id}"`), l.invoice ? btn("View", `data-act="invoice" data-id="${l.id}"`, "ghost") : badge("After POD")]));
    } else {
      const source = tab === "return" ? returnLoads() : availableLoads();
      const pick = (label, key) => `<label class="op-field"><span>${label}</span><select data-lf="${key}"><option value="">All</option>${[...new Set(source.map((l) => l[key]))].sort().map((v) => `<option ${ui.lf[key] === v ? "selected" : ""}>${esc(v)}</option>`).join("")}</select></label>`;
      const shown = source.filter((l) => Object.entries(ui.lf).every(([key, value]) => !value || l[key] === value));
      const filterBar = `<div class="op-filters">${pick("Pickup city", "from")}${pick("Drop city", "to")}${pick("Load type", "type")}${pick("Material", "material")}${pick("Vehicle type", "vehicle")}${btn("Clear", 'data-act="clear-filters"', "ghost")}</div>`;
      body = filterBar + table([...loadHeaders, "Bid & Deliver"], shown.map((l) => [...loadCells(l), `<small>${esc(l.maker)}</small><br>${go("Start Bidding", link("bid", `?load=${l.id}`))}${btn("Reject", `data-act="hide" data-id="${l.id}"`, "ghost")}`]), tab === "return" ? "No return loads from your drop cities right now." : "No open loads right now.");
    }
    return layout("Loads", `${tabs("loads", items, tab)}${card(items.find((i) => i[0] === tab)?.[1] || "Loads", body)}`);
  };

  function loadSummary(l) {
    return card(`${esc(l.from)} → ${esc(l.to)}`, `${specs([
      ["Load ID", esc(l.id)], ["Posted by", esc(l.maker)], ["Load type", esc(l.type)], ["Material", esc(l.material)], ["Payload capacity", `${esc(l.payload)} tons`], ["Vehicle / Body", `${esc(l.vehicle)} · ${esc(l.body)}`], ["Pickup city", esc(l.from)], ["Drop city", esc(l.to)], ["Pickup date", day(l.date)], ["Estimated delivery", day(l.eta)], ["Total distance (auto)", km(l)], ["Offered price", `${money(l.amount)} (advance ${money(l.advance)})`]
    ])}<p><small>Posted at ${esc(l.postedAt)} · ${realBids(l).length} bid(s) so far</small></p>`, statusBadge(l));
  }

  screens.bid = () => {
    const l = loadById(params.get("load")) || availableLoads()[0];
    if (!l) return layout("Bid", `<p class="co-empty">No open load selected. ${go("Back to loads", link("loads"))}</p>`);
    const b = myBid(l) && myBid(l).status === "pending" ? myBid(l) : null;
    let action;
    if (l.status !== "open") action = `<p class="co-empty">Bidding is closed for this load.</p>${go("Open my loads", link("loads", "?tab=won"))}`;
    else {
      action = `
        ${b ? `<p class="notice">Your bid: <strong>${money(b.amount)}</strong> (advance ${money(b.advance)}) · waiting for the manufacturer.</p>` : `<button type="button" class="btn full" data-act="bid-offered" data-id="${l.id}">BID &amp; DELIVER at ${money(l.amount)}</button>`}
        <h3>Offer more <small>(only once)</small></h3>
        <div class="op-row">${[1000, 2000].map((n) => btn(`+ ${money(n)} → ${money(l.amount + n)}`, `data-act="bid-more" data-id="${l.id}" data-value="${n}" ${b && b.raised ? "disabled" : ""}`, "ghost")).join("")}</div>
        <h3>Or send your own bid</h3>
        <form class="op-form" data-form="bid" data-id="${l.id}">
          <div class="op-grid">${input("Total amount (₹)", "amount", 'required min="1000" step="500"', "number")}${input("Advance amount (₹) – leave blank if negotiable", "advance", 'min="0" step="500"', "number")}</div>
          <button class="btn co-small" type="submit">${b ? "Update Bid" : "Send Bid"}</button>
        </form>`;
    }
    return layout("Bid &amp; Deliver", `${go("← Back to loads", link("loads"), "ghost")}<div class="db-grid">${loadSummary(l)}${card("Your bid", action)}</div>`);
  };

  screens.assign = () => {
    const l = loadById(params.get("load"));
    if (!l || l.status !== "awarded" || !mine(l)) return layout("Start Assignment", `<p class="co-empty">No accepted load is waiting for assignment.</p>${go("Accepted / Won loads", link("loads", "?tab=won"))}`);
    const a = l.assign || {};
    const step = !a.vehicleNo ? 1 : !a.driver ? 2 : !a.consent ? 3 : !a.otp ? 4 : !a.advanceDone ? 5 : !a.eway ? 6 : 7;
    const free = role === "driver" ? [{ no: owner.vehicle, type: "My vehicle", payload: "Own", state: "idle" }] : db.vehicles.filter((v) => ["idle", "delivered"].includes(v.state));
    const drivers = db.drivers.filter((d) => d.status === "active" && !db.loads.some((x) => x.driver === d.name && ["assigned", "ontrip"].includes(x.status)));
    const names = ["Vehicle", "Driver", "Consent", "OTP", "Advance", "E-way bill", "Start trip"];
    const forms = {
      1: `<form class="op-form" data-form="assign-vehicle" data-id="${l.id}"><label class="op-field"><span>Search / select vehicle number</span><input name="vehicle" list="op-vehicles" required placeholder="Type or pick a vehicle"><datalist id="op-vehicles">${free.map((v) => `<option value="${esc(v.no)}">${esc(v.type)} · ${esc(v.payload)}</option>`).join("")}</datalist></label><p><small>Free vehicles: ${free.map((v) => esc(v.no)).join(", ") || "none"}</small></p><button class="btn co-small">Confirm Vehicle</button></form>`,
      2: `<form class="op-form" data-form="assign-driver" data-id="${l.id}">${select("Search / select driver", "driver", ["", ...(role === "driver" ? [ME.bidder] : drivers.map((d) => d.name))], "required")}<button class="btn co-small">Confirm Driver</button></form>`,
      3: `<form class="op-form" data-form="assign-consent" data-id="${l.id}"><label class="check-row"><input type="checkbox" required><span>I confirm that the RC, insurance, PUC, fitness/permit and driving licence are valid for this trip.</span></label><button class="btn co-small">Accept &amp; Continue</button></form>`,
      4: `<form class="op-form" data-form="assign-otp" data-id="${l.id}">${input("Trip OTP (sample: 123456)", "otp", 'required inputmode="numeric" maxlength="6" pattern="[0-9]{6}"')}<button class="btn co-small">Verify OTP</button></form>`,
      5: `<p>Advance due from ${esc(l.maker)}: <strong>${money(l.advance || 0)}</strong></p>${btn("Mark advance received", `data-act="advance" data-id="${l.id}"`)}`,
      6: `<form class="op-form" data-form="assign-eway" data-id="${l.id}">${input("E-way bill number", "eway", 'required placeholder="EWB-XXXXXXXXXXXX"')}<label class="op-field"><span>Invoice / e-way document</span><input type="file" accept="image/*,.pdf"></label><button class="btn co-small">Save Documents</button></form>`,
      7: `<p>Trip is confirmed. Details are shared with the driver, transporter and manufacturer.</p>${btn("Start Trip", `data-act="start" data-id="${l.id}"`)}`
    };
    return layout("Start Assignment", `
      <ol class="op-steps">${names.map((n, i) => `<li class="${i + 1 < step ? "done" : i + 1 === step ? "active" : ""}"><b>${i + 1 < step ? "✓" : i + 1}</b>${n}</li>`).join("")}</ol>
      <div class="db-grid">${card(`Step ${step}: ${names[step - 1]}`, forms[step])}${card("Assignment summary", specs([["Load", esc(l.id)], ["Route", `${esc(l.from)} → ${esc(l.to)}`], ["Distance", km(l)], ["Amount", money(l.amount)], ["Vehicle", esc(a.vehicleNo || "—")], ["Driver", esc(a.driver || "—")], ["Advance", a.advanceDone ? badge("Received", "green") : money(l.advance)], ["E-way bill", esc(a.eway || "—")]]))}</div>`);
  };

  /* Manufacturer side of the same loads. */
  function makerLoads() {
    const tab = params.get("tab") || "posted";
    const own = db.loads.filter(mine);
    const groups = {
      posted: own.filter((l) => l.status === "open"),
      bids: own.filter((l) => l.status === "open" && l.bids.some((b) => b.status === "pending")),
      accepted: own.filter((l) => ["awarded", "assigned", "ontrip"].includes(l.status)),
      completed: own.filter((l) => l.status === "delivered")
    };
    const items = [["posted", "My Loads", groups.posted.length], ["bids", "Bids Received", groups.bids.length], ["accepted", "Accepted Bids", groups.accepted.length], ["completed", "Completed", groups.completed.length]];
    const rows = (groups[tab] || []).map((l) => [...loadCells(l), tab === "posted" || tab === "bids" ? go(`View bids (${l.bids.filter((b) => b.status === "pending").length})`, link("load", `?load=${l.id}`)) : `${statusBadge(l)}<br>${go("Details", link("load", `?load=${l.id}`), "ghost")}`]);
    return layout("Loads", `<div class="op-cta">${go("+ Create Load", link("create-load"))}</div>${tabs("loads", items, tab)}${card(items.find((i) => i[0] === tab)?.[1] || "Loads", table([...loadHeaders, "Action"], rows, "No loads in this list."))}`);
  }

  screens.load = () => {
    const l = loadById(params.get("load")) || openLoads()[0];
    if (!l) return layout("Load", `<p class="co-empty">Load not found.</p>`);
    const sorters = { low: (a, b) => a.amount - b.amount, high: (a, b) => b.amount - a.amount, rating: (a, b) => b.rating - a.rating, ontime: (a, b) => b.onTime - a.onTime };
    const labels = { low: "Price low → high", high: "Price high → low", rating: "Rating high → low", ontime: "On-time delivery %" };
    const rows = realBids(l).sort(sorters[ui.sort]).map((b, i) => [i + 1, `<strong>${esc(b.by)}</strong><br><small>${esc(b.role)}</small>`, money(b.amount), money(b.advance), `★ ${b.rating}`, `${b.onTime}%`, b.status === "pending" && l.status === "open" ? `${btn("Accept", `data-act="accept" data-id="${l.id}" data-value="${b.id}"`)}${btn("Reject", `data-act="reject" data-id="${l.id}" data-value="${b.id}"`, "ghost")}` : badge(b.status === "accepted" ? "Accepted" : "Rejected", b.status === "accepted" ? "green" : "red")]);
    const raise = l.status === "open" ? `<p class="op-row"><strong>Offer more (only once):</strong> ${[1000, 2000].map((n) => btn(`+ ${money(n)}`, `data-act="raise" data-id="${l.id}" data-value="${n}" ${l.raised ? "disabled" : ""}`, "ghost")).join("")}</p>` : "";
    const sort = `<label class="op-role"><span>Sort</span><select data-sort>${Object.entries(labels).map(([v, t]) => `<option value="${v}" ${v === ui.sort ? "selected" : ""}>${t}</option>`).join("")}</select></label>`;
    return layout("Load &amp; Bids", `${go("← Back to loads", link("loads"), "ghost")}${loadSummary(l)}${card("All bids", `${raise}${table(["#", "Bidder", "Amount", "Advance", "Rating", "On time", "Accept / Reject"], rows, "No bids yet. Transporters and drivers will see this load in Available Loads.")}`, sort)}`);
  };

  screens["create-load"] = () => {
    const cities = ["", ...Object.keys(CITY).sort()];
    return layout("Create Load", card("Cargo details", `<form class="op-form" data-form="create-load">
      <div class="op-grid three">
        ${select("Load type", "type", ["FTL", "PTL"])}
        ${input("Material", "material", 'required placeholder="Seeds"')}
        ${input("Payload capacity (tons)", "payload", 'required min="1" max="60"', "number")}
        ${select("Vehicle type", "vehicle", ["Mini Truck", "Pickup", "LCV", "HCV", "Trailer", "Tanker", "Tipper", "Container Truck", "Refrigerated Truck"])}
        ${select("Body type", "body", ["Open Body", "Closed Body", "Container", "Flatbed", "Tanker", "Tipper", "Refrigerated"])}
        ${select("Pickup city", "from", cities, "required data-city")}
        ${select("Drop city", "to", cities, "required data-city")}
        <label class="op-field"><span>Total distance (auto)</span><input data-distance readonly placeholder="Select both cities"></label>
        ${input("Pickup date", "date", `required min="${TODAY}"`, "date")}
        ${input("Estimated delivery", "eta", `required min="${TODAY}"`, "date")}
        ${input("Amount (₹)", "amount", 'required min="1000" step="500"', "number")}
        ${input("Advance (₹, optional)", "advance", 'min="0" step="500"', "number")}
      </div>
      <p class="op-error" data-error></p>
      <button class="btn co-small">Post Load</button>
    </form>`));
  };

  const VEHICLE_FILTERS = ["All", "Active", "Inactive", "Idle", "Loading Point", "Unloading Point", "Delivered Today", "Delayed", "Break Down", "Assigned Today", "Holding", "Offline"];
  const stateKey = { Active: "active", Inactive: "inactive", Idle: "idle", "Loading Point": "loading", "Unloading Point": "unloading", "Delivered Today": "delivered", Delayed: "delayed", "Break Down": "breakdown", "Assigned Today": "assigned", Holding: "holding" };
  const matchVehicle = (v, f) => f === "All" || (f === "Offline" ? v.offline : v.state === stateKey[f]);
  const stateName = (v) => Object.keys(stateKey).find((k) => stateKey[k] === v.state) || v.state;
  function vehicleTable(filter, markable) {
    const list = db.vehicles.filter((v) => matchVehicle(v, filter));
    return table(["Vehicle no.", "Manufacturer", "Driver on trip", "Contact", "Advance collected", "Total amount", "Status", "GPS", ...(markable ? ["Mark delivered"] : [])], list.map((v) => {
      const t = vehicleTrip(v.no) || {};
      const d = driverByName(t.driver);
      const trip = ["assigned", "ontrip"].includes(t.status) || v.state === "delivered";
      return [`<strong>${esc(v.no)}</strong><br><small>${esc(v.type)}</small>`, esc(v.maker), trip ? esc(t.driver) : "—", trip ? esc(d.phone || "—") : "—", trip ? money(t.advance) : "—", trip ? money(t.amount) : "—", badge(stateName(v), ["delayed", "breakdown"].includes(v.state) ? "red" : ["active", "delivered"].includes(v.state) ? "green" : "yellow"), btn("Check status", `data-act="gps" data-id="${v.no}"`, "ghost"), ...(markable ? [t.status === "ontrip" ? btn("Yes", `data-act="deliver" data-id="${t.id}"`) : badge(t.status === "delivered" ? "Yes" : "No")] : [])];
    }), "No vehicles in this status.");
  }

  screens.track = () => {
    const filter = ui.filter || params.get("filter") || "All";
    const q = (ui.query || params.get("q") || "").toLowerCase();
    const trips = db.loads.filter((l) => mine(l) && l.status === "ontrip");
    const source = role === "transporter"
      ? db.vehicles.map((v) => ({ v, l: vehicleTrip(v.no) || {} }))
      : trips.map((l) => ({ v: db.vehicles.find((v) => v.no === l.vehicleNo) || { no: l.vehicleNo, state: "active", gps: l.from }, l }));
    const rows = source.filter(({ v, l }) => {
      const d = driverByName(l.driver);
      return matchVehicle(v, filter) && (!q || [l.id, v.no, d.phone, l.driver].join(" ").toLowerCase().includes(q));
    }).map(({ v, l }) => {
      const d = driverByName(l.driver);
      const live = ["assigned", "ontrip"].includes(l.status);
      return [live ? esc(l.id) : "—", `<strong>${esc(v.no)}</strong>`, live ? esc(d.phone || "—") : "—", live ? esc(l.driver) : "—", live ? esc(d.emp || "—") : "—", btn("Check status", `data-act="gps" data-id="${v.no}"`, "ghost"), live ? bar(l.progress || 0) : "—", live ? `${esc(l.from)}<br><small>${day(l.date)}</small>` : "—", live ? esc(l.to) : "—", live ? badge(d.duty || "Active", d.duty === "Active" ? "green" : "yellow") : badge(stateName(v)), l.status === "ontrip" && role !== "manufacturer" ? btn("Mark delivered", `data-act="deliver" data-id="${l.id}"`) : "—"];
    });
    const filters = role === "transporter" ? ["All", "Active", "Idle", "Loading Point", "Unloading Point", "Delayed", "Offline"] : ["All", "Active", "Delayed"];
    return layout("Track", `${chips("filter", filters, filter)}
      <div class="op-map" aria-label="Map preview"><span>Map preview · live GPS not connected</span>${source.filter(({ v }) => matchVehicle(v, filter)).map(({ v }, i) => `<button type="button" class="op-pin ${["delayed", "breakdown"].includes(v.state) ? "red" : ""}" style="left:${8 + ((i * 29) % 84)}%;top:${18 + ((i * 37) % 62)}%" data-act="gps" data-id="${esc(v.no)}">🚚 ${esc(v.no)}</button>`).join("")}</div>
      ${card("Route / Track vehicle", `<form class="op-row" data-form="track"><input class="op-input" name="q" value="${esc(q)}" placeholder="Load ID / Vehicle no. / Driver contact / Driver name"><button class="btn co-small">Search</button></form>${table(["Load ID", "Vehicle no.", "Driver contact", "Driver name", "Employee ID", "Location (GPS)", "Route", "Trip started", "Destination", "Status", "Trip completed"], rows, "No vehicle matches.")}`)}`);
  };

  screens.fleet = () => {
    const tab = params.get("tab") || "vehicles";
    const items = [["vehicles", "Vehicle Management", db.vehicles.length], ["drivers", "Driver Management", db.drivers.length], ["requests", "People Requests", db.requests.length], ["documents", "Documents"]];
    let body;
    if (tab === "drivers") {
      const f = ui.filter || "All Drivers";
      const map = { "Active Drivers": "active", "Inactive Drivers": "inactive", "On Leave": "leave" };
      body = card("Drivers", `${chips("filter", ["Active Drivers", "Inactive Drivers", "All Drivers", "On Leave"], f)}${table(["Name", "Contact", "Employee ID", "Preferred location", "Status", "Check status"], db.drivers.filter((d) => !map[f] || d.status === map[f]).map((d) => [esc(d.name), esc(d.phone), esc(d.emp), esc(d.preferred), badge({ active: "Active", inactive: "Inactive", leave: "On Leave" }[d.status], d.status === "active" ? "green" : "yellow"), btn("Check status", `data-act="driver-status" data-id="${esc(d.emp)}"`, "ghost")]))}`)
        + card("Add Driver", `<form class="op-form" data-form="add-driver"><div class="op-grid">${input("Name", "name", "required")}${input("Contact number", "phone", 'required pattern="[6-9][0-9]{9}" maxlength="10" inputmode="numeric" title="10 digit mobile number"')}${input("City of birth", "city", "required")}${input("Preferred location (for trip)", "preferred", "required")}${input("OTP (sample: 123456)", "otp", 'required pattern="123456" maxlength="6" title="Use 123456 in the mockup"')}</div><button class="btn co-small">Verify &amp; Add</button></form>`);
    } else if (tab === "requests") {
      body = card("People requests", table(["Name", "Contact", "City of birth", "Preferred location", "Licence verified", "Accept / Reject"], db.requests.map((r, i) => [esc(r.name), esc(r.phone), esc(r.city), esc(r.preferred), badge(r.licence ? "Yes" : "No", r.licence ? "green" : "red"), `${btn("Accept", `data-act="req-accept" data-id="${i}" ${r.licence ? "" : "disabled"}`)}${btn("Reject", `data-act="req-reject" data-id="${i}"`, "ghost")}`]), "No pending requests."));
    } else if (tab === "documents") {
      body = card("Vehicle documents", table(["Vehicle no.", "RC", "Insurance", "Fitness", "PUC"], db.vehicles.map((v) => [`<strong>${esc(v.no)}</strong>`, ...["rc", "ins", "fit", "puc"].map((k) => (v.missing && v.missing.includes(k) ? badge("Missing", "red") : badge("Uploaded", "green")))])));
    } else {
      const f = ui.filter || params.get("filter") || "All";
      body = card("Vehicles", `${chips("filter", VEHICLE_FILTERS, f)}${vehicleTable(f, false)}`)
        + card("Add Vehicle", `<form class="op-form" data-form="add-vehicle"><div class="op-grid three">
          <label class="op-field"><span>Vehicle registration number</span><span class="op-row"><input name="no" required placeholder="RJ14AB1234" pattern="[A-Za-z]{2}[0-9]{1,2}[A-Za-z]{1,3}[0-9]{4}" title="e.g. RJ14AB1234">${btn("Fetch details", 'data-act="fetch"', "ghost")}</span></label>
          ${select("Vehicle type", "type", ["Mini Truck", "Pickup", "LCV", "HCV", "Trailer", "Tanker", "Tipper", "Container Truck", "Refrigerated Truck"])}
          ${select("Body type", "body", ["Open Body", "Closed Body", "Container", "Flatbed", "Tanker", "Tipper", "Refrigerated"])}
          ${select("Body length", "length", ["Tata Ace", "Pickup", "8 ft", "10 ft", "12 ft", "14 ft", "17 ft", "20 ft", "22 ft", "24 ft", "32 ft", "40 ft"])}
          ${select("Payload capacity", "payload", ["Under 1 Ton", "1 Ton", "2 Ton", "3 Ton", "5 Ton", "7 Ton", "10 Ton", "16 Ton", "20 Ton", "25 Ton", "30+ Ton"])}
          ${select("Operating area (permit)", "permit", ["National Permit", "State Permit"])}
          ${input("Operating states (for state permit)", "states", 'placeholder="Rajasthan, Gujarat"')}
          ${select("Availability", "availability", ["Available Now", "On Trip", "Under Maintenance"])}
          ${["RC", "Insurance", "Fitness Certificate", "PUC"].map((d) => `<label class="op-field"><span>${d} upload *</span><input type="file" required accept="image/*,.pdf"></label>`).join("")}
          <fieldset class="cargo-pick"><legend>Cargo type supported (Can Carry)</legend>${window.WHEELTRACK_CONFIG.CARGO_TYPES.map((c) => `<label><input type="checkbox" name="cargo" value="${esc(c)}"><span>${esc(c)}</span></label>`).join("")}</fieldset>
        </div><p class="op-error" data-error></p><button class="btn co-small">Add Vehicle</button></form>`);
    }
    return layout("Fleet Management", `${tabs("fleet", items, tab)}${body}`);
  };

  screens.trips = () => {
    const tab = params.get("tab") || "active";
    const groups = { active: byStatus("ontrip"), upcoming: byStatus("awarded", "assigned"), completed: byStatus("delivered"), cancelled: byStatus("cancelled") };
    const items = [["active", "Active Trips"], ["upcoming", "Upcoming"], ["completed", "Completed Trips"], ["cancelled", "Cancelled"]].map(([k, l]) => [k, l, groups[k].length]);
    const rows = (groups[tab] || []).map((l) => [esc(l.id), esc(l.vehicleNo || "—"), esc(l.driver || "—"), esc(driverByName(l.driver).phone || "—"), esc(role === "manufacturer" ? l.carrier || "—" : l.maker), esc(l.from), esc(l.to), esc(l.material), money(l.amount),
      tab === "active" ? go("Track", link("track", `?q=${l.id}`), "ghost") : tab === "upcoming" && role !== "manufacturer" && l.status === "awarded" ? go("Start Assignment", link("assign", `?load=${l.id}`)) : tab === "completed" ? (l.pod ? btn("Invoice", `data-act="invoice" data-id="${l.id}"`, "ghost") : role === "manufacturer" ? badge("POD pending", "yellow") : btn("Upload POD", `data-act="pod" data-id="${l.id}"`)) : statusBadge(l)]);
    return layout("Trip Management", `${tabs("trips", items, tab)}${card(items.find((i) => i[0] === tab)?.[1] || "Trips", table(["Load ID", "Vehicle no.", "Driver", "Contact", role === "manufacturer" ? "Transporter" : "Manufacturer", "Pick up point", "Destination", "Material", "Amount", "Action"], rows, "No trips in this list."))}`);
  };

  screens.messages = () => {
    const tab = params.get("tab") || "Load conversations";
    const keys = Object.keys(db.messages);
    const thread = (db.messages[tab] || [])[0];
    return layout("Messages", `${tabs("messages", keys.map((k) => [k, k]), tab)}${thread ? card(`${esc(thread.with)} <small>${esc(thread.ref)}</small>`, `<div class="op-chat">${thread.items.map(([who, text]) => `<p class="${who}">${esc(text)}</p>`).join("")}</div><form class="op-row" data-form="message" data-id="${esc(tab)}"><input class="op-input" name="text" required placeholder="Type a message" autocomplete="off"><button class="btn co-small">Send</button></form>`) : `<p class="co-empty">No conversations yet.</p>`}`);
  };

  const PERIODS = ["Today", "Weekly", "Monthly", "Quarterly", "Half Yearly", "Yearly", "Financial Year 2026-27", "Custom"];
  function inPeriod(iso) {
    if (ui.period === "Custom") return (!ui.from || iso >= ui.from) && (!ui.to || iso <= ui.to);
    if (ui.period === "Financial Year 2026-27") return iso >= "2026-04-01" && iso <= "2027-03-31";
    const days = { Today: 0, Weekly: 7, Monthly: 30, Quarterly: 91, "Half Yearly": 182, Yearly: 365 }[ui.period];
    const age = (new Date(TODAY) - new Date(iso)) / 86400000;
    return age <= days;
  }
  const periodPicker = () => `${chips("period", PERIODS, ui.period)}${ui.period === "Custom" ? `<div class="op-row"><label class="op-field"><span>From</span><input type="date" data-range="from" value="${esc(ui.from || "")}"></label><label class="op-field"><span>To</span><input type="date" data-range="to" value="${esc(ui.to || "")}"></label></div>` : ""}`;

  screens.analytics = () => {
    const tab = params.get("tab") || "overview";
    const items = role === "manufacturer" ? [["overview", "Overview"], ["money", "Spend & Outstanding"]] : [["overview", "Performance"], ["money", "Revenue & Profit"], ["vehicles", "All Vehicles"], ["drivers", "Drivers"]];
    const trips = byStatus("delivered", "ontrip").filter((l) => inPeriod(l.deliveredOn || l.date));
    let body;
    if (tab === "money") {
      const sum = (fn) => trips.reduce((n, l) => n + fn(l), 0);
      const revenue = sum((l) => l.amount);
      const cost = Math.round(revenue * 0.72);
      body = card(`Totals · ${esc(ui.period)}`, `${periodPicker()}<div class="db-kpis op-kpis">${[
        [role === "manufacturer" ? "Total freight spend" : "Total earning / revenue", money(revenue)],
        [role === "manufacturer" ? "Advance paid" : "Total advance collected", money(sum((l) => l.advance || 0))],
        ["Total outstanding", money(sum(outstanding))],
        ...(role === "manufacturer" ? [] : [["Costs (sample 72%)", money(cost)], ["Total profit", money(revenue - cost)]])
      ].map(([k, v]) => `<div class="db-kpi"><span class="db-kpi-icon">${ICON.rupee}</span><span><small>${k}</small><strong>${v}</strong></span></div>`).join("")}</div>${table(["Vehicle no.", "Load ID", "Emp ID", "Trip starting point", "Destination", "Delivered", role === "manufacturer" ? "Amount" : "Total earning"], trips.map((l) => [esc(l.vehicleNo), esc(l.id), esc(driverByName(l.driver).emp || "—"), esc(l.from), esc(l.to), l.status === "delivered" ? badge("Yes", "green") : badge("No", "yellow"), money(l.amount)]), "No trips in this period.")}`);
    } else if (tab === "vehicles") {
      const f = ui.filter || "All";
      body = card("All vehicles", `${chips("filter", VEHICLE_FILTERS, f)}${vehicleTable(f, true)}`);
    } else if (tab === "drivers") {
      body = card("Driver performance", table(["Name", "Contact", "Trips", "On time", "Status"], db.drivers.map((d, i) => [esc(d.name), esc(d.phone), db.loads.filter((l) => l.driver === d.name).length, `${97 - i * 3}%`, badge({ active: "Active", inactive: "Inactive", leave: "On Leave" }[d.status], d.status === "active" ? "green" : "yellow")])), go("Manage drivers", link("fleet", "?tab=drivers"), "ghost"));
    } else {
      const late = db.loads.filter((l) => mine(l) && l.delayed && l.status === "ontrip");
      body = `<div class="db-grid">
        ${card("On-time delivery", `${pie(97, "Delivered on time")}${table(["Vehicle no.", "Status"], late.map((l) => [esc(l.vehicleNo), badge("Delayed by 3 hr", "red")]), "No delayed vehicle.")}`)}
        ${role === "manufacturer"
          ? card("Shipments", `${pie(82, "Loads that received a suitable bid")}${specs([["Loads posted", db.loads.filter(mine).length], ["Delivered", byStatus("delivered").length], ["In transit", byStatus("ontrip").length], ["Cancelled", byStatus("cancelled").length]])}`)
          : `${card("Fleet utilization", pie(Math.round((db.vehicles.filter((v) => ["active", "delayed", "loading", "unloading", "assigned", "delivered"].includes(v.state)).length / db.vehicles.length) * 100), "Vehicles earning today"))}
             ${card("Fuel utilization", pie(74, "Against planned mileage"))}
             ${card("Empty KM", pie(18, "Distance run without load"))}`}
      </div>`;
    }
    return layout("Analytical Dashboard", `${tabs("analytics", items, tab)}${body}`);
  };

  screens.payments = () => {
    const tab = params.get("tab") || "Paid";
    const all = byStatus("delivered").filter((l) => l.invoice);
    const q = ui.query.toLowerCase();
    const items = ["Paid", "Pending", "Partially Paid", "Overdue"].map((s) => [s, s, all.filter((l) => payState(l) === s).length]);
    const rows = all.filter((l) => payState(l) === tab && inPeriod(l.deliveredOn) && (!q || l.invoice.toLowerCase().includes(q))).map((l) => [esc(l.id), esc(role === "manufacturer" ? l.carrier : l.maker), day(l.deliveredOn), money(l.amount), money(outstanding(l)), esc(l.invoice), `${btn("View / Download", `data-act="invoice" data-id="${l.id}"`, "ghost")}${outstanding(l) ? btn(role === "manufacturer" ? "Pay now" : "Mark paid", `data-act="pay" data-id="${l.id}"`) : ""}`]);
    return layout("Payment &amp; Invoice", `${tabs("payments", items, tab)}${card(`${esc(tab)} invoices`, `${periodPicker()}<form class="op-row" data-form="track"><input class="op-input" name="q" value="${esc(ui.query)}" placeholder="Invoice no."><button class="btn co-small">Find</button></form>${table(["Load ID", role === "manufacturer" ? "Transporter" : "Manufacturer", "Invoice date", "Total amount", "Outstanding", "Invoice no.", "Action"], rows, `No ${esc(tab.toLowerCase())} invoices in this period.`)}`)}`);
  };

  screens.community = () => layout("Community", `
    <p class="subtle">Logistics-focused network for Drivers, Transporters and Manufacturers. Posts are ranked by route/location, verified users and recency.</p>
    <div class="db-grid">${card("Feed", rankedPosts().map(postCard).join("") || "<p>No posts.</p>")}<div class="op-stack">${card("⚠️ Road incident", roadAlert() || "<p class='co-empty'>No incidents.</p>")}${card("Share an update", composer())}</div></div>`);

  screens.more = () => {
    const tab = params.get("tab") || "settings";
    const items = [["settings", "Settings"], ["notifications", "Notifications"], ["invite", "Invite"], ...(role === "driver" ? [["drivers", "My Licence"]] : [])];
    const body = {
      settings: card("Profile", specs([["Name", esc(ME.company)], [ME.idLabel, ME.id], ["Language", "English"], ["Privacy policy", "Accepted"], ["Other policies", "Accepted"]])),
      notifications: card("Notifications", `<ul class="op-alerts">${alerts().map(([tone, who, route, text, url]) => `<li class="op-alert ${tone}"><i></i><span><strong>${esc(who)}</strong> <small>${esc(route)}</small><br>${esc(text)}</span><a href="${url}">View</a></li>`).join("") || "<li>All clear.</li>"}</ul>`),
      invite: card("Invite", `<p>Share your referral code with drivers, transporters and manufacturers.</p>${specs([["Referral code", "WT-REF-7421"], ["Invites joined", "3"]])}${btn("Copy invite link", 'data-act="copy"')}`),
      drivers: card("Driving licence", specs([["Licence status", badge("Verified", "green")], ["Valid upto", "12 Dec 2036"]]))
    }[tab] || "";
    return layout("Settings &amp; Invite", `${tabs("more", items, tab)}${body}`);
  };

  /* ---------- actions ---------- */
  function save() {
    store.write(db);
  }
  function render() {
    app.innerHTML = (screens[page.screen] || screens.home)();
  }
  function commit() {
    save();
    render();
  }
  function placeBid(l, amount, advance, extra = {}) {
    const existing = myBid(l);
    const data = { by: ME.bidder, role: ME.title, amount, advance, rating: 4.5, onTime: 95, status: "pending", ...extra };
    if (existing) Object.assign(existing, data);
    else l.bids.push({ id: `B${Date.now()}`, ...data });
  }
  function award(l, bidId) {
    const chosen = l.bids.find((b) => b.id === bidId);
    l.bids.forEach((b) => { b.status = b === chosen ? "accepted" : "rejected"; });
    Object.assign(l, { status: "awarded", carrier: chosen.by, amount: chosen.amount, advance: chosen.advance === null ? l.advance : chosen.advance });
  }

  const actions = {
    reset() { store.reset(); db = store.read(owner); render(); },
    close() { ui.modal = ""; render(); },
    "clear-filters"() { ui.lf = {}; render(); },
    hide(id) { loadById(id).bids.push({ id: `H${Date.now()}`, by: ME.bidder, role: ME.title, amount: 0, advance: 0, rating: 0, onTime: 0, status: "rejected", hidden: true }); commit(); },
    simulate(id) { const l = loadById(id); award(l, myBid(l).id); save(); window.location.href = link("loads", "?tab=won"); },
    "bid-offered"(id) { const l = loadById(id); placeBid(l, l.amount, l.advance); commit(); },
    "bid-more"(id, n) { const l = loadById(id); placeBid(l, l.amount + Number(n), l.advance, { raised: true }); commit(); },
    accept(id, bidId) { award(loadById(id), bidId); commit(); },
    reject(id, bidId) { loadById(id).bids.find((b) => b.id === bidId).status = "rejected"; commit(); },
    raise(id, n) { const l = loadById(id); l.amount += Number(n); l.raised = true; commit(); },
    advance(id) { loadById(id).assign.advanceDone = true; commit(); },
    start(id) {
      const l = loadById(id);
      Object.assign(l, { status: "ontrip", vehicleNo: l.assign.vehicleNo, driver: l.assign.driver, progress: 5 });
      const v = db.vehicles.find((x) => x.no === l.vehicleNo);
      if (v) Object.assign(v, { state: "active", maker: l.maker, gps: l.from });
      save();
      window.location.href = link("track", `?q=${l.id}`);
    },
    deliver(id) {
      const l = loadById(id);
      Object.assign(l, { status: "delivered", progress: 100, delayed: false, deliveredOn: TODAY, pod: false, paid: (l.assign && l.assign.advanceDone ? l.advance : 0) || 0, due: "2026-12-30" });
      const v = db.vehicles.find((x) => x.no === l.vehicleNo);
      if (v) Object.assign(v, { state: "delivered", gps: l.to });
      commit();
    },
    pod(id) { const l = loadById(id); l.pod = true; l.invoice = l.invoice || `INV-2026-${String(150 + db.loads.filter((x) => x.invoice).length)}`; commit(); },
    pay(id) { const l = loadById(id); l.paid = l.amount; commit(); },
    invoice(id) {
      const l = loadById(id);
      ui.modal = `<h2>Invoice ${esc(l.invoice)}</h2>${specs([["Load ID", esc(l.id)], ["Invoice date", day(l.deliveredOn)], ["Manufacturer", esc(l.maker)], ["Transporter / Driver", esc(l.carrier)], ["Route", `${esc(l.from)} → ${esc(l.to)}`], ["Vehicle", esc(l.vehicleNo)], ["Total amount", money(l.amount)], ["Paid", money(l.paid || 0)], ["Outstanding", money(outstanding(l))], ["Status", badge(payState(l), payTone[payState(l)])]])}<p><button type="button" class="btn co-small" data-act="print">Print / Save PDF</button> <button type="button" class="btn co-small ghost" data-act="close">Done</button></p>`;
      render();
    },
    print() { window.print(); },
    gps(no) {
      const v = db.vehicles.find((x) => x.no === no) || { no, gps: "Unknown", state: "active" };
      ui.modal = `<h2>${esc(v.no)}</h2>${specs([["Last location", esc(v.gps)], ["Vehicle status", esc(stateName(v))], ["GPS", v.offline ? badge("Offline", "red") : badge("Sample location", "yellow")], ["Updated", "Just now"]])}`;
      render();
    },
    "driver-status"(emp) {
      const d = db.drivers.find((x) => x.emp === emp);
      const l = db.loads.find((x) => x.driver === d.name && x.status === "ontrip");
      ui.modal = `<h2>${esc(d.name)}</h2>${specs([["Duty status", esc(d.duty)], ["Current trip", l ? esc(`${l.id} · ${l.from} → ${l.to}`) : "None"], ["Licence", d.licence ? "Verified" : "Not verified"], ["Contact", esc(d.phone)]])}`;
      render();
    },
    "req-accept"(i) { const r = db.requests.splice(Number(i), 1)[0]; addDriver(r); commit(); },
    "req-reject"(i) { db.requests.splice(Number(i), 1); commit(); },
    fetch(_, __, button) {
      const form = button.closest("form");
      Object.assign(form.elements.type, { value: "HCV" });
      form.elements.body.value = "Open Body";
      form.elements.length.value = "24 ft";
      form.elements.payload.value = "20 Ton";
      button.textContent = "Sample details filled";
    },
    like(i) { db.posts[i].likes += 1; commit(); },
    comments(i) {
      ui.modal = `<h2>Comments</h2>${db.posts[i].comments.map((c) => `<p class="op-comment">${esc(c)}</p>`).join("") || "<p>No comments yet.</p>"}<form class="op-row" data-form="comment" data-id="${i}"><input class="op-input" name="text" required placeholder="Write a comment"><button class="btn co-small">Add</button></form>`;
      render();
    },
    share() { ui.modal = "<h2>Share</h2><p>Sharing will be connected with the backend. In the mockup nothing is sent.</p>"; render(); },
    report(i) {
      ui.modal = `<h2>Report post</h2><p>Reported posts go to admin review. The admin can remove the post or block the user.</p><button type="button" class="btn co-small" data-act="report-confirm" data-id="${esc(i)}">Report &amp; hide</button>`;
      render();
    },
    "report-confirm"(i) { db.posts.splice(Number(i), 1); ui.modal = ""; commit(); },
    copy() { if (navigator.clipboard) navigator.clipboard.writeText("https://wheeltrack.example/invite/WT-REF-7421"); ui.modal = "<h2>Invite link copied</h2>"; render(); }
  };

  function addDriver(d) {
    db.drivers.push({ name: d.name, phone: d.phone, city: d.city, preferred: d.preferred, emp: `EMP${String(db.drivers.length + 1).padStart(5, "0")}`, status: "active", duty: "Rest", licence: d.licence !== false });
  }

  const forms = {
    "post-truck"(data) { db.available.unshift({ ...data, by: ME.company }); commit(); },
    search(data) { window.location.href = link(role === "manufacturer" ? "trips" : "track", role === "manufacturer" ? "" : `?q=${encodeURIComponent(data.q)}`); },
    track(data) { ui.query = data.q.trim(); params.delete("q"); render(); },
    bid(data, id) { placeBid(loadById(id), Number(data.amount), data.advance === "" ? null : Number(data.advance)); commit(); },
    "assign-vehicle"(data, id) {
      const wanted = data.vehicle.trim().toLowerCase();
      const v = role === "driver" ? (wanted === owner.vehicle.toLowerCase() ? { no: owner.vehicle } : null) : db.vehicles.find((x) => x.no.toLowerCase() === wanted && ["idle", "delivered"].includes(x.state));
      if (!v) { window.alert("Pick a free vehicle from the list."); return; }
      loadById(id).assign = { vehicleNo: v.no };
      commit();
    },
    "assign-driver"(data, id) { loadById(id).assign.driver = data.driver; commit(); },
    "assign-consent"(_, id) { loadById(id).assign.consent = true; commit(); },
    "assign-otp"(data, id) {
      if (data.otp !== "123456") { window.alert("Wrong OTP. Use 123456 in the mockup."); return; }
      loadById(id).assign.otp = true;
      commit();
    },
    "assign-eway"(data, id) { loadById(id).assign.eway = data.eway.trim(); commit(); },
    "create-load"(data, _, form) {
      const error = form.querySelector("[data-error]");
      if (data.from === data.to) { error.textContent = "Pickup and drop city must be different."; return; }
      if (data.eta < data.date) { error.textContent = "Delivery date cannot be before pickup date."; return; }
      if (Number(data.advance || 0) > Number(data.amount)) { error.textContent = "Advance cannot be more than the amount."; return; }
      const next = Math.max(...db.loads.map((l) => Number(l.id.slice(2)))) + 1;
      const id = `WT${next}`;
      db.loads.unshift({ id, maker: ME.company, from: data.from, to: data.to, date: data.date, eta: data.eta, type: data.type, material: data.material.trim(), payload: Number(data.payload), vehicle: data.vehicle, body: data.body, amount: Number(data.amount), advance: data.advance === "" ? null : Number(data.advance), status: "open", bids: [], postedAt: new Date().toLocaleString("en-GB") });
      save();
      window.location.href = link("load", `?load=${id}`);
    },
    "add-driver"(data) { addDriver(data); commit(); },
    "add-vehicle"(data, _, form) {
      const cargo = new FormData(form).getAll("cargo");
      if (!cargo.length) { form.querySelector("[data-error]").textContent = "Select at least one cargo type."; return; }
      const no = data.no.toUpperCase();
      if (db.vehicles.some((v) => v.no === no)) { window.alert("This vehicle is already added."); return; }
      db.vehicles.push({ no, type: data.type, body: data.body, length: data.length, payload: data.payload, cargo: cargo.join(", "), maker: "—", gps: "Not reported yet", state: { "Available Now": "idle", "On Trip": "active", "Under Maintenance": "inactive" }[data.availability] });
      commit();
    },
    message(data, tab) { db.messages[tab][0].items.push(["me", data.text]); commit(); },
    post(data, _, form) {
      const file = form.elements.media.files[0];
      db.posts.unshift({ type: data.type, incident: data.type === "Road Update" ? data.incident : "", user: ME.company, role: ME.title.split(" ")[0], verified: true, ago: "just now", place: data.place.trim(), text: data.text.trim(), media: file ? file.name : "", likes: 0, comments: [] });
      commit();
    },
    comment(data, i) { db.posts[i].comments.push(data.text); save(); actions.comments(i); }
  };

  document.addEventListener("click", (event) => {
    const chip = event.target.closest("[data-set]");
    if (chip) { ui[chip.dataset.set] = chip.dataset.value; render(); return; }
    const el = event.target.closest("[data-act]");
    if (el && actions[el.dataset.act]) actions[el.dataset.act](el.dataset.id, el.dataset.value, el);
  });
  document.addEventListener("submit", (event) => {
    const form = event.target.closest("[data-form]");
    if (!form || !forms[form.dataset.form]) return;
    event.preventDefault();
    forms[form.dataset.form](Object.fromEntries(new FormData(form)), form.dataset.id, form);
  });
  document.addEventListener("change", (event) => {
    const t = event.target;
    if (t.matches("[data-role-switch]")) window.location.href = t.value === "driver" ? href("driver/owner/dashboard.php") : link("home", "", t.value);
    if (t.matches("[data-sort]")) { ui.sort = t.value; render(); }
    if (t.matches("[data-lf]")) { ui.lf[t.dataset.lf] = t.value; render(); }
    if (t.matches("[data-range]")) { ui[t.dataset.range] = t.value; render(); }
    if (t.matches("[data-city]")) {
      const f = t.form.elements;
      const d = distance(f.from.value, f.to.value);
      t.form.querySelector("[data-distance]").value = d ? `${d.toLocaleString("en-IN")} km (approx.)` : "";
    }
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && ui.modal) actions.close();
  });

  render();
  if (params.get("compose")) document.querySelector('[data-form="post"] textarea')?.focus();
})();
