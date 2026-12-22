/**
 * Applies Accept/Okay button action semantics when hosted banner.js still treats
 * every accept click as Accept All. Label is independent of action.
 * If native runtime already honored the action (flag set), this bridge no-ops.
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

	function resolveAction(ui) {
		try {
			var action = ui && ui.buttons && ui.buttons.accept && ui.buttons.accept.action
				? String(ui.buttons.accept.action).toLowerCase()
				: "accept_all";
			if (action === "necessary_only" || action === "dismiss" || action === "accept_all") return action;
		} catch (e3) {}
		return "accept_all";
	}

	function isAcceptButton(node) {
		if (!node || !node.closest) return null;
		return node.closest(".cookieshift-premium-btn--accept, [data-cs-role='accept']");
	}

	function writeNecessaryOnly() {
		var payload = {
			status: "customized",
			categories: ["necessary"],
			at: Date.now()
		};
		try {
			if (window.CMP && typeof window.CMP.updateConsent === "function") {
				window.CMP.updateConsent(
					{ necessary: true, analytics: false, marketing: false, preferences: false },
					{ action: "customize" }
				);
			}
		} catch (e4) {}
		try {
			window.dispatchEvent(new CustomEvent("cookieshift:consent", { detail: payload }));
		} catch (e5) {}
	}

	function dismissBanner() {
		try {
			var root = document.getElementById("cookieshift-banner-root");
			if (!root) return;
			var closeBtn =
				root.querySelector(".cookieshift-premium-notice-close") ||
				root.querySelector("[data-cs-role='close']");
			if (closeBtn && typeof closeBtn.click === "function") {
				closeBtn.click();
				return;
			}
			if (root.parentNode) root.parentNode.removeChild(root);
		} catch (e6) {}
	}

	function onClick(event) {
		if (window.__COOKIESHIFT_ACCEPT_ACTION_NATIVE__) return;
		var btn = isAcceptButton(event.target);
		if (!btn) return;
		var root = document.getElementById("cookieshift-banner-root");
		if (!root || !root.contains(btn)) return;
		var action = resolveAction(readUi());
		if (action === "accept_all") return;
		try {
			event.preventDefault();
			event.stopImmediatePropagation();
		} catch (e7) {}
		if (action === "dismiss") {
			dismissBanner();
			return;
		}
		if (action === "necessary_only") {
			writeNecessaryOnly();
			dismissBanner();
		}
	}

	try {
		document.addEventListener("click", onClick, true);
		window.addEventListener("message", function (event) {
			try {
				if (event && event.data && event.data.type === "cookieshift:preview-config") {
					window.__COOKIESHIFT_INITIAL_BANNER__ = event.data.payload;
				}
			} catch (e8) {}
		});
	} catch (e9) {}
})();
