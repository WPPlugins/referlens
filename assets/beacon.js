/* Referlens beacon: sends one request only when the visit came from an AI assistant. No cookies. */
(function () {
	var c = window.aittBeacon;
	if (!c || !c.endpoint) return;
	var ref = document.referrer || '';
	var host = '';
	try { host = ref ? new URL(ref).hostname.toLowerCase() : ''; } catch (e) { host = ''; }
	var utm = '';
	try { utm = (new URLSearchParams(location.search).get('utm_source') || '').toLowerCase(); } catch (e) { utm = ''; }
	var hit = false, i;
	for (i = 0; i < c.hosts.length && !hit; i++) {
		var h = c.hosts[i];
		if (host === h || host.slice(-(h.length + 1)) === '.' + h) hit = true;
	}
	if (!hit && utm) hit = c.utm.indexOf(utm) !== -1;
	if (!hit) return;
	// Count each AI-referred landing once per tab session (sessionStorage, not a cookie).
	var key = 'aitt:' + location.pathname;
	try { if (sessionStorage.getItem(key)) return; sessionStorage.setItem(key, '1'); } catch (e) {}
	var body = new FormData();
	body.append('ref', ref);
	body.append('utm', utm);
	body.append('path', location.pathname);
	if (navigator.sendBeacon) navigator.sendBeacon(c.endpoint, body);
	else if (window.fetch) fetch(c.endpoint, { method: 'POST', body: body, credentials: 'omit', keepalive: true });
})();
