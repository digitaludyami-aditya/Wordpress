/*
 * Business Deal Karo Core – small front-end helpers. No dependencies.
 * 1. Keeps campaign tags (UTM, gclid, fbclid) for 90 days so every lead records where it came from,
 *    even when pages are served from a cache.
 * 2. Fills hidden "page" fields with the current page.
 * 3. Shows the profile questions for the role a visitor picks.
 * 4. Confirmation prompts and auto-submitting selects.
 */
(function () {
	'use strict';

	var KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'];
	var COOKIE = 'syl_utm';

	function readCookie(name) {
		var parts = document.cookie ? document.cookie.split('; ') : [];
		for (var i = 0; i < parts.length; i++) {
			var eq = parts[i].indexOf('=');
			if (parts[i].substring(0, eq) === name) {
				try {
					return decodeURIComponent(parts[i].substring(eq + 1));
				} catch (e) {
					return '';
				}
			}
		}
		return '';
	}

	function writeCookie(name, value, days) {
		var secure = location.protocol === 'https:' ? '; Secure' : '';
		document.cookie = name + '=' + encodeURIComponent(value) + '; Max-Age=' + (days * 86400) + '; Path=/; SameSite=Lax' + secure;
	}

	function trackCampaign() {
		var params;
		try {
			params = new URLSearchParams(location.search);
		} catch (e) {
			return;
		}
		var data = {};
		var found = false;
		KEYS.forEach(function (key) {
			var value = params.get(key);
			if (value) {
				data[key] = value.slice(0, 190);
				found = true;
			}
		});
		var referrer = '';
		if (document.referrer) {
			try {
				var refHost = new URL(document.referrer).hostname;
				if (refHost && refHost !== location.hostname) {
					referrer = document.referrer.slice(0, 190);
				}
			} catch (e) { /* ignore */ }
		}
		if (!found) {
			// First visit from another site without tags: keep the referrer and landing page (organic, social).
			if (!referrer || readCookie(COOKIE)) {
				return;
			}
		}
		data.landing = (location.origin + location.pathname + location.search).slice(0, 190);
		if (referrer) {
			data.referrer = referrer;
		}
		writeCookie(COOKIE, JSON.stringify(data), 90);
	}

	function fillPageFields(root) {
		var fields = root.querySelectorAll('[data-syl-page]');
		for (var i = 0; i < fields.length; i++) {
			if (!fields[i].value) {
				fields[i].value = location.href;
			}
		}
	}

	function setupRoleForms(root) {
		var forms = root.querySelectorAll('[data-syl-roles]');
		Array.prototype.forEach.call(forms, function (form) {
			form.classList.add('syl-js');
			var radios = form.querySelectorAll('input[name="syl_role"]');
			var update = function () {
				var picked = form.querySelector('input[name="syl_role"]:checked');
				var role = picked ? picked.value : '';
				Array.prototype.forEach.call(form.querySelectorAll('[data-role]'), function (box) {
					var open = box.getAttribute('data-role') === role;
					box.classList.toggle('is-open', open);
					// Disabled fieldsets are not sent, so hidden roles never get stray answers or uploads.
					box.disabled = !open;
				});
				Array.prototype.forEach.call(form.querySelectorAll('[data-role-note]'), function (note) {
					note.classList.toggle('is-open', note.getAttribute('data-role-note') === role);
				});
			};
			Array.prototype.forEach.call(radios, function (radio) {
				radio.addEventListener('change', update);
			});
			update();
		});
	}

	function setupConfirm(root) {
		root.addEventListener('submit', function (event) {
			var form = event.target;
			if (!form || !form.getAttribute) {
				return;
			}
			var message = form.getAttribute('data-syl-confirm');
			if (message && !window.confirm(message)) {
				event.preventDefault();
				return;
			}
			// Stop double submits (two offers, two listings).
			if (form.classList && (form.classList.contains('syl-form') || form.classList.contains('syl-inline-form'))) {
				if (form.getAttribute('data-syl-sent')) {
					event.preventDefault();
					return;
				}
				form.setAttribute('data-syl-sent', '1');
				window.setTimeout(function () {
					form.removeAttribute('data-syl-sent');
				}, 8000);
			}
		}, true);

		root.addEventListener('change', function (event) {
			var el = event.target;
			if (el && el.hasAttribute && el.hasAttribute('data-syl-autosubmit') && el.form) {
				if (typeof el.form.requestSubmit === 'function') {
					el.form.requestSubmit();
				} else {
					el.form.submit();
				}
			}
		});
	}

	function setupViewer(root) {
		Array.prototype.forEach.call(root.querySelectorAll('[data-syl-viewer]'), function (viewer) {
			viewer.addEventListener('contextmenu', function (event) {
				event.preventDefault();
			});
			viewer.addEventListener('dragstart', function (event) {
				event.preventDefault();
			});
		});
	}

	function setupMessages(root) {
		var list = root.querySelector('.syl-messages');
		if (list) {
			list.scrollTop = list.scrollHeight;
		}
	}

	// After a form is sent the page reloads at the top: bring the message into view on long pages.
	function setupNotice(root) {
		var notice = root.querySelector('.syl-notice');
		if (!notice || !/[?&]syl_notice=/.test(window.location.search)) {
			return;
		}
		window.addEventListener('load', function () {
			var box = notice.getBoundingClientRect();
			if (box.top < 0 || box.bottom > window.innerHeight) {
				notice.scrollIntoView({ block: 'center', behavior: 'instant' });
			}
		});
	}

	// Asking price: needed unless the seller asks for a valuation. Says so before sending, not after.
	function setupPrice(root) {
		var price = root.querySelector('.syl-sell [name="syl[price]"]');
		var need = root.querySelector('.syl-sell [name="syl[need_valuation]"][type="checkbox"]');
		if (!price || !need) {
			return;
		}
		var help = document.getElementById(price.getAttribute('aria-describedby'));
		function check() {
			var missing = !need.checked && !price.value.trim();
			price.setCustomValidity(missing && help ? help.textContent : '');
		}
		price.addEventListener('input', check);
		need.addEventListener('change', check);
		check();
	}

	// Single listing: the Share button, and on phones a bar with the price and the next step.
	function setupSingle(root) {
		var share = root.querySelector('[data-syl-share]');
		if (share && (navigator.share || navigator.clipboard)) {
			share.hidden = false;
			share.addEventListener('click', function () {
				var url = share.getAttribute('data-syl-share');
				if (navigator.share) {
					navigator.share({ title: document.title, url: url }).catch(function () { /* closed */ });
				} else {
					navigator.clipboard.writeText(url).then(function () {
						share.textContent = share.getAttribute('data-syl-done');
					});
				}
			});
		}
		var bar = root.querySelector('.syl-single__bar');
		var gate = bar ? document.querySelector(bar.querySelector('a').getAttribute('href')) : null;
		if (bar && gate && 'IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) {
				bar.hidden = entries[0].isIntersecting;
			}).observe(gate);
		}
	}

	// Due dates: show one kind.
	function setupDates(root) {
		Array.prototype.forEach.call(root.querySelectorAll('.syl-dates'), function (box) {
			var pick = box.querySelector('.syl-dates__pick');
			pick.hidden = false;
			pick.addEventListener('click', function (event) {
				var kind = event.target.getAttribute('data-kind');
				if (kind === null) {
					return;
				}
				var shown = 0;
				Array.prototype.forEach.call(pick.children, function (button) {
					button.setAttribute('aria-pressed', button === event.target ? 'true' : 'false');
				});
				Array.prototype.forEach.call(box.querySelectorAll('li'), function (row) {
					var fits = !kind || row.getAttribute('data-kind') === kind;
					row.hidden = !fits || shown >= (kind ? 6 : 8);
					shown += row.hidden ? 0 : 1;
				});
			});
		});
	}

	function init() {
		setupDates(document);
		trackCampaign();
		setupSingle(document);
		fillPageFields(document);
		setupRoleForms(document);
		setupConfirm(document);
		setupViewer(document);
		setupMessages(document);
		setupNotice(document);
		setupPrice(document);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
}());
