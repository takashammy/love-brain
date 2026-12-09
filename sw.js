const CACHE = "keep-shell-v0.4.9";
const SHELL = ["./", "./app.html", "./download.html", "./styles.css", "./app.js", "./books.js", "./manifest.json", "./icon-180.png", "./icon-192.png", "./icon-512.png"];

self.addEventListener("install", (event) => {
  event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener("activate", (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim())
  );
});

self.addEventListener("fetch", (event) => {
  const req = event.request;
  if (req.method !== "GET") return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  const path = url.pathname;
  if (path.startsWith("/api/") || path === "/dash" || path === "/dash/" || path === "/dash.html") return;
  const isScript = req.destination === "script" || path.endsWith(".js");
  const isStyle = req.destination === "style" || path.endsWith(".css");
  const isDoc = req.destination === "document" || path.endsWith("/") || path.endsWith("/app") || path.endsWith("/app.html") || path.endsWith("/index.html");
  const skipCacheWrite = path.endsWith("/sw.js") || url.search.includes("checkout=") || url.search.includes("magic=");

  event.respondWith(
    fetch(req)
      .then((res) => {
        if (!skipCacheWrite && res.ok) {
          const copy = res.clone();
          caches.open(CACHE).then((cache) => cache.put(req, copy));
        }
        return res;
      })
      .catch(async () => {
        const hit = (await caches.match(req)) || (await caches.match(path)) || (await caches.match("." + path));
        if (hit) return hit;
        if (isDoc) return (await caches.match("./app.html")) || caches.match("./index.html");
        if (isScript || isStyle) return new Response("", { status: 504, statusText: "offline" });
        return caches.match("./app.html");
      })
  );
});

self.addEventListener("notificationclick", (event) => {
  event.notification.close();
  const target = (event.notification.data && event.notification.data.url) || "/dash";
  event.waitUntil(
    clients.matchAll({ type: "window", includeUncontrolled: true }).then((list) => {
      for (const c of list) {
        if (c.url.includes(target) && "focus" in c) return c.focus();
      }
      if (clients.openWindow) return clients.openWindow(target);
    })
  );
});

self.addEventListener("push", (event) => {
  let data = { title: "Love Brain", body: "Tonight’s read is ready.", url: "/app", icon: "/icon-192.png", badge: "/icon-192.png" };
  try {
    if (event.data) {
      const parsed = event.data.json();
      if (parsed && typeof parsed === "object") data = Object.assign(data, parsed);
    }
  } catch {}
  event.waitUntil(
    self.registration.showNotification(data.title || "Love Brain", {
      body: data.body || "",
      icon: data.icon || "/icon-192.png",
      badge: data.badge || "/icon-192.png",
      data: { url: data.url || "/app" }
    })
  );
});
