// Theme toggle: prefers-color-scheme by default, an explicit choice is stored in localStorage.
(function () {
	var root = document.documentElement;
	var btn = document.querySelector('[data-theme-toggle]');
	if (!btn) return;
	var mq = window.matchMedia('(prefers-color-scheme: dark)');

	function effective() {
		var t = root.getAttribute('data-theme');
		return t === 'light' || t === 'dark' ? t : mq.matches ? 'dark' : 'light';
	}
	function sync() {
		var mode = effective();
		btn.setAttribute('data-mode', mode);
		btn.setAttribute('aria-label', mode === 'dark' ? 'Switch to light theme' : 'Switch to dark theme');
	}
	btn.hidden = false;
	btn.addEventListener('click', function () {
		var next = effective() === 'dark' ? 'light' : 'dark';
		root.setAttribute('data-theme', next);
		try {
			localStorage.setItem('fw-theme', next);
		} catch (e) {}
		sync();
	});
	if (mq.addEventListener) mq.addEventListener('change', sync);
	sync();
})();
