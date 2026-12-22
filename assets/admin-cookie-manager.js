/**
 * CookieShift Cookie Manager (local WordPress storage).
 */
(function () {
	"use strict";

	var cfg = window.cookieshiftCookieManager || {};
	var root = document.getElementById("cookieshift-cookie-manager");
	if (!root || !cfg.restUrl) return;

	var i18n = cfg.i18n || {};
	var categories = Array.isArray(cfg.categories) ? cfg.categories : ["necessary", "analytics", "marketing", "preferences"];
	var catLabels = {
		necessary: "Necessary",
		analytics: "Analytics",
		marketing: "Marketing",
		preferences: "Preferences"
	};
	var cookies = [];
	var activeCat = categories[0] || "necessary";
	var tbody = document.getElementById("cookieshift-cookie-tbody");
	var statusEl = document.getElementById("cookieshift-cookie-status");
	var catTitle = document.getElementById("cookieshift-cookie-cat-title");
	var modal = document.getElementById("cookieshift-cookie-modal");
	var form = document.getElementById("cookieshift-cookie-form");
	var modalTitle = document.getElementById("cookieshift-cookie-modal-title");
	var addBtn = document.getElementById("cookieshift-cookie-add");
	var scanBtn = document.getElementById("cookieshift-cookie-scan");
	var scanModal = document.getElementById("cookieshift-cookie-scan-modal");

	function t(key, fallback) {
		return i18n[key] != null && i18n[key] !== "" ? i18n[key] : fallback;
	}

	function openScanModal() {
		if (!scanModal) return;
		scanModal.hidden = false;
		document.body.classList.add("cs-modal-open");
	}

	function closeScanModal() {
		if (!scanModal) return;
		scanModal.hidden = true;
		if (!document.getElementById("cookieshift-cookie-modal") || document.getElementById("cookieshift-cookie-modal").hidden) {
			document.body.classList.remove("cs-modal-open");
		}
	}

	function setStatus(message) {
		if (statusEl) statusEl.textContent = message || "";
	}

	function request(method, body, query) {
		var url = cfg.restUrl + (query || "");
		var headers = { Accept: "application/json", "X-WP-Nonce": cfg.restNonce || "" };
		var opts = { method: method, credentials: "same-origin", cache: "no-store", headers: headers };
		if (body) {
			headers["Content-Type"] = "application/json";
			opts.body = JSON.stringify(body);
		}
		return fetch(url, opts).then(function (res) {
			return res.json().then(function (json) {
				return { ok: res.ok, json: json };
			});
		});
	}

	function updateCounts() {
		categories.forEach(function (slug) {
			var el = root.querySelector('[data-cs-cookie-count="' + slug + '"]');
			if (!el) return;
			var n = cookies.filter(function (c) { return c.category === slug; }).length;
			el.textContent = String(n);
		});
	}

	function renderList() {
		if (!tbody) return;
		var rows = cookies.filter(function (c) { return c.category === activeCat; });
		if (catTitle) catTitle.textContent = catLabels[activeCat] || activeCat;
		Array.prototype.forEach.call(root.querySelectorAll("[data-cs-cookie-cat]"), function (btn) {
			btn.classList.toggle("is-active", btn.getAttribute("data-cs-cookie-cat") === activeCat);
		});
		if (!rows.length) {
			tbody.innerHTML = '<tr class="cs-cookie-empty"><td colspan="5">' + escapeHtml(t("empty", "No cookies in this category yet.")) + "</td></tr>";
			updateCounts();
			return;
		}
		tbody.innerHTML = rows.map(function (c) {
			return "<tr data-cookie-id=\"" + escapeAttr(c.id) + "\">" +
				"<td><code>" + escapeHtml(c.name) + "</code></td>" +
				"<td>" + escapeHtml(c.domain || "—") + "</td>" +
				"<td>" + escapeHtml(c.duration || "—") + "</td>" +
				"<td>" + escapeHtml(c.description || "—") + "</td>" +
				"<td class=\"cs-cookie-actions\">" +
				"<button type=\"button\" class=\"cs-btn cs-btn--ghost cs-btn--small\" data-cs-cookie-edit=\"" + escapeAttr(c.id) + "\">" + escapeHtml(t("edit", "Edit Cookie")) + "</button> " +
				"<button type=\"button\" class=\"cs-btn cs-btn--ghost cs-btn--small\" data-cs-cookie-delete=\"" + escapeAttr(c.id) + "\">" + escapeHtml(t("delete", "Delete")) + "</button>" +
				"</td></tr>";
		}).join("");
		updateCounts();
	}

	function escapeHtml(str) {
		return String(str == null ? "" : str)
			.replace(/&/g, "&amp;")
			.replace(/</g, "&lt;")
			.replace(/>/g, "&gt;")
			.replace(/"/g, "&quot;");
	}

	function escapeAttr(str) {
		return escapeHtml(str).replace(/'/g, "&#39;");
	}

	function translationLocales() {
		var list = Array.isArray(cfg.translationLocales) ? cfg.translationLocales : [];
		return list.filter(function (code) {
			return code && String(code).toLowerCase() !== "en";
		});
	}

	var translationDraft = {
		nameTranslations: {},
		durationTranslations: {},
		descriptionTranslations: {}
	};
	var activeTranslationLocale = "";

	function cloneLocaleMap(map) {
		var out = {};
		if (!map || typeof map !== "object") return out;
		Object.keys(map).forEach(function (code) {
			out[code] = map[code] == null ? "" : String(map[code]);
		});
		return out;
	}

	function persistActiveTranslationFields() {
		if (!activeTranslationLocale) return;
		var nameEl = document.getElementById("cookieshift-cookie-tr-name");
		var durationEl = document.getElementById("cookieshift-cookie-tr-duration");
		var descEl = document.getElementById("cookieshift-cookie-tr-description");
		if (nameEl) translationDraft.nameTranslations[activeTranslationLocale] = nameEl.value || "";
		if (durationEl) translationDraft.durationTranslations[activeTranslationLocale] = durationEl.value || "";
		if (descEl) translationDraft.descriptionTranslations[activeTranslationLocale] = descEl.value || "";
	}

	function renderActiveTranslationFields() {
		var fields = document.getElementById("cookieshift-cookie-translation-fields");
		if (!fields || !activeTranslationLocale) return;
		var code = activeTranslationLocale;
		var label = (cfg.localeLabels && cfg.localeLabels[code]) || String(code).toUpperCase();
		fields.innerHTML =
			'<p class="cs-field-hint">' + escapeHtml(t("editingLocale", "Editing translations for")) + " " + escapeHtml(label) + "</p>" +
			'<div class="cs-field-row">' +
			'<label for="cookieshift-cookie-tr-name">' + escapeHtml(t("nameTranslation", "Cookie name")) + "</label>" +
			'<input type="text" id="cookieshift-cookie-tr-name" maxlength="200" value="' +
			escapeAttr(translationDraft.nameTranslations[code] || "") + '">' +
			"</div>" +
			'<div class="cs-field-row">' +
			'<label for="cookieshift-cookie-tr-duration">' + escapeHtml(t("durationTranslation", "Duration")) + "</label>" +
			'<input type="text" id="cookieshift-cookie-tr-duration" maxlength="100" value="' +
			escapeAttr(translationDraft.durationTranslations[code] || "") + '">' +
			"</div>" +
			'<div class="cs-field-row cs-field-row--stack">' +
			'<label for="cookieshift-cookie-tr-description">' + escapeHtml(t("descTranslations", "Description")) + "</label>" +
			'<textarea id="cookieshift-cookie-tr-description" rows="2" maxlength="1000">' +
			escapeHtml(translationDraft.descriptionTranslations[code] || "") +
			"</textarea></div>";
	}

	function renderTranslationFields(cookie) {
		var wrap = document.getElementById("cookieshift-cookie-translations") ||
			document.getElementById("cookieshift-cookie-desc-translations");
		if (!wrap) return;
		var locales = translationLocales();
		var select = document.getElementById("cookieshift-cookie-translation-locale");
		translationDraft = {
			nameTranslations: cloneLocaleMap(cookie && cookie.nameTranslations),
			durationTranslations: cloneLocaleMap(cookie && cookie.durationTranslations),
			descriptionTranslations: cloneLocaleMap(cookie && cookie.descriptionTranslations)
		};
		if (!locales.length) {
			wrap.hidden = true;
			activeTranslationLocale = "";
			if (select) select.innerHTML = "";
			var fieldsEmpty = document.getElementById("cookieshift-cookie-translation-fields");
			if (fieldsEmpty) fieldsEmpty.innerHTML = "";
			return;
		}
		wrap.hidden = false;
		activeTranslationLocale = locales.indexOf(activeTranslationLocale) !== -1 ? activeTranslationLocale : locales[0];
		if (select) {
			select.innerHTML = locales.map(function (code) {
				var label = (cfg.localeLabels && cfg.localeLabels[code]) || String(code).toUpperCase();
				return '<option value="' + escapeAttr(code) + '"' +
					(code === activeTranslationLocale ? " selected" : "") + ">" +
					escapeHtml(label) + "</option>";
			}).join("");
			select.onchange = function () {
				persistActiveTranslationFields();
				activeTranslationLocale = select.value || locales[0];
				renderActiveTranslationFields();
			};
		}
		renderActiveTranslationFields();
	}

	function readTranslationMaps() {
		persistActiveTranslationFields();
		return {
			nameTranslations: cloneLocaleMap(translationDraft.nameTranslations),
			durationTranslations: cloneLocaleMap(translationDraft.durationTranslations),
			descriptionTranslations: cloneLocaleMap(translationDraft.descriptionTranslations)
		};
	}

	function openModal(cookie) {
		if (!modal || !form) return;
		form.reset();
		document.getElementById("cookieshift-cookie-id").value = cookie && cookie.id ? cookie.id : "";
		document.getElementById("cookieshift-cookie-name").value = cookie && cookie.name ? cookie.name : "";
		document.getElementById("cookieshift-cookie-domain").value = cookie && cookie.domain ? cookie.domain : "";
		document.getElementById("cookieshift-cookie-duration").value = cookie && cookie.duration ? cookie.duration : "";
		document.getElementById("cookieshift-cookie-category").value = cookie && cookie.category ? cookie.category : activeCat;
		document.getElementById("cookieshift-cookie-description").value = cookie && cookie.description ? cookie.description : "";
		var patternEl = document.getElementById("cookieshift-cookie-script-pattern");
		if (patternEl) patternEl.value = cookie && cookie.scriptUrlPattern ? cookie.scriptUrlPattern : "";
		renderTranslationFields(cookie || null);
		if (modalTitle) modalTitle.textContent = cookie && cookie.id ? t("edit", "Edit Cookie") : t("add", "Add Cookie");
		modal.hidden = false;
		document.body.classList.add("cs-modal-open");
		document.getElementById("cookieshift-cookie-name").focus();
	}

	function closeModal() {
		if (!modal) return;
		modal.hidden = true;
		document.body.classList.remove("cs-modal-open");
	}

	function load() {
		setStatus("");
		request("GET").then(function (out) {
			if (!out.ok || !out.json || out.json.success === false) {
				setStatus(t("error", "Unable to update cookies."));
				return;
			}
			cookies = Array.isArray(out.json.cookies) ? out.json.cookies : [];
			renderList();
		}).catch(function () {
			setStatus(t("error", "Unable to update cookies."));
		});
	}

	root.addEventListener("click", function (event) {
		var origin = event.target && event.target.nodeType === 1 ? event.target : event.target && event.target.parentElement;
		if (!origin || !origin.closest) return;
		var catBtn = origin.closest("[data-cs-cookie-cat]");
		if (catBtn && root.contains(catBtn)) {
			activeCat = catBtn.getAttribute("data-cs-cookie-cat") || activeCat;
			renderList();
			return;
		}
		var editBtn = origin.closest("[data-cs-cookie-edit]");
		if (editBtn) {
			var eid = editBtn.getAttribute("data-cs-cookie-edit");
			var found = cookies.filter(function (c) { return c.id === eid; })[0];
			openModal(found || { id: eid });
			return;
		}
		var delBtn = origin.closest("[data-cs-cookie-delete]");
		if (delBtn) {
			var did = delBtn.getAttribute("data-cs-cookie-delete");
			if (!window.confirm(t("confirmDel", "Delete this cookie?"))) return;
			request("DELETE", { id: did }, "?id=" + encodeURIComponent(did)).then(function (out) {
				if (!out.ok || !out.json || out.json.success === false) {
					setStatus((out.json && out.json.message) || t("error", "Unable to update cookies."));
					return;
				}
				cookies = Array.isArray(out.json.cookies) ? out.json.cookies : cookies.filter(function (c) { return c.id !== did; });
				setStatus(t("deleted", "Cookie deleted."));
				renderList();
			}).catch(function () {
				setStatus(t("error", "Unable to update cookies."));
			});
		}
	});

	if (addBtn) addBtn.addEventListener("click", function () { openModal(null); });

	if (scanBtn) {
		scanBtn.addEventListener("click", function () {
			if (cfg.isConnected && cfg.scannerUrl) {
				setStatus(t("scanOpen", "Opening CookieShift scanner…"));
				window.open(String(cfg.scannerUrl), "_blank", "noopener,noreferrer");
				return;
			}
			openScanModal();
		});
	}

	document.addEventListener("click", function (event) {
		var origin = event.target && event.target.nodeType === 1 ? event.target : event.target && event.target.parentElement;
		if (!origin || !origin.closest) return;
		if (origin.closest("[data-cs-cookie-modal-close]")) closeModal();
		if (origin.closest("[data-cs-cookie-scan-close]")) closeScanModal();
	});

	if (form) {
		form.addEventListener("submit", function (event) {
			event.preventDefault();
			var patternEl = document.getElementById("cookieshift-cookie-script-pattern");
			var translations = readTranslationMaps();
			var payload = {
				id: document.getElementById("cookieshift-cookie-id").value || undefined,
				name: document.getElementById("cookieshift-cookie-name").value,
				domain: document.getElementById("cookieshift-cookie-domain").value,
				duration: document.getElementById("cookieshift-cookie-duration").value,
				category: document.getElementById("cookieshift-cookie-category").value,
				description: document.getElementById("cookieshift-cookie-description").value,
				nameTranslations: translations.nameTranslations,
				durationTranslations: translations.durationTranslations,
				descriptionTranslations: translations.descriptionTranslations,
				scriptUrlPattern: patternEl ? patternEl.value : ""
			};
			request("POST", payload).then(function (out) {
				if (!out.ok || !out.json || out.json.success === false) {
					setStatus((out.json && out.json.message) || t("error", "Unable to update cookies."));
					return;
				}
				cookies = Array.isArray(out.json.cookies) ? out.json.cookies : cookies;
				if (out.json.cookie && out.json.cookie.category) activeCat = out.json.cookie.category;
				setStatus(t("saved", "Cookie saved."));
				closeModal();
				renderList();
			}).catch(function () {
				setStatus(t("error", "Unable to update cookies."));
			});
		});
	}

	document.addEventListener("keydown", function (event) {
		if (event.key !== "Escape") return;
		if (modal && !modal.hidden) closeModal();
		if (scanModal && !scanModal.hidden) closeScanModal();
	});

	load();
})();
