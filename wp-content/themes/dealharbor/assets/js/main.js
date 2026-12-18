/**
 * DealHarbor front-end behaviour.
 */
(function () {
	'use strict';

	// Mobile navigation.
	var toggle = document.querySelector('.nav-toggle');
	var nav = document.getElementById('site-nav');
	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			var open = toggle.getAttribute('aria-expanded') === 'true';
			toggle.setAttribute('aria-expanded', String(!open));
			nav.classList.toggle('is-open', !open);
			document.body.classList.toggle('nav-open', !open);
		});
	}

	// Auto-submit selects (sort order, dashboard status).
	document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
		select.addEventListener('change', function () {
			if (select.form) {
				select.form.submit();
			}
		});
	});

	// Format money inputs with thousands separators as the user types.
	document.querySelectorAll('.bm-money input, #v-sde').forEach(function (input) {
		input.addEventListener('input', function () {
			var digits = input.value.replace(/[^0-9]/g, '');
			var locale = window.DH && window.DH.indian ? 'en-IN' : 'en-US';
			input.value = digits ? Number(digits).toLocaleString(locale) : '';
		});
	});

	// Valuation estimator.
	var tool = document.getElementById('valuation-tool');
	if (tool) {
		var currency = (window.DH && window.DH.currency) || '₹';
		var sde = document.getElementById('v-sde');
		var sector = document.getElementById('v-sector');
		var trend = document.getElementById('v-trend');
		var owner = document.getElementById('v-owner');
		var range = document.getElementById('v-range');
		var multiple = document.getElementById('v-multiple');

		var indian = !(window.DH && window.DH.indian === false) && !(window.DH && window.DH.indian === '');
		var trim = function (v, d) {
			return v.toFixed(d).replace(/\.?0+$/, '');
		};
		var compact = function (n) {
			if (indian) {
				if (n >= 1e7) {
					return currency + trim(n / 1e7, 2) + ' Cr';
				}
				if (n >= 1e5) {
					return currency + trim(n / 1e5, 1) + ' L';
				}
				return currency + Math.round(n).toLocaleString('en-IN');
			}
			if (n >= 1e6) {
				return currency + (n / 1e6).toFixed(n >= 1e7 ? 1 : 2).replace(/\.?0+$/, '') + 'M';
			}
			if (n >= 1e3) {
				return currency + Math.round(n / 1e3).toLocaleString('en-US') + 'K';
			}
			return currency + Math.round(n).toLocaleString('en-US');
		};

		var update = function () {
			var earnings = Number(sde.value.replace(/[^0-9]/g, '')) || 0;
			var bounds = sector.value.split(',').map(Number);
			var factor = Number(trend.value) * Number(owner.value);
			var low = bounds[0] * factor;
			var high = bounds[1] * factor;
			if (!earnings) {
				range.textContent = '—';
				multiple.textContent = '';
				return;
			}
			range.textContent = compact(earnings * low) + ' – ' + compact(earnings * high);
			multiple.textContent = 'Based on ' + low.toFixed(1) + 'x – ' + high.toFixed(1) + 'x annual net profit';
		};

		[sde, sector, trend, owner].forEach(function (el) {
			el.addEventListener('input', update);
			el.addEventListener('change', update);
		});
		update();
	}
})();
