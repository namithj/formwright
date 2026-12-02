(function () {
	const drawer = document.getElementById('nav-drawer');
	const opener = document.querySelector('[data-nav-open]');
	const closer = drawer.querySelector('[data-nav-close]');
	const wide = window.matchMedia('(min-width: 840px)');

	opener.hidden = false;
	opener.addEventListener('click', () => {
		drawer.showModal();
		opener.setAttribute('aria-expanded', 'true');
		document.body.classList.add('no-scroll');
	});
	closer.addEventListener('click', () => drawer.close());
	drawer.addEventListener('close', () => {
		if (drawer.open) return;
		opener.setAttribute('aria-expanded', 'false');
		document.body.classList.remove('no-scroll');
		(wide.matches ? document.querySelector('.app-bar__brand') : opener).focus();
	});
	drawer.addEventListener('click', (event) => {
		const { left, top, right, bottom } = drawer.getBoundingClientRect();
		if (event.target === drawer && (
			event.clientX < left || event.clientX >= right || event.clientY < top || event.clientY >= bottom
		)) drawer.close();
	});
	wide.addEventListener('change', () => {
		if (wide.matches && drawer.open) drawer.close();
	});
})();
