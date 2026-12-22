/**
 * Applies preference-panel button visibility from config.
 * Removes disabled Reject / Accept / Save buttons from the preference footer
 * (does not CSS-hide them). Falls back to buttons.*.enabled when preferenceButtons is absent.
 * Scoped to CookieShift banner root only.
 */
(function () {
	"use strict";

	function readUi() {
		try {
			if (window.__COOKIESHIFT_INITIAL_BANNER__ && typeof window.__COOKIESHIFT_INITIAL_BANNER__ === "object") {
				var a = window.__COOKIESHIFT_INITIAL_BANNER__;
				return (a.ui && typeof a.ui === "object" ? a.ui : null) ||
					(a.bannerSettings && typeof a.bannerSettings === "object" ? a.bannerSettings : null) ||
					a;
			}
		} catch (e0) {}
		try {
			var local = window.__COOKIESHIFT_LOCAL_CONFIG__;
			if (local && typeof local === "object") {
				var b = local.banner || local.config || local;
				return (b && b.ui) || (b && b.bannerSettings) || b;
			}
		} catch (e1) {}
		try {
			var paired = window.__COOKIESHIFT_PAIRED_BANNER_CONFIG__;
			if (paired && typeof paired === "object") {
				return paired.ui || paired.bannerSettings || paired;
			}
		} catch (e2) {}
		return null;
	}

	function roleEnabled(ui, role) {
		if (!ui || typeof ui !== "object") return true;
		var prefMap = ui.preferenceButtons && typeof ui.preferenceButtons === "object" ? ui.preferenceButtons : null;
		if (prefMap && prefMap[role] && typeof prefMap[role] === "object" && Object.prototype.hasOwnProperty.call(prefMap[role], "enabled")) {
			return prefMap[role].enabled !== false;
		}
		var buttons = ui.buttons && typeof ui.buttons === "object" ? ui.buttons : null;
		if (buttons && buttons[role] && typeof buttons[role] === "object" && Object.prototype.hasOwnProperty.call(buttons[role], "enabled")) {
			return buttons[role].enabled !== false;
		}
		return true;
	}

	function apply() {
		var root = document.getElementById("cookieshift-banner-root");
		if (!root) return;
		var footer = root.querySelector(".cookieshift-premium-pref-footer");
		if (!footer) return;
		var ui = readUi();
		var acceptOn = roleEnabled(ui, "accept");
		var rejectOn = roleEnabled(ui, "reject");
		var saveOn = roleEnabled(ui, "save");
		if (!acceptOn && !saveOn) acceptOn = true;

		var rejectBtn =
			footer.querySelector(".cookieshift-premium-btn--reject") ||
			footer.querySelector('[data-cs-role="reject"]');
		var acceptBtn =
			footer.querySelector(".cookieshift-premium-btn--accept") ||
			footer.querySelector('[data-cs-role="accept"]');
		var saveBtn =
			footer.querySelector(".cookieshift-premium-btn--save") ||
			footer.querySelector('[data-cs-role="save"]');

		function removeIf(node, keep) {
			if (!node || keep) return;
			try {
				if (node.parentNode) node.parentNode.removeChild(node);
			} catch (eRm) {}
		}
		removeIf(rejectBtn, rejectOn);
		removeIf(acceptBtn, acceptOn);
		removeIf(saveBtn, saveOn);
	}

	var timer = null;
	function queue() {
		if (timer) return;
		timer = setTimeout(function () {
			timer = null;
			try {
				apply();
			} catch (e3) {}
		}, 40);
	}

	try {
		if (window.MutationObserver) {
			var mo = new MutationObserver(queue);
			mo.observe(document.documentElement, { childList: true, subtree: true });
		}
		document.addEventListener("DOMContentLoaded", queue);
		window.addEventListener("message", function (event) {
			try {
				if (event && event.data && event.data.type === "cookieshift:preview-config") {
					window.__COOKIESHIFT_INITIAL_BANNER__ = event.data.payload;
					queue();
				}
			} catch (e4) {}
		});
		queue();
	} catch (e5) {}
})();
