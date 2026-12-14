// sw.js - Service Worker لمنصة SEAWORK (نسخة v2 محدثة)
const CACHE_NAME = 'seawork-app-v2';
const ASSETS_TO_CACHE = [
  '/main.php',
  '/frontend/css/job.css?v=2.0',
  '/frontend/js/job.js',
  '/manifest.json'
];

// تثبيت الـ Service Worker وحفظ الأصول الأساسية
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.addAll(ASSETS_TO_CACHE);
    })
  );
  self.skipWaiting();
});

// تفعيل الـ Service Worker وتنظيف الكاش القديم
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => {
      return Promise.all(
        keys.map((key) => {
          if (key !== CACHE_NAME) {
            return caches.delete(key);
          }
        })
      );
    })
  );
  self.clients.claim();
});

// الاستجابة للطلبات - استراتيجية الشبكة أولاً Network-First لضمان وصول التحديثات فوراً للجميع
self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;
  event.respondWith(
    fetch(event.request)
      .then((networkResponse) => {
        if (networkResponse && networkResponse.status === 200) {
          const responseClone = networkResponse.clone();
          caches.open(CACHE_NAME).then((cache) => {
            cache.put(event.request, responseClone);
          });
        }
        return networkResponse;
      })
      .catch(() => {
        return caches.match(event.request).then((response) => {
          if (response) return response;
          if (event.request.headers && event.request.headers.get('accept') && event.request.headers.get('accept').includes('text/html')) {
            return caches.match('/main.php');
          }
        });
      })
  );
});
