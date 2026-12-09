/* Love Brain — Luminary chassis, Soft Uncanny skin. Local-state prototype. */
(function () {
  const VERSION = "0.3.2";
  const STORAGE = "keep.v1";
  const PREVIEW_USER_KEY = "keep.previewUser.v1";
  const MASTER_ADMIN_EMAIL = "martinsham8888@msn.com";
  const BOOKS = Array.isArray(window.BOOKS) ? window.BOOKS : [];

  function detectPhoneLang() {
    const primary = (navigator.languages && navigator.languages.length ? navigator.languages[0] : (navigator.language || "")).trim();
    const isZh = /^zh/i.test(primary);
    const isSc = /^zh[-_](cn|sg|hans)/i.test(primary);
    return { isZh, script: isSc ? "sc" : "tc", splashLang: isZh ? "tc" : "en" };
  }
  const PHONE_LANG = detectPhoneLang();
  const ICONS = {
    read: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5h7.5A3.5 3.5 0 0 1 15 9v10.5H7.5A3.5 3.5 0 0 0 4 16V5.5z"/><path d="M20 5.5h-7.5A3.5 3.5 0 0 0 9 9v10.5h7.5A3.5 3.5 0 0 1 20 16V5.5z"/></svg>',
    library: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4.5h9.2a2.3 2.3 0 0 1 2.3 2.3V20l-5.4-2.4L6.7 20V6.8A2.3 2.3 0 0 1 9 4.5"/></svg>',
    calendar: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="6" width="16" height="14" rx="1.2"/><path d="M4 10h16M8 4v4M16 4v4"/></svg>',
    you: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="9" r="3.1"/><path d="M6.2 19c1.4-2.6 3.4-3.9 5.8-3.9s4.4 1.3 5.8 3.9"/></svg>',
    fav: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.4S4.8 15.2 4.8 9.7A4.35 4.35 0 0 1 9.2 5.4c1.5 0 2.7.8 2.8 2 .2-1.2 1.4-2 2.8-2a4.35 4.35 0 0 1 4.4 4.3c0 5.5-7.2 10.7-7.2 10.7z"/></svg>',
    services: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M15.4 8.6l-2.1 5.1-5.1 2.1 2.1-5.1 5.1-2.1z"/></svg>'
  };

  /* Chrome is English-only. Chinese is editorial (titles, quotes, body, resonance). */
  const UI = {
    read: "Read",
    library: "Library",
    favourites: "Favourites",
    services: "Services",
    calendar: "Calendar",
    you: "You",
    coreThesis: "Core thesis",
    chapter: "02 Chapter summary",
    extra: "Extra reading",
    extraOpen: "Show extras",
    extraClose: "Collapse extras",
    east: "03 Eastern resonance",
    practice: "04 Behavior practice",
    today: "Today",
    logged: "Logged",
    pro: "Premium",
    journalPh: "A private line. It stays on this device.",
    searchPh: "Search title, author, Chinese",
    all: "All",
    weekly: "Weekly review",
    booksRead: "Books read",
    practices: "Practices applied",
    export: "Export markdown",
    bilingual: "Language",
    bilingualOn: "EN + Chinese",
    bilingualOff: "English",
    script: "Script",
    membership: "Membership",
    free: "Free user",
    proMem: "Premium member",
    upgradePro: "Upgrade to Premium",
    managePro: "Manage",
    account: "Account",
    logout: "Log out",
    disclaimer: "This is a reading sanctuary, not therapy. Nothing here is a diagnosis, a couple’s program, or a substitute for care.",
    gate: "This book sits in the Premium library. Every daily read you open stays free forever — or upgrade to Premium for all 250 volumes.",
    goYou: "Open profile",
    emptyDay: "Nothing logged.",
    weeklyEmpty: "Nothing logged this week yet.",
    noBooks: "No books found",
    allHint: "Today’s read and four more from the shelf.",
    volumes: "volumes",
    emptyShelf: "The shelf is empty.",
    noSaved: "No saved books yet.",
    save: "Save",
    saved: "Saved",
    weeklyNotePh: "Optional weekly note — private.",
    canon: "Shelf",
    month: "Month",
    dateLog: "Selected date log",
    openBook: "Open book",
    statusPractice: "Status: practice completed",
    statusRead: "Status: read",
    statusNoted: "Status: noted",
    readUnit: "Read",
    appliedUnit: "Applied"
  };

  const AUTH = {
    ready: false,
    user: null,
    mode: "signup",
    step: "form",
    splashLang: PHONE_LANG.splashLang,
    nameInput: "",
    emailInput: "",
    busy: false,
    error: "",
    devMagicLink: "",
    banner: "",
    bannerError: false,
    checkoutBusy: false,
    checkoutBusyPlan: "",
    checkoutError: "",
    portalBusy: false,
    pwOpen: false,
    pwBusy: false,
    pwMsg: "",
    pwMsgError: false,
    promoOpen: false,
    promoBusy: false,
    promoMsg: "",
    promoMsgError: false,
    bookings: [],
    bookingsLoaded: false,
    bookingBusy: false,
    bookingMsg: "",
    bookingMsgError: false,
    pushSubscribed: false,
    pushBusy: false,
    pushMsg: "",
    audioPlaying: false,
    audioPaused: false,
    audioRate: 1,
    audioLang: "en",
    audioBookId: "",
    localFallback: false
  };

  const SPLASH_I18N = {
    en: {
      brand: "Love Brain",
      verifying: "Signing you in…",
      opening: "Opening your reading sanctuary…",
      inboxKicker: "Check your inbox",
      inboxSub: "We sent a one-tap sign-in link to",
      inboxTail: "Open it on this device to enter Love Brain.",
      devNote: "Local preview mode — email delivery is paused here. Tap below to open your sign-in link directly:",
      devBtn: "Open Sign-In Link",
      diffEmail: "Use a different email",
      signupKicker: "Free account",
      loginKicker: "Welcome back",
      signupSub: "One relationship book a day — every book you read stays free forever.",
      loginSub: "Log in with your email and password.",
      namePh: "Your first name",
      emailPh: "Your email address",
      passPh: "Password",
      passPhNew: "Create a password (8+ characters)",
      sending: "Please wait…",
      signupCta: "Sign up for a free account",
      loginCta: "Log in",
      toLogin: "Already have an account? Log in",
      toSignup: "New here? Sign up for a free account",
      errName: "Please enter your first name.",
      errEmail: "Please enter a valid email address.",
      errPass: "Your password must be at least 8 characters.",
      errPassEmpty: "Please enter your password."
    },
    tc: {
      brand: "戀愛腦",
      verifying: "正在為你登入…",
      opening: "正在開啟你的閱讀空間…",
      inboxKicker: "請查收電郵",
      inboxSub: "我們已將一鍵登入連結寄至",
      inboxTail: "請在此裝置上點擊連結，即可進入戀愛腦。",
      devNote: "本地預覽模式 — 此處未連接電郵伺服器，點擊下方即可直接開啟登入連結：",
      devBtn: "開啟登入連結",
      diffEmail: "使用其他電郵地址",
      signupKicker: "免費帳戶",
      loginKicker: "歡迎回來",
      signupSub: "每天一本親密關係好書 — 讀過的每日免費書將永久保留。",
      loginSub: "使用電郵地址及密碼登入。",
      namePh: "你的名字",
      emailPh: "你的電郵地址",
      passPh: "密碼",
      passPhNew: "建立密碼（至少 8 個字元）",
      sending: "請稍候…",
      signupCta: "免費註冊帳戶",
      loginCta: "登入",
      toLogin: "已有帳戶？立即登入",
      toSignup: "新用戶？免費註冊帳戶",
      errName: "請輸入你的名字。",
      errEmail: "請輸入有效的電郵地址。",
      errPass: "密碼至少需要 8 個字元。",
      errPassEmpty: "請輸入密碼。"
    }
  };

  const MONTHS_CN = {
    tc: ["一月","二月","三月","四月","五月","六月","七月","八月","九月","十月","十一月","十二月"],
    sc: ["一月","二月","三月","四月","五月","六月","七月","八月","九月","十月","十一月","十二月"]
  };

  const CATEGORY_ORDER = [
    "ATTACHMENT & BONDING SCIENCE",
    "COMMUNICATION, CONFLICT & REPAIR",
    "SEX, DESIRE & EROTICISM",
    "BOUNDARIES, CODEPENDENCY & SELFHOOD",
    "TRAUMA, INNER CHILD & EMOTIONAL SAFETY",
    "LONG-TERM PARTNERSHIP & MARRIAGE",
    "INFIDELITY, TRUST & BETRAYAL RECOVERY",
    "HEARTBREAK, GRIEF & LETTING GO",
    "DATING, CHOICE & MODERN ROMANCE",
    "PHILOSOPHY, SOCIOLOGY & SPIRITUALITY OF LOVE"
  ];

  const CHIP_LINES = {
    "ATTACHMENT & BONDING SCIENCE": ["ATTACHMENT &", "BONDING SCIENCE"],
    "COMMUNICATION, CONFLICT & REPAIR": ["COMMUNICATION", "CONFLICT"],
    "SEX, DESIRE & EROTICISM": ["SEX, DESIRE &", "EROTICISM"],
    "BOUNDARIES, CODEPENDENCY & SELFHOOD": ["BOUNDARIES &", "CODEPENDENCY"],
    "TRAUMA, INNER CHILD & EMOTIONAL SAFETY": ["TRAUMA &", "INNER CHILD"],
    "LONG-TERM PARTNERSHIP & MARRIAGE": ["LONG-TERM", "PARTNERSHIP"],
    "INFIDELITY, TRUST & BETRAYAL RECOVERY": ["INFIDELITY &", "BETRAYAL"],
    "HEARTBREAK, GRIEF & LETTING GO": ["HEARTBREAK &", "LETTING GO"],
    "DATING, CHOICE & MODERN ROMANCE": ["DATING &", "MODERN ROMANCE"],
    "PHILOSOPHY, SOCIOLOGY & SPIRITUALITY OF LOVE": ["PHILOSOPHY &", "SPIRITUALITY"]
  };

  const defaultState = () => {
    const now = new Date();
    const daily = dailyBook();
    return {
      view: "reader",
      bookId: daily ? daily.id : "",
      bilingual: PHONE_LANG.isZh,
      script: PHONE_LANG.script,
      membership: "free",
      extraOpen: false,
      filter: "ALL",
      query: "",
      selectedDate: isoDate(now),
      calYear: now.getFullYear(),
      calMonth: now.getMonth(),
      logs: {},
      saved: [],
      unlocked: [],
      weeklyNote: "",
      gateId: null
    };
  };

  let STATE;
  try {
    STATE = load();
  } catch {
    STATE = defaultState();
  }

  function load() {
    try {
      const raw = localStorage.getItem(STORAGE);
      if (!raw) return defaultState();
      const next = Object.assign(defaultState(), JSON.parse(raw));
      if (!Array.isArray(next.saved)) next.saved = [];
      if (!Array.isArray(next.unlocked)) next.unlocked = [];
      if (!BOOKS.some((b) => b.id === next.bookId)) {
        const daily = dailyBook();
        next.bookId = daily ? daily.id : "";
      }
      if (next.filter !== "ALL" && !BOOKS.some((b) => b.categoryFilter === next.filter)) {
        next.filter = CATEGORY_ORDER[0];
      }
      return next;
    } catch {
      return defaultState();
    }
  }

  const SUPPORT_EMAIL = "support@havengrouphk.com";
  let syncTimer = null;

  function save(skipRemote) {
    try {
      localStorage.setItem(STORAGE, JSON.stringify(STATE));
    } catch {
      /* private mode */
    }
    if (!skipRemote) scheduleRemoteSync();
  }

  function ui() {
    return UI;
  }

  function userName() {
    const raw = AUTH.user && AUTH.user.name ? String(AUTH.user.name).trim() : "";
    return raw || UI.you;
  }

  function dockUserName() {
    const full = userName();
    const first = full.split(/\s+/)[0] || full;
    return first.length > 11 ? first.slice(0, 10) + "…" : first;
  }

  function cn(obj) {
    if (!obj) return "";
    if (typeof obj === "string") return obj;
    return STATE.script === "sc" ? obj.sc : obj.tc;
  }

  function quotedNote(note) {
    const t = String(note || "").trim();
    if (!t) return "";
    if (/^[“"「『]/.test(t)) return t;
    return `“${t}”`;
  }

  function esc(s) {
    return String(s ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function hashString(s) {
    let h = 0;
    for (let i = 0; i < s.length; i++) h = (Math.imul(31, h) + s.charCodeAt(i)) | 0;
    return Math.abs(h);
  }

  function dailyBook() {
    if (!BOOKS.length) return null;
    return BOOKS[hashString(todayIso()) % BOOKS.length];
  }

  function isTodaysDaily(book) {
    const daily = dailyBook();
    return !!(book && daily && book.id === daily.id);
  }

  function bookById(id) {
    return BOOKS.find((b) => b.id === id) || null;
  }

  function normalizeTitle(s) {
    return String(s || "")
      .toUpperCase()
      .replace(/&/g, "AND")
      .replace(/[^A-Z0-9]+/g, " ")
      .replace(/\s+/g, " ")
      .trim();
  }

  function bookTitleFlat(book) {
    const flat = String(book && book.titleFlatEn ? book.titleFlatEn : "").trim();
    if (flat) return flat;
    return (book && Array.isArray(book.titleLinesEn) ? book.titleLinesEn : [])
      .join(" ")
      .replace(/\s+/g, " ")
      .trim();
  }

  function posterTitleLines(book) {
    const flat = bookTitleFlat(book);
    const lines = (book && Array.isArray(book.titleLinesEn) ? book.titleLinesEn : [])
      .map((l) => String(l || "").trim())
      .filter(Boolean);
    if (lines.length && normalizeTitle(lines.join(" ")) === normalizeTitle(flat)) return lines;
    return flat ? [flat] : lines;
  }

  function resolveBook(id) {
    return bookById(id) || dailyBook();
  }

  function isoDate(d) {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, "0");
    const day = String(d.getDate()).padStart(2, "0");
    return `${y}-${m}-${day}`;
  }

  function todayIso() {
    return isoDate(new Date());
  }

  function isActiveLog(log) {
    return !!(log && (log.read || log.practice || (log.note && String(log.note).trim())));
  }

  function recordUnlocked(id) {
    if (!id) return;
    if (!Array.isArray(STATE.unlocked)) STATE.unlocked = [];
    if (!STATE.unlocked.includes(id)) {
      STATE.unlocked.push(id);
      save();
    }
  }

  function hasEverReadOrUnlocked(id) {
    if (Array.isArray(STATE.unlocked) && STATE.unlocked.includes(id)) return true;
    return Object.values(STATE.logs).some((day) => isActiveLog(day[id]));
  }

  function canRead(book) {
    if (!book) return false;
    if (STATE.membership === "pro" || isTodaysDaily(book)) return true;
    return hasEverReadOrUnlocked(book.id);
  }

  /* ---------- auth & Stripe API ---------- */
  function loadPreviewUser() {
    try {
      const raw = localStorage.getItem(PREVIEW_USER_KEY);
      return raw ? JSON.parse(raw) : null;
    } catch {
      return null;
    }
  }

  function savePreviewUser(user) {
    try {
      if (user) localStorage.setItem(PREVIEW_USER_KEY, JSON.stringify(user));
      else localStorage.removeItem(PREVIEW_USER_KEY);
    } catch {
      /* private mode */
    }
  }

  function syncUser(user) {
    AUTH.user = user || null;
    STATE.membership = user && user.membership === "pro" ? "pro" : "free";
    save();
  }

  async function apiFetch(path, options) {
    const opts = Object.assign({ credentials: "same-origin", headers: {} }, options || {});
    if (opts.body && typeof opts.body !== "string") {
      opts.headers["Content-Type"] = "application/json";
      opts.body = JSON.stringify(opts.body);
    }
    try {
      const res = await fetch(path, opts);
      const text = await res.text();
      let data = null;
      try {
        data = text ? JSON.parse(text) : null;
      } catch {
        data = null;
      }
      if (!data) {
        return { ok: false, status: res.status, data: null, unavailable: res.status === 404 || res.status === 405 };
      }
      return { ok: res.ok && data.ok !== false, status: res.status, data, unavailable: false };
    } catch {
      return { ok: false, status: 0, data: null, unavailable: true };
    }
  }

  function stripQueryParams() {
    try {
      const clean = location.pathname + (location.hash || "");
      history.replaceState(null, "", clean);
    } catch {
      /* sandboxed iframe */
    }
  }

  function exportSyncPayload() {
    return {
      logs: STATE.logs || {},
      saved: Array.isArray(STATE.saved) ? STATE.saved : [],
      unlocked: Array.isArray(STATE.unlocked) ? STATE.unlocked : [],
      weeklyNote: typeof STATE.weeklyNote === "string" ? STATE.weeklyNote : "",
      bilingual: !!STATE.bilingual,
      script: STATE.script === "sc" ? "sc" : "tc"
    };
  }

  function mergeRemoteState(remote) {
    if (!remote || typeof remote !== "object") return;
    if (Array.isArray(remote.unlocked)) {
      const merged = new Set([...(Array.isArray(STATE.unlocked) ? STATE.unlocked : []), ...remote.unlocked]);
      STATE.unlocked = [...merged];
    }
    if (Array.isArray(remote.saved)) {
      const merged = new Set([...(Array.isArray(STATE.saved) ? STATE.saved : []), ...remote.saved]);
      STATE.saved = [...merged];
    }
    if (remote.logs && typeof remote.logs === "object") {
      if (!STATE.logs || typeof STATE.logs !== "object") STATE.logs = {};
      Object.entries(remote.logs).forEach(([date, day]) => {
        if (!day || typeof day !== "object") return;
        if (!STATE.logs[date]) STATE.logs[date] = {};
        Object.entries(day).forEach(([bookId, rLog]) => {
          if (!rLog || typeof rLog !== "object") return;
          const lLog = STATE.logs[date][bookId] || { read: false, practice: false, note: "" };
          STATE.logs[date][bookId] = {
            read: !!(lLog.read || rLog.read),
            practice: !!(lLog.practice || rLog.practice),
            note: (lLog.note && String(lLog.note).trim()) ? lLog.note : (rLog.note || "")
          };
        });
      });
    }
    if (!STATE.weeklyNote && typeof remote.weeklyNote === "string" && remote.weeklyNote.trim()) {
      STATE.weeklyNote = remote.weeklyNote;
    }
    if (typeof remote.bilingual === "boolean") STATE.bilingual = remote.bilingual;
    if (remote.script === "sc" || remote.script === "tc") STATE.script = remote.script;
    save(true);
  }

  async function pushRemoteState() {
    if (!AUTH.user || !AUTH.user.id || AUTH.localFallback) return;
    await apiFetch("./api/sync.php", {
      method: "POST",
      body: { state: exportSyncPayload() }
    });
  }

  function scheduleRemoteSync() {
    if (!AUTH.user || !AUTH.user.id || AUTH.localFallback) return;
    clearTimeout(syncTimer);
    syncTimer = setTimeout(() => {
      pushRemoteState();
    }, 1200);
  }

  async function pullRemoteState() {
    if (!AUTH.user || !AUTH.user.id || AUTH.localFallback) return;
    const res = await apiFetch("./api/sync.php", { method: "GET" });
    if (res.ok && res.data && res.data.state) {
      mergeRemoteState(res.data.state);
    }
    await pushRemoteState();
  }

  async function refreshSession() {
    const res = await apiFetch("./api/me.php", { method: "GET" });
    if (res.unavailable) {
      AUTH.localFallback = true;
      syncUser(loadPreviewUser());
      return;
    }
    if (res.ok && res.data && res.data.authenticated && res.data.user) {
      syncUser(res.data.user);
      await pullRemoteState();
    } else {
      syncUser(null);
    }
  }

  async function verifyMagicToken(token) {
    AUTH.step = "verifying";
    AUTH.error = "";
    renderSplash();
    const res = await apiFetch("./api/auth-verify.php", {
      method: "POST",
      body: { token }
    });
    stripQueryParams();
    if (res.ok && res.data && res.data.user) {
      syncUser(res.data.user);
      await pullRemoteState();
      AUTH.step = "form";
      AUTH.devMagicLink = "";
      AUTH.ready = true;
      const daily = dailyBook();
      go("reader", daily ? daily.id : undefined);
      renderSplash();
      return;
    }
    AUTH.step = "form";
    AUTH.error = (res.data && res.data.error) || "That sign-in link has expired. Please request a fresh one.";
    AUTH.ready = true;
    renderSplash();
  }

  async function submitAuth(name, email, password) {
    AUTH.busy = true;
    AUTH.error = "";
    renderSplash();

    const isSignup = AUTH.mode === "signup";
    const res = await apiFetch(isSignup ? "./api/auth-signup.php" : "./api/auth-login.php", {
      method: "POST",
      body: isSignup ? { name, email, password } : { email, password }
    });

    if (res.unavailable) {
      // Local preview (no server): accept the details so the interface can be explored.
      AUTH.localFallback = true;
      const isAdmin = email === MASTER_ADMIN_EMAIL;
      const user = {
        id: isAdmin ? 1 : 2,
        email,
        name: isAdmin ? "Martin" : name || email.split("@")[0] || "Reader",
        membership: isAdmin ? "pro" : "free",
        plan: isAdmin ? "admin" : null,
        hasBillingPortal: false
      };
      savePreviewUser(user);
      AUTH.busy = false;
      syncUser(user);
      const daily = dailyBook();
      go("reader", daily ? daily.id : undefined);
      renderSplash();
      return;
    }

    AUTH.busy = false;
    if (res.ok && res.data && res.data.user) {
      syncUser(res.data.user);
      await pullRemoteState();
      AUTH.step = "form";
      const daily = dailyBook();
      go("reader", daily ? daily.id : undefined);
      renderSplash();
      return;
    }
    AUTH.error = (res.data && res.data.error) || "Something went wrong. Please try again.";
    renderSplash();
  }

  async function changePassword(currentPassword, newPassword) {
    AUTH.pwBusy = true;
    AUTH.pwMsg = "";
    render();
    if (AUTH.localFallback) {
      AUTH.pwBusy = false;
      AUTH.pwMsg = "Password changes work once the app is running on your server.";
      AUTH.pwMsgError = true;
      render();
      return;
    }
    const res = await apiFetch("./api/password-change.php", {
      method: "POST",
      body: { currentPassword, newPassword }
    });
    AUTH.pwBusy = false;
    if (res.ok) {
      AUTH.pwOpen = false;
      AUTH.pwMsg = "Password updated.";
      AUTH.pwMsgError = false;
    } else {
      AUTH.pwMsg = (res.data && res.data.error) || "Could not update your password.";
      AUTH.pwMsgError = true;
    }
    render();
  }

  async function redeemPromoCode(code) {
    AUTH.promoBusy = true;
    AUTH.promoMsg = "";
    render();
    if (AUTH.localFallback) {
      AUTH.promoBusy = false;
      AUTH.promoMsg = "Promo codes work once the app is connected to your server.";
      AUTH.promoMsgError = true;
      render();
      return;
    }
    const res = await apiFetch("./api/promo-redeem.php", {
      method: "POST",
      body: { code }
    });
    AUTH.promoBusy = false;
    if (res.ok && res.data && res.data.user) {
      syncUser(res.data.user);
      AUTH.promoOpen = false;
      AUTH.promoMsg = res.data.message || "Promo code applied — Premium access unlocked.";
      AUTH.promoMsgError = false;
    } else {
      AUTH.promoMsg = (res.data && res.data.error) || "Could not apply that promo code.";
      AUTH.promoMsgError = true;
    }
    render();
  }

  async function loadMyBookings() {
    if (AUTH.localFallback || !AUTH.user) return;
    const res = await apiFetch("./api/service-book.php", { method: "GET" });
    AUTH.bookingsLoaded = true;
    if (res.ok && res.data && Array.isArray(res.data.bookings)) {
      AUTH.bookings = res.data.bookings;
      if (STATE.view === "services") render();
    }
  }

  async function submitBooking(serviceType, whatsapp, preferredTime, notes, promoCode) {
    AUTH.bookingBusy = true;
    AUTH.bookingMsg = "";
    render();
    if (AUTH.localFallback) {
      AUTH.bookingBusy = false;
      AUTH.bookingMsg = "Booking requests save once the app is connected to your server.";
      AUTH.bookingMsgError = true;
      render();
      return;
    }
    const res = await apiFetch("./api/service-book.php", {
      method: "POST",
      body: { serviceType, whatsapp, preferredTime, notes, promoCode }
    });
    AUTH.bookingBusy = false;
    if (res.ok && res.data && res.data.booking) {
      AUTH.bookings = [res.data.booking, ...AUTH.bookings];
      AUTH.bookingsLoaded = true;
      AUTH.bookingMsg = res.data.message || "Booking request received.";
      AUTH.bookingMsgError = false;
    } else {
      AUTH.bookingMsg = (res.data && res.data.error) || "Could not submit your booking request.";
      AUTH.bookingMsgError = true;
    }
    render();
  }

  function urlBase64ToUint8Array(base64String) {
    const pad = "=".repeat((4 - (base64String.length % 4)) % 4);
    const b64 = (base64String + pad).replace(/-/g, "+").replace(/_/g, "/");
    const raw = atob(b64);
    const out = new Uint8Array(raw.length);
    for (let i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
  }

  async function refreshPushState() {
    if (AUTH.localFallback || !AUTH.user) return;
    const res = await apiFetch("./api/push-subscribe.php?scope=app", { method: "GET" });
    if (res.ok && res.data) {
      AUTH.pushSubscribed = !!res.data.subscribed;
      if (STATE.view === "profile") render();
    }
  }

  async function toggleDailyReminder() {
    if (AUTH.pushBusy) return;
    if (!("Notification" in window) || !("serviceWorker" in navigator) || !("PushManager" in window)) {
      AUTH.pushMsg = STATE.bilingual ? "請先將 App 加至主畫面以啟用推送提醒。" : "Install Love Brain to your Home Screen to enable daily reminders.";
      render();
      return;
    }
    AUTH.pushBusy = true;
    AUTH.pushMsg = "";
    render();
    try {
      const reg = await navigator.serviceWorker.ready;
      if (AUTH.pushSubscribed) {
        const sub = await reg.pushManager.getSubscription();
        const ep = sub ? sub.endpoint : "";
        if (sub) await sub.unsubscribe().catch(() => {});
        await apiFetch("./api/push-subscribe.php", {
          method: "POST",
          body: { action: "unsubscribe", scope: "app", endpoint: ep }
        });
        AUTH.pushSubscribed = false;
        AUTH.pushMsg = STATE.bilingual ? "已關閉每日提醒。" : "Daily 9:30 PM reminder turned off.";
      } else {
        const perm = await Notification.requestPermission();
        if (perm !== "granted") {
          AUTH.pushMsg = STATE.bilingual ? "請在手機設定中允許通知權限。" : "Please allow notifications in your phone settings.";
        } else {
          const keyRes = await apiFetch("./api/push-subscribe.php?scope=app", { method: "GET" });
          if (!keyRes.ok || !keyRes.data || !keyRes.data.publicKey) {
            throw new Error("Could not load push key.");
          }
          let sub = await reg.pushManager.getSubscription();
          if (!sub) {
            sub = await reg.pushManager.subscribe({
              userVisibleOnly: true,
              applicationServerKey: urlBase64ToUint8Array(keyRes.data.publicKey)
            });
          }
          const lang = STATE.bilingual ? (STATE.script === "sc" ? "sc" : "tc") : "en";
          const saveRes = await apiFetch("./api/push-subscribe.php", {
            method: "POST",
            body: { action: "subscribe", scope: "app", lang, subscription: sub.toJSON() }
          });
          if (saveRes.ok) {
            AUTH.pushSubscribed = true;
            AUTH.pushMsg = STATE.bilingual ? "已開啟：每晚 9:30 提醒（當天已讀則不打擾）。" : "On: 9:30 PM HKT reminder (skipped if you already read today).";
          } else {
            AUTH.pushMsg = (saveRes.data && saveRes.data.error) || "Could not enable reminders.";
          }
        }
      }
    } catch {
      AUTH.pushMsg = STATE.bilingual ? "暫時未能啟用推送提醒，請稍後再試。" : "Could not enable push reminders right now.";
    } finally {
      AUTH.pushBusy = false;
      render();
    }
  }

  /* Master-Admin-only Audio Preview (Option A: built-in phone speechSynthesis) */
  let audioQueue = [];
  let audioIdx = 0;

  function stopAudio(shouldRender = true) {
    audioQueue = [];
    audioIdx = 0;
    AUTH.audioPlaying = false;
    AUTH.audioPaused = false;
    AUTH.audioBookId = "";
    try {
      if ("speechSynthesis" in window) window.speechSynthesis.cancel();
    } catch {}
    if (shouldRender && STATE.view === "reader") render();
  }

  function pickVoice(langCode) {
    if (!("speechSynthesis" in window)) return null;
    const voices = window.speechSynthesis.getVoices() || [];
    const target = langCode === "yue" ? ["zh-HK", "yue"] : langCode === "zh" ? ["zh-TW", "zh-CN", "zh"] : ["en-US", "en-GB", "en"];
    for (const pref of target) {
      const hit = voices.find((v) => (v.lang || "").toLowerCase().startsWith(pref.toLowerCase()));
      if (hit) return hit;
    }
    return null;
  }

  function buildBookSpeechChunks(book, langCode) {
    const isZhVoice = langCode === "yue" || langCode === "zh";
    const parts = [];
    if (isZhVoice) {
      if (book.titleCn) parts.push(cn(book.titleCn));
      if (book.quoteCn) parts.push(cn(book.quoteCn));
      if (book.thesisCn) parts.push(cn(book.thesisCn));
      (book.highlights || []).forEach((h) => {
        if (h.plainCn) parts.push(cn(h.plainCn));
      });
    } else {
      parts.push(bookTitleFlat(book));
      if (book.quoteEn) parts.push(book.quoteEn);
      if (book.thesisEn) parts.push(book.thesisEn);
      (book.highlights || []).forEach((h) => {
        if (h.titleEn) parts.push(h.titleEn);
        if (h.plainEn) parts.push(h.plainEn);
      });
    }
    const chunks = [];
    parts.forEach((txt) => {
      const clean = String(txt || "").trim();
      if (!clean) return;
      const sentences = clean.split(/(?<=[.!?。！？])\s*/).filter(Boolean);
      sentences.forEach((st) => {
        if (st.trim()) chunks.push(st.trim());
      });
    });
    return chunks;
  }

  function speakNextChunk() {
    if (!AUTH.audioPlaying || audioIdx >= audioQueue.length) {
      stopAudio(true);
      return;
    }
    const u = new SpeechSynthesisUtterance(audioQueue[audioIdx]);
    const voice = pickVoice(AUTH.audioLang);
    if (voice) u.voice = voice;
    u.lang = AUTH.audioLang === "yue" ? "zh-HK" : AUTH.audioLang === "zh" ? "zh-TW" : "en-US";
    u.rate = AUTH.audioRate || 1;
    u.onend = () => {
      if (!AUTH.audioPlaying) return;
      audioIdx += 1;
      speakNextChunk();
    };
    u.onerror = () => {
      stopAudio(true);
    };
    window.speechSynthesis.speak(u);
  }

  function toggleAudioBook(bookId) {
    if (!("speechSynthesis" in window)) return;
    const book = bookById(bookId);
    if (!book) return;
    if (AUTH.audioPlaying && AUTH.audioBookId === book.id) {
      if (AUTH.audioPaused) {
        AUTH.audioPaused = false;
        window.speechSynthesis.resume();
      } else {
        AUTH.audioPaused = true;
        window.speechSynthesis.pause();
      }
      render();
      return;
    }
    stopAudio(false);
    audioQueue = buildBookSpeechChunks(book, AUTH.audioLang);
    audioIdx = 0;
    if (!audioQueue.length) return;
    AUTH.audioPlaying = true;
    AUTH.audioPaused = false;
    AUTH.audioBookId = book.id;
    render();
    speakNextChunk();
  }

  async function logoutUser() {
    if (AUTH.localFallback) {
      savePreviewUser(null);
    } else {
      await apiFetch("./api/logout.php", { method: "POST" });
    }
    syncUser(null);
    AUTH.mode = "login";
    AUTH.step = "form";
    AUTH.error = "";
    AUTH.devMagicLink = "";
    AUTH.banner = "";
    AUTH.checkoutError = "";
    render();
    renderSplash();
  }

  async function startCheckout(plan) {
    if (AUTH.checkoutBusy) return;
    AUTH.checkoutBusy = true;
    AUTH.checkoutBusyPlan = plan;
    AUTH.checkoutError = "";
    render();

    if (AUTH.localFallback) {
      AUTH.checkoutBusy = false;
      AUTH.checkoutBusyPlan = "";
      AUTH.checkoutError = "Stripe checkout connects once this app is running on your cPanel server with your Stripe keys.";
      render();
      return;
    }

    const res = await apiFetch("./api/checkout.php", {
      method: "POST",
      body: { plan }
    });
    AUTH.checkoutBusy = false;
    AUTH.checkoutBusyPlan = "";
    if (res.ok && res.data && res.data.url) {
      window.location.href = res.data.url;
      return;
    }
    AUTH.checkoutError = (res.data && res.data.error) || "Could not open Stripe checkout right now.";
    render();
  }

  async function openBillingPortal() {
    if (AUTH.portalBusy) return;
    AUTH.portalBusy = true;
    AUTH.banner = "";
    AUTH.bannerError = false;
    render();

    if (AUTH.localFallback) {
      AUTH.portalBusy = false;
      AUTH.banner = "Billing management opens Stripe’s Customer Portal once connected on cPanel.";
      AUTH.bannerError = false;
      render();
      return;
    }
    const res = await apiFetch("./api/portal.php", { method: "POST" });
    AUTH.portalBusy = false;
    if (res.ok && res.data && res.data.url) {
      window.location.href = res.data.url;
      return;
    }
    AUTH.banner = (res.data && res.data.error) || "Could not open subscription settings right now.";
    AUTH.bannerError = true;
    render();
  }

  async function bootAuth() {
    let params;
    try {
      params = new URLSearchParams(location.search);
    } catch {
      params = new URLSearchParams();
    }

    const magicToken = params.get("magic");
    const checkoutState = params.get("checkout");
    const sessionId = params.get("session_id");

    if (magicToken) {
      await verifyMagicToken(magicToken);
      return;
    }

    await refreshSession();
    AUTH.ready = true;

    if (checkoutState === "success") {
      stripQueryParams();
      if (sessionId && !AUTH.localFallback && (!AUTH.user || AUTH.user.membership !== "pro")) {
        const confirmed = await apiFetch("./api/checkout-confirm.php", {
          method: "POST",
          body: { sessionId }
        });
        if (confirmed.ok && confirmed.data && confirmed.data.user) {
          syncUser(confirmed.data.user);
        }
      }

      if (AUTH.user && AUTH.user.membership === "pro") {
        AUTH.banner = "Welcome to Love Brain Premium — all 250 volumes are now unlocked.";
        AUTH.bannerError = false;
      } else {
        AUTH.banner = "Payment received — confirming your Premium membership…";
        AUTH.bannerError = false;
        const delays = [1500, 2500, 4000, 6000];
        let step = 0;
        const pollConfirm = async () => {
          await refreshSession();
          if (AUTH.user && AUTH.user.membership === "pro") {
            AUTH.banner = "Welcome to Love Brain Premium — all 250 volumes are now unlocked.";
            AUTH.bannerError = false;
            render();
            return;
          }
          step += 1;
          if (step < delays.length) {
            setTimeout(pollConfirm, delays[step]);
          } else {
            AUTH.banner = "Payment received — your Premium access is taking a moment to sync. Please refresh shortly or contact support if it does not appear.";
            AUTH.bannerError = false;
            render();
          }
        };
        setTimeout(pollConfirm, delays[0]);
      }
      go("profile");
    } else if (checkoutState === "cancel") {
      stripQueryParams();
      AUTH.checkoutError = "Checkout canceled — no charge was made.";
      go("plans");
    } else {
      render();
    }

    renderSplash();
  }

  function savedIds() {
    return Array.isArray(STATE.saved) ? STATE.saved : [];
  }

  function isSaved(id) {
    return savedIds().includes(id);
  }

  function toggleSave(id) {
    const cur = savedIds();
    STATE.saved = cur.includes(id) ? cur.filter((x) => x !== id) : [id, ...cur];
    save();
  }

  function isBookRead(id) {
    return Object.values(STATE.logs).some((day) => !!(day[id] && day[id].read));
  }

  function mulberry32(seed) {
    let a = seed | 0;
    return function () {
      a = (a + 0x6d2b79f5) | 0;
      let t = Math.imul(a ^ (a >>> 15), 1 | a);
      t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }

  function shuffled(list, rand) {
    const a = list.slice();
    for (let i = a.length - 1; i > 0; i--) {
      const j = Math.floor(rand() * (i + 1));
      const tmp = a[i];
      a[i] = a[j];
      a[j] = tmp;
    }
    return a;
  }

  function allShelfBooks() {
    const daily = dailyBook();
    if (!daily) return [];
    const rest = BOOKS.filter((b) => b.id !== daily.id);
    const daySeed = hashString(todayIso() + ":shelf");
    const unread = shuffled(
      rest.filter((b) => !isBookRead(b.id)),
      mulberry32(daySeed)
    );
    const read = shuffled(
      rest.filter((b) => isBookRead(b.id)),
      mulberry32(daySeed ^ 0x9e3779b9)
    );
    return [daily, ...unread, ...read].slice(0, 5);
  }

  function logFor(date, bookId) {
    const day = STATE.logs[date] || {};
    return day[bookId] || { read: false, practice: false, note: "" };
  }

  function patchLog(date, bookId, patch) {
    if (!STATE.logs[date]) STATE.logs[date] = {};
    STATE.logs[date][bookId] = Object.assign({ read: false, practice: false, note: "" }, STATE.logs[date][bookId], patch);
    save();
  }

  function weekBounds() {
    const now = new Date();
    const day = now.getDay();
    const start = new Date(now);
    start.setDate(now.getDate() - day);
    start.setHours(0, 0, 0, 0);
    const dates = [];
    for (let i = 0; i < 7; i++) {
      const x = new Date(start);
      x.setDate(start.getDate() + i);
      dates.push(isoDate(x));
    }
    return dates;
  }

  function readingStreak() {
    const dates = Object.keys(STATE.logs || {})
      .filter((iso) => {
        const day = STATE.logs[iso];
        return day && Object.keys(day).length > 0;
      })
      .sort();
    if (!dates.length) return { current: 0, best: 0, milestone: "" };

    const toDayNum = (iso) => {
      const [y, m, d] = iso.split("-").map(Number);
      return Math.floor(Date.UTC(y, m - 1, d) / 86400000);
    };
    const nums = [...new Set(dates.map(toDayNum))].sort((a, b) => a - b);

    // Best streak (allow 1-day gentle grace? Keep consecutive days for best, and 1-day grace for current)
    let best = 1;
    let run = 1;
    for (let i = 1; i < nums.length; i++) {
      if (nums[i] - nums[i - 1] <= 2) {
        run += 1;
        if (run > best) best = run;
      } else {
        run = 1;
      }
    }

    const todayNum = toDayNum(todayIso());
    const last = nums[nums.length - 1];
    let current = 0;
    // Gentle 1-day grace window: still active if read today, yesterday, or 2 days ago
    if (todayNum - last <= 2) {
      current = 1;
      for (let i = nums.length - 2; i >= 0; i--) {
        if (nums[i + 1] - nums[i] <= 2) {
          current += 1;
        } else {
          break;
        }
      }
    }

    let milestone = "";
    if (current >= 30) milestone = "30+ days of showing up for your relationships.";
    else if (current >= 14) milestone = "Two steady weeks of deeper love & clarity.";
    else if (current >= 7) milestone = "7 days of showing up for your relationships.";
    else if (current >= 3) milestone = "A gentle daily rhythm is taking root.";

    return { current, best: Math.max(best, current), milestone };
  }

  function wrapCanvasText(ctx, text, maxWidth) {
    const str = String(text || "").trim();
    if (!str) return [];
    // Support both space-separated English and CJK characters
    const hasSpaces = str.includes(" ");
    const tokens = hasSpaces ? str.split(/(\s+)/) : Array.from(str);
    const lines = [];
    let cur = "";
    for (const tok of tokens) {
      const test = cur + tok;
      if (ctx.measureText(test).width > maxWidth && cur.trim() !== "") {
        lines.push(cur.trim());
        cur = tok.trimStart();
      } else {
        cur = test;
      }
    }
    if (cur.trim() !== "") lines.push(cur.trim());
    return lines;
  }

  async function shareQuoteCard(bookId, btnEl) {
    const book = bookById(bookId);
    if (!book) return;
    const origLabel = btnEl ? btnEl.textContent : "";
    if (btnEl) {
      btnEl.disabled = true;
      btnEl.textContent = "Creating card…";
    }
    try {
      const W = 1080;
      const H = 1920;
      const canvas = document.createElement("canvas");
      canvas.width = W;
      canvas.height = H;
      const ctx = canvas.getContext("2d");

      // Signature Love Brain twilight gradient
      const bg = ctx.createLinearGradient(0, 0, W * 0.4, H);
      bg.addColorStop(0, "#1c152b");
      bg.addColorStop(0.45, "#46293d");
      bg.addColorStop(0.75, "#7d5355");
      bg.addColorStop(1, "#263344");
      ctx.fillStyle = bg;
      ctx.fillRect(0, 0, W, H);

      // Subtle warm glow
      const glow = ctx.createRadialGradient(W * 0.5, H * 0.46, 40, W * 0.5, H * 0.46, W * 0.72);
      glow.addColorStop(0, "rgba(224, 180, 100, 0.14)");
      glow.addColorStop(1, "rgba(224, 180, 100, 0)");
      ctx.fillStyle = glow;
      ctx.fillRect(0, 0, W, H);

      // Hairline editorial border
      ctx.strokeStyle = "rgba(243, 230, 216, 0.28)";
      ctx.lineWidth = 2;
      ctx.strokeRect(56, 56, W - 112, H - 112);

      // Top brand kicker
      ctx.fillStyle = "rgba(243, 230, 216, 0.72)";
      ctx.font = '500 26px Inter, -apple-system, sans-serif';
      ctx.textAlign = "center";
      ctx.fillText("LOVE BRAIN  ·  戀愛腦", W / 2, 168);

      // Subtle top rule
      ctx.strokeStyle = "rgba(243, 230, 216, 0.25)";
      ctx.beginPath();
      ctx.moveTo(W / 2 - 120, 206);
      ctx.lineTo(W / 2 + 120, 206);
      ctx.stroke();

      // Main English quote
      const bilingual = !!STATE.bilingual;
      const quoteEn = `“${String(book.quoteEn || "").replace(/^[“"]|[”"]$/g, "")}”`;
      ctx.fillStyle = "#f7ede2";
      ctx.font = 'italic 54px Newsreader, Georgia, serif';
      const enLines = wrapCanvasText(ctx, quoteEn, W - 220).slice(0, 9);

      let y = bilingual ? 480 : 610;
      const enStep = 74;
      for (const line of enLines) {
        ctx.fillText(line, W / 2, y);
        y += enStep;
      }

      // Chinese quote if bilingual is on
      if (bilingual && book.quoteCn) {
        y += 30;
        const quoteZh = cn(book.quoteCn);
        ctx.fillStyle = "rgba(243, 230, 216, 0.86)";
        ctx.font = '400 38px "Noto Serif TC", "Noto Serif SC", serif';
        const zhLines = wrapCanvasText(ctx, quoteZh, W - 240).slice(0, 6);
        for (const line of zhLines) {
          ctx.fillText(line, W / 2, y);
          y += 60;
        }
      }

      // Ornament dot + divider
      y = Math.max(y + 56, 1280);
      ctx.fillStyle = "#e0b464";
      ctx.beginPath();
      ctx.arc(W / 2, y, 6, 0, Math.PI * 2);
      ctx.fill();

      // Book title & author
      y += 68;
      ctx.fillStyle = "#f3e6d8";
      ctx.font = '500 34px Newsreader, Georgia, serif';
      const titleLines = wrapCanvasText(ctx, bookTitleFlat(book), W - 240).slice(0, 2);
      for (const line of titleLines) {
        ctx.fillText(line, W / 2, y);
        y += 46;
      }
      if (bilingual && book.titleCn) {
        ctx.fillStyle = "rgba(243, 230, 216, 0.78)";
        ctx.font = '400 28px "Noto Serif TC", "Noto Serif SC", serif';
        ctx.fillText(cn(book.titleCn), W / 2, y + 6);
        y += 44;
      }
      ctx.fillStyle = "rgba(243, 230, 216, 0.6)";
      ctx.font = '400 24px Inter, -apple-system, sans-serif';
      ctx.fillText(String(book.authorLine || ""), W / 2, y + 10);

      // Bottom logo + domain
      try {
        const logoImg = await new Promise((resolve, reject) => {
          const img = new Image();
          img.crossOrigin = "anonymous";
          img.onload = () => resolve(img);
          img.onerror = reject;
          img.src = "./media/logo.png";
        });
        const lSize = 84;
        ctx.drawImage(logoImg, (W - lSize) / 2, H - 258, lSize, lSize);
      } catch {
        /* ignore if offline without logo */
      }

      ctx.fillStyle = "rgba(243, 230, 216, 0.82)";
      ctx.font = '500 24px Inter, -apple-system, sans-serif';
      ctx.fillText("戀愛腦 · Love Brain", W / 2, H - 134);
      ctx.fillStyle = "rgba(243, 230, 216, 0.5)";
      ctx.font = '400 20px Inter, -apple-system, sans-serif';
      ctx.fillText("lovebrainapp.havengrouphk.com", W / 2, H - 98);

      const blob = await new Promise((resolve) => canvas.toBlob(resolve, "image/png", 0.95));
      if (!blob) throw new Error("Could not create image");
      const filename = `love-brain-${book.id}.png`;
      const file = new File([blob], filename, { type: "image/png" });

      if (navigator.canShare && navigator.canShare({ files: [file] })) {
        await navigator.share({
          files: [file],
          title: bookTitleFlat(book),
          text: `${quoteEn} — Love Brain 戀愛腦`
        });
      } else {
        const url = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1500);
      }
    } catch (err) {
      if (err && err.name !== "AbortError") {
        /* user cancelled share or fallback */
      }
    } finally {
      if (btnEl) {
        btnEl.disabled = false;
        btnEl.textContent = origLabel || "Share quote";
      }
    }
  }

  function weekStats() {
    const dates = weekBounds();
    const bookRead = new Set();
    const bookPracticed = new Set();
    const rows = [];
    dates.forEach((d) => {
      const day = STATE.logs[d];
      if (!day) return;
      Object.entries(day).forEach(([id, log]) => {
        if (!isActiveLog(log)) return;
        rows.push({ date: d, id, log });
        if (log.read) bookRead.add(id);
        if (log.practice) bookPracticed.add(id);
      });
    });
    return { books: bookRead.size, practices: bookPracticed.size, rows };
  }

  function categories() {
    return CATEGORY_ORDER.slice();
  }

  function categoryIndex(cat) {
    const i = CATEGORY_ORDER.indexOf(cat);
    return i === -1 ? CATEGORY_ORDER.length : i;
  }

  function filteredBooks() {
    const q = (STATE.query || "").trim().toLowerCase();
    return BOOKS.map((b, i) => ({ b, i }))
      .filter(({ b }) => {
        if (STATE.filter !== "ALL" && b.categoryFilter !== STATE.filter) return false;
        if (!q) return true;
        const blob = [
          b.titleFlatEn,
          b.titleLinesEn.join(" "),
          b.titleCn && b.titleCn.tc,
          b.titleCn && b.titleCn.sc,
          b.authorLine,
          b.categoryEn,
          b.themeEn,
          b.themeCn && b.themeCn.tc,
          b.themeCn && b.themeCn.sc,
          b.quoteEn,
          b.quoteCn && b.quoteCn.tc,
          b.quoteCn && b.quoteCn.sc,
          b.leadEn,
          ...(b.highlights || []).map((h) => h.titleEn + " " + cn(h.titleCn))
        ]
          .join(" ")
          .toLowerCase();
        return blob.includes(q);
      })
      .sort((a, b) => {
        const ra = isBookRead(a.b.id) ? 1 : 0;
        const rb = isBookRead(b.b.id) ? 1 : 0;
        if (ra !== rb) return ra - rb;
        const ca = categoryIndex(a.b.categoryFilter);
        const cb = categoryIndex(b.b.categoryFilter);
        if (ca !== cb) return ca - cb;
        return a.i - b.i;
      })
      .map(({ b }) => b);
  }

  /* ---------- stipple field (type/grain only) ---------- */
  function paintStipple() {
    const canvas = document.getElementById("stipple");
    if (!canvas) return;
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const w = canvas.clientWidth;
    const h = canvas.clientHeight;
    if (!w || !h) return;
    canvas.width = Math.floor(w * dpr);
    canvas.height = Math.floor(h * dpr);
    const ctx = canvas.getContext("2d");
    if (!ctx) return;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, w, h);

    const colors = [
      [28, 20, 44],
      [90, 48, 72],
      [196, 120, 106],
      [212, 165, 116],
      [90, 122, 146],
      [36, 56, 74]
    ];

    function lerpC(t) {
      const x = t * (colors.length - 1);
      const i = Math.min(colors.length - 2, Math.floor(x));
      const f = x - i;
      const a = colors[i];
      const b = colors[i + 1];
      return [
        a[0] + (b[0] - a[0]) * f,
        a[1] + (b[1] - a[1]) * f,
        a[2] + (b[2] - a[2]) * f
      ];
    }

    const count = Math.min(72000, Math.floor((w * h) / 4.2));
    for (let i = 0; i < count; i++) {
      const x = Math.random() * w;
      const y = Math.random() * h;
      const t = y / h;
      const jitter = (Math.random() - 0.5) * 0.12;
      const c = lerpC(Math.min(1, Math.max(0, t + jitter)));
      const drift = (Math.random() - 0.5) * 28;
      ctx.fillStyle = `rgba(${c[0] + drift},${c[1] + drift},${c[2] + drift},${0.12 + Math.random() * 0.42})`;
      const s = Math.random() < 0.18 ? 1.8 : 1.05;
      ctx.fillRect(x, y, s, s);
    }
  }

  /* ---------- routing ---------- */
  function parseHash() {
    const raw = (location.hash || "#/read").replace(/^#/, "");
    const parts = raw.split("/").filter(Boolean);
    const view = parts[0] || "read";
    if (view === "library") return { view: "library" };
    if (view === "services") return { view: "services" };
    if (view === "favourites" || view === "favorites") return { view: "favourites" };
    if (view === "calendar") return { view: "calendar" };
    if (view === "plans" || view === "pro") return { view: "plans" };
    if (view === "legal" || view === "privacy" || view === "terms") return { view: "legal" };
    if (view === "profile" || view === "you") return { view: "profile" };
    if (view === "read" || view === "reader") {
      const daily = dailyBook();
      return { view: "reader", bookId: parts[1] || (daily && daily.id) || STATE.bookId };
    }
    return { view: "reader", bookId: (dailyBook() && dailyBook().id) || STATE.bookId };
  }

  function setHash(view, bookId) {
    let h = "#/" + view;
    if (view === "reader" && bookId) h += "/" + bookId;
    if (location.hash === h) return;
    try {
      history.replaceState(null, "", h);
    } catch {
      try {
        location.hash = h;
      } catch {
        /* sandboxed iframe */
      }
    }
  }

  function go(view, bookId) {
    STATE.view = view;
    STATE.gateId = null;
    if (view !== "plans") AUTH.checkoutError = "";
    if (bookId) STATE.bookId = bookId;
    if (AUTH.audioPlaying && (view !== "reader" || (bookId && bookId !== AUTH.audioBookId))) stopAudio(false);
    if (view === "services" && !AUTH.bookingsLoaded) loadMyBookings();
    if (view === "profile") refreshPushState();
    if (view === "reader") {
      const book = resolveBook(STATE.bookId);
      if (book) STATE.bookId = book.id;
      if (!book) {
        setHash("reader");
      } else if (!canRead(book)) {
        STATE.view = "library";
        STATE.gateId = book.id;
        setHash("library");
        save();
        render();
        return;
      } else {
        if (isTodaysDaily(book)) recordUnlocked(book.id);
        setHash("reader", STATE.bookId);
      }
    } else {
      setHash(view === "profile" ? "profile" : view);
    }
    save();
    render();
    document.getElementById("content")?.scrollTo(0, 0);
  }

  /* ---------- render ---------- */
  let practiceWatch = null;

  function watchPracticeRead() {
    if (practiceWatch) {
      practiceWatch.disconnect();
      practiceWatch = null;
    }
    if (STATE.view !== "reader") return;
    const book = resolveBook(STATE.bookId);
    const practice = document.getElementById("practice");
    const root = document.getElementById("content");
    if (!book || !practice || !root) return;
    if (isBookRead(book.id)) return;

    practiceWatch = new IntersectionObserver(
      (entries) => {
        if (!entries.some((e) => e.isIntersecting)) return;
        recordUnlocked(book.id);
        patchLog(todayIso(), book.id, { read: true });
        if (practiceWatch) {
          practiceWatch.disconnect();
          practiceWatch = null;
        }
      },
      { root, threshold: 0.15, rootMargin: "0px 0px -12% 0px" }
    );
    practiceWatch.observe(practice);
  }

  function render() {
    document.documentElement.classList.toggle("en-only", !STATE.bilingual);
    document.documentElement.lang = "en";
    renderSpine();
    renderContent();
    renderDock();
    watchPracticeRead();
  }

  function renderSplash() {
    const el = document.getElementById("splash");
    if (!el) return;
    if (AUTH.user) {
      el.hidden = true;
      el.innerHTML = "";
      return;
    }
    el.hidden = false;
    const isTc = AUTH.splashLang === "tc";
    el.classList.toggle("splash-zh", isTc);
    document.title = isTc ? "戀愛腦" : "Love Brain";
    const s = SPLASH_I18N[isTc ? "tc" : "en"];

    const langToggle = `
      <div class="splash-lang" role="group" aria-label="Language">
        <button type="button" data-splash-lang="en" aria-pressed="${!isTc}">EN</button>
        <button type="button" data-splash-lang="tc" aria-pressed="${isTc}">繁</button>
      </div>
    `;

    if (!AUTH.ready || AUTH.step === "verifying") {
      el.innerHTML = `
        ${langToggle}
        <div class="splash-panel">
          <p class="splash-kicker">${esc(s.brand)}</p>
          <p class="splash-sub">${esc(AUTH.step === "verifying" ? s.verifying : s.opening)}</p>
        </div>
      `;
      return;
    }

    if (AUTH.step === "sent") {
      const devBox = AUTH.devMagicLink
        ? `<div class="splash-dev-box">
            <p>${esc(s.devNote)}</p>
            <button type="button" class="splash-cta" data-dev-magic>${esc(s.devBtn)}</button>
          </div>`
        : "";
      el.innerHTML = `
        ${langToggle}
        <div class="splash-panel">
          <p class="splash-kicker">${esc(s.inboxKicker)}</p>
          <p class="splash-sub">${esc(s.inboxSub)} <strong>${esc(AUTH.emailInput)}</strong>. ${esc(s.inboxTail)}</p>
          ${devBox}
          <button type="button" class="splash-switch" data-splash-reset>${esc(s.diffEmail)}</button>
        </div>
      `;
      return;
    }

    const isSignup = AUTH.mode === "signup";
    el.innerHTML = `
      ${langToggle}
      <div class="splash-panel">
        <p class="splash-kicker">${esc(isSignup ? s.signupKicker : s.loginKicker)}</p>
        <p class="splash-sub">${esc(isSignup ? s.signupSub : s.loginSub)}</p>
        <form class="splash-form" data-splash-form>
          ${
            isSignup
              ? `<input class="splash-field" type="text" name="name" placeholder="${esc(s.namePh)}" autocomplete="given-name" value="${esc(AUTH.nameInput)}" required />`
              : ""
          }
          <input class="splash-field" type="email" name="email" placeholder="${esc(s.emailPh)}" autocomplete="email" value="${esc(AUTH.emailInput)}" required />
          <input class="splash-field" type="password" name="password" placeholder="${esc(isSignup ? s.passPhNew : s.passPh)}" autocomplete="${isSignup ? "new-password" : "current-password"}" required />
          ${AUTH.error ? `<p class="splash-msg error">${esc(AUTH.error)}</p>` : ""}
          <button type="submit" class="splash-cta" ${AUTH.busy ? "disabled" : ""}>${esc(
            AUTH.busy ? s.sending : isSignup ? s.signupCta : s.loginCta
          )}</button>
        </form>
        <button type="button" class="splash-switch" data-splash-mode="${isSignup ? "login" : "signup"}">${esc(
          isSignup ? s.toLogin : s.toSignup
        )}</button>
      </div>
    `;
  }

  function spinePair(en, zh) {
    return `<div class="spine-pair">
      <span class="spine-en">${esc(en)}</span>
      <span class="spine-cn cn-only">${esc(zh)}</span>
    </div>`;
  }

  function renderSpine() {
    const el = document.getElementById("spine");
    if (!el) return;
    if (!BOOKS.length) {
      el.innerHTML = "";
      return;
    }
    const t = ui();
    const catCn = STATE.script === "sc" ? "类别" : "類別";
    if (STATE.view === "reader") {
      const book = resolveBook(STATE.bookId);
      if (!book) {
        el.innerHTML = "";
        return;
      }
      el.innerHTML = `
        ${spinePair(book.durationEn, cn(book.durationCn))}
        <span class="spine-rule"></span>
        ${spinePair(book.themeEn, cn(book.themeCn))}`;
      return;
    }
    if (STATE.view === "library") {
      el.innerHTML = spinePair("Category", catCn);
      return;
    }
    if (STATE.view === "services") {
      el.innerHTML = spinePair("Services", STATE.script === "sc" ? "服务" : "服務");
      return;
    }
    if (STATE.view === "favourites") {
      el.innerHTML = spinePair("Saved", "收藏");
      return;
    }
    if (STATE.view === "calendar") {
      el.innerHTML = spinePair(t.month, "月");
      return;
    }
    if (STATE.view === "plans") {
      el.innerHTML = spinePair("Premium", STATE.script === "sc" ? "会员" : "會員");
      return;
    }
    if (STATE.view === "legal") {
      el.innerHTML = spinePair("Terms", STATE.script === "sc" ? "条款" : "條款");
      return;
    }
    el.innerHTML = spinePair(userName(), "我");
  }

  function renderDock() {
    const t = ui();
    const dock = document.getElementById("dock");
    if (!dock) return;
    const tabs = [
      ["reader", "read", t.read],
      ["library", "library", t.library],
      ["services", "services", t.services],
      ["calendar", "calendar", t.calendar],
      ["profile", "you", dockUserName()]
    ];
    dock.innerHTML = tabs
      .map(([view, icon, label]) => {
        const active =
          STATE.view === view || (view === "profile" && (STATE.view === "plans" || STATE.view === "legal" || STATE.view === "favourites"));
        return `
      <button type="button" data-go="${view}" ${active ? 'aria-current="page"' : ""}>
        ${ICONS[icon]}
        <span>${esc(label)}</span>
      </button>`;
      })
      .join("");
  }

  function renderContent() {
    const root = document.getElementById("content");
    if (!root) return;
    if (STATE.view === "reader") root.innerHTML = readerHTML();
    else if (STATE.view === "library") root.innerHTML = libraryHTML();
    else if (STATE.view === "services") root.innerHTML = servicesHTML();
    else if (STATE.view === "favourites") root.innerHTML = favouritesHTML();
    else if (STATE.view === "calendar") root.innerHTML = calendarHTML();
    else if (STATE.view === "plans") root.innerHTML = plansHTML();
    else if (STATE.view === "legal") root.innerHTML = legalHTML();
    else root.innerHTML = profileHTML();
  }

  function readerHTML() {
    const book = resolveBook(STATE.bookId);
    if (!book) {
      return `<header class="row-top"><div class="pills"><span class="pill">Read</span></div></header>
        <p class="disclaimer">${esc(ui().emptyShelf)}</p>`;
    }
    if (STATE.bookId !== book.id) STATE.bookId = book.id;
    if (isTodaysDaily(book)) recordUnlocked(book.id);
    const t = ui();
    const bilingual = STATE.bilingual;
    const d = todayIso();
    const log = logFor(d, book.id);
    const extra = STATE.extraOpen;
    const topLabel = isTodaysDaily(book) ? "DAILY READ" : book.topLabelEn || "ARCHIVE EDITION";

    const highlights = (book.highlights || [])
      .map(
        (h) => `
      <article class="principle">
        <div class="num">${h.num}</div>
        <h3>${esc(h.titleEn)}</h3>
        <p class="concept">${esc(h.conceptEn)}</p>
        <p class="plain">${esc(h.plainEn)}</p>
        ${bilingual ? `<p class="plain cn-only">${esc(cn(h.plainCn))}</p>` : ""}
      </article>`
      )
      .join("");

    const extras = (book.extraHighlights || [])
      .map(
        (h) => `
      <article class="principle">
        <div class="num">${h.num}</div>
        <h3>${esc(h.titleEn)}</h3>
        <p class="concept">${esc(h.conceptEn)}</p>
        <p class="plain">${esc(h.plainEn)}</p>
        ${bilingual ? `<p class="plain cn-only">${esc(cn(h.plainCn))}</p>` : ""}
      </article>`
      )
      .join("");

    const saved = isSaved(book.id);
    const streak = readingStreak();
    const streakPill = streak.current >= 1
      ? `<span class="pill streak-pill">${streak.current}d streak</span>`
      : "";
    return `
      <header class="row-top">
        <div class="pills">
          <span class="pill">${esc(topLabel)} <span class="sep">|</span> ${esc(book.categoryEn)}</span>
          ${streakPill}
        </div>
        <button type="button" class="heart" data-save="${esc(book.id)}" aria-pressed="${saved ? "true" : "false"}" aria-label="${esc(saved ? t.saved : t.save)}">${ICONS.fav}</button>
      </header>
      <div class="title-block">
        <h1>${posterTitleLines(book).map((l) => esc(l)).join("<br>")}</h1>
        ${bilingual ? `<p class="title-cn cn-only">${esc(cn(book.titleCn))}</p>` : ""}
        <p class="author">${esc(book.authorLine)}</p>
      </div>
      ${
        AUTH.user && AUTH.user.plan === "admin" && "speechSynthesis" in window
          ? `<div class="audio-bar">
              <button type="button" class="audio-btn primary" data-audio-toggle="${esc(book.id)}">${
                AUTH.audioPlaying && AUTH.audioBookId === book.id
                  ? AUTH.audioPaused
                    ? "▶ Resume"
                    : "❚❚ Pause"
                  : "▶ Listen (Admin)"
              }</button>
              ${AUTH.audioPlaying && AUTH.audioBookId === book.id ? `<button type="button" class="audio-btn" data-audio-stop>■ Stop</button>` : ""}
              <button type="button" class="audio-btn" data-audio-rate>${AUTH.audioRate}×</button>
              <button type="button" class="audio-btn" data-audio-lang>${
                AUTH.audioLang === "yue" ? "粵語" : AUTH.audioLang === "zh" ? "普通話" : "EN"
              }</button>
            </div>`
          : ""
      }
      <div class="ornament"><span class="dot"></span></div>
      <blockquote class="quote">${esc(book.quoteEn)}</blockquote>
      ${bilingual ? `<p class="quote-cn cn-only">${esc(cn(book.quoteCn))}</p>` : ""}
      <div class="share-row">
        <button type="button" class="share-btn" data-share-quote="${esc(book.id)}">Share quote</button>
      </div>
      <p class="section-label">${esc(t.coreThesis)}</p>
      <p class="thesis">${esc(book.thesisEn)}</p>
      ${bilingual ? `<p class="thesis-cn cn-only">${esc(cn(book.thesisCn))}</p>` : ""}

      <section class="module" id="chapter">
        <div class="module-head">
          <p class="kicker">${esc(t.chapter)} <span class="sep">|</span> ${esc(book.categoryEn)}</p>
        </div>
        ${highlights}
      </section>

      <section class="module">
        <div class="module-head">
          <p class="kicker">${esc(t.extra)}</p>
          <button type="button" class="toggle" data-extra>${esc(extra ? t.extraClose : t.extraOpen)}</button>
        </div>
        <div class="extra-list ${extra ? "open" : ""}">${extras}</div>
        ${extra ? `<button type="button" class="toggle" data-extra>${esc(t.extraClose)}</button>` : ""}
      </section>

      ${
        bilingual
          ? `<section class="module cn-only" id="east">
        <div class="module-head">
          <p class="kicker">${esc(t.east)}</p>
        </div>
        <p class="east-quote">${esc(cn(book.easternResonance.quote))}</p>
        <p class="east-source">${esc(cn(book.easternResonance.source))}</p>
        <p class="prose-cn">${esc(cn(book.easternResonance.commentary))}</p>
      </section>`
          : ""
      }

      <section class="module" id="practice">
        <div class="module-head"><p class="kicker">${esc(t.practice)}</p></div>
        <p class="practice-prompt">${esc(book.actionPromptEn)}</p>
        ${bilingual ? `<p class="prose-cn cn-only">${esc(cn(book.actionPromptCn))}</p>` : ""}
        <div class="check-row">
          <button type="button" class="check" data-practice aria-pressed="${log.practice ? "true" : "false"}" aria-label="${esc(t.practice)}"></button>
          <span class="check-meta">${esc(t.today)}</span>
        </div>
        <textarea class="journal" data-journal placeholder="${esc(t.journalPh)}">${esc(log.note)}</textarea>
      </section>

      <p class="disclaimer">${esc(t.disclaimer)}</p>
    `;
  }

  function catalogRowHTML(b, t, bilingual, showCat) {
    const mark = !canRead(b) ? `<span class="mark pro">${esc(t.pro)}</span>` : "";
    const readIcon = isBookRead(b.id)
      ? `<span class="read-mark" title="${esc(t.statusRead)}" aria-label="${esc(t.statusRead)}">${ICONS.read}</span>`
      : "";
    return `
        <li>
          <button type="button" class="catalog-row" data-open="${esc(b.id)}">
            <span>
              <h2><span class="title-text">${esc(bookTitleFlat(b))}</span>${readIcon}</h2>
              ${bilingual ? `<p class="cn cn-only">${esc(cn(b.titleCn))}</p>` : ""}
              <p class="by">${esc(b.authorLine)}</p>
              ${showCat ? `<p class="by cat-kicker">${esc(b.categoryEn)}</p>` : ""}
            </span>
            ${mark}
          </button>
        </li>`;
  }

  function chipHTML(c, t) {
    const pressed = STATE.filter === c;
    if (c === "ALL") {
      return `<button type="button" class="chip chip-all" data-filter="ALL" aria-pressed="${pressed}">${esc(t.all)}</button>`;
    }
    const lines = CHIP_LINES[c] || [c];
    const inner = lines.map((line) => `<span class="chip-line">${esc(line)}</span>`).join("");
    return `<button type="button" class="chip" data-filter="${esc(c)}" aria-pressed="${pressed}">${inner}</button>`;
  }

  function libraryHTML() {
    const t = ui();
    const bilingual = STATE.bilingual;
    const cats = categories();
    const chips = [`ALL`, ...cats].map((c) => chipHTML(c, t)).join("");

    const q = (STATE.query || "").trim();
    const browsingAll = STATE.filter === "ALL" && !q;
    const books = browsingAll ? allShelfBooks() : filteredBooks();
    let items;
    if (!books.length) {
      items = `<p class="quiet-note">${esc(t.noBooks)}</p>`;
    } else {
      const showCat = STATE.filter === "ALL";
      items = `<ul class="catalog">${books.map((b) => catalogRowHTML(b, t, bilingual, showCat)).join("")}</ul>`;
    }
    const count = !books.length ? "" : `<p class="lib-count">${books.length} ${esc(t.volumes)}</p>`;

    const gated = STATE.gateId ? bookById(STATE.gateId) : null;
    const gate = gated
      ? `<div class="gate">
          <p>${esc(t.gate)}</p>
          <p class="author" style="margin-top:6px">${esc(bookTitleFlat(gated))}</p>
          <div class="gate-actions">
            <button type="button" class="export" data-go="plans">${esc(t.upgradePro)}</button>
            <button type="button" class="linkish" data-go="profile">${esc(userName())}</button>
          </div>
        </div>`
      : "";

    return `
      <header class="row-top">
        <div class="pills"><span class="pill">Library <span class="sep">|</span> ${esc(t.canon)}</span></div>
      </header>
      ${gate}
      <div class="search-wrap">
        <input class="search" type="search" value="${esc(STATE.query)}" placeholder="Search 250 books, topics, authors, or 中文…" data-search />
        ${STATE.query ? `<button type="button" class="search-clear" data-clear-search aria-label="Clear search">×</button>` : ""}
      </div>
      <div class="chips">${chips}</div>
      ${count}
      ${items}
    `;
  }

  function servicesHTML() {
    const isZh = !!STATE.bilingual;
    const isSc = STATE.script === "sc";
    const copy = isZh
      ? isSc
        ? {
            pillLeft: "服务",
            pillRight: "认证人生教练",
            title: "人生与亲密关系教练",
            lead: "由认证人生教练主理的私密一对一面对面咨询——将阅读洞见转化为真实改变，无论你正面对感情瓶颈、走出失恋，还是寻找更清晰的人生方向。",
            c1Title: "亲密关系教练",
            c1Body: "由认证人生教练陪伴你觉察依附模式、提升沟通质素、建立健康界线，深化彼此的情感连结。",
            c2Title: "人生教练",
            c2Body: "透过有系统的一对一引导，理清个人目标、情绪习惯、自信与日常重要决定。",
            c3Title: "伴侣与疗愈咨询",
            c3Body: "为伴侣提供平静中立的对话空间，或在关系转折与放下之际，给予温柔而踏实的面对面支持。",
            bookKicker: "预约咨询",
            bookSub: "所有咨询均为面对面进行。请留下你的理想时段与 WhatsApp，我们将尽快与你确认预约。",
            opt1: "亲密关系教练",
            opt2: "人生教练",
            opt3: "伴侣咨询",
            opt4: "失恋与情绪疗愈支持",
            waPh: "WhatsApp 号码（例：+852 9123 4567）",
            timePh: "理想日期与时段（例：平日晚上或星期六下午）",
            promoPh: "优惠码（选填）",
            notesPh: "你想在咨询中聚焦的主题？（选填）",
            cta: "预约面对面咨询",
            ctaBusy: "正在提交预约…",
            reqKicker: "你的预约记录",
            inPerson: "面对面咨询",
            promoLabel: "优惠码：",
            statusMap: { pending: "待确认", confirmed: "已确认", completed: "已完成", cancelled: "已取消" }
          }
        : {
            pillLeft: "服務",
            pillRight: "認證人生教練",
            title: "人生與親密關係教練",
            lead: "由認證人生教練主理的私密一對一面對面諮詢——將閱讀洞見轉化為真實改變，無論你正面對感情瓶頸、走出失戀，還是尋找更清晰的人生方向。",
            c1Title: "親密關係教練",
            c1Body: "由認證人生教練陪伴你覺察依附模式、提升溝通質素、建立健康界線，深化彼此的情感連結。",
            c2Title: "人生教練",
            c2Body: "透過有系統的一對一引導，理清個人目標、情緒習慣、自信與日常重要決定。",
            c3Title: "伴侶與療癒諮詢",
            c3Body: "為伴侶提供平靜中立的對話空間，或在關係轉折與放下之際，給予溫柔而踏實的面對面支援。",
            bookKicker: "預約諮詢",
            bookSub: "所有諮詢均為面對面進行。請留下你的理想時段與 WhatsApp，我們將盡快與你確認預約。",
            opt1: "親密關係教練",
            opt2: "人生教練",
            opt3: "伴侶諮詢",
            opt4: "失戀與情緒療癒支援",
            waPh: "WhatsApp 號碼（例：+852 9123 4567）",
            timePh: "理想日期與時段（例：平日晚上或星期六下午）",
            promoPh: "優惠碼（選填）",
            notesPh: "你想在諮詢中聚焦的主題？（選填）",
            cta: "預約面對面諮詢",
            ctaBusy: "正在提交預約…",
            reqKicker: "你的預約記錄",
            inPerson: "面對面諮詢",
            promoLabel: "優惠碼：",
            statusMap: { pending: "待確認", confirmed: "已確認", completed: "已完成", cancelled: "已取消" }
          }
      : {
          pillLeft: "Services",
          pillRight: "Certified Coaching",
          title: "Life & Relationship Coaching",
          lead: "Private, grounded 1-on-1 in-person coaching led by a certified life coach — designed to turn insight into real change, whether you are navigating a relationship, rebuilding after heartbreak, or seeking clearer direction in life.",
          c1Title: "Relationship Coaching",
          c1Body: "Work with a certified life coach to understand attachment patterns, strengthen communication, set healthy boundaries, and build deeper emotional intimacy.",
          c2Title: "Life Coaching",
          c2Body: "Gain clarity on personal goals, emotional habits, confidence, and everyday decisions with structured 1-on-1 support.",
          c3Title: "Couples & Healing Sessions",
          c3Body: "A calm, neutral space for partners to reconnect — or compassionate in-person guidance through transitions and letting go.",
          bookKicker: "Book a session",
          bookSub: "All coaching sessions are held in person. Share your preferred time and WhatsApp below and we will confirm your slot.",
          opt1: "Relationship Coaching",
          opt2: "Life Coaching",
          opt3: "Couples Session",
          opt4: "Breakup & Healing Support",
          waPh: "WhatsApp number (e.g. +852 9123 4567)",
          timePh: "Preferred day & time (e.g. Weekday evenings)",
          promoPh: "Promo code (optional)",
          notesPh: "What would you like to focus on? (optional)",
          cta: "Book a session",
          ctaBusy: "Sending request…",
          reqKicker: "Your booking requests",
          inPerson: "In-Person",
          promoLabel: "Promo: ",
          statusMap: { pending: "Pending", confirmed: "Confirmed", completed: "Completed", cancelled: "Cancelled" }
        };

    const serviceNameMap = {
      "Relationship Coaching": copy.opt1,
      "Life Coaching": copy.opt2,
      "Couples Session": copy.opt3,
      "Breakup & Healing Support": copy.opt4
    };

    const msgBanner = AUTH.bookingMsg
      ? `<div class="banner-note${AUTH.bookingMsgError ? " error" : ""}">${esc(AUTH.bookingMsg)}</div>`
      : "";

    const myBookings = AUTH.bookings.length
      ? `<section class="module" style="margin-top:22px;">
          <p class="kicker">${esc(copy.reqKicker)}</p>
          <div class="booking-list">
            ${AUTH.bookings
              .map((b) => {
                const st = String(b.status || "pending");
                const label = copy.statusMap[st] || (st.charAt(0).toUpperCase() + st.slice(1));
                const sName = serviceNameMap[b.serviceType] || b.serviceType;
                return `<div class="booking-item">
                  <div class="booking-item-top">
                    <strong>${esc(sName)}</strong>
                    <span class="booking-status status-${esc(st)}">${esc(label)}</span>
                  </div>
                  <p class="booking-meta">${esc(copy.inPerson)} · ${esc(b.preferredTime)}${b.whatsapp ? ` · WhatsApp ${esc(b.whatsapp)}` : ""}</p>
                  ${b.promoCode ? `<p class="booking-meta" style="color:#f3d79b;">${esc(copy.promoLabel)}${esc(b.promoCode)}${b.promoOffer ? ` (${esc(b.promoOffer)})` : ""}</p>` : ""}
                  ${b.notes ? `<p class="booking-note">${esc(b.notes)}</p>` : ""}
                </div>`;
              })
              .join("")}
          </div>
        </section>`
      : "";

    return `
      <header class="row-top">
        <div class="pills"><span class="pill">${esc(copy.pillLeft)} <span class="sep">|</span> ${esc(copy.pillRight)}</span></div>
      </header>
      <h1 class="month-name">${esc(copy.title)}</h1>
      <div class="ornament"><span class="dot"></span></div>

      <p class="service-lead">${esc(copy.lead)}</p>

      <div class="service-cards">
        <div class="service-card">
          <span class="kicker">${esc(copy.c1Title)}</span>
          <p>${esc(copy.c1Body)}</p>
        </div>
        <div class="service-card">
          <span class="kicker">${esc(copy.c2Title)}</span>
          <p>${esc(copy.c2Body)}</p>
        </div>
        <div class="service-card">
          <span class="kicker">${esc(copy.c3Title)}</span>
          <p>${esc(copy.c3Body)}</p>
        </div>
      </div>

      <section class="module" style="margin-top:20px;">
        <p class="kicker">${esc(copy.bookKicker)}</p>
        <p class="service-sub">${esc(copy.bookSub)}</p>
        ${msgBanner}
        <form class="splash-form" data-booking-form style="margin-top:12px;">
          <select class="splash-field service-select" name="serviceType" required>
            <option value="Relationship Coaching">${esc(copy.opt1)}</option>
            <option value="Life Coaching">${esc(copy.opt2)}</option>
            <option value="Couples Session">${esc(copy.opt3)}</option>
            <option value="Breakup & Healing Support">${esc(copy.opt4)}</option>
          </select>
          <input class="splash-field" type="tel" name="whatsapp" placeholder="${esc(copy.waPh)}" autocomplete="tel" required />
          <input class="splash-field" type="text" name="preferredTime" placeholder="${esc(copy.timePh)}" required />
          <input class="splash-field" type="text" name="promoCode" placeholder="${esc(copy.promoPh)}" autocomplete="off" autocapitalize="characters" />
          <textarea class="journal" name="notes" placeholder="${esc(copy.notesPh)}" style="min-height:76px;"></textarea>
          <button type="submit" class="splash-cta" ${AUTH.bookingBusy ? "disabled" : ""}>${esc(AUTH.bookingBusy ? copy.ctaBusy : copy.cta)}</button>
        </form>
      </section>

      ${myBookings}
    `;
  }

  function favouritesHTML() {
    const t = ui();
    const bilingual = STATE.bilingual;
    const isSc = STATE.script === "sc";
    const copy = bilingual
      ? isSc
        ? { pillLeft: "收藏", pillRight: "已收藏", back: "← 返回 ", title: "我的收藏", empty: "暂时还没有收藏的书籍。" }
        : { pillLeft: "收藏", pillRight: "已收藏", back: "← 返回 ", title: "我的收藏", empty: "暫時還沒有收藏的書籍。" }
      : { pillLeft: t.favourites, pillRight: t.saved, back: "← Back to ", title: t.favourites, empty: t.noSaved };
    const books = savedIds()
      .map((id) => BOOKS.find((b) => b.id === id))
      .filter(Boolean);
    const items = books.map((b) => catalogRowHTML(b, t, bilingual, false)).join("");

    return `
      <header class="row-top">
        <div class="pills"><span class="pill">${esc(copy.pillLeft)} <span class="sep">|</span> ${esc(copy.pillRight)}</span></div>
      </header>
      <button type="button" class="back-link" data-go="profile">${esc(copy.back)}${esc(userName())}</button>
      <h1 class="month-name">${esc(copy.title)}</h1>
      <div class="ornament"><span class="dot"></span></div>
      <ul class="catalog">${items || `<li class="quiet-note">${esc(copy.empty)}</li>`}</ul>
    `;
  }

  function calendarHTML() {
    const t = ui();
    const y = STATE.calYear;
    const m = STATE.calMonth;
    const first = new Date(y, m, 1);
    const startPad = first.getDay();
    const daysIn = new Date(y, m + 1, 0).getDate();
    const monthName = first.toLocaleString("en-US", { month: "long" });
    const monthCn = MONTHS_CN[STATE.script][m];
    const selected = STATE.selectedDate;
    const today = todayIso();
    const dow = ["S", "M", "T", "W", "T", "F", "S"];

    let cells = "";
    for (let i = 0; i < startPad; i++) cells += `<td class="empty"></td>`;
    for (let d = 1; d <= daysIn; d++) {
      const iso = isoDate(new Date(y, m, d));
      const has = STATE.logs[iso] && Object.keys(STATE.logs[iso]).length;
      const isToday = iso === today;
      const isSel = iso === selected;
      const cls = [isToday ? "today" : "", isSel ? "selected" : ""].filter(Boolean).join(" ");
      const mark = isToday ? `<span class="dot-pollen"></span>` : has ? `<span class="dot-log"></span>` : "";
      cells += `<td class="${cls}"><button type="button" data-day="${iso}">${d}${mark}</button></td>`;
    }
    const total = startPad + daysIn;
    const remainder = (7 - (total % 7)) % 7;
    for (let i = 0; i < remainder; i++) cells += `<td class="empty"></td>`;

    let rows = "";
    const all = cells.match(/<td[\s\S]*?<\/td>/g) || [];
    for (let i = 0; i < all.length; i += 7) {
      rows += `<tr>${all.slice(i, i + 7).join("")}</tr>`;
    }

    const dayLogs = STATE.logs[selected] || {};
    const entries = Object.entries(dayLogs).filter(([, log]) => isActiveLog(log));
    const nRead = entries.filter(([, log]) => log.read).length;
    const nApplied = entries.filter(([, log]) => log.practice).length;
    const books = entries
      .map(([id, log]) => {
        const b = bookById(id);
        if (!b) return "";
        const status = log.practice ? t.statusPractice : log.read ? t.statusRead : t.statusNoted;
        const note =
          log.note && log.note.trim()
            ? `<blockquote class="inspect-note">${esc(quotedNote(log.note))}</blockquote>`
            : "";
        return `
        <article class="inspect-book">
          <p class="inspect-cat">${esc(b.categoryEn)}</p>
          <h2 class="inspect-title">${esc(bookTitleFlat(b))}</h2>
          ${STATE.bilingual ? `<p class="cn cn-only">${esc(cn(b.titleCn))}</p>` : ""}
          <button type="button" class="inspect-open" data-open="${esc(b.id)}">${esc(t.openBook)}</button>
          <p class="inspect-status">${esc(status)}</p>
          ${note}
        </article>`;
      })
      .join("");

    return `
      <header class="row-top">
        <div class="pills"><span class="pill">Calendar <span class="sep">|</span> ${esc(monthName)}</span></div>
      </header>
      <div class="month-nav">
        <button type="button" data-cal="-1">Prev</button>
        <button type="button" data-cal="1">Next</button>
      </div>
      <h1 class="month-name">${esc(monthName)}</h1>
      ${STATE.bilingual ? `<p class="title-cn cn-only">${esc(monthCn)}</p>` : ""}
      <div class="ornament"><span class="dot"></span></div>
      <table class="cal">
        <thead><tr>${dow.map((d) => `<th>${d}</th>`).join("")}</tr></thead>
        <tbody>${rows}</tbody>
      </table>
      <div class="inspector">
        <p class="inspect-head">${esc(t.dateLog)} <span class="slash">//</span> ${esc(selected)}</p>
        <p class="inspect-counts">${nRead} ${esc(t.readUnit)} <span class="dot-sep">·</span> ${nApplied} ${esc(t.appliedUnit)}</p>
        ${books || `<p class="empty-inspect">${esc(t.emptyDay)}</p>`}
      </div>
    `;
  }

  function profileHTML() {
    const t = ui();
    const isZh = !!STATE.bilingual;
    const isSc = STATE.script === "sc";
    const c = isZh
      ? isSc
        ? {
            pill: "个人档案",
            weekly: "每周回顾",
            booksRead: "已读书籍",
            practices: "已实践",
            streak: "连续天数",
            best: "最佳记录",
            weeklyEmpty: "本周还没有阅读记录。",
            weeklyNotePh: "写下你这一周的感情与自我觉察…",
            exportBtn: "导出笔记",
            favKicker: "我的收藏",
            noSaved: "暂时还没有收藏的书籍。",
            savedOne: "已收藏 1 本书",
            savedMany: (n) => `已收藏 ${n} 本书`,
            viewBtn: "查看",
            membership: "会员资格",
            freeUser: "免费用户",
            proMem: "Premium 会员",
            planAdmin: "主管理员",
            planYearly: "年费方案",
            planMonthly: "月费方案",
            planManual: "礼遇会员",
            planPromo: "优惠体验",
            renews: "续订日期：",
            ends: "到期日期：",
            opening: "正在开启…",
            manage: "管理订阅",
            adminBtn: "管理后台",
            active: "使用中",
            upgradeBtn: "升级 Premium",
            langKicker: "语言显示",
            langOn: "中英双语",
            langOff: "仅显示英文",
            scriptKicker: "中文字体",
            trad: "繁体中文",
            simp: "简体中文",
            account: "账户",
            logout: "登出",
            pwKicker: "密码",
            cancel: "取消",
            change: "更改",
            curPwPh: "当前密码",
            newPwPh: "新密码（至少 8 个字符）",
            saving: "正在保存…",
            savePw: "保存新密码",
            promoKicker: "优惠码",
            promoActive: "Premium 优惠体验使用中",
            promoHint: "输入优惠码解锁 Premium 会员",
            addCode: "输入优惠码",
            promoPh: "请输入优惠码",
            applying: "正在套用…",
            applyPromo: "套用优惠码",
            legal: "隐私与条款",
            support: "客服支持：",
            disclaimer: "所有内容仅供自我反思与成长参考，并不替代专业心理或医疗咨询。",
            brand: "恋爱脑 · Love Brain",
            milestones: {
              30: "已连续 30 天以上用心经营亲密关系。",
              14: "稳步坚持两周，让爱与清晰成为习惯。",
              7: "连续 7 天为更好的关系迈出一步。",
              3: "温柔的每日阅读节奏正在形成。"
            }
          }
        : {
            pill: "個人檔案",
            weekly: "每週回顧",
            booksRead: "已讀書籍",
            practices: "已實踐",
            streak: "連續天數",
            best: "最佳紀錄",
            weeklyEmpty: "本週還沒有閱讀記錄。",
            weeklyNotePh: "寫下你這一週的感情與自我覺察…",
            exportBtn: "匯出筆記",
            favKicker: "我的收藏",
            noSaved: "暫時還沒有收藏的書籍。",
            savedOne: "已收藏 1 本書",
            savedMany: (n) => `已收藏 ${n} 本書`,
            viewBtn: "查看",
            membership: "會員資格",
            freeUser: "免費用戶",
            proMem: "Premium 會員",
            planAdmin: "主管理員",
            planYearly: "年費方案",
            planMonthly: "月費方案",
            planManual: "禮遇會員",
            planPromo: "優惠體驗",
            renews: "續訂日期：",
            ends: "到期日期：",
            opening: "正在開啟…",
            manage: "管理訂閱",
            adminBtn: "管理後台",
            active: "使用中",
            upgradeBtn: "升級 Premium",
            langKicker: "語言顯示",
            langOn: "中英雙語",
            langOff: "僅顯示英文",
            scriptKicker: "中文字體",
            trad: "繁體中文",
            simp: "簡體中文",
            account: "帳戶",
            logout: "登出",
            pwKicker: "密碼",
            cancel: "取消",
            change: "更改",
            curPwPh: "目前密碼",
            newPwPh: "新密碼（至少 8 個字元）",
            saving: "正在儲存…",
            savePw: "儲存新密碼",
            promoKicker: "優惠碼",
            promoActive: "Premium 優惠體驗使用中",
            promoHint: "輸入優惠碼解鎖 Premium 會員",
            addCode: "輸入優惠碼",
            promoPh: "請輸入優惠碼",
            applying: "正在套用…",
            applyPromo: "套用優惠碼",
            legal: "私隱與條款",
            support: "客戶支援：",
            disclaimer: "所有內容僅供自我反思與成長參考，並不替代專業心理或醫療諮詢。",
            brand: "戀愛腦 · Love Brain",
            milestones: {
              30: "已連續 30 天以上用心經營親密關係。",
              14: "穩步堅持兩週，讓愛與清晰成為習慣。",
              7: "連續 7 天為更好的關係邁出一步。",
              3: "溫柔的每日閱讀節奏正在形成。"
            }
          }
      : {
          pill: "Profile",
          weekly: t.weekly,
          booksRead: t.booksRead,
          practices: t.practices,
          streak: "Streak",
          best: "Best",
          weeklyEmpty: t.weeklyEmpty,
          weeklyNotePh: t.weeklyNotePh,
          exportBtn: t.export,
          favKicker: t.favourites,
          noSaved: t.noSaved,
          savedOne: "1 saved book",
          savedMany: (n) => `${n} saved books`,
          viewBtn: "View",
          membership: t.membership,
          freeUser: t.free,
          proMem: t.proMem,
          planAdmin: "Master Admin",
          planYearly: "Yearly",
          planMonthly: "Monthly",
          planManual: "Complimentary",
          planPromo: "Promo",
          renews: "Renews ",
          ends: "Ends ",
          opening: "Opening…",
          manage: t.managePro,
          adminBtn: "Admin",
          active: "Active",
          upgradeBtn: t.pro,
          langKicker: t.bilingual,
          langOn: t.bilingualOn,
          langOff: t.bilingualOff,
          scriptKicker: t.script,
          trad: "Traditional",
          simp: "Simplified",
          account: t.account,
          logout: t.logout,
          pwKicker: "Password",
          cancel: "Cancel",
          change: "Change",
          curPwPh: "Current password",
          newPwPh: "New password (8+ characters)",
          saving: "Saving…",
          savePw: "Save new password",
          promoKicker: "Promo code",
          promoActive: "Promo Premium active",
          promoHint: "Redeem a code for Premium access",
          addCode: "Add code",
          promoPh: "Enter promo code",
          applying: "Applying…",
          applyPromo: "Apply promo code",
          legal: "Privacy & Terms",
          support: "Support: ",
          disclaimer: t.disclaimer,
          brand: "Love Brain",
          milestones: null
        };

    const stats = weekStats();
    const ids = [];
    stats.rows.forEach((r) => {
      if (!ids.includes(r.id)) ids.push(r.id);
    });
    const list = ids.length
      ? `<ul class="week-list">${ids
          .map((id) => {
            const b = bookById(id);
            if (!b) return "";
            const locked = !canRead(b);
            return `<li>
          <button type="button" class="week-open" data-open="${esc(id)}">
            <span>${esc(bookTitleFlat(b))}</span>
            ${locked ? `<span class="mark pro">${esc(t.pro)}</span>` : ""}
          </button>
        </li>`;
          })
          .join("")}</ul>`
      : `<p class="empty-inspect">${esc(c.weeklyEmpty)}</p>`;

    const isPro = STATE.membership === "pro";
    const userPlan = AUTH.user && AUTH.user.plan ? String(AUTH.user.plan) : "";
    const planLabel =
      isPro && userPlan === "admin"
        ? `${c.proMem} · ${c.planAdmin}`
        : isPro && userPlan === "yearly"
        ? `${c.proMem} · ${c.planYearly}`
        : isPro && userPlan === "monthly"
        ? `${c.proMem} · ${c.planMonthly}`
        : isPro && userPlan === "manual"
        ? `${c.proMem} · ${c.planManual}`
        : isPro && userPlan === "promo"
        ? `${c.proMem} · ${c.planPromo}`
        : isPro
        ? c.proMem
        : c.freeUser;

    let renewalNote = "";
    if (isPro && AUTH.user && AUTH.user.currentPeriodEnd && userPlan !== "admin" && userPlan !== "manual") {
      try {
        const renewDate = new Date(Number(AUTH.user.currentPeriodEnd) * 1000).toLocaleDateString(isZh ? "zh-HK" : "en-US", {
          month: "short",
          day: "numeric",
          year: "numeric"
        });
        const dateVerb = userPlan === "promo" ? c.ends : c.renews;
        renewalNote = `<p style="margin-top:2px;font-size:12px;opacity:0.65;">${esc(dateVerb)}${esc(renewDate)}</p>`;
      } catch {
        renewalNote = "";
      }
    }

    const membershipAction = isPro
      ? AUTH.user && AUTH.user.hasBillingPortal
        ? `<button type="button" class="plan-btn subtle" data-portal ${AUTH.portalBusy ? "disabled" : ""}>${
            AUTH.portalBusy ? esc(c.opening) : esc(c.manage)
          }</button>`
        : userPlan === "admin"
        ? `<a class="plan-btn subtle" href="/dash" style="text-decoration:none;">${esc(c.adminBtn)}</a>`
        : `<span class="plan-btn subtle" aria-label="${esc(c.active)}">${esc(c.active)}</span>`
      : `<button type="button" class="plan-btn" data-go="plans">${esc(c.upgradeBtn)}</button>`;

    const banner = AUTH.banner
      ? `<div class="banner-note${AUTH.bannerError ? " error" : ""}">${esc(AUTH.banner)}</div>`
      : "";

    const accountRow = AUTH.user
      ? `<div class="setting">
          <div>
            <span class="kicker">${esc(c.account)}</span>
            <p>${esc(AUTH.user.email)}</p>
          </div>
          <button type="button" class="plan-btn subtle" data-logout>${esc(c.logout)}</button>
        </div>
        <div class="setting">
          <div>
            <span class="kicker">${esc(c.pwKicker)}</span>
            ${AUTH.pwMsg ? `<p class="banner-note${AUTH.pwMsgError ? " error" : ""}">${esc(AUTH.pwMsg)}</p>` : "<p>••••••••</p>"}
          </div>
          <button type="button" class="plan-btn subtle" data-pw-toggle>${AUTH.pwOpen ? esc(c.cancel) : esc(c.change)}</button>
        </div>
        ${
          AUTH.pwOpen
            ? `<form class="splash-form" data-pw-form style="margin:8px 0 16px;">
                <input class="splash-field" type="password" name="currentPassword" placeholder="${esc(c.curPwPh)}" autocomplete="current-password" required />
                <input class="splash-field" type="password" name="newPassword" placeholder="${esc(c.newPwPh)}" autocomplete="new-password" required />
                <button type="submit" class="splash-cta" ${AUTH.pwBusy ? "disabled" : ""}>${AUTH.pwBusy ? esc(c.saving) : esc(c.savePw)}</button>
              </form>`
            : ""
        }
        <div class="setting">
          <div>
            <span class="kicker">${esc(c.promoKicker)}</span>
            ${
              AUTH.promoMsg
                ? `<p class="banner-note${AUTH.promoMsgError ? " error" : ""}">${esc(AUTH.promoMsg)}</p>`
                : isPro && userPlan === "promo"
                ? `<p>${esc(c.promoActive)}</p>`
                : `<p>${esc(c.promoHint)}</p>`
            }
          </div>
          <button type="button" class="plan-btn subtle" data-promo-toggle>${AUTH.promoOpen ? esc(c.cancel) : esc(c.addCode)}</button>
        </div>
        ${
          AUTH.promoOpen
            ? `<form class="splash-form" data-promo-form style="margin:8px 0 16px;">
                <input class="splash-field" type="text" name="promoCode" placeholder="${esc(c.promoPh)}" autocomplete="off" autocapitalize="characters" required />
                <button type="submit" class="splash-cta" ${AUTH.promoBusy ? "disabled" : ""}>${AUTH.promoBusy ? esc(c.applying) : esc(c.applyPromo)}</button>
              </form>`
            : ""
        }`
      : "";

    return `
      <header class="row-top">
        <div class="pills"><span class="pill">${esc(c.pill)} <span class="sep">|</span> ${esc(userName())}</span></div>
      </header>
      <h1 class="month-name">${esc(userName())}</h1>
      <div class="ornament"><span class="dot"></span></div>
      ${banner}

      <section class="module profile-weekly">
        <p class="kicker">${esc(c.weekly)}</p>
        ${(() => {
          const streak = readingStreak();
          let msText = streak.milestone;
          if (c.milestones) {
            if (streak.current >= 30) msText = c.milestones[30];
            else if (streak.current >= 14) msText = c.milestones[14];
            else if (streak.current >= 7) msText = c.milestones[7];
            else if (streak.current >= 3) msText = c.milestones[3];
            else msText = "";
          }
          const unit = isZh ? "天" : "d";
          return `
            <div class="metrics">
              <div class="metric"><b>${stats.books}</b><span>${esc(c.booksRead)}</span></div>
              <div class="metric"><b>${stats.practices}</b><span>${esc(c.practices)}</span></div>
              <div class="metric"><b>${streak.current}${unit}</b><span>${esc(c.streak)}</span></div>
              <div class="metric"><b>${streak.best}${unit}</b><span>${esc(c.best)}</span></div>
            </div>
            ${msText ? `<p class="streak-note">${esc(msText)}</p>` : ""}
          `;
        })()}
        ${list}
        <textarea class="journal" data-weeknote placeholder="${esc(c.weeklyNotePh)}">${esc(STATE.weeklyNote)}</textarea>
        <button type="button" class="export" data-export>${esc(c.exportBtn)}</button>
      </section>

      <div class="setting">
        <div>
          <span class="kicker">${esc(c.favKicker)}</span>
          <p>${(() => {
            const count = savedIds().filter((id) => BOOKS.some((b) => b.id === id)).length;
            if (!count) return esc(c.noSaved);
            return count === 1 ? esc(c.savedOne) : esc(c.savedMany(count));
          })()}</p>
        </div>
        <button type="button" class="plan-btn subtle" data-go="favourites">${esc(c.viewBtn)}</button>
      </div>

      <div class="setting">
        <div>
          <span class="kicker">${esc(c.membership)}</span>
          <p>${esc(planLabel)}</p>
          ${renewalNote}
        </div>
        ${membershipAction}
      </div>
      <div class="setting">
        <div>
          <span class="kicker">${esc(c.langKicker)}</span>
          <p>${esc(STATE.bilingual ? c.langOn : c.langOff)}</p>
        </div>
        <div class="seg">
          <button type="button" data-bilingual="off" aria-pressed="${!STATE.bilingual}">EN</button>
          <button type="button" data-bilingual="on" aria-pressed="${STATE.bilingual}">EN+ZH</button>
        </div>
      </div>
      <div class="setting">
        <div>
          <span class="kicker">${esc(c.scriptKicker)}</span>
          <p>${esc(STATE.script === "sc" ? c.simp : c.trad)}</p>
        </div>
        <div class="seg">
          <button type="button" data-script="tc" aria-pressed="${STATE.script === "tc"}">${isZh ? "繁體" : "Trad"}</button>
          <button type="button" data-script="sc" aria-pressed="${STATE.script === "sc"}">${isZh ? "简体" : "Simp"}</button>
        </div>
      </div>
      ${
        AUTH.user
          ? `<div class="setting">
              <div>
                <span class="kicker">${isZh ? (isSc ? "每日阅读提醒" : "每日閱讀提醒") : "Daily reminder"}</span>
                ${
                  AUTH.pushMsg
                    ? `<p class="banner-note">${esc(AUTH.pushMsg)}</p>`
                    : `<p>${
                        AUTH.pushSubscribed
                          ? isZh
                            ? isSc
                              ? "每晚 9:30 推送（当天已读不打扰）"
                              : "每晚 9:30 推送（當天已讀不打擾）"
                            : "9:30 PM HKT (skipped if already read)"
                          : isZh
                          ? isSc
                            ? "每晚 9:30 温柔提醒阅读"
                            : "每晚 9:30 溫柔提醒閱讀"
                          : "Gentle 9:30 PM nudge if unread"
                      }</p>`
                }
              </div>
              <button type="button" class="plan-btn subtle" data-push-toggle ${AUTH.pushBusy ? "disabled" : ""}>${
                AUTH.pushBusy
                  ? "…"
                  : AUTH.pushSubscribed
                  ? isZh
                    ? "已開啟"
                    : "On"
                  : isZh
                  ? "開啟"
                  : "Turn on"
              }</button>
            </div>`
          : ""
      }
      ${accountRow}
      <div class="legal-links">
        <button type="button" data-go="legal">${esc(c.legal)}</button>
        <a href="mailto:${esc(SUPPORT_EMAIL)}">${esc(c.support)}${esc(SUPPORT_EMAIL)}</a>
      </div>
      <p class="disclaimer">${esc(c.disclaimer)}</p>
      <p class="version">${esc(c.brand)}</p>
    `;
  }

  function plansHTML() {
    const t = ui();
    const isZh = !!STATE.bilingual;
    const isSc = STATE.script === "sc";
    const c = isZh
      ? isSc
        ? {
            pillLeft: "会员方案",
            pillRight: "Premium",
            back: "← 返回 ",
            title: "恋爱脑 Premium",
            intro: "随时解锁全部 250 本亲密关系好书，并持续更新新书。你读过的每日免费书籍将永久免费保留。",
            already: (em) => `你已经是 Premium 会员，${em} 已解锁全部 250 本好书。`,
            opening: "正在开启…",
            manageBtn: "管理或更改方案",
            backProfile: "返回个人档案",
            openingCheckout: "正在跳转结账…",
            monthlyKicker: "月费方案",
            perMonth: "/ 月",
            monthlyDesc: "无限阅读全部 250 本好书，随时可取消。",
            chooseMonthly: "选择月费方案",
            yearlyKicker: "年费方案",
            saveBadge: "立省 HK$60",
            perYear: "/ 年",
            yearlyDesc: "全年无限阅读全部 250 本好书——相当于免费赠送 2 个月。",
            chooseYearly: "选择年费方案",
            legal: "隐私与条款",
            billingHelp: "账单客服：",
            footer: "由 Stripe 提供安全加密收款。所有内容仅供自我反思与成长参考。"
          }
        : {
            pillLeft: "會員方案",
            pillRight: "Premium",
            back: "← 返回 ",
            title: "戀愛腦 Premium",
            intro: "隨時解鎖全部 250 本親密關係好書，並持續更新新書。你讀過的每日免費書籍將永久免費保留。",
            already: (em) => `你已經是 Premium 會員，${em} 已解鎖全部 250 本好書。`,
            opening: "正在開啟…",
            manageBtn: "管理或更改方案",
            backProfile: "返回個人檔案",
            openingCheckout: "正在跳轉結帳…",
            monthlyKicker: "月費方案",
            perMonth: "/ 月",
            monthlyDesc: "無限閱讀全部 250 本好書，隨時可取消。",
            chooseMonthly: "選擇月費方案",
            yearlyKicker: "年費方案",
            saveBadge: "激慳 HK$60",
            perYear: "/ 年",
            yearlyDesc: "全年無限閱讀全部 250 本好書——相當於免費贈送 2 個月。",
            chooseYearly: "選擇年費方案",
            legal: "私隱與條款",
            billingHelp: "帳單支援：",
            footer: "由 Stripe 提供安全加密收款。所有內容僅供自我反思與成長參考。"
          }
      : {
          pillLeft: "Membership",
          pillRight: t.pro,
          back: "← Back to ",
          title: "Love Brain Premium",
          intro: "Unlock the whole library and read whenever you want to, with new books regularly added. Every daily book you read stays free forever.",
          already: (em) => `You are already a Premium member. All 250 volumes are unlocked for ${em}.`,
          opening: "Opening…",
          manageBtn: "Manage or Switch Plan",
          backProfile: "Back to Profile",
          openingCheckout: "Opening checkout…",
          monthlyKicker: "Monthly",
          perMonth: "/ month",
          monthlyDesc: "Full access to all 250 volumes. Cancel anytime.",
          chooseMonthly: "Choose Monthly",
          yearlyKicker: "Yearly",
          saveBadge: "Save HK$60",
          perYear: "/ year",
          yearlyDesc: "Full access to all 250 volumes for a full year — two months free.",
          chooseYearly: "Choose Yearly",
          legal: "Privacy & Terms",
          billingHelp: "Billing help: ",
          footer: `Secure billing by Stripe. ${t.disclaimer}`
        };

    const isPro = STATE.membership === "pro";
    const hasPortal = !!(AUTH.user && AUTH.user.hasBillingPortal);
    const err = AUTH.checkoutError
      ? `<div class="banner-note error">${esc(AUTH.checkoutError)}</div>`
      : "";

    const proActionBlock = isPro
      ? hasPortal
        ? `<div style="margin:14px 0 18px;"><button type="button" class="splash-cta" data-portal ${AUTH.portalBusy ? "disabled" : ""}>${
            AUTH.portalBusy ? esc(c.opening) : esc(c.manageBtn)
          }</button></div>`
        : `<div style="margin:14px 0 18px;"><button type="button" class="splash-cta" data-go="profile">${esc(c.backProfile)}</button></div>`
      : "";

    const monthlyBtn = isPro
      ? ""
      : `<button type="button" class="splash-cta" data-checkout="monthly" ${AUTH.checkoutBusy ? "disabled" : ""}>${
          AUTH.checkoutBusyPlan === "monthly" ? esc(c.openingCheckout) : esc(c.chooseMonthly)
        }</button>`;

    const yearlyBtn = isPro
      ? ""
      : `<button type="button" class="splash-cta" data-checkout="yearly" ${AUTH.checkoutBusy ? "disabled" : ""}>${
          AUTH.checkoutBusyPlan === "yearly" ? esc(c.openingCheckout) : esc(c.chooseYearly)
        }</button>`;

    return `
      <header class="row-top">
        <div class="pills"><span class="pill">${esc(c.pillLeft)} <span class="sep">|</span> ${esc(c.pillRight)}</span></div>
      </header>
      <button type="button" class="back-link" data-go="profile">${esc(c.back)}${esc(userName())}</button>
      <h1 class="month-name">${esc(c.title)}</h1>
      <div class="ornament"><span class="dot"></span></div>
      <p class="plans-intro">${esc(c.intro)}</p>
      ${err}
      ${
        isPro
          ? `<div class="banner-note">${esc(c.already(AUTH.user ? AUTH.user.email : ""))}</div>${proActionBlock}`
          : ""
      }
      <div class="plans-grid">
        <article class="plan-card">
          <div class="plan-card-head">
            <span class="kicker">${esc(c.monthlyKicker)}</span>
          </div>
          <p class="plan-price">HK$30<span>${esc(c.perMonth)}</span></p>
          <p class="plan-desc">${esc(c.monthlyDesc)}</p>
          ${monthlyBtn}
        </article>

        <article class="plan-card featured">
          <div class="plan-card-head">
            <span class="kicker">${esc(c.yearlyKicker)}</span>
            <span class="plan-badge">${esc(c.saveBadge)}</span>
          </div>
          <p class="plan-price">HK$300<span>${esc(c.perYear)}</span></p>
          <p class="plan-desc">${esc(c.yearlyDesc)}</p>
          ${yearlyBtn}
        </article>
      </div>
      <div class="legal-links">
        <button type="button" data-go="legal">${esc(c.legal)}</button>
        <a href="mailto:${esc(SUPPORT_EMAIL)}">${esc(c.billingHelp)}${esc(SUPPORT_EMAIL)}</a>
      </div>
      <p class="disclaimer">${esc(c.footer)}</p>
    `;
  }

  function legalHTML() {
    const t = ui();
    return `
      <header class="row-top">
        <div class="pills"><span class="pill">Love Brain <span class="sep">|</span> Privacy &amp; Terms</span></div>
      </header>
      <button type="button" class="back-link" data-go="profile">← Back to ${esc(userName())}</button>
      <h1 class="month-name">Privacy &amp; Terms</h1>
      <div class="ornament"><span class="dot"></span></div>

      <section class="legal-section">
        <h2>Privacy</h2>
        <p>We store only what is needed to run your account: your first name, email address, membership status, and your synced reading progress, saved books, and private notes.</p>
        <p>We never sell or share your personal details or private reflections. All payment card information is handled directly by Stripe and is never stored on Love Brain’s servers.</p>
        <p>You can request account or data deletion anytime by emailing <a href="mailto:${esc(SUPPORT_EMAIL)}">${esc(SUPPORT_EMAIL)}</a>.</p>
      </section>

      <section class="legal-section">
        <h2>Subscriptions &amp; Cancellation</h2>
        <p>Free accounts receive one daily read each day, and every daily book you open stays unlocked in your account forever.</p>
        <p>Love Brain Premium (HK$30/month or HK$300/year) unlocks the entire library and renews automatically through Stripe. You can cancel or switch plans anytime from <strong>Manage</strong> on your profile page, and Premium access continues until the end of your current paid period.</p>
      </section>

      <section class="legal-section">
        <h2>Editorial Note &amp; Support</h2>
        <p>${esc(t.disclaimer)}</p>
        <p>Questions, feedback, or billing support: <a href="mailto:${esc(SUPPORT_EMAIL)}">${esc(SUPPORT_EMAIL)}</a></p>
      </section>
    `;
  }

  function onAppClick(e) {
    const el = e.target.closest(
      "[data-go], [data-open], [data-extra], [data-practice], [data-filter], [data-day], [data-cal], [data-bilingual], [data-script], [data-export], [data-save], [data-splash-mode], [data-splash-reset], [data-splash-lang], [data-dev-magic], [data-checkout], [data-portal], [data-logout], [data-pw-toggle], [data-promo-toggle], [data-share-quote], [data-clear-search], [data-push-toggle], [data-audio-toggle], [data-audio-stop], [data-audio-rate], [data-audio-lang]"
    );
    if (!el) return;

    if (el.hasAttribute("data-splash-lang")) {
      const nextLang = el.getAttribute("data-splash-lang") === "tc" ? "tc" : "en";
      AUTH.splashLang = nextLang;
      STATE.bilingual = nextLang === "tc";
      if (nextLang === "tc") STATE.script = "tc";
      save();
      render();
      renderSplash();
      return;
    }
    if (el.hasAttribute("data-splash-mode")) {
      AUTH.mode = el.getAttribute("data-splash-mode") === "login" ? "login" : "signup";
      AUTH.error = "";
      renderSplash();
      return;
    }
    if (el.hasAttribute("data-splash-reset")) {
      AUTH.step = "form";
      AUTH.error = "";
      AUTH.devMagicLink = "";
      renderSplash();
      return;
    }
    if (el.hasAttribute("data-dev-magic")) {
      const link = AUTH.devMagicLink;
      if (!link) return;
      if (link.startsWith("preview://")) {
        try {
          const payload = JSON.parse(decodeURIComponent(link.slice("preview://".length)));
          const isAdmin = String(payload.email || "").toLowerCase() === MASTER_ADMIN_EMAIL;
          const user = {
            id: isAdmin ? 1 : 2,
            email: payload.email,
            name: isAdmin ? "Martin" : payload.name,
            membership: isAdmin ? "pro" : "free",
            plan: isAdmin ? "admin" : null,
            hasBillingPortal: false
          };
          savePreviewUser(user);
          syncUser(user);
          AUTH.step = "form";
          AUTH.devMagicLink = "";
          const daily = dailyBook();
          go("reader", daily ? daily.id : undefined);
          renderSplash();
        } catch {
          /* ignore */
        }
        return;
      }
      window.location.href = link;
      return;
    }
    if (el.hasAttribute("data-checkout")) {
      startCheckout(el.getAttribute("data-checkout"));
      return;
    }
    if (el.hasAttribute("data-portal")) {
      openBillingPortal();
      return;
    }
    if (el.hasAttribute("data-pw-toggle")) {
      AUTH.pwOpen = !AUTH.pwOpen;
      AUTH.pwMsg = "";
      render();
      return;
    }
    if (el.hasAttribute("data-push-toggle")) {
      toggleDailyReminder();
      return;
    }
    if (el.hasAttribute("data-audio-toggle")) {
      toggleAudioBook(el.getAttribute("data-audio-toggle"));
      return;
    }
    if (el.hasAttribute("data-audio-stop")) {
      stopAudio(true);
      return;
    }
    if (el.hasAttribute("data-audio-rate")) {
      const rates = [1, 1.25, 1.5];
      AUTH.audioRate = rates[(rates.indexOf(AUTH.audioRate) + 1) % rates.length];
      if (AUTH.audioPlaying && AUTH.audioBookId) toggleAudioBook(AUTH.audioBookId);
      render();
      return;
    }
    if (el.hasAttribute("data-audio-lang")) {
      const langs = ["en", "yue", "zh"];
      AUTH.audioLang = langs[(langs.indexOf(AUTH.audioLang) + 1) % langs.length];
      if (AUTH.audioPlaying) stopAudio(false);
      render();
      return;
    }
    if (el.hasAttribute("data-share-quote")) {
      shareQuoteCard(el.getAttribute("data-share-quote"), el);
      return;
    }
    if (el.hasAttribute("data-clear-search")) {
      STATE.query = "";
      render();
      const inp = document.querySelector("[data-search]");
      if (inp) inp.focus();
      return;
    }
    if (el.hasAttribute("data-promo-toggle")) {
      AUTH.promoOpen = !AUTH.promoOpen;
      AUTH.promoMsg = "";
      render();
      return;
    }
    if (el.hasAttribute("data-logout")) {
      logoutUser();
      return;
    }
    if (el.hasAttribute("data-go")) {
      const view = el.getAttribute("data-go");
      if (view === "reader") {
        const daily = dailyBook();
        go("reader", daily ? daily.id : undefined);
      } else {
        go(view);
      }
      return;
    }
    if (el.hasAttribute("data-open")) {
      go("reader", el.getAttribute("data-open"));
      return;
    }
    if (el.hasAttribute("data-save")) {
      const id = el.getAttribute("data-save");
      toggleSave(id);
      const on = isSaved(id);
      el.setAttribute("aria-pressed", on ? "true" : "false");
      el.setAttribute("aria-label", on ? ui().saved : ui().save);
      return;
    }
    if (el.hasAttribute("data-extra")) {
      STATE.extraOpen = !STATE.extraOpen;
      save();
      render();
      return;
    }
    if (el.hasAttribute("data-practice")) {
      const book = resolveBook(STATE.bookId);
      if (!book) return;
      const d = todayIso();
      const cur = logFor(d, book.id);
      const next = !cur.practice;
      patchLog(d, book.id, { practice: next });
      el.setAttribute("aria-pressed", next ? "true" : "false");
      return;
    }
    if (el.hasAttribute("data-filter")) {
      STATE.filter = el.getAttribute("data-filter");
      save();
      render();
      return;
    }
    if (el.hasAttribute("data-day")) {
      STATE.selectedDate = el.getAttribute("data-day");
      save();
      render();
      return;
    }
    if (el.hasAttribute("data-cal")) {
      const delta = Number(el.getAttribute("data-cal"));
      let m = STATE.calMonth + delta;
      let y = STATE.calYear;
      if (m < 0) {
        m = 11;
        y -= 1;
      }
      if (m > 11) {
        m = 0;
        y += 1;
      }
      STATE.calMonth = m;
      STATE.calYear = y;
      save();
      render();
      return;
    }
    if (el.hasAttribute("data-bilingual")) {
      STATE.bilingual = el.getAttribute("data-bilingual") === "on";
      save();
      render();
      return;
    }
    if (el.hasAttribute("data-script")) {
      STATE.script = el.getAttribute("data-script");
      save();
      render();
      return;
    }
    if (el.hasAttribute("data-export")) {
      exportMarkdown();
    }
  }

  function onAppSubmit(e) {
    const bookForm = e.target.closest("[data-booking-form]");
    if (bookForm) {
      e.preventDefault();
      if (AUTH.bookingBusy) return;
      const serviceType = bookForm.querySelector('select[name="serviceType"]').value;
      const whatsapp = bookForm.querySelector('input[name="whatsapp"]').value.trim();
      const preferredTime = bookForm.querySelector('input[name="preferredTime"]').value.trim();
      const promoCode = bookForm.querySelector('input[name="promoCode"]').value.trim();
      const notes = bookForm.querySelector('textarea[name="notes"]').value.trim();
      if (!whatsapp || whatsapp.replace(/\D+/g, "").length < 7) {
        AUTH.bookingMsg = "Please enter a valid WhatsApp number.";
        AUTH.bookingMsgError = true;
        render();
        return;
      }
      if (!preferredTime) {
        AUTH.bookingMsg = "Please share your preferred day or time.";
        AUTH.bookingMsgError = true;
        render();
        return;
      }
      submitBooking(serviceType, whatsapp, preferredTime, notes, promoCode);
      return;
    }
    const promoForm = e.target.closest("[data-promo-form]");
    if (promoForm) {
      e.preventDefault();
      if (AUTH.promoBusy) return;
      const codeEl = promoForm.querySelector('input[name="promoCode"]');
      const code = codeEl ? codeEl.value.trim() : "";
      if (!code) {
        AUTH.promoMsg = "Please enter a promo code.";
        AUTH.promoMsgError = true;
        render();
        return;
      }
      redeemPromoCode(code);
      return;
    }
    const pwForm = e.target.closest("[data-pw-form]");
    if (pwForm) {
      e.preventDefault();
      if (AUTH.pwBusy) return;
      const cur = pwForm.querySelector('input[name="currentPassword"]').value;
      const next = pwForm.querySelector('input[name="newPassword"]').value;
      if (next.length < 8) {
        AUTH.pwMsg = "Your new password must be at least 8 characters.";
        AUTH.pwMsgError = true;
        render();
        return;
      }
      changePassword(cur, next);
      return;
    }
    const form = e.target.closest("[data-splash-form]");
    if (!form) return;
    e.preventDefault();
    if (AUTH.busy) return;
    const nameEl = form.querySelector('input[name="name"]');
    const emailEl = form.querySelector('input[name="email"]');
    const name = nameEl ? nameEl.value.trim() : "";
    const email = emailEl ? emailEl.value.trim().toLowerCase() : "";
    const passEl = form.querySelector('input[name="password"]');
    const password = passEl ? passEl.value : "";
    AUTH.nameInput = name;
    AUTH.emailInput = email;
    if (AUTH.mode === "signup" && !name) {
      AUTH.error = SPLASH_I18N[AUTH.splashLang === "tc" ? "tc" : "en"].errName;
      renderSplash();
      return;
    }
    if (!email || !email.includes("@")) {
      AUTH.error = SPLASH_I18N[AUTH.splashLang === "tc" ? "tc" : "en"].errEmail;
      renderSplash();
      return;
    }
    const lang = SPLASH_I18N[AUTH.splashLang === "tc" ? "tc" : "en"];
    if (!password) {
      AUTH.error = lang.errPassEmpty;
      renderSplash();
      return;
    }
    if (AUTH.mode === "signup" && password.length < 8) {
      AUTH.error = lang.errPass;
      renderSplash();
      return;
    }
    submitAuth(name, email, password);
  }

  function onAppInput(e) {
    const el = e.target;
    if (el.matches('input[name="name"]')) {
      AUTH.nameInput = el.value;
      return;
    }
    if (el.matches('input[name="email"]')) {
      AUTH.emailInput = el.value;
      return;
    }
    if (el.matches("[data-journal]")) {
      patchLog(todayIso(), STATE.bookId, { note: el.value });
      return;
    }
    if (el.matches("[data-weeknote]")) {
      STATE.weeklyNote = el.value;
      save();
      return;
    }
    if (el.matches("[data-search]")) {
      STATE.query = el.value;
      save();
      const start = el.selectionStart;
      render();
      const again = document.querySelector("[data-search]");
      if (again) {
        again.focus();
        again.setSelectionRange(start, start);
      }
    }
  }

  function exportMarkdown() {
    const stats = weekStats();
    const lines = [
      "# Love Brain — reading log",
      "",
      `Exported ${todayIso()}. Private notes from this device.`,
      "",
      "## This week",
      `- Books read: ${stats.books}`,
      `- Practices applied: ${stats.practices}`,
      STATE.weeklyNote.trim() ? `> ${STATE.weeklyNote.trim().replace(/\n/g, "\n> ")}` : "",
      ""
    ];
    const dates = Object.keys(STATE.logs).sort();
    dates.forEach((d) => {
      const day = STATE.logs[d];
      const ids = Object.keys(day);
      if (!ids.length) return;
      lines.push(`## ${d}`, "");
      ids.forEach((id) => {
        const log = day[id];
        const b = bookById(id);
        lines.push(`### ${b ? bookTitleFlat(b) : id}`);
        lines.push(`- Read: ${log.read ? "yes" : "no"}`);
        lines.push(`- Practice: ${log.practice ? "yes" : "no"}`);
        if (log.note && log.note.trim()) {
          lines.push("", log.note.trim(), "");
        } else {
          lines.push("");
        }
      });
    });
    const blob = new Blob([lines.filter((x) => x !== undefined).join("\n")], { type: "text/markdown" });
    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = `keep-log-${todayIso()}.md`;
    a.click();
    URL.revokeObjectURL(a.href);
  }

  function applyHash() {
    const { view, bookId } = parseHash();
    STATE.view = view;
    if (bookId) STATE.bookId = bookId;
    if (view === "reader") {
      const book = resolveBook(STATE.bookId);
      if (book) STATE.bookId = book.id;
      if (!book || !canRead(book)) {
        const daily = dailyBook();
        if (daily) STATE.bookId = daily.id;
      }
    }
    render();
  }

  function init() {
    const app = document.getElementById("app");
    if (app) {
      app.addEventListener("click", onAppClick);
      app.addEventListener("input", onAppInput);
      app.addEventListener("submit", onAppSubmit);
    }
    window.addEventListener("hashchange", applyHash);
    try {
      if (!location.hash) {
        const daily = dailyBook();
        setHash("reader", daily ? daily.id : STATE.bookId);
      }
    } catch {
      /* sandboxed preview */
    }
    try {
      applyHash();
    } catch (err) {
      console.error(err);
      renderDock();
      const root = document.getElementById("content");
      if (root) root.innerHTML = `<p class="disclaimer">Love Brain could not open the day’s read.</p>`;
    }
    renderSplash();
    bootAuth();
    requestAnimationFrame(() => {
      try {
        paintStipple();
      } catch {
        /* canvas unavailable */
      }
    });
    if (typeof ResizeObserver !== "undefined" && app) {
      let roTimer;
      new ResizeObserver(() => {
        clearTimeout(roTimer);
        roTimer = setTimeout(() => {
          try {
            paintStipple();
          } catch {}
        }, 120);
      }).observe(app);
    }
    let resizeTimer;
    window.addEventListener("resize", () => {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(() => {
        try {
          paintStipple();
        } catch {
          /* canvas unavailable */
        }
      }, 200);
    });
    const snapViewport = () => {
      if (window.scrollY !== 0 || window.scrollX !== 0) window.scrollTo(0, 0);
    };
    document.addEventListener("focusout", () => setTimeout(snapViewport, 60));
    if (window.visualViewport) {
      window.visualViewport.addEventListener("resize", snapViewport);
    }
    if ("serviceWorker" in navigator) {
      navigator.serviceWorker.register("./sw.js?v=0.4.8").catch(() => {});
    }
  }

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
  else init();
})();
