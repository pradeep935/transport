// Hindi by replacing interface text on the page, the same way the mockup did it.
// User data (names, numbers, addresses, IDs) is never an exact dictionary key, so it stays as typed.
import mockup from './mockup';
import app from './app';
import masters from './masters';

const HI = { ...masters, ...mockup, ...app };

const PATTERNS = [
  [/^Edit (.+)$/, (m) => `${translate(m[1])} संपादित करें`],
  [/^Draft saved$/, () => "ड्राफ़्ट सहेजा गया"],
  [/^(Verification|Version) history \((\d+)\)$/, (m) => `${m[1] === "Version" ? "संस्करण" : "सत्यापन"} इतिहास (${m[2]})`],
  [/^Checklist for (.+)$/, (m) => `${translate(m[1])} के लिए चेकलिस्ट`],
  [/^Rules for (.+)$/, (m) => `${translate(m[1])} के लिए नियम`],
  [/^Identity of (.+)$/, (m) => `${m[1]} की पहचान`],
  [/^For (.+)$/, (m) => `${m[1]} के लिए`],
  [/^(PAN|GSTIN|CIN|LLPIN) (Verification|Number)$/, (m) => `${m[1]} ${m[2] === "Verification" ? "सत्यापन" : "नंबर"}`],
  [/^Upload the (.+)\.$/, (m) => `${translate(m[1])} अपलोड करें।`],
  [/^Upload a new (.+)\. The previous file was rejected\.$/, (m) => `नया ${translate(m[1])} अपलोड करें। पिछली फ़ाइल अस्वीकृत हुई थी।`],
  [/^Enter the validity date for the (.+)\.$/, (m) => `${translate(m[1])} की वैधता तिथि दर्ज करें।`],
  [/^The (.+) has expired\. Upload a valid document\.$/, (m) => `${translate(m[1])} समाप्त हो चुका है। मान्य दस्तावेज़ अपलोड करें।`],
  [/^Enter the (PAN|GSTIN|CIN|LLPIN)\.$/, (m) => `${m[1]} दर्ज करें।`],
  [/^Verify the (PAN|GSTIN|CIN|LLPIN) or submit it for manual review\.$/, (m) => `${m[1]} सत्यापित करें या मैनुअल समीक्षा के लिए जमा करें।`],
  [/^Verify the (PAN|GSTIN|CIN|LLPIN), submit it for manual review, or clear the field\.$/, (m) => `${m[1]} सत्यापित करें, मैनुअल समीक्षा के लिए जमा करें, या फ़ील्ड खाली करें।`],
  [/^Complete the details for (.+) or remove them\.$/, (m) => `${translate(m[1])} का विवरण पूरा करें या उन्हें हटाएँ।`],
  [/^Complete these sections first: (.+)\.$/, (m) => `पहले ये अनुभाग पूरे करें: ${m[1].split(", ").map((x) => translate(x)).join(", ")}।`],
  [/^Complete (.+) first\.$/, (m) => `पहले ${translate(m[1])} पूरा करें।`],
  [/^(.+) is not verified\.$/, (m) => `${translate(m[1])} सत्यापित नहीं है।`],
  [/^(.+) has expired\.$/, (m) => `${translate(m[1])} समाप्त हो चुका है।`],
  [/^Enter the number of (vehicles|locations) as a whole number\.$/, (m) => `${m[1] === "vehicles" ? "वाहनों" : "स्थानों"} की संख्या पूर्ण संख्या में दर्ज करें।`],
  [/^PAN type is (.+), expected (.+)$/, (m) => `PAN प्रकार ${translate(m[1])} है, अपेक्षित ${translate(m[2])}`],
  [/^(Insurance|PUC|Fitness \/ Permit) Details$/, (m) => `${translate(m[1])} विवरण`],
  [/^Maximum (\d+) MB per file\.$/, (m) => `प्रति फ़ाइल अधिकतम ${m[1]} MB।`],
  [/^Files are checked for type and size here and again by Wheeltrack's servers before review\. Maximum (\d+) MB per file\.$/, (m) => `फ़ाइलों के प्रकार और आकार की जाँच यहाँ और समीक्षा से पहले Wheeltrack के सर्वर पर फिर से होती है। प्रति फ़ाइल अधिकतम ${m[1]} MB।`],
  [/^The file is larger than (\d+) MB\.$/, (m) => `फ़ाइल ${m[1]} MB से बड़ी है।`],
  [/^Deactivate access for (.+)\?$/, (m) => `${m[1]} का एक्सेस निष्क्रिय करें?`],
  [/^Step (\d+) of (\d+)$/, (m) => `चरण ${m[1]} / ${m[2]}`],
  [/^Step (\d+) \/ (\d+)$/, (m) => `चरण ${m[1]} / ${m[2]}`],
  [/^Go to (.+)$/, (m) => `${translate(m[1])} पर जाएँ`],
  [/^Welcome, (.+)$/, (m) => `स्वागत है, ${m[1]}`],
  [/^(\d+(?:\.\d+)?) tons$/, (m) => `${m[1]} टन`],
  [/^Use demo OTP (\d+) to verify (.+)\.$/, (m) => `${translateData(m[2])} सत्यापित करने के लिए डेमो OTP ${m[1]} का उपयोग करें।`],
  [/^Use demo OTP (\d+)\.$/, (m) => `डेमो OTP ${m[1]} का उपयोग करें।`],
  [/^Resend OTP in (\d+:\d{2})$/, (m) => `${m[1]} में OTP दोबारा भेजें`],
  [/^promised by (.+)$/, (m) => `${m[1]} तक पहुँचना था`],
  [/^Valid upto (.+), renew soon$/, (m) => `${m[1]} तक मान्य, जल्द नवीनीकरण करें`],
  [/^⚠️ (.+)$/, (m) => `⚠️ ${translate(m[1])}`],
  [/^👍 Useful (\d+)$/, (m) => `👍 उपयोगी ${m[1]}`],
  [/^💬 (\d+) Comments$/, (m) => `💬 ${m[1]} टिप्पणियाँ`],
  [/^(\d+) (minute|hour|day)s? ago$/, (m) => `${m[1]} ${{ minute: "मिनट", hour: "घंटे", day: "दिन" }[m[2]]} पहले`]
];

function translateData(text) {
  return text.replace(/your mobile number|your email/g, (match) => HI[match] || match);
}

function translate(text) {
  if (!text) return text;
  const trimmed = text.trim();
  if (!trimmed) return text;
  const lead = text.slice(0, text.indexOf(trimmed));
  const tail = text.slice(text.indexOf(trimmed) + trimmed.length);
  let out = null;
  if (Object.prototype.hasOwnProperty.call(HI, trimmed)) out = HI[trimmed];
  else if (/ \*$/.test(trimmed) && HI[trimmed.slice(0, -2)]) out = `${HI[trimmed.slice(0, -2)]} *`;
  else if (trimmed.includes(" · ")) out = trimmed.split(" · ").map((part) => translate(part)).join(" · ");
  else {
    for (const [pattern, fn] of PATTERNS) {
      const match = trimmed.match(pattern);
      if (match) { out = fn(match); break; }
    }
  }
  return out === null ? text : lead + out + tail;
}

const ATTRS = ["placeholder", "aria-label", "title"];
const SKIP = "script, style, textarea, input, [data-no-translate]";

function translateAttributes(el) {
  ATTRS.forEach((attr) => {
    const value = el.getAttribute(attr);
    if (value) {
      const next = translate(value);
      if (next !== value) el.setAttribute(attr, next);
    }
  });
}

function translateTree(root) {
  if (!root) return;
  const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
  const nodes = [];
  let node;
  while ((node = walker.nextNode())) nodes.push(node);
  nodes.forEach((textNode) => {
    const parent = textNode.parentElement;
    if (!parent || parent.closest(SKIP)) return;
    const next = translate(textNode.nodeValue);
    if (next !== textNode.nodeValue) textNode.nodeValue = next;
  });
  if (root.nodeType === 1) [root, ...root.querySelectorAll("*")].forEach(translateAttributes);
}


const KEY = 'wheeltrack.language';

export const chosenLanguage = () => localStorage.getItem(KEY) ?? accountLanguage;

let accountLanguage = 'en';

/** The page is reloaded so that English comes back exactly as written. */
export function chooseLanguage(language) {
    localStorage.setItem(KEY, language);
    window.location.reload();
}

export function startTranslation(language) {
    accountLanguage = language ?? 'en';
    if (chosenLanguage() !== 'hi') return;
    document.documentElement.lang = 'hi';
    new MutationObserver((mutations) => mutations.forEach((m) => {
        if (m.type === 'characterData') {
            const parent = m.target.parentElement;
            const next = parent && !parent.closest(SKIP) ? translate(m.target.nodeValue) : m.target.nodeValue;
            if (next !== m.target.nodeValue) m.target.nodeValue = next;
        } else if (m.type === 'attributes') {
            translateAttributes(m.target);
        } else {
            m.addedNodes.forEach((n) => {
                if (n.nodeType === 1) translateTree(n);
                else if (n.nodeType === 3 && n.parentElement) translateTree(n.parentElement);
            });
        }
    })).observe(document.body, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ATTRS });
    translateTree(document.body);
    const nativeConfirm = window.confirm.bind(window);
    window.confirm = (message) => nativeConfirm(translate(String(message)));
}
