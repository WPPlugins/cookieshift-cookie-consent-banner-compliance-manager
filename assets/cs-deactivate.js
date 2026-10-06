(function () {
	"use strict";
	var cfg = window.cookieshiftDeactivate || {};
	var plugin = String(cfg.plugin || "");
	if (!plugin) return;
	var pendingUrl = "";
	var lastFocus = null;
	var detail = Array.isArray(cfg.detail) ? cfg.detail : [];

	function modal() {
		return document.getElementById("cs-deactivate");
	}
	function form() {
		return document.getElementById("cs-deactivate-form");
	}
	function dialog() {
		var root = modal();
		return root ? root.querySelector(".cs-deactivate-dialog") : null;
	}
	function tabbables() {
		var box = dialog();
		if (!box) return [];
		return Array.prototype.filter.call(box.querySelectorAll("button, [href], input, textarea, select"), function (el) {
			return !el.disabled && el.offsetParent !== null;
		});
	}
	function open(url, trigger) {
		var root = modal();
		if (!root) {
			window.location.href = url;
			return;
		}
		pendingUrl = url;
		lastFocus = trigger || document.activeElement;
		root.hidden = false;
		var box = dialog();
		var first = box ? box.querySelector("input[type='radio']") : null;
		if (first) first.focus();
	}
	function close() {
		var root = modal();
		if (root) root.hidden = true;
		pendingUrl = "";
		if (lastFocus && lastFocus.focus) lastFocus.focus();
	}
	function go() {
		if (pendingUrl) window.location.href = pendingUrl;
	}
	function selectedReason() {
		var current = form();
		if (!current) return "";
		var picked = current.querySelector("input[name='cs_deactivate_reason']:checked");
		return picked ? picked.value : "";
	}
	function syncNote() {
		var note = document.getElementById("cs-deactivate-note");
		if (!note) return;
		note.hidden = detail.indexOf(selectedReason()) === -1;
	}
	function isDeactivateLink(link) {
		if (!link || link.tagName !== "A") return false;
		var row = link.closest ? link.closest("tr[data-plugin]") : null;
		if (row && row.getAttribute("data-plugin") === plugin && link.closest(".deactivate")) return true;
		var href = link.getAttribute("href") || "";
		return href.indexOf("action=deactivate") !== -1 && href.indexOf("plugin=" + encodeURIComponent(plugin)) !== -1;
	}

	document.addEventListener("click", function (event) {
		var root = modal();
		if (root && !root.hidden && (event.target === root || (event.target.closest && event.target.closest("[data-cs-deactivate-cancel]")))) {
			event.preventDefault();
			close();
			return;
		}
		if (event.target && event.target.closest && event.target.closest("[data-cs-deactivate-skip]")) {
			event.preventDefault();
			go();
			return;
		}
		var link = event.target && event.target.closest ? event.target.closest("a") : null;
		if (!isDeactivateLink(link)) return;
		event.preventDefault();
		event.stopImmediatePropagation();
		open(link.href, link);
	}, true);

	document.addEventListener("keydown", function (event) {
		var root = modal();
		var box = dialog();
		if (!root || root.hidden) return;
		if (event.key === "Escape") {
			event.preventDefault();
			close();
			return;
		}
		if (event.key !== "Tab" || !box) return;
		var items = tabbables();
		if (!items.length) return;
		var first = items[0];
		var last = items[items.length - 1];
		if (event.shiftKey && document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	});

	document.addEventListener("change", syncNote);
	document.addEventListener("submit", function (event) {
		var current = form();
		if (!current || event.target !== current) return;
		event.preventDefault();
		var body = new window.FormData();
		body.append("action", "cookieshift_deactivation_feedback");
		body.append("nonce", cfg.nonce || "");
		body.append("reason", selectedReason());
		var text = current.querySelector("[name='cs_deactivate_message']");
		body.append("message", text ? text.value : "");
		var done = false;
		function finish() {
			if (done) return;
			done = true;
			go();
		}
		window.setTimeout(finish, 3000);
		if (!cfg.ajaxUrl) {
			finish();
			return;
		}
		window.fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: body }).then(finish, finish);
	});
})();
