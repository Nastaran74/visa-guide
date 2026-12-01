(function () {
	'use strict';

	var root = document.querySelector('.vg');
	if (!root) {
		return;
	}

	var grid = root.querySelector('.vg__grid');
	var search = root.querySelector('.vg__search');
	var chips = root.querySelector('.vg__chips');
	var modal = root.querySelector('.vg-modal');
	var modalContent = modal.querySelector('.vg-modal__content');

	var countries = [];
	var activeRegion = 'all';
	var lastFocus = null;

	// Escapes text before putting it into HTML (protects against XSS).
	var esc = function (value) {
		var div = document.createElement('div');
		div.textContent = value == null ? '' : String(value);
		return div.innerHTML;
	};

	var renderChips = function () {
		var regions = Object.assign({ all: 'همه' }, vgData.regions);
		chips.innerHTML = Object.keys(regions).map(function (key) {
			return '<button type="button" class="vg-chip' + (key === activeRegion ? ' is-active' : '') +
				'" data-region="' + esc(key) + '">' + esc(regions[key]) + '</button>';
		}).join('');
	};

	var renderGrid = function () {
		var term = search.value.trim();
		var list = countries.filter(function (c) {
			var regionOk = activeRegion === 'all' || c.region === activeRegion;
			var termOk = !term || c.name.indexOf(term) !== -1;
			return regionOk && termOk;
		});

		if (!list.length) {
			grid.innerHTML = '<p class="vg__empty">کشوری پیدا نشد.</p>';
			return;
		}

		grid.innerHTML = list.map(function (c) {
			return '<button type="button" class="vg-card" data-id="' + c.id + '">' +
				'<span class="vg-card__flag">' + esc(c.flag || '🌍') + '</span>' +
				'<span class="vg-card__name">' + esc(c.name) + '</span>' +
				'<span class="vg-card__type">' + esc(c.type) + '</span>' +
				'<span class="vg-card__meta">⏱ ' + esc(c.processing || '—') + '</span>' +
				'</button>';
		}).join('');
	};

	var openModal = function (country) {
		lastFocus = document.activeElement;

		var docs = country.documents.map(function (d) {
			return '<li>' + esc(d) + '</li>';
		}).join('');

		modalContent.innerHTML =
			'<div class="vg-detail__hero">' +
				'<span class="vg-detail__flag">' + esc(country.flag || '🌍') + '</span>' +
				'<div><h3 id="vg-modal-title">ویزای ' + esc(country.name) + '</h3>' +
				'<p>' + esc(country.type) + '</p></div>' +
			'</div>' +
			'<dl class="vg-detail__facts">' +
				'<div><dt>زمان صدور</dt><dd>' + esc(country.processing || '—') + '</dd></div>' +
				'<div><dt>هزینه</dt><dd>' + esc(country.cost || '—') + '</dd></div>' +
				'<div><dt>اعتبار</dt><dd>' + esc(country.validity || '—') + '</dd></div>' +
			'</dl>' +
			(docs ? '<h4>مدارک لازم</h4><ul class="vg-detail__docs">' + docs + '</ul>' : '') +
			(country.tip ? '<p class="vg-detail__tip">💡 ' + esc(country.tip) + '</p>' : '') +
			'<form class="vg-form" novalidate>' +
				'<h4>مشاوره‌ی رایگان ویزای ' + esc(country.name) + '</h4>' +
				'<input type="hidden" name="country_id" value="' + country.id + '">' +
				'<input type="text" name="website" class="vg-hp" tabindex="-1" autocomplete="off">' +
				'<input type="text" name="name" placeholder="نام و نام خانوادگی" required>' +
				'<input type="tel" name="phone" placeholder="شماره موبایل" inputmode="numeric" required>' +
				'<input type="text" name="travel" placeholder="زمان تقریبی سفر (اختیاری)">' +
				'<button type="submit">درخواست مشاوره</button>' +
				'<p class="vg-form__msg" role="status" aria-live="polite"></p>' +
			'</form>';

		modal.hidden = false;
		document.body.classList.add('vg-lock');
		modal.querySelector('.vg-modal__close').focus();
	};

	var closeModal = function () {
		modal.hidden = true;
		document.body.classList.remove('vg-lock');
		if (lastFocus) {
			lastFocus.focus();
		}
	};

	var submitLead = function (form) {
		var msg = form.querySelector('.vg-form__msg');
		var button = form.querySelector('button');
		var payload = Object.fromEntries(new FormData(form));
		payload.vg_nonce = vgData.nonce;

		button.disabled = true;
		msg.className = 'vg-form__msg';
		msg.textContent = 'در حال ارسال…';

		fetch(vgData.api + '/leads', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': vgData.rest },
			credentials: 'same-origin',
			body: JSON.stringify(payload)
		})
			.then(function (response) {
				return response.json().then(function (body) { return { ok: response.ok, body: body }; });
			})
			.then(function (result) {
				if (result.ok) {
					form.innerHTML = '<div class="vg-form__done">✅ ' + esc(result.body.message) + '</div>';
					return;
				}
				var text = result.body.message || 'خطایی رخ داد.';
				if (result.body.code === 'rest_invalid_param') {
					text = 'لطفاً نام و شماره موبایل (۱۱ رقم، با ۰۹) را درست وارد کنید.';
				}
				msg.className = 'vg-form__msg is-error';
				msg.textContent = text;
			})
			.catch(function () {
				msg.className = 'vg-form__msg is-error';
				msg.textContent = 'ارتباط برقرار نشد.';
			})
			.finally(function () {
				if (button.isConnected) {
					button.disabled = false;
				}
			});
	};

	// Events.
	chips.addEventListener('click', function (e) {
		var chip = e.target.closest('.vg-chip');
		if (!chip) {
			return;
		}
		activeRegion = chip.dataset.region;
		renderChips();
		renderGrid();
	});

	search.addEventListener('input', renderGrid);

	grid.addEventListener('click', function (e) {
		var card = e.target.closest('.vg-card');
		if (!card) {
			return;
		}
		var id = Number(card.dataset.id);
		var country = countries.find(function (c) { return c.id === id; });
		if (country) {
			openModal(country);
		}
	});

	modal.addEventListener('click', function (e) {
		if (e.target.closest('[data-close]')) {
			closeModal();
		}
	});

	modal.addEventListener('submit', function (e) {
		e.preventDefault();
		submitLead(e.target);
	});

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && !modal.hidden) {
			closeModal();
		}
	});

	// Load data.
	renderChips();
	fetch(vgData.api + '/countries')
		.then(function (response) { return response.json(); })
		.then(function (data) {
			countries = Array.isArray(data) ? data : [];
			renderGrid();
		})
		.catch(function () {
			grid.innerHTML = '<p class="vg__empty">بارگذاری اطلاعات انجام نشد.</p>';
		});
})();
