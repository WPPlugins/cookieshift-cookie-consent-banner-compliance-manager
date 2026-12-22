/**
 * Ensures configured banner textColor applies to banner + preference centre copy.
 * Hosted banner.css historically painted some secondary text with a fixed muted slate.
 * Injects local polish CSS as a trailing <style> so it wins over hosted ensurePremiumBannerStyles.
 * Does not override button colors or policy/theme links.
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

	function safeHex(raw) {
		var c = String(raw || "").trim();
		if (/^#[0-9a-fA-F]{6}$/.test(c)) return c;
		if (/^[0-9a-fA-F]{6}$/.test(c)) return "#" + c;
		return "";
	}

	var TEXT_SELECTORS = [
		".cookieshift-premium-desc",
		".cookieshift-description",
		".cookieshift-premium-title",
		".cookieshift-title",
		".cookieshift-premium-pref-nav-title",
		".cookieshift-premium-pref-nav-copy",
		".cookieshift-premium-pref-intro",
		".cookieshift-premium-pref-footnote",
		".cookieshift-premium-cat-title",
		".cookieshift-premium-cat-desc",
		".cookieshift-premium-cat-legal",
		".cookieshift-premium-provider-title",
		".cookieshift-premium-provider-desc",
		".cookieshift-premium-cookie-title",
		".cookieshift-premium-cookie-value",
		".cookieshift-premium-cookie-meta",
		".cookieshift-premium-consent-details>summary",
		".cookieshift-premium-consent-details-value"
	].join(", ");

	/**
	 * Hosted banner.js injects #cookieshift-premium-ui* styles at runtime.
	 * Keep our polish as the last <style> in the document so type/spacing wins.
	 */
	function ensurePolishCss() {
		try {
			var meta = window.cookieshiftBannerUi || {};
			var cssText = String(meta.cssText || "");
			var fontCss = String(meta.fontCss || "");
			var href = String(meta.cssUrl || "").trim();
			var parent = document.documentElement;
			if (!parent) return;

			var combined = (fontCss ? fontCss + "\n" : "") + cssText;
			if (combined.trim()) {
				var styleEl = document.getElementById("cookieshift-banner-ui-inline");
				if (!styleEl) {
					styleEl = document.createElement("style");
					styleEl.id = "cookieshift-banner-ui-inline";
					styleEl.type = "text/css";
					styleEl.setAttribute("data-cs-ui-polish", "1");
				}
				if (styleEl.textContent !== combined) {
					styleEl.textContent = combined;
				}
				parent.appendChild(styleEl);
				return;
			}

			/* Fallback: reorder external sheet if cssText was not localized. */
			var link = document.getElementById("cookieshift-banner-ui-css");
			if (!link) {
				var sheets = document.querySelectorAll('link[rel="stylesheet"][href*="banner-ui.css"]');
				if (sheets && sheets.length) {
					link = sheets[sheets.length - 1];
					link.id = "cookieshift-banner-ui-css";
				}
			}
			if (link) {
				(document.head || parent).appendChild(link);
				return;
			}
			if (!href) return;
			link = document.createElement("link");
			link.id = "cookieshift-banner-ui-css";
			link.rel = "stylesheet";
			link.href = href;
			(document.head || parent).appendChild(link);
		} catch (eCss) {}
	}

	/**
	 * Box / floating cards: keep a 24px gap from screen edges.
	 * Hosted placement writes left/right/top/bottom as inline px — normalize those.
	 * Skips centered (0 / 50%) and bar shells.
	 */
	function ensureBoxEdgeGap() {
		try {
			var root = document.getElementById("cookieshift-banner-root");
			if (!root) return;
			var shells = root.querySelectorAll(
				".cookieshift-premium-shell:not(.cookieshift-premium-shell--bar):not(.cookieshift-premium-pref-drawer)"
			);
			for (var i = 0; i < shells.length; i += 1) {
				var shell = shells[i];
				if (!shell || !shell.style) continue;
				if (shell.classList && shell.classList.contains("cookieshift-premium-shell--modal")) continue;
				["top", "right", "bottom", "left"].forEach(function (side) {
					var raw = String(shell.style[side] || "").trim();
					if (!raw || raw === "auto" || raw === "0" || raw === "0px" || raw === "50%") return;
					if (!/^\d+(\.\d+)?px$/.test(raw)) return;
					shell.style.setProperty(side, "24px", "important");
				});
			}
		} catch (eGap) {}
	}

	function apply() {
		ensurePolishCss();
		ensureBoxEdgeGap();
		var root = document.getElementById("cookieshift-banner-root");
		if (!root) return;
		var ui = readUi();
		if (!ui || typeof ui !== "object") return;
		var text = safeHex(ui.textColor);
		var fontSize = Number(ui.fontSize);
		var titleFontSize = Number(ui.titleFontSize);
		var buttonFontSize = Number(ui.buttonFontSize);
		var theme = safeHex(ui.themeColor) || safeHex(ui.primaryColor);
		try {
			if (root.style && root.style.setProperty) {
				if (text) root.style.setProperty("--cookieshift-premium-text", text);
				if (Number.isFinite(fontSize) && fontSize > 0) {
					root.style.setProperty("--cookieshift-premium-font-size", fontSize + "px");
				}
				if (Number.isFinite(titleFontSize) && titleFontSize > 0) {
					root.style.setProperty("--cookieshift-premium-title-font-size", titleFontSize + "px");
				}
				if (Number.isFinite(buttonFontSize) && buttonFontSize > 0) {
					root.style.setProperty("--cookieshift-premium-btn-font-size", buttonFontSize + "px");
				}
				if (theme) root.style.setProperty("--cookieshift-premium-primary", theme);
			}
			var shell = root.querySelector(".cookieshift-premium-shell");
			if (shell && shell.style && shell.style.setProperty) {
				if (text) {
					shell.style.setProperty("--cookieshift-premium-text", text);
					if (!String(shell.style.color || "").trim()) shell.style.color = text;
				}
				if (Number.isFinite(fontSize) && fontSize > 0) {
					shell.style.setProperty("--cookieshift-premium-font-size", fontSize + "px");
				}
				if (Number.isFinite(titleFontSize) && titleFontSize > 0) {
					shell.style.setProperty("--cookieshift-premium-title-font-size", titleFontSize + "px");
				}
				if (Number.isFinite(buttonFontSize) && buttonFontSize > 0) {
					shell.style.setProperty("--cookieshift-premium-btn-font-size", buttonFontSize + "px");
				}
				if (theme) shell.style.setProperty("--cookieshift-premium-primary", theme);
			}
			var drawer = root.querySelector(".cookieshift-premium-pref-drawer, #cookieshift-prefs-sidebar");
			if (drawer && drawer.style && drawer.style.setProperty) {
				if (text) drawer.style.setProperty("--cookieshift-premium-text", text);
				if (theme) drawer.style.setProperty("--cookieshift-premium-primary", theme);
			}
			if (!text) return;
			var nodes = root.querySelectorAll(TEXT_SELECTORS);
			for (var i = 0; i < nodes.length; i += 1) {
				var el = nodes[i];
				if (!el || el.closest(".cookieshift-premium-btn") || el.closest("a.cookieshift-premium-policy-link")) {
					continue;
				}
				el.style.color = text;
			}
		} catch (e3) {}
	}

	var timer = null;
	function queue() {
		if (timer) return;
		timer = setTimeout(function () {
			timer = null;
			try {
				apply();
			} catch (e4) {}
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
			} catch (e5) {}
		});
		queue();
	} catch (e6) {}
})();
