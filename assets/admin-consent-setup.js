/**
 * CookieShift Consent Setup editor.
 * Reads and writes the live CookieShift config. Does not keep a local banner cache.
 */
(function () {
	"use strict";

	var cfg = window.cookieshiftConsentSetup || {};
	var root = document.getElementById("cookieshift-consent-setup");
	var form = document.getElementById("cookieshift-consent-form");
	var SECTIONS = ["appearance", "content", "compliance", "languages"];
	function sectionFromHash() {
		var hash = String(window.location.hash || "").replace(/^#/, "");
		var part = hash.split("/")[1] || "appearance";
		return SECTIONS.indexOf(part) !== -1 ? part : "appearance";
	}
	function showSection(id, writeHash) {
		if (!root || SECTIONS.indexOf(id) === -1) return;
		Array.prototype.forEach.call(root.querySelectorAll("[data-cs-section]"), function (node) {
			node.classList.toggle("is-active", node.getAttribute("data-cs-section") === id);
		});
		Array.prototype.forEach.call(root.querySelectorAll("[data-cs-panel]"), function (panel) {
			var on = panel.getAttribute("data-cs-panel") === id;
			panel.hidden = !on;
			panel.classList.toggle("is-active", on);
		});
		if (writeHash) {
			var next = "#consent-setup/" + id;
			if (window.location.hash !== next && window.history && window.history.replaceState) {
				window.history.replaceState({ csSection: id }, "", next);
			}
		}
	}
	if (root) {
		var sectionsNav = document.getElementById("cookieshift-consent-sections");
		if (sectionsNav) {
			sectionsNav.addEventListener("click", function (event) {
				var origin = event.target && event.target.nodeType === 1 ? event.target : event.target && event.target.parentElement;
				var btn = origin && origin.closest ? origin.closest("[data-cs-section]") : null;
				if (!btn || !sectionsNav.contains(btn)) return;
				showSection(btn.getAttribute("data-cs-section"), true);
			});
		}
		showSection(sectionFromHash(), false);
		window.addEventListener("hashchange", function () {
			if (String(window.location.hash || "").indexOf("#consent-setup") === 0) showSection(sectionFromHash(), false);
		});
	}
	if (form) {
		var appearance = form.querySelector('[data-cs-panel="appearance"]');
		if (appearance) {
			appearance.addEventListener("click", function (event) {
				var origin = event.target && event.target.nodeType === 1 ? event.target : event.target && event.target.parentElement;
				var btn = origin && origin.closest ? origin.closest(".cs-accordion__trigger") : null;
				if (!btn || !appearance.contains(btn)) return;
				var section = btn.closest(".cs-accordion");
				if (!section) return;
				var willOpen = btn.getAttribute("aria-expanded") !== "true";
				Array.prototype.forEach.call(appearance.querySelectorAll(".cs-accordion"), function (item) {
					var open = willOpen && item === section;
					var trigger = item.querySelector(".cs-accordion__trigger");
					item.classList.toggle("is-open", open);
					if (trigger) trigger.setAttribute("aria-expanded", open ? "true" : "false");
				});
			});
		}
	}
	if (!root || !form || !cfg.isConnected || !cfg.restUrl) return;

	var statusEl = document.getElementById("cookieshift-consent-status");
	var versionEl = document.getElementById("cookieshift-consent-version");
	var unsavedEl = document.getElementById("cookieshift-consent-unsaved");
	var noticeEl = document.getElementById("cookieshift-consent-notice");
	var saveBtn = document.getElementById("cookieshift-consent-save");
	var frame = document.getElementById("cookieshift-preview-frame");
	var stage = document.getElementById("cookieshift-preview-stage");
	var widthPreset = document.getElementById("cookieshift-width-preset");
	var widthCustom = document.getElementById("cookieshift-width-custom");
	var ready = false;
	var savedSnapshot = "";
	var previewDoc = null;
	var device = "desktop";
	var sourceLayout = "bar";
	var sourcePosition = "bottom";
	var placementTouched = false;
	var locales = {};
	var removedLocales = [];
	var editingLocale = "";
	var previewLocale = "";
	var prefsOpen = false;
	var CAT_SLUGS = ["necessary", "analytics", "marketing", "preferences"];
	var CAT_DEFAULTS = {
		necessary: { title: "Necessary", description: "These cookies are required for the site to function and cannot be switched off.", alwaysActiveLabel: "Always active" },
		analytics: { title: "Analytics", description: "These cookies help us understand how visitors use the site.", alwaysActiveLabel: "" },
		marketing: { title: "Marketing", description: "These cookies are used to deliver and measure advertising.", alwaysActiveLabel: "" },
		preferences: { title: "Preference", description: "These cookies remember choices such as language and region.", alwaysActiveLabel: "" }
	};

	var COLOR_FIELDS = [
		"themeColor",
		"backgroundColor",
		"textColor",
		"borderColor",
		"acceptButtonBackground",
		"rejectButtonBackground",
		"customizeButtonBackground"
	];

	function setStatus(message, tone) {
		if (!statusEl) return;
		statusEl.textContent = message || "";
		statusEl.classList.toggle("is-error", tone === "error");
		statusEl.classList.toggle("is-warning", tone === "warning");
	}

	function setNotice(message, tone) {
		if (!noticeEl) return;
		if (!message) {
			noticeEl.hidden = true;
			noticeEl.textContent = "";
			noticeEl.classList.remove("is-warning", "is-success");
			return;
		}
		noticeEl.hidden = false;
		noticeEl.textContent = message;
		noticeEl.classList.toggle("is-warning", tone === "warning");
		noticeEl.classList.toggle("is-success", tone === "success");
	}

	function markUnsaved(on) {
		if (unsavedEl) unsavedEl.hidden = !on;
	}

	function field(name) {
		return form.querySelector('[name="' + name + '"]');
	}

	function checkedValue(name) {
		var el = form.querySelector('input[name="' + name + '"]:checked');
		return el ? el.value : "";
	}

	function setRadio(name, value) {
		var nodes = form.querySelectorAll('input[name="' + name + '"]');
		Array.prototype.forEach.call(nodes, function (node) {
			node.checked = node.value === String(value);
		});
	}

	function setCheck(name, on) {
		var el = field(name);
		if (el) el.checked = !!on;
	}

	function emptyCategories() {
		var out = {};
		CAT_SLUGS.forEach(function (slug) {
			out[slug] = {
				title: CAT_DEFAULTS[slug].title,
				description: CAT_DEFAULTS[slug].description,
				alwaysActiveLabel: slug === "necessary" ? CAT_DEFAULTS[slug].alwaysActiveLabel : ""
			};
		});
		return out;
	}

	function emptyLocale() {
		return {
			title: "",
			subtitle: "",
			accept: "",
			reject: "",
			customize: "",
			save: "",
			close: "",
			revisit: "",
			categoryContent: emptyCategories()
		};
	}

	function normalizeLocale(row) {
		var src = row && typeof row === "object" ? row : {};
		var base = emptyLocale();
		["title", "subtitle", "accept", "reject", "customize", "save", "close", "revisit"].forEach(function (key) {
			if (typeof src[key] === "string") base[key] = src[key];
		});
		var cc = src.categoryContent && typeof src.categoryContent === "object" ? src.categoryContent : {};
		CAT_SLUGS.forEach(function (slug) {
			var item = cc[slug] && typeof cc[slug] === "object" ? cc[slug] : {};
			if (typeof item.title === "string" && item.title) base.categoryContent[slug].title = item.title;
			if (typeof item.description === "string" && item.description) base.categoryContent[slug].description = item.description;
			if (slug === "necessary" && typeof item.alwaysActiveLabel === "string" && item.alwaysActiveLabel) {
				base.categoryContent[slug].alwaysActiveLabel = item.alwaysActiveLabel;
			}
		});
		return base;
	}

	function catInput(slug, part) {
		var name = "cat" + slug.charAt(0).toUpperCase() + slug.slice(1) + (part === "title" ? "Title" : part === "description" ? "Description" : "Always");
		return field(name);
	}

	function fillCategories(content) {
		var cc = content && typeof content === "object" ? content : {};
		CAT_SLUGS.forEach(function (slug) {
			var item = cc[slug] && typeof cc[slug] === "object" ? cc[slug] : {};
			var title = catInput(slug, "title");
			var desc = catInput(slug, "description");
			if (title && !item.title) title.value = CAT_DEFAULTS[slug].title;
			else if (title) title.value = item.title || "";
			if (desc && !item.description) desc.value = CAT_DEFAULTS[slug].description;
			else if (desc) desc.value = item.description || "";
			if (slug === "necessary") {
				var always = catInput(slug, "always");
				if (always) always.value = item.alwaysActiveLabel || CAT_DEFAULTS.necessary.alwaysActiveLabel;
			}
		});
	}

	function readCategories() {
		var out = emptyCategories();
		CAT_SLUGS.forEach(function (slug) {
			var title = catInput(slug, "title");
			var desc = catInput(slug, "description");
			out[slug].title = title ? title.value : out[slug].title;
			out[slug].description = desc ? desc.value : out[slug].description;
			if (slug === "necessary") {
				var always = catInput(slug, "always");
				out[slug].alwaysActiveLabel = always ? always.value : out[slug].alwaysActiveLabel;
			}
		});
		return out;
	}

	function englishLocale() {
		return {
			title: field("copyTitle") ? field("copyTitle").value : "",
			subtitle: field("copySubtitle") ? field("copySubtitle").value : "",
			accept: field("copyAccept") ? field("copyAccept").value : "",
			reject: field("copyReject") ? field("copyReject").value : "",
			customize: field("copyCustomize") ? field("copyCustomize").value : "",
			save: field("copySave") ? field("copySave").value : "",
			close: field("copyClose") ? field("copyClose").value : "",
			revisit: field("copyRevisit") ? field("copyRevisit").value : "",
			categoryContent: readCategories()
		};
	}

	function syncPrivacyFields() {
		var box = document.getElementById("cookieshift-privacy-fields");
		var on = field("showPrivacyLink") && field("showPrivacyLink").checked;
		if (box) box.hidden = !on;
	}

	function langNames() {
		/* CookieShift bannerLanguages.cjs catalog labels (code → English name). */
		return {
			en: "English",
			fr: "French",
			de: "German",
			es: "Spanish",
			it: "Italian",
			pt: "Portuguese",
			nl: "Dutch",
			pl: "Polish",
			sv: "Swedish",
			da: "Danish",
			no: "Norwegian",
			fi: "Finnish",
			is: "Icelandic",
			ga: "Irish",
			cy: "Welsh",
			mt: "Maltese",
			lb: "Luxembourgish",
			cs: "Czech",
			sk: "Slovak",
			hu: "Hungarian",
			ro: "Romanian",
			bg: "Bulgarian",
			hr: "Croatian",
			sr: "Serbian",
			sl: "Slovenian",
			bs: "Bosnian",
			mk: "Macedonian",
			sq: "Albanian",
			el: "Greek",
			uk: "Ukrainian",
			ru: "Russian",
			be: "Belarusian",
			et: "Estonian",
			lv: "Latvian",
			lt: "Lithuanian",
			ar: "Arabic",
			he: "Hebrew",
			fa: "Persian",
			tr: "Turkish",
			ku: "Kurdish",
			am: "Amharic",
			sw: "Swahili",
			zu: "Zulu",
			af: "Afrikaans",
			ha: "Hausa",
			yo: "Yoruba",
			ig: "Igbo",
			so: "Somali",
			ja: "Japanese",
			zh: "Chinese (Simplified)",
			"zh-tw": "Chinese (Traditional)",
			ko: "Korean",
			hi: "Hindi",
			bn: "Bengali",
			ta: "Tamil",
			te: "Telugu",
			mr: "Marathi",
			gu: "Gujarati",
			kn: "Kannada",
			ml: "Malayalam",
			pa: "Punjabi",
			ur: "Urdu",
			th: "Thai",
			vi: "Vietnamese",
			id: "Indonesian",
			ms: "Malay",
			tl: "Filipino",
			my: "Burmese",
			km: "Khmer",
			lo: "Lao",
			ne: "Nepali",
			si: "Sinhala",
			mn: "Mongolian",
			"pt-br": "Portuguese (Brazil)",
			"es-mx": "Spanish (Mexico)",
			"es-ar": "Spanish (Argentina)",
			"fr-ca": "French (Canada)",
			ht: "Haitian Creole",
			qu: "Quechua",
			gn: "Guarani",
			eu: "Basque",
			ca: "Catalan",
			gl: "Galician",
			eo: "Esperanto"
		};
	}

	function renderLanguages() {
		var body = document.getElementById("cookieshift-lang-rows");
		if (!body) return;
		var def = field("defaultLanguage") ? String(field("defaultLanguage").value || "auto").toLowerCase() : "auto";
		var codes = ["en"].concat(Object.keys(locales));
		body.innerHTML = codes.map(function (code) {
			var isDefault = def === code || (def === "auto" && code === "en");
			var del = code === "en" ? "" : '<button type="button" data-lang-delete="' + code + '">Delete</button>';
			return "<tr><td>" + escapeHtml(langNames()[code] || code.toUpperCase()) + "</td><td>" + escapeHtml(code) + "</td><td>" +
				(isDefault ? '<span class="cs-lang-badge">Default</span>' : "") + "</td><td><button type=\"button\" data-lang-edit=\"" + code + "\">Edit Content</button></td><td>" + del + "</td></tr>";
		}).join("");
	}

	function openLangEditor(code) {
		editingLocale = code;
		var editor = document.getElementById("cookieshift-lang-editor");
		var title = document.getElementById("cookieshift-lang-editor-title");
		if (code === "en") {
			editingLocale = "";
			if (editor) editor.hidden = true;
			var english = document.getElementById("cs-copy-title");
			if (english && english.focus) english.focus();
			return;
		}
		var row = locales[code] || emptyLocale();
		locales[code] = row;
		if (title) title.textContent = code.toUpperCase();
		Array.prototype.forEach.call(form.querySelectorAll("[data-lang-key]"), function (el) {
			el.value = row[el.getAttribute("data-lang-key")] || "";
		});
		Array.prototype.forEach.call(form.querySelectorAll("[data-lang-cat]"), function (el) {
			var slug = el.getAttribute("data-lang-cat");
			var prop = el.getAttribute("data-lang-field");
			var item = row.categoryContent[slug] || {};
			el.value = item[prop] || "";
		});
		if (editor) editor.hidden = false;
	}

	function syncLangEditor() {
		if (!editingLocale || !locales[editingLocale]) return;
		var row = locales[editingLocale];
		Array.prototype.forEach.call(form.querySelectorAll("[data-lang-key]"), function (el) {
			row[el.getAttribute("data-lang-key")] = el.value;
		});
		Array.prototype.forEach.call(form.querySelectorAll("[data-lang-cat]"), function (el) {
			var slug = el.getAttribute("data-lang-cat");
			var prop = el.getAttribute("data-lang-field");
			if (!row.categoryContent[slug]) row.categoryContent[slug] = { title: "", description: "" };
			row.categoryContent[slug][prop] = el.value;
		});
	}

	function hexOrEmpty(value) {
		var raw = String(value || "").trim();
		return /^#[0-9a-fA-F]{6}$/.test(raw) ? raw : "";
	}

	function applyWidth(value) {
		var raw = value == null ? "" : String(value).trim().toLowerCase();
		var px = raw.replace(/px$/, "");
		if (!raw || raw === "auto") {
			widthPreset.value = "auto";
			widthCustom.hidden = true;
			widthCustom.value = "";
			return;
		}
		if (px === "480" || px === "640" || px === "800") {
			widthPreset.value = px;
			widthCustom.hidden = true;
			widthCustom.value = "";
			return;
		}
		widthPreset.value = "custom";
		widthCustom.hidden = false;
		widthCustom.value = String(parseInt(px, 10) || "");
	}

	function syncLayout() {
		var selected = checkedValue("layout");
		var layout = selected || (placementTouched ? "bar" : (sourceLayout === "modal" ? "modal" : "bar"));
		var bar = document.getElementById("cookieshift-position-bar");
		var modal = document.getElementById("cookieshift-position-modal");
		var modalOn = layout === "modal";
		if (bar) bar.hidden = modalOn;
		if (modal) modal.hidden = !modalOn;
		if (!placementTouched && sourceLayout !== "bar" && sourceLayout !== "modal") return;
		var current = checkedValue("position");
		if (!modalOn && current !== "bottom" && current !== "top") setRadio("position", "bottom");
		if (modalOn && (current === "bottom" || current === "top" || !current)) setRadio("position", "center");
	}

	function fill(data) {
		var bs = data && data.bannerSettings ? data.bannerSettings : {};
		var en = data && data.translations && data.translations.en ? data.translations.en : {};
		var integ = data && data.integrations ? data.integrations : {};
		sourceLayout = bs.layout || "bar";
		sourcePosition = bs.position || "bottom";
		placementTouched = false;
		if (sourceLayout === "bar" || sourceLayout === "modal") {
			setRadio("layout", sourceLayout);
			setRadio("position", sourcePosition);
		} else {
			setRadio("layout", "");
			setRadio("position", "");
		}
		setRadio("contentLayout", bs.contentLayout === "row" ? "row" : "stacked");
		applyWidth(bs.width);
		setRadio("darkMode", bs.darkMode ? "1" : "0");
		setRadio("overlayEnabled", bs.overlayEnabled === false ? "0" : "1");
		setRadio("preferencesPanel", bs.preferencesPanel || "sidebar");
		COLOR_FIELDS.forEach(function (name) {
			var el = field(name);
			if (!el) return;
			var hex = hexOrEmpty(bs[name]);
			if (hex) {
				el.value = hex;
				el.removeAttribute("data-omit");
			} else {
				el.setAttribute("data-omit", "1");
			}
		});
		field("fontFamily").value = bs.fontFamily || "inherit";
		field("fontSize").value = bs.fontSize != null ? String(bs.fontSize) : "13";
		field("acceptButtonVariant").value = bs.acceptButtonVariant || "filled";
		field("rejectButtonVariant").value = bs.rejectButtonVariant || "outline";
		field("customizeButtonVariant").value = bs.customizeButtonVariant || "outline";
		field("buttonRadius").value = bs.buttonRadius != null ? String(bs.buttonRadius) : "10";
		setCheck("showLogo", bs.showLogo === true);
		field("logoPosition").value = bs.logoPosition || "left";
		field("logoLayout").value = bs.logoLayout || "above";
		field("contentPadding").value = bs.contentPadding != null ? String(bs.contentPadding) : "12";
		field("bannerBorderRadius").value = bs.bannerBorderRadius == null ? "" : String(bs.bannerBorderRadius);
		field("copyTitle").value = en.title || "";
		field("copySubtitle").value = en.subtitle || "";
		field("copyAccept").value = en.accept || "";
		field("copyReject").value = en.reject || "";
		field("copyCustomize").value = en.customize || "";
		field("copySave").value = en.save || "";
		field("copyClose").value = en.close || "";
		field("copyRevisit").value = en.revisit || "Privacy";
		var privacy = data && data.legalLinks && data.legalLinks.privacyPolicy ? data.legalLinks.privacyPolicy : {};
		setCheck("showPrivacyLink", privacy.enabled === true || bs.showPrivacyLink === true);
		if (field("privacyLinkUrl")) field("privacyLinkUrl").value = privacy.url || bs.privacyLinkUrl || "";
		syncPrivacyFields();
		setCheck("showLanguageSwitcher", bs.showLanguageSwitcher !== false);
		field("defaultLanguage").value = bs.defaultLanguage || "auto";
		fillCategories(en.categoryContent || {});
		locales = {};
		removedLocales = [];
		var allTr = data && data.translations ? data.translations : {};
		Object.keys(allTr).forEach(function (code) {
			var key = String(code || "").toLowerCase();
			if (!/^[a-z]{2}(-[a-z0-9]{2,8})?$/.test(key) || key === "en") return;
			locales[key] = normalizeLocale(allTr[code]);
		});
		(Array.isArray(bs.activeLocales) ? bs.activeLocales : []).forEach(function (code) {
			var key = String(code || "").toLowerCase();
			if (!/^[a-z]{2}(-[a-z0-9]{2,8})?$/.test(key) || key === "en" || locales[key]) return;
			locales[key] = emptyLocale();
		});
		previewLocale = field("defaultLanguage").value && field("defaultLanguage").value !== "auto" ? field("defaultLanguage").value : "en";
		renderLanguages();
		field("complianceMode").value = data.complianceMode || "GDPR";
		setCheck("strictMode", data.strictMode !== false);
		setCheck("doNotSellEnabled", data.doNotSellEnabled === true);
		field("consentExpirationDays").value = String(data.consentExpirationDays || 30);
		setCheck("googleAnalytics", integ.googleAnalytics !== false);
		setCheck("gtm", integ.gtm !== false);
		setCheck("facebookPixel", integ.facebookPixel !== false);
		setCheck("consentModeEnabled", integ.consentModeEnabled !== false);
		syncLayout();
		applyPlanLocks();
		if (versionEl) versionEl.textContent = "v" + String(data.configVersion != null ? data.configVersion : "—");
	}

	function colorValue(name) {
		var el = field(name);
		if (!el || el.getAttribute("data-omit") === "1") return undefined;
		return el.value;
	}

	function widthValue() {
		var preset = widthPreset ? widthPreset.value : "auto";
		if (preset === "auto") return null;
		if (preset === "custom") {
			var n = Number(widthCustom.value);
			return Number.isFinite(n) ? n : null;
		}
		return Number(preset);
	}

	function collect() {
		var layout = checkedValue("layout");
		var position = checkedValue("position");
		if (!placementTouched && sourceLayout !== "bar" && sourceLayout !== "modal") {
			layout = sourceLayout;
			position = sourcePosition;
		}
		var banner = {
			layout: layout || "bar",
			position: position || "bottom",
			contentLayout: checkedValue("contentLayout") || "stacked",
			width: widthValue(),
			darkMode: checkedValue("darkMode") === "1",
			overlayEnabled: checkedValue("overlayEnabled") !== "0",
			fontFamily: field("fontFamily").value,
			fontSize: Number(field("fontSize").value),
			acceptButtonVariant: field("acceptButtonVariant").value,
			rejectButtonVariant: field("rejectButtonVariant").value,
			customizeButtonVariant: field("customizeButtonVariant").value,
			buttonRadius: Number(field("buttonRadius").value),
			preferencesPanel: checkedValue("preferencesPanel") || "sidebar",
			showLogo: field("showLogo").checked,
			logoPosition: field("logoPosition").value,
			logoLayout: field("logoLayout").value,
			contentPadding: Number(field("contentPadding").value),
			bannerBorderRadius: field("bannerBorderRadius").value === "" ? null : Number(field("bannerBorderRadius").value),
			showLanguageSwitcher: !!(field("showLanguageSwitcher") && field("showLanguageSwitcher").checked),
			defaultLanguage: field("defaultLanguage").value || "auto",
			showPrivacyLink: !!(field("showPrivacyLink") && field("showPrivacyLink").checked),
			privacyLinkUrl: field("privacyLinkUrl") ? field("privacyLinkUrl").value.trim() : "",
			showRevisitButton: !!(field("showPrivacyLink") && field("showPrivacyLink").checked),
			activeLocales: Object.keys(locales)
		};
		COLOR_FIELDS.forEach(function (name) {
			var value = colorValue(name);
			if (value !== undefined) banner[name] = value;
		});
		syncLangEditor();
		var translations = { en: englishLocale() };
		Object.keys(locales).forEach(function (code) {
			translations[code] = locales[code];
		});
		return {
			bannerSettings: banner,
			removedLocales: removedLocales.slice(),
			legalLinks: {
				privacyPolicy: {
					enabled: banner.showPrivacyLink,
					url: banner.privacyLinkUrl,
					label: field("copyRevisit") ? field("copyRevisit").value : "Privacy"
				}
			},
			translations: translations,
			complianceMode: field("complianceMode").value,
			strictMode: field("strictMode").checked,
			doNotSellEnabled: field("doNotSellEnabled").checked,
			consentExpirationDays: Number(field("consentExpirationDays").value),
			integrations: {
				googleAnalytics: field("googleAnalytics").checked,
				gtm: field("gtm").checked,
				facebookPixel: field("facebookPixel").checked,
				consentModeEnabled: field("consentModeEnabled").checked
			}
		};
	}

	function snapshot() {
		return JSON.stringify(collect());
	}

	function refreshDirty() {
		if (!ready) return;
		markUnsaved(snapshot() !== savedSnapshot);
	}

	function escapeHtml(value) {
		return String(value == null ? "" : value)
			.replace(/&/g, "&amp;")
			.replace(/</g, "&lt;")
			.replace(/>/g, "&gt;")
			.replace(/"/g, "&quot;");
	}

	function uiForDevice(preview) {
		var ui = Object.assign({}, (preview && preview.ui) || {});
		var layout = preview && preview.previewLayout && preview.previewLayout[device];
		if (layout && typeof layout === "object") {
			["width", "fontSize", "contentPadding"].forEach(function (key) {
				if (layout[key] != null) ui[key] = layout[key];
			});
		}
		return ui;
	}

	function buttonStyle(ui, role) {
		var variant = String(ui[role + "ButtonVariant"] || (role === "accept" ? "filled" : "outline"));
		var bg = ui[role + "ButtonBackground"] || ui.themeColor || "#2562ff";
		if (variant === "filled") {
			return "background:" + bg + ";color:#fff;border:1px solid " + bg + ";";
		}
		if (variant === "ghost") {
			return "background:transparent;color:" + (ui.textColor || "#111827") + ";border:1px solid transparent;";
		}
		return "background:transparent;color:" + (ui.textColor || "#111827") + ";border:1px solid " + (ui.borderColor || "#d1d5db") + ";";
	}

	function renderPreview() {
		if (!frame) return;
		var preview = previewDoc || {};
		var ui = uiForDevice(preview);
		var tr = Object.assign({}, preview.translations && preview.translations.en ? preview.translations.en : {});
		if (ready) {
			var draft = collect();
			var bs = draft.bannerSettings;
			["layout", "position", "contentLayout", "width", "fontFamily", "fontSize", "buttonRadius", "contentPadding", "bannerBorderRadius", "acceptButtonVariant", "rejectButtonVariant", "customizeButtonVariant", "acceptButtonBackground", "rejectButtonBackground", "customizeButtonBackground", "themeColor", "backgroundColor", "textColor", "borderColor", "logoPosition", "logoLayout"].forEach(function (key) {
				if (bs[key] !== undefined) ui[key] = bs[key];
			});
			ui.darkMode = bs.darkMode === true;
			ui.overlayEnabled = bs.overlayEnabled !== false;
			ui.showLogo = bs.showLogo === true;
			tr = draft.translations.en;
		}
		var langCode = previewLocale || "en";
		var langRow = langCode === "en" ? englishLocale() : (locales[langCode] || englishLocale());
		tr = Object.assign({}, tr, langRow);
		var cats = langRow.categoryContent || englishLocale().categoryContent;
		var dark = ui.darkMode === true;
		var bg = ui.backgroundColor || (dark ? "#0f172a" : "#ffffff");
		var text = ui.textColor || (dark ? "#f8fafc" : "#111827");
		var border = ui.borderColor || (dark ? "#334155" : "#e5e7eb");
		var layout = String(ui.layout || "bar").toLowerCase();
		var position = String(ui.position || "bottom").toLowerCase();
		var radius = ui.bannerBorderRadius == null ? 12 : Number(ui.bannerBorderRadius);
		var width = ui.width ? String(ui.width) : (layout === "modal" ? "420px" : "100%");
		if (/^\d+$/.test(width)) width += "px";
		var pad = Number(ui.contentPadding || 12);
		var font = ui.fontSize ? Number(ui.fontSize) + "px" : "13px";
		var family = ui.fontFamily && ui.fontFamily !== "inherit" ? ui.fontFamily : "inherit";
		var buttons = [
			["customize", tr.customize || "Customize"],
			["reject", tr.reject || "Reject All"],
			["accept", tr.accept || "Accept All"]
		].map(function (row) {
			return '<button type="button" data-cs-act="' + row[0] + '" style="' + buttonStyle(ui, row[0]) + "border-radius:" + Number(ui.buttonRadius || 10) + 'px;">' + escapeHtml(row[1]) + "</button>";
		}).join("");
		var logo = ui.showLogo ? '<span class="cs-preview-logo" style="text-align:' + escapeHtml(ui.logoPosition || "left") + ';">Logo</span>' : "";
		var rowClass = String(ui.contentLayout || "stacked") === "row" ? " is-row" : "";
		var privacyOn = field("showPrivacyLink") && field("showPrivacyLink").checked;
		var privacyUrl = field("privacyLinkUrl") ? field("privacyLinkUrl").value.trim() : "";
		var privacyHtml = "";
		if (privacyOn && /^https?:\/\//i.test(privacyUrl)) {
			privacyHtml = ' <a class="cs-preview-privacy" href="' + escapeHtml(privacyUrl) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(tr.revisit || "Privacy") + "</a>";
		}
		var langHtml = "";
		if (field("showLanguageSwitcher") && field("showLanguageSwitcher").checked) {
			var codes = ["en"].concat(Object.keys(locales));
			langHtml = '<label class="cs-preview-lang"><select data-cs-act="locale">' + codes.map(function (code) {
				return '<option value="' + escapeHtml(code) + '"' + (code === langCode ? " selected" : "") + ">" + escapeHtml(code.toUpperCase()) + "</option>";
			}).join("") + "</select></label>";
		}
		var prefMode = checkedValue("preferencesPanel") || "sidebar";
		var prefsHtml = "";
		if (prefsOpen) {
			var rows = CAT_SLUGS.map(function (slug) {
				var item = (cats && cats[slug]) || CAT_DEFAULTS[slug];
				var locked = slug === "necessary";
				return '<div class="cs-preview-pref"><div><strong>' + escapeHtml(item.title || CAT_DEFAULTS[slug].title) + "</strong><p>" + escapeHtml(item.description || "") + "</p>" +
					(locked ? '<span class="cs-preview-always">' + escapeHtml(item.alwaysActiveLabel || "Always active") + "</span>" : "") +
					'</div><span class="cs-preview-switch' + (locked ? " is-on is-locked" : "") + '" aria-hidden="true"></span></div>';
			}).join("");
			prefsHtml = '<div class="cs-preview-prefs is-' + escapeHtml(prefMode) + '"><div class="cs-preview-prefs__head"><strong>' + escapeHtml(tr.title || "Privacy") + '</strong><button type="button" data-cs-act="prefs-close">' + escapeHtml(tr.close || "Close") + "</button></div>" +
				rows +
				'<div class="cs-preview-prefs__actions"><button type="button">' + escapeHtml(tr.save || "Save preferences") + '</button><button type="button">' + escapeHtml(tr.accept || "Accept all") + "</button></div></div>";
		}
		frame.innerHTML =
			'<div class="cs-preview-page ' + (ui.overlayEnabled === false ? "is-clear" : "is-overlay") + " is-" + escapeHtml(layout) + " is-" + escapeHtml(position) + '">' +
				'<div class="cs-preview-banner' + rowClass + '" style="background:' + escapeHtml(bg) + ";color:" + escapeHtml(text) + ";border:1px solid " + escapeHtml(border) + ";border-radius:" + radius + "px;width:" + escapeHtml(width) + ";padding:" + pad + "px;font-size:" + font + ";font-family:" + escapeHtml(family) + ';">' +
					logo +
					'<div class="cs-preview-copy"><strong>' + escapeHtml(tr.title || "We use cookies") + "</strong><p>" + escapeHtml(tr.subtitle || "") + privacyHtml + "</p></div>" +
					'<div class="cs-preview-actions">' + langHtml + buttons + "</div>" +
				"</div>" +
				prefsHtml +
			"</div>";
	}

	function applyPayload(data) {
		previewDoc = data && (data.preview || data.banner) ? (data.preview || data.banner) : null;
		try {
			fill(data || {});
		} catch (err) {
			setStatus("Banner settings loaded with a display warning.", "warning");
		}
		ready = true;
		try {
			savedSnapshot = snapshot();
		} catch (err) {
			savedSnapshot = "";
		}
		markUnsaved(false);
		renderPreview();
	}

	function request(method, body) {
		var headers = { Accept: "application/json", "X-WP-Nonce": cfg.restNonce || "" };
		var opts = { method: method, credentials: "same-origin", cache: "no-store", headers: headers };
		if (body) {
			headers["Content-Type"] = "application/json";
			opts.body = JSON.stringify(body);
		}
		return fetch(cfg.restUrl, opts).then(function (res) {
			return res.json().then(function (json) {
				return { ok: res.ok, status: res.status, json: json };
			});
		});
	}

	function load() {
		setStatus("Loading Consent Setup…", "");
		request("GET").then(function (out) {
			if (!out.ok || !out.json || out.json.success === false) {
				setStatus((out.json && out.json.message) || "Unable to load banner configuration.", "error");
				renderPreview();
				return;
			}
			applyPayload(out.json);
			setStatus("", "");
		}).catch(function () {
			setStatus("Unable to load banner configuration.", "error");
			renderPreview();
		});
	}

	function save() {
		if (!ready || !saveBtn) return;
		saveBtn.disabled = true;
		setStatus("Saving…", "");
		request("POST", collect()).then(function (out) {
			var json = out.json || {};
			if (!out.ok || json.success === false) {
				setStatus(json.message || "Save failed.", "error");
				return;
			}
			applyPayload(json);
			if (json.notice) {
				setNotice(json.notice, "warning");
				setStatus("Saved. " + json.notice, "warning");
			} else {
				setNotice("Saved.", "success");
				setStatus("", "");
			}
		}).catch(function () {
			setStatus("Save failed.", "error");
		}).finally(function () {
			saveBtn.disabled = false;
		});
	}

	function closestAttr(event, attr) {
		var origin = event.target && event.target.nodeType === 1 ? event.target : event.target && event.target.parentElement;
		return origin && origin.closest ? origin.closest("[" + attr + "]") : null;
	}

	function bind(id, type, handler) {
		var el = document.getElementById(id);
		if (el) el.addEventListener(type, handler);
	}

	bind("cookieshift-preview-devices", "click", function (event) {
		var btn = closestAttr(event, "data-cs-device");
		if (!btn) return;
		device = btn.getAttribute("data-cs-device") || "desktop";
		if (stage) stage.setAttribute("data-device", device);
		Array.prototype.forEach.call(root.querySelectorAll("[data-cs-device]"), function (node) {
			node.classList.toggle("is-active", node === btn);
		});
		renderPreview();
	});

	bind("cookieshift-tabs", "click", function (event) {
		var btn = closestAttr(event, "data-tab");
		if (btn && btn.getAttribute("data-tab") === "consent-setup") renderPreview();
	});
	window.addEventListener("hashchange", function () {
		if (String(window.location.hash || "") === "#consent-setup") renderPreview();
	});

	form.addEventListener("input", function (event) {
		if (event.target && COLOR_FIELDS.indexOf(event.target.name) !== -1) {
			event.target.removeAttribute("data-omit");
		}
		if (event.target && event.target.name === "defaultLanguage") {
			previewLocale = event.target.value && event.target.value !== "auto" ? event.target.value : "en";
			renderLanguages();
		}
		syncLangEditor();
		syncPrivacyFields();
		syncLayout();
		refreshDirty();
		renderPreview();
	});
	form.addEventListener("change", function (event) {
		var name = event.target && event.target.name;
		if (name === "layout" || name === "position") placementTouched = true;
		syncLangEditor();
		syncPrivacyFields();
		syncLayout();
		refreshDirty();
		renderPreview();
	});
	form.addEventListener("click", function (event) {
		var origin = event.target && event.target.nodeType === 1 ? event.target : event.target && event.target.parentElement;
		if (!origin || !origin.closest) return;
		var edit = origin.closest("[data-lang-edit]");
		var del = origin.closest("[data-lang-delete]");
		if (edit) {
			openLangEditor(edit.getAttribute("data-lang-edit"));
			return;
		}
		if (!del) return;
		var code = del.getAttribute("data-lang-delete");
		if (!code || code === "en") return;
		delete locales[code];
		if (removedLocales.indexOf(code) === -1) removedLocales.push(code);
		if (editingLocale === code) {
			editingLocale = "";
			var editor = document.getElementById("cookieshift-lang-editor");
			if (editor) editor.hidden = true;
		}
		if (previewLocale === code) previewLocale = "en";
		renderLanguages();
		refreshDirty();
		renderPreview();
	});
	var addLangBtn = document.getElementById("cookieshift-add-lang");
	if (addLangBtn) {
		addLangBtn.addEventListener("click", function () {
			var input = document.getElementById("cookieshift-new-lang");
			var code = input ? String(input.value || "").trim().toLowerCase() : "";
			if (!/^[a-z]{2}(-[a-z0-9]{2,8})?$/.test(code) || code === "en" || locales[code]) return;
			locales[code] = emptyLocale();
			if (input) input.value = "";
			renderLanguages();
			openLangEditor(code);
			refreshDirty();
			renderPreview();
		});
	}
	if (frame) {
		frame.addEventListener("click", function (event) {
			var origin = event.target && event.target.nodeType === 1 ? event.target : event.target && event.target.parentElement;
			if (!origin || !origin.closest) return;
			var act = origin.closest("[data-cs-act]");
			if (!act) return;
			var kind = act.getAttribute("data-cs-act");
			if (kind === "customize") {
				prefsOpen = true;
				renderPreview();
			} else if (kind === "prefs-close") {
				prefsOpen = false;
				renderPreview();
			}
		});
		frame.addEventListener("change", function (event) {
			var target = event.target;
			if (!target || target.getAttribute("data-cs-act") !== "locale") return;
			previewLocale = target.value || "en";
			renderPreview();
		});
	}
	if (widthPreset) {
		widthPreset.addEventListener("change", function () {
			if (planLocked() && widthPreset.value === "custom") {
				widthPreset.value = "auto";
				widthCustom.hidden = true;
				openPricing();
				return;
			}
			widthCustom.hidden = widthPreset.value !== "custom";
		});
	}
	function planLocked() {
		var setup = window.cookieshiftConsentSetup || {};
		return !!(setup.planLocks && setup.planLocks.locked);
	}
	function openPricing() {
		var setup = window.cookieshiftConsentSetup || {};
		var url = setup.planLocks && setup.planLocks.pricingUrl
			? setup.planLocks.pricingUrl
			: "https://cookieshift.com/pricing/?utm_source=wordpress&utm_medium=plugin&utm_campaign=pro_feature";
		var opened = window.open(url, "_blank", "noopener,noreferrer");
		if (opened) opened.opener = null;
	}
	function applyPlanLocks() {
		var locked = planLocked();
		Array.prototype.forEach.call(document.querySelectorAll("[data-cs-pro]"), function (node) {
			var mark = node.classList.contains("cs-pro-mark") ? node : node.querySelector(".cs-pro-mark");
			if (mark) mark.hidden = !locked;
			node.classList.toggle("is-pro-locked", locked);
		});
		var modal = form.querySelector("input[name='layout'][value='modal']");
		if (modal) modal.disabled = locked;
		var customOpt = widthPreset ? widthPreset.querySelector("option[value='custom']") : null;
		if (customOpt) customOpt.disabled = locked;
		if (!locked) return;
		if (checkedValue("layout") === "modal") setRadio("layout", "bar");
		if (widthPreset && widthPreset.value === "custom") {
			widthPreset.value = "auto";
			widthCustom.hidden = true;
			widthCustom.value = "";
		}
		syncLayout();
	}
	var appearance = document.getElementById("cookieshift-consent-sections") || form;
	appearance.addEventListener("click", function (event) {
		if (!planLocked()) return;
		var layoutLock = event.target.closest && event.target.closest("[data-cs-pro='layout']");
		var widthLock = event.target.closest && event.target.closest("[data-cs-pro='width']");
		if (!layoutLock && !widthLock) return;
		event.preventDefault();
		event.stopPropagation();
		openPricing();
	}, true);
	applyPlanLocks();
	if (saveBtn) saveBtn.addEventListener("click", save);
	if (stage) stage.setAttribute("data-device", device);
	renderPreview();
	load();
})();
