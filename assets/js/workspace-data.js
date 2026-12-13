/*
 * Sample data for the post-login workspace mockup (screens from "Initial structure.xlsx").
 * No database: everything lives in this file and in the browser's localStorage.
 */
(function () {
  const KEY = "wheeltrack-workspace-v2";

  const load = (id, maker, from, to, date, eta, type, material, payload, vehicle, body, advance, amount, extra = {}) =>
    ({ id, maker, from, to, date, eta, type, material, payload, vehicle, body, advance, amount, status: "open", bids: [], postedAt: "10:15 AM, 12/12/2026", ...extra });
  const bid = (id, by, role, amount, advance, rating, onTime) => ({ id, by, role, amount, advance, rating, onTime, status: "pending" });

  // The owner driver's own trips use the name and vehicle from their registration.
  function ownerLoads({ name, vehicle }) {
    const own = { carrier: name, driver: name, vehicleNo: vehicle };
    return [
      load("WT10260", "XYZ Pvt Ltd", "Pune", "Surat", "2026-12-12", "2026-12-14", "FTL", "Industrial Goods", 16, "Container Truck", "Container", 9000, 28000, { ...own, status: "ontrip", progress: 35 }),
      load("WT10262", "XYZ Pvt Ltd", "Surat", "Indore", "2026-12-15", "2026-12-16", "FTL", "Furniture", 10, "Container Truck", "Container", 5000, 18000, { carrier: name, status: "awarded", bids: [{ ...bid("B9", name, "Driver", 18000, 5000, 4.5, 95), status: "accepted" }] }),
      load("WT10150", "XYZ Pvt Ltd", "Nagpur", "Pune", "2026-12-02", "2026-12-03", "FTL", "Agriculture", 14, "Container Truck", "Container", 6000, 22000, { ...own, status: "delivered", progress: 100, deliveredOn: "2026-12-03", pod: true, invoice: "INV-2026-0138", paid: 22000 }),
      load("WT10141", "XYZ Pvt Ltd", "Mumbai", "Pune", "2026-11-25", "2026-11-25", "PTL", "Electronics", 7, "Container Truck", "Container", 3000, 9500, { ...own, status: "delivered", progress: 100, deliveredOn: "2026-11-25", pod: true, invoice: "INV-2026-0127", paid: 3000, due: "2026-12-28" })
    ];
  }

  function seed(owner) {
    return {
      loads: [
        load("WT10240", "ABC Pvt Limited", "Lucknow", "Guwahati", "2026-12-15", "2026-12-19", "FTL", "Seeds", 30, "Trailer", "Open Body", 10000, 35000, {
          bids: [
            bid("B1", "Ashok", "Driver", 40000, 10000, 4.6, 94),
            bid("B2", "Raj Cargo", "Transporter", 35000, 20000, 4.2, 91),
            bid("B3", "Suraj Transports", "Transporter", 35000, null, 4.8, 97)
          ]
        }),
        load("WT10252", "ABC Pvt Limited", "Jaipur", "Mumbai", "2026-12-16", "2026-12-18", "PTL", "FMCG", 5, "LCV", "Closed Body", 5000, 20000),
        load("WT10255", "XYZ Pvt Ltd", "Mumbai", "Delhi", "2026-12-14", "2026-12-17", "FTL", "Machinery", 30, "Trailer", "Flatbed", 12000, 45000),
        load("WT10256", "XYZ Pvt Ltd", "Gurugram", "Ludhiana", "2026-12-14", "2026-12-15", "PTL", "Electronics", 5, "LCV", "Container", 6000, 20000),
        load("WT10231", "ABC Pvt Limited", "Jaipur", "Delhi", "2026-12-12", "2026-12-12", "FTL", "Electronics", 16, "Container Truck", "Container", 15000, 42000,
          { status: "ontrip", carrier: "ABC Transport", vehicleNo: "RJ14XX1234", driver: "Rahul Sharma", progress: 60, delayed: true }),
        load("WT10234", "ABC Pvt Limited", "Delhi", "Mumbai", "2026-12-11", "2026-12-14", "FTL", "Furniture", 16, "Container Truck", "Closed Body", 20000, 58000,
          { status: "ontrip", carrier: "ABC Transport", vehicleNo: "DL01AB2345", driver: "Imran Khan", progress: 45 }),
        load("WT10210", "ABC Pvt Limited", "Ahmedabad", "Pune", "2026-12-05", "2026-12-07", "FTL", "General Cargo", 20, "HCV", "Open Body", 10000, 36000,
          { status: "delivered", carrier: "ABC Transport", vehicleNo: "HR369333", driver: "Suresh Yadav", progress: 100, deliveredOn: "2026-12-07", pod: true, invoice: "INV-2026-0141", paid: 36000 }),
        load("WT10198", "XYZ Pvt Ltd", "Delhi", "Lucknow", "2026-11-28", "2026-11-29", "FTL", "Liquids", 20, "Tanker", "Tanker", 8000, 31000,
          { status: "delivered", carrier: "ABC Transport", vehicleNo: "UP32CD4455", driver: "Imran Khan", progress: 100, deliveredOn: "2026-11-29", pod: true, invoice: "INV-2026-0132", paid: 8000, due: "2026-12-30" }),
        load("WT10185", "ABC Pvt Limited", "Pune", "Bengaluru", "2026-11-10", "2026-11-12", "PTL", "Agriculture", 7, "LCV", "Open Body", 0, 24000,
          { status: "delivered", carrier: "ABC Transport", vehicleNo: "MH12EF7788", driver: "Ajay Patil", progress: 100, deliveredOn: "2026-11-12", pod: true, invoice: "INV-2026-0119", paid: 0, due: "2026-11-30" }),
        load("WT10170", "ABC Pvt Limited", "Surat", "Indore", "2026-11-04", "2026-11-05", "FTL", "Industrial Goods", 10, "LCV", "Closed Body", 4000, 19000, { status: "cancelled", carrier: "ABC Transport", driver: "—", vehicleNo: "—" }),
        ...ownerLoads(owner)
      ],
      vehicles: [
        { no: "RJ14XX1234", type: "Container Truck", body: "Container", length: "20 ft", payload: "16 Ton", state: "delayed", maker: "ABC Pvt Limited", gps: "Near Shahpura, NH48" },
        { no: "DL01AB2345", type: "Container Truck", body: "Closed Body", length: "22 ft", payload: "16 Ton", state: "active", maker: "ABC Pvt Limited", gps: "Vadodara bypass" },
        { no: "HR369333", type: "HCV", body: "Open Body", length: "24 ft", payload: "20 Ton", state: "delivered", maker: "ABC Pvt Limited", gps: "Pune yard" },
        { no: "UP32CD4455", type: "Tanker", body: "Tanker", length: "22 ft", payload: "20 Ton", state: "unloading", maker: "XYZ Pvt Ltd", gps: "Lucknow depot" },
        { no: "MH12EF7788", type: "LCV", body: "Open Body", length: "14 ft", payload: "7 Ton", state: "idle", maker: "—", gps: "Pune yard" },
        { no: "GJ05GH1122", type: "Pickup", body: "Closed Body", length: "8 ft", payload: "1 Ton", state: "inactive", maker: "—", gps: "Surat" },
        { no: "PB10JK9090", type: "Trailer", body: "Flatbed", length: "40 ft", payload: "30+ Ton", state: "breakdown", maker: "XYZ Pvt Ltd", gps: "Ambala highway" },
        { no: "RJ19LM3344", type: "HCV", body: "Open Body", length: "24 ft", payload: "25 Ton", state: "loading", maker: "ABC Pvt Limited", gps: "Jodhpur factory" },
        { no: "KA01NP5566", type: "Refrigerated Truck", body: "Refrigerated", length: "17 ft", payload: "10 Ton", state: "holding", maker: "XYZ Pvt Ltd", gps: "Offline since 08:10 AM", offline: true }
      ],
      drivers: [
        { name: "Rahul Sharma", phone: "9812345601", emp: "EMP00001", city: "Jaipur", preferred: "North India", status: "active", duty: "Break", licence: true },
        { name: "Imran Khan", phone: "9812345602", emp: "EMP00002", city: "Delhi", preferred: "Delhi - Mumbai", status: "active", duty: "Active", licence: true },
        { name: "Suresh Yadav", phone: "9812345603", emp: "EMP00003", city: "Lucknow", preferred: "West India", status: "active", duty: "Rest", licence: true },
        { name: "Ajay Patil", phone: "9812345604", emp: "EMP00004", city: "Pune", preferred: "Maharashtra", status: "active", duty: "Rest", licence: true },
        { name: "Manoj Verma", phone: "1234567890", emp: "EMP00005", city: "Haryana", preferred: "Haryana - Lucknow", status: "inactive", duty: "Shut Down", licence: true },
        { name: "Deepak Singh", phone: "9812345606", emp: "EMP00006", city: "Kanpur", preferred: "East India", status: "leave", duty: "Shut Down", licence: true }
      ],
      requests: [
        { name: "Vikram Meena", phone: "9876500011", city: "Ajmer", preferred: "Rajasthan", licence: true },
        { name: "Sunil Pal", phone: "9876500022", city: "Agra", preferred: "UP - Delhi", licence: false }
      ],
      available: [{ vehicle: "GJ05GH1122", by: "Suraj Transports", from: "Surat", to: "Mumbai", date: "2026-12-13" }],
      posts: [
        { type: "Road Update", incident: "Accident", user: "Rajesh Kumar", role: "Driver", verified: true, ago: "12 min ago", place: "NH48 · Jaipur", text: "Accident reported ahead. Traffic is moving very slowly.", likes: 14, comments: ["Which side of the road?", "Towards Delhi.", "Thanks, taking the bypass.", "Police have reached."] },
        { type: "Logistics Update", user: "Raj Cargo", role: "Transporter", verified: true, ago: "1 hr ago", place: "Bhiwandi · Mumbai", text: "Loading bays are running about 2 hours late today.", likes: 6, comments: [] },
        { type: "Announcement", user: "ABC Pvt Limited", role: "Manufacturer", verified: true, ago: "3 hr ago", place: "Lucknow", text: "New gate timings at our plant: 8 AM to 8 PM.", likes: 9, comments: [] },
        { type: "Road Update", incident: "Weather", user: "Imran Khan", role: "Driver", verified: true, ago: "5 hr ago", place: "Ambala highway", text: "Dense fog since early morning. Drive slow.", likes: 21, comments: [] }
      ],
      messages: {
        "Load conversations": [{ with: "ABC Pvt Limited", ref: "Load WT10240", items: [["them", "Is a 30 ton trailer available on 15 Dec?"], ["me", "Yes, we can place it by 9 AM."]] }],
        "Trip conversations": [{ with: "Plant dispatch", ref: "Trip WT10231", items: [["them", "Please share the revised ETA."], ["me", "Revised ETA is 8:30 PM."]] }],
        "Driver conversations": [{ with: "Imran Khan", ref: "DL01AB2345", items: [["them", "Stopped for food near Vadodara."], ["me", "Ok. Update once you start."]] }]
      }
    };
  }

  function read(owner) {
    try {
      const saved = JSON.parse(localStorage.getItem(KEY) || "null");
      if (saved && saved.loads) return saved;
    } catch { /* fall back to fresh sample data */ }
    return seed(owner);
  }

  window.WheeltrackWorkspaceData = {
    read,
    write: (data) => localStorage.setItem(KEY, JSON.stringify(data)),
    reset: () => localStorage.removeItem(KEY)
  };
})();
