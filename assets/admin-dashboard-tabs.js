/**
 * CookieShift WordPress admin — tab navigation (presentation only).
 */
(function () {
	"use strict";

	var tabList = document.getElementById("cookieshift-tabs");
	if (!tabList) return;

	var buttons = Array.prototype.slice.call(tabList.querySelectorAll(".cs-tabs__btn"));
	var panels = Array.prototype.slice.call(document.querySelectorAll("[data-tab-panel]"));
	var defaultTab = "dashboard";
	var validTabs = ["dashboard", "consent-log", "consent-setup", "cookie-manager", "go-pro", "site-details"];
	try {
		var rawTabs = tabList.getAttribute("data-cs-valid-tabs");
		if (rawTabs) {
			var parsed = JSON.parse(rawTabs);
			if (Array.isArray(parsed) && parsed.length) validTabs = parsed;
		}
	} catch (e) {}

	function tabFromHash() {
		var hash = String(window.location.hash || "").replace(/^#/, "");
		var base = hash.split("/")[0];
		// Hidden / invalid hashes (e.g. connected mode without Consent Setup / Cookie Manager) fall back to dashboard.
		if (validTabs.indexOf(base) === -1) {
			return defaultTab;
		}
		return base;
	}

	function setActiveTab(tabId, pushState) {
		if (validTabs.indexOf(tabId) === -1) tabId = defaultTab;

		buttons.forEach(function (btn) {
			var isActive = btn.getAttribute("data-tab") === tabId;
			btn.classList.toggle("is-active", isActive);
			btn.setAttribute("aria-selected", isActive ? "true" : "false");
			btn.tabIndex = isActive ? 0 : -1;
		});

		panels.forEach(function (panel) {
			var isActive = panel.getAttribute("data-tab-panel") === tabId;
			panel.classList.toggle("is-active", isActive);
			if (isActive) {
				panel.removeAttribute("hidden");
			} else {
				panel.setAttribute("hidden", "");
			}
		});

		if (pushState !== false) {
			var nextHash = "#" + tabId;
			if (window.location.hash !== nextHash) {
				if (window.history && window.history.replaceState) {
					window.history.replaceState({ csTab: tabId }, "", nextHash);
				} else {
					window.location.hash = tabId;
				}
			}
		}
	}

	buttons.forEach(function (btn) {
		btn.addEventListener("click", function () {
			setActiveTab(btn.getAttribute("data-tab"), true);
		});

		btn.addEventListener("keydown", function (event) {
			var key = event.key;
			if (key !== "ArrowLeft" && key !== "ArrowRight" && key !== "Home" && key !== "End") return;
			event.preventDefault();
			var index = buttons.indexOf(btn);
			if (key === "Home") index = 0;
			else if (key === "End") index = buttons.length - 1;
			else if (key === "ArrowRight") index = (index + 1) % buttons.length;
			else index = (index - 1 + buttons.length) % buttons.length;
			buttons[index].focus();
			setActiveTab(buttons[index].getAttribute("data-tab"), true);
		});
	});

	window.addEventListener("popstate", function () {
		setActiveTab(tabFromHash(), false);
	});

	window.addEventListener("hashchange", function () {
		setActiveTab(tabFromHash(), false);
	});

	setActiveTab(tabFromHash(), false);
})();
