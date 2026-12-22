/**
 * CookieShift policy draft generator (admin).
 */
(function () {
	"use strict";

	var cfg = window.cookieshiftPolicyGenerator || {};
	var root = document.getElementById("cookieshift-policy-generator");
	if (!root || !cfg.restUrl) return;

	var statusEl = document.getElementById("cookieshift-policy-status");
	var output = document.getElementById("cookieshift-policy-output");
	var i18n = cfg.i18n || {};

	function setStatus(msg) {
		if (statusEl) statusEl.textContent = msg || "";
	}

	function payload() {
		return {
			siteName: (document.getElementById("cookieshift-policy-site-name") || {}).value || "",
			companyName: (document.getElementById("cookieshift-policy-company") || {}).value || "",
			siteUrl: (document.getElementById("cookieshift-policy-site-url") || {}).value || "",
			contactEmail: (document.getElementById("cookieshift-policy-contact") || {}).value || "",
			updated: (document.getElementById("cookieshift-policy-updated") || {}).value || ""
		};
	}

	function generate(type) {
		var body = payload();
		body.type = type;
		setStatus("");
		fetch(cfg.restUrl, {
			method: "POST",
			credentials: "same-origin",
			cache: "no-store",
			headers: {
				Accept: "application/json",
				"Content-Type": "application/json",
				"X-WP-Nonce": cfg.restNonce || ""
			},
			body: JSON.stringify(body)
		})
			.then(function (res) {
				return res.json().then(function (json) {
					return { ok: res.ok, json: json };
				});
			})
			.then(function (out) {
				if (!out.ok || !out.json || !out.json.html) {
					setStatus(i18n.error || "Unable to generate policy draft.");
					return;
				}
				if (output) output.value = out.json.html;
				setStatus(i18n.generated || "Draft generated. Review and edit before publishing.");
			})
			.catch(function () {
				setStatus(i18n.error || "Unable to generate policy draft.");
			});
	}

	var privacyBtn = document.getElementById("cookieshift-policy-gen-privacy");
	var cookieBtn = document.getElementById("cookieshift-policy-gen-cookie");
	var copyBtn = document.getElementById("cookieshift-policy-copy");
	if (privacyBtn) privacyBtn.addEventListener("click", function () { generate("privacy"); });
	if (cookieBtn) cookieBtn.addEventListener("click", function () { generate("cookie"); });
	if (copyBtn) {
		copyBtn.addEventListener("click", function () {
			if (!output || !String(output.value || "").trim()) {
				setStatus(i18n.empty || "Generate a draft first.");
				return;
			}
			var text = output.value;
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(function () {
					setStatus(i18n.copied || "Copied to clipboard.");
				}).catch(function () {
					output.focus();
					output.select();
					setStatus(i18n.copied || "Copied to clipboard.");
				});
				return;
			}
			output.focus();
			output.select();
			try {
				document.execCommand("copy");
			} catch (e0) {}
			setStatus(i18n.copied || "Copied to clipboard.");
		});
	}
})();
