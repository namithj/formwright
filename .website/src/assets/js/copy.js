// Copy button for code blocks: <div class="code"><button data-copy>…</button><pre><code>…
(function () {
	document.addEventListener('click', function (e) {
		var btn = e.target.closest && e.target.closest('[data-copy]');
		if (!btn) return;
		var code = btn.closest('.code').querySelector('code');
		var label = btn.querySelector('.btn__label');
		function done(ok) {
			label.textContent = ok ? 'Copied' : 'Press Ctrl+C';
			setTimeout(function () {
				label.textContent = 'Copy';
			}, 2000);
		}
		if (navigator.clipboard && navigator.clipboard.writeText)
			navigator.clipboard.writeText(code.textContent).then(
				function () {
					done(true);
				},
				function () {
					done(false);
				}
			);
		else done(false);
	});
})();
