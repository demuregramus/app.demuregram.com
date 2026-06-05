self.addEventListener('install', (event) => {
	console.log('Service worker installed');
	self.skipWaiting();
});

self.addEventListener('activate', (event) => {
	console.log('Service worker activated');
});

self.addEventListener('fetch', (event) => {
	// Only handle GET requests and avoid intercepting backend APIs or debugbar
	if (event.request.method !== 'GET' || event.request.url.includes('/api/') || event.request.url.includes('/_debugbar/')) {
		return;
	}

	event.respondWith(
		caches.match(event.request).then((response) => {
			return response || fetch(event.request);
		})
	);
});