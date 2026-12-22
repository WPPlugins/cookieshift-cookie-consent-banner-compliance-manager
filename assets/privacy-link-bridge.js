/**
 * Ensures configured privacy/cookie policy links appear on the live banner
 * when the hosted banner.js build only hyperlinks labels found inside the description.
 * Scoped to CookieShift banner root only.
 */
(function () {
	"use strict";

	function readConfig() {
		try {
			if (window.__COOKIESHIFT_INITIAL_BANNER__ && typeof window.__COOKIESHIFT_INITIAL_BANNER__ === "object") {
				return window.__COOKIESHIFT_INITIAL_BANNER__;
			}
		} catch (e0) {}
		try {
			var local = window.__COOKIESHIFT_LOCAL_CONFIG__;
			if (local && typeof local === "object") {
				return local.banner || local.config || local;
			}
		} catch (e1) {}
		try {
			if (window.__COOKIESHIFT_PAIRED_BANNER_CONFIG__ && typeof window.__COOKIESHIFT_PAIRED_BANNER_CONFIG__ === "object") {
				return window.__COOKIESHIFT_PAIRED_BANNER_CONFIG__;
			}
		} catch (e2) {}
		return null;
	}

	function safeHttpUrl(raw) {
		var href = String(raw || "").trim();
		if (!href) return "";
		if (/^(javascript|vbscript|data):/i.test(href)) return "";
		if (!/^https?:\/\//i.test(href)) return "";
		return href;
	}

	function resolveLinks(cfg) {
		if (!cfg || typeof cfg !== "object") return [];
		var ui = cfg.ui && typeof cfg.ui === "object" ? cfg.ui : {};
		var bs = cfg.bannerSettings && typeof cfg.bannerSettings === "object" ? cfg.bannerSettings : {};
		var ll = cfg.legalLinks && typeof cfg.legalLinks === "object" ? cfg.legalLinks : {};
		var out = [];
		var privacy = ll.privacyPolicy && typeof ll.privacyPolicy === "object" ? ll.privacyPolicy : null;
		var privacyEnabled = privacy
			? privacy.enabled === true
			: ui.showPrivacyLink === true || bs.showPrivacyLink === true;
		var privacyUrl = safeHttpUrl((privacy && privacy.url) || ui.privacyLinkUrl || bs.privacyLinkUrl || "");
		var privacyLabel = String((privacy && privacy.label) || "").trim() || "Privacy";
		if (privacyEnabled && privacyUrl) {
			out.push({ id: "privacy_policy", label: privacyLabel, url: privacyUrl });
		}
		var cookie = ll.cookiePolicy && typeof ll.cookiePolicy === "object" ? ll.cookiePolicy : null;
		var cookieEnabled = cookie
			? cookie.enabled === true
			: ui.showCookiePolicyLink === true || bs.showCookiePolicyLink === true;
		var cookieUrl = safeHttpUrl((cookie && cookie.url) || ui.cookiePolicyUrl || bs.cookiePolicyUrl || "");
		var cookieLabel = String((cookie && cookie.label) || "").trim() || "Cookie Policy";
		if (cookieEnabled && cookieUrl) {
			out.push({ id: "cookie_policy", label: cookieLabel, url: cookieUrl });
		}
		return out;
	}

	function ensureLinks() {
		var root = document.getElementById("cookieshift-banner-root");
		if (!root) return;
		var links = resolveLinks(readConfig());
		if (!links.length) return;
		var desc =
			root.querySelector(".cookieshift-premium-desc") ||
			root.querySelector(".cookieshift-description") ||
			root.querySelector(".cookieshift-premium-copy");
		if (!desc) return;
		var existing = String(desc.textContent || "").toLowerCase();
		for (var i = 0; i < links.length; i += 1) {
			var item = links[i];
			if (!item || !item.url) continue;
			var label = String(item.label || "").trim();
			if (!label) continue;
			if (existing.indexOf(label.toLowerCase()) >= 0) continue;
			if (desc.querySelector('a.cookieshift-premium-policy-link[href="' + item.url.replace(/"/g, "") + '"]')) continue;
			if (desc.childNodes && desc.childNodes.length) desc.appendChild(document.createTextNode(" "));
			var a = document.createElement("a");
			a.href = item.url;
			a.className = "cookieshift-premium-policy-link";
			a.target = "_blank";
			a.rel = "noopener noreferrer";
			a.textContent = label;
			desc.appendChild(a);
			existing += " " + label.toLowerCase();
		}
	}

	var timer = null;
	function queue() {
		if (timer) return;
		timer = setTimeout(function () {
			timer = null;
			try {
				ensureLinks();
			} catch (e) {}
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
			} catch (e3) {}
		});
		queue();
	} catch (e4) {}
})();
