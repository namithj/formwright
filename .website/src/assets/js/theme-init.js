// Runs before first paint (blocking, same-origin, so the CSP needs no inline hash).
(function () {
	var root = document.documentElement;
	root.classList.add('js');
	try {
		var t = localStorage.getItem('fw-theme');
		if (t === 'light' || t === 'dark') root.setAttribute('data-theme', t);
	} catch (e) {}
})();
