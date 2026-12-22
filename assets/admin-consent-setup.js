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
			var on = node.getAttribute("data-cs-section") === id;
			node.classList.toggle("is-active", on);
			if (node.getAttribute("role") === "tab") {
				node.setAttribute("aria-selected", on ? "true" : "false");
			}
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
	function accordionGroupRoot(section) {
		if (!section || !section.closest) return null;
		return (
			section.closest("#cookieshift-lang-accordion") ||
			section.closest("[data-cs-panel=\"content\"]") ||
			section.closest("[data-cs-panel=\"appearance\"]") ||
			section.parentElement
		);
	}

	function syncRichEditorsIn(container, teardown) {
		if (!container) return;
		Array.prototype.forEach.call(container.querySelectorAll("textarea[data-cs-rich=\"1\"]"), function (ta) {
			if (!ta || !ta.id || ta.id === "cs_copy_subtitle") return;
			try {
				if (window.tinymce) {
					var ed = window.tinymce.get(ta.id);
					if (ed) ta.value = String(ed.getContent() || "");
				}
			} catch (eSync) {}
			if (!teardown) return;
			try {
				if (window.wp && wp.editor && typeof wp.editor.remove === "function") {
					wp.editor.remove(ta.id);
				} else if (window.tinymce && window.tinymce.get(ta.id)) {
					window.tinymce.remove("#" + ta.id);
				}
			} catch (eRm) {}
		});
	}

	function initRichEditorsIn(container) {
		if (!container || !window.wp || !wp.editor || typeof wp.editor.initialize !== "function") return;
		Array.prototype.forEach.call(container.querySelectorAll("textarea[data-cs-rich=\"1\"]"), function (ta) {
			if (!ta || !ta.id || ta.id === "cs_copy_subtitle") return;
			if (ta.closest(".wp-editor-wrap")) return;
			try {
				if (window.tinymce && window.tinymce.get(ta.id)) return;
			} catch (eHas) {}
			try {
				wp.editor.initialize(ta.id, {
					tinymce: {
						wpautop: true,
						toolbar1: "formatselect,bold,italic,underline,bullist,numlist,link,unlink,blockquote,undo,redo,removeformat",
						toolbar2: "",
						height: 140,
						menubar: false,
						branding: false,
						statusbar: true,
						resize: true,
						setup: function (ed) {
							ed.on("change keyup SetContent Undo Redo", function () {
								try {
									ta.value = String(ed.getContent() || "");
								} catch (eVal) {}
								if (typeof window.__csConsentRefreshPreview === "function") {
									window.__csConsentRefreshPreview();
								}
							});
						}
					},
					quicktags: true,
					mediaButtons: false
				});
			} catch (eInit) {}
		});
	}

	function setAccordionOpen(section, open) {
		if (!section) return;
		var btn = section.querySelector(":scope > .cs-accordion__trigger, .cs-accordion__trigger");
		var wasOpen = section.classList.contains("is-open");
		section.classList.toggle("is-open", !!open);
		if (btn) btn.setAttribute("aria-expanded", open ? "true" : "false");
		if (open && !wasOpen) {
			initRichEditorsIn(section);
		} else if (!open && wasOpen) {
			syncRichEditorsIn(section, true);
		}
	}

	function closeSiblingAccordions(section) {
		if (!section || !section.parentElement) return;
		Array.prototype.forEach.call(section.parentElement.children, function (sib) {
			if (sib === section) return;
			if (!sib.classList || !sib.classList.contains("cs-accordion")) return;
			if (!sib.classList.contains("is-open")) return;
			setAccordionOpen(sib, false);
		});
	}

	if (form) {
		form.addEventListener("click", function (event) {
			var origin = event.target && event.target.nodeType === 1 ? event.target : event.target && event.target.parentElement;
			if (!origin || !origin.closest) return;
			// Form controls live inside the panel; never treat those clicks as header toggles.
			if (origin.closest(".cs-accordion__panel")) return;
			var btn = origin.closest(".cs-accordion__trigger");
			if (!btn || btn.tagName !== "BUTTON" || !form.contains(btn)) return;
			var section = btn.closest(".cs-accordion");
			if (!section || !form.contains(section)) return;
			event.preventDefault();
			var open = !section.classList.contains("is-open");
			if (open) closeSiblingAccordions(section);
			setAccordionOpen(section, open);
		});
		// Initialize editors in any section that starts open.
		Array.prototype.forEach.call(form.querySelectorAll(".cs-accordion.is-open"), function (section) {
			initRichEditorsIn(section);
		});
	}
	if (!root || !form || !cfg.restUrl) return;

	var statusEl = document.getElementById("cookieshift-consent-status");
	var versionEl = document.getElementById("cookieshift-consent-version");
	var unsavedEl = document.getElementById("cookieshift-consent-unsaved");
	var noticeEl = document.getElementById("cookieshift-consent-notice");
	var saveBtn = document.getElementById("cookieshift-consent-save");
	var widthPreset = document.getElementById("cookieshift-width-preset");
	var widthCustom = document.getElementById("cookieshift-width-custom");
	var ready = false;
	var savedSnapshot = "";
	var previewDoc = null;
	var sourceLayout = "bar";
	var sourcePosition = "bottom";
	var placementTouched = false;
	var previewRemountTimer = null;
	var lastPreviewSrcKey = "";
	var frame = document.getElementById("cookieshift-preview-frame");
	/** Legacy extras retained for older configs; new Appearance fields override when present. */
	var sourceBannerExtras = {
		showLogo: false,
		logoUrl: "",
		logoPosition: "left",
		logoLayout: "above",
		contentPadding: 12,
		bannerBorderRadius: null,
		fontFamily: "inherit",
		fontSize: 13,
		titleFontSize: 17,
		buttonFontSize: 13,
		overlayEnabled: false,
		overlayOpacity: 0.45,
		overlayColor: "",
		bannerShadowPreset: "soft",
		zIndex: 2147483000
	};
	var buttonOrderState = ["customize", "reject", "accept"];
	var FIXED_TRANSLATION_KEYS = (cfg.fixedTranslationKeys && cfg.fixedTranslationKeys.length)
		? cfg.fixedTranslationKeys.slice()
		: ["poweredBy", "noProvidersInCategory"];
	var TRANSLATION_FLAT_KEYS = (cfg.translationKeys && cfg.translationKeys.length)
		? cfg.translationKeys.slice()
		: [
			"title", "subtitle", "accept", "reject", "customize", "save", "close", "revisit",
			"cookiePolicy", "manage", "later", "language", "back", "alwaysOn", "showMore", "showLess",
			"modalTitle", "badgeVendorsLabel", "badgeCookiesLabel", "cookieColName", "cookieColType",
			"cookieColStorage", "cookieColDuration", "cookieColPurpose", "cookieColSource", "cookieColDomain",
			"linkPrivacy", "linkWebsite", "thisWebsite",
			"noCookiesForProvider", "consentDetails", "consentId", "consentDate", "copy", "copied",
			"copyFailed", "withdrawConsent", "doNotSell", "doNotShare", "limitSensitive",
			"privacyRightsHeading", "privacyRightsIntro", "saleOfPersonalInfo", "saleOfPersonalInfoHelp",
			"targetedAds", "targetedAdsHelp", "profiling", "profilingHelp", "doNotSellHelp",
			"doNotShareHelp", "limitSensitiveHelp", "privacyOptOutActive", "privacyOptOutInactive",
			"optOutInstructions", "confirmPrivacyChoices", "necessary", "analytics", "marketing", "preferences"
		].filter(function (key) {
			return FIXED_TRANSLATION_KEYS.indexOf(key) === -1;
		});
	var TRANSLATION_DEFAULTS_EN = (cfg.translationDefaults && typeof cfg.translationDefaults === "object")
		? cfg.translationDefaults
		: {};
	var previewEnabled = true;
	var locales = {};
	var removedLocales = [];
	var editingLocale = "";
	var previewLocale = "";
	var lastPreviewLayoutKey = "";
	/** Canonical preference-center intro (preferenceCenter.global.introHtml). null = never saved. */
	var sourcePrefIntro = null;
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
		"customizeButtonBackground",
		"acceptButtonHoverBackground",
		"rejectButtonHoverBackground",
		"customizeButtonHoverBackground",
		"acceptButtonTextColor",
		"rejectButtonTextColor",
		"customizeButtonTextColor",
		"acceptButtonHoverTextColor",
		"rejectButtonHoverTextColor",
		"customizeButtonHoverTextColor"
	];
	var FREE_LANGUAGE_LIMIT = 999;
	var BUTTON_TEXT_FIELDS = {
		accept: { text: "acceptButtonTextColor", hover: "acceptButtonHoverTextColor" },
		reject: { text: "rejectButtonTextColor", hover: "rejectButtonHoverTextColor" },
		customize: { text: "customizeButtonTextColor", hover: "customizeButtonHoverTextColor" }
	};
	/** Mirrors CookieShift jurisdictionProfiles / COMPLIANCE_LAW_PRESETS for WP modes. */
	var COMPLIANCE_PRESETS = {
		GDPR: {
			hint: "GDPR uses consent / opt-in behavior. Visitors choose Accept All, Reject All, or Customize before non-essential cookies run when Strict mode is on.",
			expirationLabel: "Consent expiration",
			strictMode: true,
			doNotSellEnabled: false,
			content: {
				title: "We value your privacy",
				subtitle: "We use cookies to improve your experience. You can accept, reject, or customize preferences.",
				accept: "Accept All",
				reject: "Reject All",
				customize: "Customize",
				doNotSell: ""
			},
			profile: {
				id: "GDPR",
				label: "GDPR",
				engine: "opt-in",
				rights: ["dnt"],
				categories: ["necessary", "analytics", "marketing", "preferences"],
				buttons: { accept: true, reject: true, customize: true, doNotSell: false },
				specialRules: ["block_non_essential_before_consent", "explicit_opt_in_required"]
			}
		},
		CCPA: {
			hint: "CCPA / CPRA uses privacy-choice / opt-out behavior. Enable Do Not Sell / Share to show opt-out actions in the banner and Privacy Center.",
			expirationLabel: "Choice expiration",
			strictMode: false,
			doNotSellEnabled: true,
			content: {
				title: "Your privacy choices",
				subtitle: "We use cookies and may share data for advertising. You can opt out at any time.",
				accept: "Accept",
				reject: "Do Not Sell / Share",
				customize: "Customize",
				doNotSell: "Do Not Sell My Personal Information"
			},
			profile: {
				id: "CCPA",
				label: "CCPA",
				engine: "opt-out",
				rights: ["doNotSell", "doNotShare", "gpc", "dnt", "saleOfPersonalInfo"],
				categories: ["necessary", "analytics", "marketing", "preferences"],
				buttons: { accept: true, reject: true, customize: true, doNotSell: true },
				specialRules: ["do_not_sell_required", "allow_by_default_except_opt_out"]
			}
		},
		GLOBAL: {
			hint: "Global Law uses general CookieShift controls. Configure Strict mode and Do Not Sell / Share as needed for your audience.",
			expirationLabel: "Preference expiration",
			strictMode: true,
			doNotSellEnabled: false,
			content: {
				title: "We respect your privacy",
				subtitle: "We use cookies to improve your experience. Manage your preferences anytime.",
				accept: "Accept All",
				reject: "Reject All",
				customize: "Customize",
				doNotSell: ""
			},
			profile: {
				id: "GLOBAL",
				label: "Global Law",
				engine: "opt-in",
				rights: ["dnt"],
				categories: ["necessary", "analytics", "marketing", "preferences"],
				buttons: { accept: true, reject: true, customize: true, doNotSell: false },
				specialRules: ["block_non_essential_before_consent"]
			}
		}
	};
	var sourceDoNotSellLabel = "";
	var lastComplianceMode = "GDPR";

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

	function normalizeHexInput(raw) {
		var v = String(raw || "").trim();
		if (!v) return "";
		if (v.charAt(0) !== "#") v = "#" + v;
		if (/^#[0-9A-Fa-f]{3}$/.test(v)) {
			v = "#" + v.charAt(1) + v.charAt(1) + v.charAt(2) + v.charAt(2) + v.charAt(3) + v.charAt(3);
		}
		if (!/^#[0-9A-Fa-f]{6}$/.test(v)) return "";
		return v.toLowerCase();
	}

	function syncColorHexDisplay(picker) {
		if (!picker || !picker.name) return;
		var hexInput = form.querySelector('[data-cs-color-hex-for="' + picker.name + '"]');
		if (!hexInput) return;
		hexInput.value = String(picker.value || "").toUpperCase();
	}

	function bindColorFieldSync() {
		Array.prototype.forEach.call(form.querySelectorAll('input[type="color"][name]'), function (picker) {
			syncColorHexDisplay(picker);
			picker.addEventListener("input", function () {
				picker.removeAttribute("data-omit");
				syncColorHexDisplay(picker);
			});
			picker.addEventListener("change", function () {
				picker.removeAttribute("data-omit");
				syncColorHexDisplay(picker);
			});
		});
		Array.prototype.forEach.call(form.querySelectorAll("[data-cs-color-hex-for]"), function (hexInput) {
			hexInput.addEventListener("change", function () {
				var name = hexInput.getAttribute("data-cs-color-hex-for");
				var picker = name ? field(name) : null;
				var hex = normalizeHexInput(hexInput.value);
				if (!picker || !hex) {
					syncColorHexDisplay(picker);
					return;
				}
				picker.value = hex;
				picker.removeAttribute("data-omit");
				hexInput.value = hex.toUpperCase();
				try {
					picker.dispatchEvent(new Event("input", { bubbles: true }));
					picker.dispatchEvent(new Event("change", { bubbles: true }));
				} catch (e) {}
			});
			hexInput.addEventListener("blur", function () {
				var name = hexInput.getAttribute("data-cs-color-hex-for");
				syncColorHexDisplay(name ? field(name) : null);
			});
		});
	}

	function emptyCategories() {
		var out = {};
		CAT_SLUGS.forEach(function (slug) {
			out[slug] = {
				title: CAT_DEFAULTS[slug].title,
				description: CAT_DEFAULTS[slug].description,
				legalDescription: "",
				alwaysActiveLabel: slug === "necessary" ? CAT_DEFAULTS[slug].alwaysActiveLabel : ""
			};
		});
		return out;
	}

	function emptyLocale() {
		var out = { categoryContent: emptyCategories() };
		TRANSLATION_FLAT_KEYS.forEach(function (key) {
			out[key] = "";
		});
		return out;
	}

	function normalizeLocale(row) {
		var src = row && typeof row === "object" ? row : {};
		var base = emptyLocale();
		TRANSLATION_FLAT_KEYS.forEach(function (key) {
			if (typeof src[key] === "string") base[key] = src[key];
		});
		var cc = src.categoryContent && typeof src.categoryContent === "object" ? src.categoryContent : {};
		CAT_SLUGS.forEach(function (slug) {
			var item = cc[slug] && typeof cc[slug] === "object" ? cc[slug] : {};
			// Preserve intentional empty strings (do not require truthy).
			if (typeof item.title === "string") base.categoryContent[slug].title = item.title;
			if (typeof item.description === "string") base.categoryContent[slug].description = item.description;
			if (typeof item.legalDescription === "string") base.categoryContent[slug].legalDescription = item.legalDescription;
			if (typeof item.alwaysActiveLabel === "string") {
				base.categoryContent[slug].alwaysActiveLabel = item.alwaysActiveLabel;
			}
			if (typeof item.toggleLabel === "string") {
				base.categoryContent[slug].toggleLabel = item.toggleLabel;
			}
		});
		return base;
	}

	function localeCompleteness(row) {
		var filled = 0;
		TRANSLATION_FLAT_KEYS.forEach(function (key) {
			if (String((row && row[key]) || "").trim()) filled += 1;
		});
		var total = TRANSLATION_FLAT_KEYS.length || 1;
		return { filled: filled, total: total, percent: Math.round((filled / total) * 100) };
	}

	function catInput(slug, part) {
		var suffix = "Always";
		if (part === "title") suffix = "Title";
		else if (part === "description") suffix = "Description";
		else if (part === "legal") suffix = "Legal";
		var name = "cat" + slug.charAt(0).toUpperCase() + slug.slice(1) + suffix;
		return field(name);
	}

	function getRichFieldHtml(elOrId) {
		var el = typeof elOrId === "string" ? document.getElementById(elOrId) : elOrId;
		if (!el) return "";
		try {
			if (window.tinymce && el.id) {
				var ed = window.tinymce.get(el.id);
				if (ed && !ed.isHidden()) return String(ed.getContent() || "");
			}
		} catch (eRich) {}
		return String(el.value || "");
	}

	function setRichFieldHtml(elOrId, html) {
		var el = typeof elOrId === "string" ? document.getElementById(elOrId) : elOrId;
		var value = html == null ? "" : String(html);
		if (el) el.value = value;
		try {
			if (window.tinymce && el && el.id) {
				var ed = window.tinymce.get(el.id);
				if (ed) ed.setContent(value);
			}
		} catch (eSet) {}
	}

	function fillCategories(content) {
		var cc = content && typeof content === "object" ? content : {};
		CAT_SLUGS.forEach(function (slug) {
			var item = cc[slug] && typeof cc[slug] === "object" ? cc[slug] : {};
			var title = catInput(slug, "title");
			var desc = catInput(slug, "description");
			var legal = catInput(slug, "legal");
			if (title && !item.title) title.value = CAT_DEFAULTS[slug].title;
			else if (title) title.value = item.title || "";
			if (desc) {
				var nextDesc = !item.description ? CAT_DEFAULTS[slug].description : (item.description || "");
				setRichFieldHtml(desc, nextDesc);
			}
			if (legal) setRichFieldHtml(legal, item.legalDescription || "");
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
			var legal = catInput(slug, "legal");
			out[slug].title = title ? title.value : out[slug].title;
			out[slug].description = desc ? getRichFieldHtml(desc) : out[slug].description;
			out[slug].legalDescription = legal ? getRichFieldHtml(legal) : (out[slug].legalDescription || "");
			if (slug === "necessary") {
				var always = catInput(slug, "always");
				out[slug].alwaysActiveLabel = always ? always.value : out[slug].alwaysActiveLabel;
			}
		});
		return out;
	}

	function getBannerSubtitleHtml() {
		return getRichFieldHtml(document.getElementById("cs_copy_subtitle") || field("copySubtitle"));
	}

	function setBannerSubtitleHtml(html) {
		setRichFieldHtml(document.getElementById("cs_copy_subtitle") || field("copySubtitle"), html);
	}

	function getPrefIntroHtml() {
		var el = field("copyPrefIntro");
		return el ? getRichFieldHtml(el) : (sourcePrefIntro != null ? sourcePrefIntro : "");
	}

	function englishLocale() {
		var out = emptyLocale();
		out.title = field("copyTitle") ? field("copyTitle").value : "";
		out.subtitle = getBannerSubtitleHtml();
		out.accept = field("copyAccept") ? field("copyAccept").value : "";
		out.reject = field("copyReject") ? field("copyReject").value : "";
		out.customize = field("copyCustomize") ? field("copyCustomize").value : "";
		out.save = field("copySave") ? field("copySave").value : "";
		out.close = field("copyClose") ? field("copyClose").value : "";
		out.back = field("copyBack") ? field("copyBack").value : "";
		out.manage = field("copyManage") ? field("copyManage").value : "";
		out.later = field("copyLater") ? field("copyLater").value : "";
		out.revisit = field("copyRevisit") ? field("copyRevisit").value : "";
		out.cookiePolicy = field("copyCookiePolicy") ? field("copyCookiePolicy").value : "";
		out.showMore = field("copyShowMore") ? field("copyShowMore").value : "";
		out.showLess = field("copyShowLess") ? field("copyShowLess").value : "";
		out.modalTitle = field("copyModalTitle") ? field("copyModalTitle").value : "";
		out.alwaysOn = field("copyAlwaysOn") ? field("copyAlwaysOn").value : "";
		out.thisWebsite = field("copyThisWebsite") ? field("copyThisWebsite").value : "";
		out.doNotSell = field("copyDoNotSell") ? field("copyDoNotSell").value : (sourceDoNotSellLabel || "");
		out.consentDetails = field("copyConsentDetails") ? field("copyConsentDetails").value : "";
		out.consentId = field("copyConsentId") ? field("copyConsentId").value : "";
		out.consentDate = field("copyConsentDate") ? field("copyConsentDate").value : "";
		out.copy = field("copyCopy") ? field("copyCopy").value : "";
		out.copied = field("copyCopied") ? field("copyCopied").value : "";
		out.copyFailed = field("copyCopyFailed") ? field("copyCopyFailed").value : "";
		out.generalBannerDescription = field("copyGeneralBannerDescription") ? getRichFieldHtml(field("copyGeneralBannerDescription")) : "";
		out.categoryContent = readCategories();
		if (out.categoryContent && out.categoryContent.necessary) {
			var necAlways = out.categoryContent.necessary.alwaysActiveLabel;
			if (!String(necAlways || "").trim() && String(out.alwaysOn || "").trim()) {
				out.categoryContent.necessary.alwaysActiveLabel = out.alwaysOn;
			} else if (String(necAlways || "").trim() && !String(out.alwaysOn || "").trim()) {
				out.alwaysOn = necAlways;
			}
		}
		if (field("copyDoNotSell") && field("copyDoNotSell").value) {
			sourceDoNotSellLabel = field("copyDoNotSell").value;
		}
		// Never restore defaults over intentional empty strings from the Content form.
		// Only fill keys that were never present on the form-backed object (chrome keys
		// not edited in Content still need EN defaults for a complete EN locale row).
		var contentBound = {
			title: 1, subtitle: 1, accept: 1, reject: 1, customize: 1, save: 1, close: 1,
			back: 1, manage: 1, later: 1, revisit: 1, cookiePolicy: 1, showMore: 1, showLess: 1,
			modalTitle: 1, alwaysOn: 1, thisWebsite: 1, doNotSell: 1, consentDetails: 1,
			consentId: 1, consentDate: 1, copy: 1, copied: 1, copyFailed: 1, generalBannerDescription: 1
		};
		TRANSLATION_FLAT_KEYS.forEach(function (key) {
			if (contentBound[key]) return;
			if (String(out[key] || "").trim()) return;
			if (TRANSLATION_DEFAULTS_EN[key]) out[key] = TRANSLATION_DEFAULTS_EN[key];
		});
		// Fixed runtime strings are never merchant-editable.
		FIXED_TRANSLATION_KEYS.forEach(function (key) {
			out[key] = TRANSLATION_DEFAULTS_EN[key] || out[key] || "";
		});
		return out;
	}

	function contentMatchesPreset(content, presetContent) {
		if (!content || !presetContent) return false;
		return (
			String(content.title || "") === String(presetContent.title || "") &&
			String(content.subtitle || "") === String(presetContent.subtitle || "") &&
			String(content.accept || "") === String(presetContent.accept || "") &&
			String(content.reject || "") === String(presetContent.reject || "") &&
			String(content.customize || "") === String(presetContent.customize || "")
		);
	}

	function applyComplianceContent(presetContent) {
		if (!presetContent) return;
		if (field("copyTitle")) field("copyTitle").value = presetContent.title || "";
		setBannerSubtitleHtml(presetContent.subtitle || "");
		if (field("copyAccept")) field("copyAccept").value = presetContent.accept || "";
		if (field("copyReject")) field("copyReject").value = presetContent.reject || "";
		if (field("copyCustomize")) field("copyCustomize").value = presetContent.customize || "";
		sourceDoNotSellLabel = presetContent.doNotSell || "";
	}

	function jurisdictionProfileForMode(mode, doNotSellEnabled) {
		var preset = COMPLIANCE_PRESETS[normalizeComplianceMode(mode)] || COMPLIANCE_PRESETS.GDPR;
		var profile = cloneJson(preset.profile) || preset.profile;
		if (normalizeComplianceMode(mode) === "GLOBAL") {
			profile.buttons = Object.assign({}, profile.buttons, { doNotSell: !!doNotSellEnabled });
			profile.rights = doNotSellEnabled
				? ["doNotSell", "doNotShare", "gpc", "dnt"]
				: ["dnt"];
		}
		return profile;
	}

	function syncComplianceFields() {
		var mode = normalizeComplianceMode(field("complianceMode") && field("complianceMode").value);
		var hint = document.getElementById("cookieshift-compliance-hint");
		var label = document.getElementById("cookieshift-expiration-label");
		var preset = COMPLIANCE_PRESETS[mode] || COMPLIANCE_PRESETS.GDPR;
		if (hint) hint.textContent = preset.hint || "";
		if (label) label.textContent = preset.expirationLabel || "Consent expiration";
		Array.prototype.forEach.call(form.querySelectorAll("[data-cs-compliance-show]"), function (row) {
			var allowed = String(row.getAttribute("data-cs-compliance-show") || "")
				.split(",")
				.map(function (part) {
					return String(part || "").trim().toUpperCase();
				})
				.filter(Boolean);
			row.hidden = allowed.indexOf(mode) === -1;
		});
	}

	function applyComplianceModeDefaults(mode, options) {
		var opts = options && typeof options === "object" ? options : {};
		var next = normalizeComplianceMode(mode);
		var preset = COMPLIANCE_PRESETS[next] || COMPLIANCE_PRESETS.GDPR;
		var previous = COMPLIANCE_PRESETS[lastComplianceMode] || null;
		setCheck("strictMode", preset.strictMode);
		setCheck("doNotSellEnabled", preset.doNotSellEnabled);
		var shouldApplyContent = opts.forceContent === true;
		if (!shouldApplyContent && opts.applyContent !== false) {
			var current = {
				title: field("copyTitle") ? field("copyTitle").value : "",
				subtitle: field("copySubtitle") ? field("copySubtitle").value : "",
				accept: field("copyAccept") ? field("copyAccept").value : "",
				reject: field("copyReject") ? field("copyReject").value : "",
				customize: field("copyCustomize") ? field("copyCustomize").value : ""
			};
			shouldApplyContent =
				!previous ||
				contentMatchesPreset(current, previous.content) ||
				(!current.title && !current.subtitle);
		}
		if (shouldApplyContent) applyComplianceContent(preset.content);
		else if (preset.content && preset.content.doNotSell) sourceDoNotSellLabel = preset.content.doNotSell;
		else if (next !== "CCPA") sourceDoNotSellLabel = sourceDoNotSellLabel || "";
		lastComplianceMode = next;
		syncComplianceFields();
	}

	var privacyPagesCache = [];

	function isValidHttpUrl(value) {
		var s = String(value || "").trim();
		return /^https?:\/\//i.test(s);
	}

	function syncPrivacyPageUi() {
		var select = field("privacyPageId");
		var editBtn = document.getElementById("cookieshift-privacy-edit-page");
		var pageWarn = document.getElementById("cookieshift-privacy-page-warn");
		var urlWarn = document.getElementById("cookieshift-privacy-url-warn");
		var pageId = select ? Number(select.value || 0) : 0;
		var page = null;
		for (var i = 0; i < privacyPagesCache.length; i += 1) {
			if (Number(privacyPagesCache[i].id) === pageId) {
				page = privacyPagesCache[i];
				break;
			}
		}
		if (editBtn) {
			if (page && page.editUrl) {
				editBtn.hidden = false;
				editBtn.href = page.editUrl;
			} else {
				editBtn.hidden = true;
				editBtn.removeAttribute("href");
			}
		}
		if (pageWarn) pageWarn.hidden = !(page && page.public === false);
		if (page && page.url && field("privacyLinkUrl")) {
			field("privacyLinkUrl").value = page.url;
		}
		var privacyOn = field("showPrivacyLink") && field("showPrivacyLink").checked;
		var url = field("privacyLinkUrl") ? field("privacyLinkUrl").value.trim() : "";
		if (urlWarn) urlWarn.hidden = !(privacyOn && !isValidHttpUrl(url));
	}

	function renderPrivacyPages(pages, selectedId) {
		var select = field("privacyPageId");
		if (!select) return;
		privacyPagesCache = Array.isArray(pages) ? pages.slice() : [];
		var current = selectedId != null ? Number(selectedId) : Number(select.value || 0);
		select.innerHTML = "";
		var none = document.createElement("option");
		none.value = "0";
		none.textContent = "— Custom URL / none —";
		select.appendChild(none);
		privacyPagesCache.forEach(function (page) {
			if (!page || !page.id) return;
			var opt = document.createElement("option");
			opt.value = String(page.id);
			var status = page.public ? "" : " (" + String(page.status || "draft") + ")";
			opt.textContent = String(page.title || ("Page #" + page.id)) + status;
			select.appendChild(opt);
		});
		select.value = String(current || 0);
		if (select.value !== String(current || 0)) select.value = "0";
		syncPrivacyPageUi();
	}

	function loadPrivacyPages(selectedId) {
		var url = cfg.privacyPagesUrl;
		if (!url) return Promise.resolve();
		return fetch(url, {
			headers: { Accept: "application/json", "X-WP-Nonce": cfg.restNonce || "" }
		})
			.then(function (r) {
				return r.json();
			})
			.then(function (data) {
				renderPrivacyPages((data && data.pages) || [], selectedId);
			})
			.catch(function () {
				renderPrivacyPages([], selectedId);
			});
	}

	function createPrivacyPage() {
		var url = cfg.privacyPagesUrl;
		if (!url) return;
		var btn = document.getElementById("cookieshift-privacy-create-page");
		if (btn) btn.disabled = true;
		fetch(url, {
			method: "POST",
			headers: {
				Accept: "application/json",
				"Content-Type": "application/json",
				"X-WP-Nonce": cfg.restNonce || ""
			},
			body: JSON.stringify({ title: "Privacy Policy" })
		})
			.then(function (r) {
				return r.json();
			})
			.then(function (data) {
				var page = data && data.page ? data.page : null;
				if (!page || !page.id) return;
				return loadPrivacyPages(page.id).then(function () {
					if (field("privacyPageId")) field("privacyPageId").value = String(page.id);
					if (page.url && field("privacyLinkUrl")) field("privacyLinkUrl").value = page.url;
					setCheck("showPrivacyLink", true);
					syncPrivacyFields();
					if (page.editUrl) window.open(page.editUrl, "_blank", "noopener,noreferrer");
				});
			})
			.catch(function () {})
			.then(function () {
				if (btn) btn.disabled = false;
			});
	}

	function syncButtonVisibilityWarn() {
		var warn = document.getElementById("cookieshift-button-visibility-warn");
		var acceptOn = !(field("btnAcceptEnabled") && !field("btnAcceptEnabled").checked);
		var customizeOn = !(field("btnCustomizeEnabled") && !field("btnCustomizeEnabled").checked);
		if (warn) warn.hidden = acceptOn || customizeOn;
		var prefWarn = document.getElementById("cookieshift-pref-button-visibility-warn");
		var prefAcceptOn = !(field("btnPrefAcceptEnabled") && !field("btnPrefAcceptEnabled").checked);
		var prefSaveOn = !(field("btnPrefSaveEnabled") && !field("btnPrefSaveEnabled").checked);
		if (prefWarn) prefWarn.hidden = prefAcceptOn || prefSaveOn;
	}

	function collectPreferenceButtons() {
		var acceptOn = !(field("btnPrefAcceptEnabled") && !field("btnPrefAcceptEnabled").checked);
		var rejectOn = !(field("btnPrefRejectEnabled") && !field("btnPrefRejectEnabled").checked);
		var saveOn = !(field("btnPrefSaveEnabled") && !field("btnPrefSaveEnabled").checked);
		if (!acceptOn && !saveOn) {
			acceptOn = true;
			setCheck("btnPrefAcceptEnabled", true);
			syncButtonVisibilityWarn();
		}
		return {
			accept: { enabled: acceptOn },
			reject: { enabled: rejectOn },
			save: { enabled: saveOn }
		};
	}

	function fillPreferenceButtons(bs) {
		var pref = bs && bs.preferenceButtons && typeof bs.preferenceButtons === "object" ? bs.preferenceButtons : null;
		var buttons = bs && bs.buttons && typeof bs.buttons === "object" ? bs.buttons : {};
		function enabledFor(role) {
			if (pref && pref[role] && typeof pref[role] === "object" && Object.prototype.hasOwnProperty.call(pref[role], "enabled")) {
				return pref[role].enabled !== false;
			}
			// BC: older configs shared first-layer buttons.*.enabled with the preference panel.
			if (buttons[role] && typeof buttons[role] === "object" && Object.prototype.hasOwnProperty.call(buttons[role], "enabled")) {
				return buttons[role].enabled !== false;
			}
			return true;
		}
		setCheck("btnPrefAcceptEnabled", enabledFor("accept"));
		setCheck("btnPrefRejectEnabled", enabledFor("reject"));
		setCheck("btnPrefSaveEnabled", enabledFor("save"));
	}

	function syncPrivacyFields() {
		var box = document.getElementById("cookieshift-privacy-fields");
		var on = field("showPrivacyLink") && field("showPrivacyLink").checked;
		if (box) box.hidden = !on;
		var cookieBox = document.getElementById("cookieshift-cookie-policy-fields");
		var cookieOn = field("showCookiePolicyLink") && field("showCookiePolicyLink").checked;
		if (cookieBox) cookieBox.hidden = !cookieOn;
		syncPrivacyPageUi();
	}

	function readButtonOrder() {
		var list = document.getElementById("cookieshift-button-order");
		if (!list) return buttonOrderState.slice();
		var roles = [];
		Array.prototype.forEach.call(list.querySelectorAll("[data-role]"), function (li) {
			var role = String(li.getAttribute("data-role") || "").toLowerCase();
			if (role && roles.indexOf(role) === -1) roles.push(role);
		});
		["customize", "reject", "accept"].forEach(function (role) {
			if (roles.indexOf(role) === -1) roles.push(role);
		});
		buttonOrderState = roles;
		var hidden = document.getElementById("cookieshift-button-order-value");
		if (hidden) hidden.value = roles.join(",");
		return roles.slice();
	}

	function renderButtonOrder(order) {
		var list = document.getElementById("cookieshift-button-order");
		if (!list) return;
		var roles = Array.isArray(order) && order.length ? order.slice() : ["customize", "reject", "accept"];
		["customize", "reject", "accept"].forEach(function (role) {
			if (roles.indexOf(role) === -1) roles.push(role);
		});
		var labels = { accept: "Accept all", reject: "Reject all", customize: "Customize" };
		list.innerHTML = roles.map(function (role) {
			return '<li data-role="' + role + '"><span>' + (labels[role] || role) + '</span><span class="cs-button-order__actions">' +
				'<button type="button" data-order-up aria-label="Move up">↑</button>' +
				'<button type="button" data-order-down aria-label="Move down">↓</button></span></li>';
		}).join("");
		buttonOrderState = roles;
		var hidden = document.getElementById("cookieshift-button-order-value");
		if (hidden) hidden.value = roles.join(",");
	}

	function moveButtonOrder(role, direction) {
		var order = readButtonOrder();
		var idx = order.indexOf(role);
		if (idx < 0) return;
		var next = idx + direction;
		if (next < 0 || next >= order.length) return;
		var tmp = order[idx];
		order[idx] = order[next];
		order[next] = tmp;
		renderButtonOrder(order);
		refreshDirty();
		renderPreview();
	}

	function syncPreviewLanguageSelect() {
		var select = document.getElementById("cookieshift-preview-language");
		if (!select) return;
		var codes = availableLanguageCodes();
		var current = String(previewLocale || "en").toLowerCase();
		if (codes.indexOf(current) === -1) current = "en";
		select.innerHTML = codes.map(function (code) {
			return '<option value="' + escapeHtml(code) + '">' + escapeHtml(langNames()[code] || code.toUpperCase()) + "</option>";
		}).join("");
		select.value = current;
		previewLocale = current;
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

	function availableLanguageCodes() {
		return ["en"].concat(Object.keys(locales));
	}

	function languageCount() {
		return availableLanguageCodes().length;
	}

	function canAddFreeLanguage() {
		if (!planLocked()) return true;
		return languageCount() < FREE_LANGUAGE_LIMIT;
	}

	function syncDefaultLanguageSelect() {
		var select = field("defaultLanguage");
		if (!select || select.tagName !== "SELECT") return;
		var codes = availableLanguageCodes();
		var current = String(select.value || "en").toLowerCase();
		if (current === "auto" || current === "default" || !current) current = "en";
		if (codes.indexOf(current) === -1) current = "en";
		select.innerHTML = codes.map(function (code) {
			return '<option value="' + escapeHtml(code) + '">' + escapeHtml(langNames()[code] || code.toUpperCase()) + "</option>";
		}).join("");
		select.value = current;
		if (!previewLocale) previewLocale = current;
		syncPreviewLanguageSelect();
	}

	function renderLanguages() {
		var body = document.getElementById("cookieshift-lang-rows");
		if (!body) return;
		syncDefaultLanguageSelect();
		var def = field("defaultLanguage") ? String(field("defaultLanguage").value || "en").toLowerCase() : "en";
		if (def === "auto" || def === "default") def = "en";
		var codes = availableLanguageCodes();
		body.innerHTML = codes.map(function (code) {
			var isDefault = def === code;
			var row = code === "en" ? englishLocale() : (locales[code] || emptyLocale());
			var comp = localeCompleteness(row);
			var del = code === "en" ? "" : '<button type="button" data-lang-delete="' + code + '">Delete</button>';
			return "<tr><td>" + escapeHtml(langNames()[code] || code.toUpperCase()) + "</td><td>" + escapeHtml(code) + "</td><td>" +
				(isDefault ? '<span class="cs-lang-badge">Default</span>' : "") +
				"</td><td><span class=\"cs-lang-completion-pill\">" + comp.percent + "%</span></td><td><button type=\"button\" data-lang-edit=\"" + code + "\">Edit Content</button></td><td>" + del + "</td></tr>";
		}).join("");
		updateLangCompletionBanner();
	}

	function updateLangCompletionBanner() {
		var el = document.getElementById("cookieshift-lang-completion");
		if (!el) return;
		if (!editingLocale) {
			el.textContent = "";
			return;
		}
		var row = locales[editingLocale] || emptyLocale();
		var comp = localeCompleteness(row);
		el.textContent = "Translation completion for " + editingLocale.toUpperCase() + ": " + comp.percent + "% (" + comp.filled + "/" + comp.total + "). Missing fields use built-in " + editingLocale.toUpperCase() + " defaults on the live banner — never English or another language.";
	}

	function openLangEditor(code) {
		editingLocale = code;
		var editor = document.getElementById("cookieshift-lang-editor");
		var title = document.getElementById("cookieshift-lang-editor-title");
		if (code === "en") {
			editingLocale = "";
			if (editor) editor.hidden = true;
			showSection("content", true);
			var english = document.getElementById("cs-copy-title");
			if (english && english.focus) english.focus();
			updateLangCompletionBanner();
			return;
		}
		var row = locales[code] || emptyLocale();
		locales[code] = row;
		if (title) title.textContent = (langNames()[code] || code.toUpperCase()) + " (" + code + ")";
		Array.prototype.forEach.call(form.querySelectorAll("[data-lang-key]"), function (el) {
			setRichFieldHtml(el, row[el.getAttribute("data-lang-key")] || "");
		});
		Array.prototype.forEach.call(form.querySelectorAll("[data-lang-cat]"), function (el) {
			var slug = el.getAttribute("data-lang-cat");
			var prop = el.getAttribute("data-lang-field");
			var item = row.categoryContent[slug] || {};
			setRichFieldHtml(el, item[prop] || "");
		});
		if (editor) editor.hidden = false;
		var openLangAcc = form.querySelector("#cookieshift-lang-accordion > .cs-accordion.is-open");
		if (openLangAcc) initRichEditorsIn(openLangAcc);
		previewLocale = code;
		syncPreviewLanguageSelect();
		updateLangCompletionBanner();
		renderPreview();
	}

	function syncLangEditor() {
		if (!editingLocale || !locales[editingLocale]) return;
		var row = locales[editingLocale];
		Array.prototype.forEach.call(form.querySelectorAll("[data-lang-key]"), function (el) {
			row[el.getAttribute("data-lang-key")] = getRichFieldHtml(el);
		});
		Array.prototype.forEach.call(form.querySelectorAll("[data-lang-cat]"), function (el) {
			var slug = el.getAttribute("data-lang-cat");
			var prop = el.getAttribute("data-lang-field");
			if (!row.categoryContent[slug]) row.categoryContent[slug] = { title: "", description: "" };
			row.categoryContent[slug][prop] = getRichFieldHtml(el);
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
		var layout = selected || (placementTouched ? "bar" : (sourceLayout === "modal" || sourceLayout === "box" ? "box" : "bar"));
		if (layout === "popup") layout = "bar";
		if (layout === "modal") layout = "box";
		var bar = document.getElementById("cookieshift-position-bar");
		var modal = document.getElementById("cookieshift-position-modal");
		var boxOn = layout === "box";
		if (bar) {
			bar.hidden = boxOn;
			Array.prototype.forEach.call(bar.querySelectorAll("input[name='position']"), function (inp) {
				inp.disabled = boxOn;
			});
		}
		if (modal) {
			modal.hidden = !boxOn;
			Array.prototype.forEach.call(modal.querySelectorAll("input[name='position']"), function (inp) {
				inp.disabled = !boxOn;
			});
		}
		var rowContentInput = form.querySelector("input[name='contentLayout'][value='row']");
		if (rowContentInput) {
			rowContentInput.disabled = boxOn;
			var rowCard = rowContentInput.closest(".cs-option-card");
			if (rowCard) rowCard.hidden = boxOn;
		}
		if (boxOn && checkedValue("contentLayout") === "row") {
			setRadio("contentLayout", "stacked");
		}
		if (!placementTouched && sourceLayout !== "bar" && sourceLayout !== "modal" && sourceLayout !== "box") return;
		var current = checkedValue("position");
		var boxPositions = ["bottom-left", "bottom-right", "top-left", "top-right"];
		if (!boxOn && current !== "bottom" && current !== "top") setRadio("position", "bottom");
		if (boxOn && boxPositions.indexOf(current) === -1) setRadio("position", "bottom-left");
	}

	function fill(data) {
		var bs = data && data.bannerSettings ? data.bannerSettings : {};
		var en = data && data.translations && data.translations.en ? data.translations.en : {};
		var integ = data && data.integrations ? data.integrations : {};
		sourceLayout = bs.layout || "bar";
		sourcePosition = bs.position || "bottom";
		placementTouched = false;
		if (sourceLayout === "popup") {
			sourceLayout = "bar";
			sourcePosition = "bottom";
		}
		if (sourceLayout === "bar" || sourceLayout === "modal" || sourceLayout === "box") {
			// Free "Modal / Box" maps to banner.js layout "box" (corner float).
			// Legacy saved "modal" (centered+backdrop) is coerced to box corners.
			setRadio("layout", sourceLayout === "bar" ? "bar" : "box");
			var pos = sourcePosition || "bottom";
			if ((sourceLayout === "modal" || sourceLayout === "box") && ["bottom-left", "bottom-right", "top-left", "top-right"].indexOf(pos) === -1) {
				pos = "bottom-left";
			}
			setRadio("position", pos);
		} else {
			setRadio("layout", "");
			setRadio("position", "");
		}
		setRadio("contentLayout", bs.contentLayout === "row" ? "row" : "stacked");
		applyWidth(bs.width);
		setRadio("darkMode", bs.darkMode ? "1" : "0");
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
			syncColorHexDisplay(el);
		});
		if (field("acceptButtonVariant")) field("acceptButtonVariant").value = bs.acceptButtonVariant || "filled";
		if (field("rejectButtonVariant")) field("rejectButtonVariant").value = bs.rejectButtonVariant || "outline";
		if (field("customizeButtonVariant")) field("customizeButtonVariant").value = bs.customizeButtonVariant || "outline";
		if (field("buttonRadius")) field("buttonRadius").value = bs.buttonRadius != null ? String(bs.buttonRadius) : "10";
		if (field("bannerBorderRadius")) field("bannerBorderRadius").value = bs.bannerBorderRadius != null ? String(bs.bannerBorderRadius) : "12";
		if (field("contentPadding")) field("contentPadding").value = bs.contentPadding != null ? String(bs.contentPadding) : "12";
		if (field("fontSize")) field("fontSize").value = bs.fontSize != null ? String(bs.fontSize) : "13";
		if (field("titleFontSize")) field("titleFontSize").value = bs.titleFontSize != null ? String(bs.titleFontSize) : "17";
		if (field("buttonFontSize")) field("buttonFontSize").value = bs.buttonFontSize != null ? String(bs.buttonFontSize) : "13";
		if (field("closeButtonMode")) field("closeButtonMode").value = bs.closeButtonMode || "icon";
		if (field("customCss")) field("customCss").value = bs.customCss || "";
		if (field("consentPolicyVersion")) field("consentPolicyVersion").value = bs.consentPolicyVersion != null ? String(bs.consentPolicyVersion) : "1";
		setCheck("showCloseButton", bs.showCloseButton === true);
		setCheck("showRevisitButton", bs.showRevisitButton !== false);
		setCheck("stickyPreferenceFooter", bs.stickyPreferenceFooter === true);
		setCheck("categoriesOnFirstLayer", bs.categoriesOnFirstLayer === true);
		setCheck("reloadOnConsent", bs.reloadOnConsent === true);
		setCheck("embedPlaceholders", bs.embedPlaceholders !== false);
		setCheck("btnAcceptEnabled", !(bs.buttons && bs.buttons.accept && bs.buttons.accept.enabled === false));
		setCheck("btnRejectEnabled", !(bs.buttons && bs.buttons.reject && bs.buttons.reject.enabled === false));
		setCheck("btnCustomizeEnabled", !(bs.buttons && bs.buttons.customize && bs.buttons.customize.enabled === false));
		if (field("acceptButtonAction")) {
			var acceptAction = bs.buttons && bs.buttons.accept && bs.buttons.accept.action
				? String(bs.buttons.accept.action)
				: "accept_all";
			if (["accept_all", "necessary_only", "dismiss"].indexOf(acceptAction) === -1) acceptAction = "accept_all";
			field("acceptButtonAction").value = acceptAction;
		}
		fillPreferenceButtons(bs);
		syncButtonVisibilityWarn();
		renderButtonOrder(bs.buttonOrder || ["customize", "reject", "accept"]);
		sourceBannerExtras = {
			showLogo: bs.showLogo === true,
			logoUrl: bs.logoUrl || "",
			logoPosition: bs.logoPosition || "left",
			logoLayout: bs.logoLayout || "above",
			contentPadding: bs.contentPadding != null ? Number(bs.contentPadding) : 12,
			bannerBorderRadius: bs.bannerBorderRadius == null || bs.bannerBorderRadius === "" ? null : Number(bs.bannerBorderRadius),
			fontFamily: bs.fontFamily || "inherit",
			fontSize: bs.fontSize != null ? Number(bs.fontSize) : 13,
			titleFontSize: bs.titleFontSize != null ? Number(bs.titleFontSize) : 17,
			buttonFontSize: bs.buttonFontSize != null ? Number(bs.buttonFontSize) : 13,
			overlayEnabled: bs.overlayEnabled !== false,
			overlayOpacity: bs.overlayOpacity != null ? Number(bs.overlayOpacity) : 0.45,
			overlayColor: bs.overlayColor || "",
			bannerShadowPreset: bs.bannerShadowPreset || "soft",
			zIndex: bs.zIndex != null ? Number(bs.zIndex) : 2147483000
		};
		if (field("copyTitle")) field("copyTitle").value = typeof en.title === "string" ? en.title : "";
		setBannerSubtitleHtml(typeof en.subtitle === "string" ? en.subtitle : "");
		if (field("copyAccept")) field("copyAccept").value = typeof en.accept === "string" ? en.accept : "";
		if (field("copyReject")) field("copyReject").value = typeof en.reject === "string" ? en.reject : "";
		if (field("copyCustomize")) field("copyCustomize").value = typeof en.customize === "string" ? en.customize : "";
		if (field("copySave")) field("copySave").value = typeof en.save === "string" ? en.save : "";
		if (field("copyClose")) field("copyClose").value = typeof en.close === "string" ? en.close : "";
		if (field("copyRevisit")) field("copyRevisit").value = typeof en.revisit === "string" ? en.revisit : "";
		if (field("copyCookiePolicy")) field("copyCookiePolicy").value = typeof en.cookiePolicy === "string" ? en.cookiePolicy : "";
		if (field("copyShowMore")) field("copyShowMore").value = typeof en.showMore === "string" ? en.showMore : "";
		if (field("copyShowLess")) field("copyShowLess").value = typeof en.showLess === "string" ? en.showLess : "";
		if (field("copyModalTitle")) field("copyModalTitle").value = typeof en.modalTitle === "string" ? en.modalTitle : "";
		if (field("copyBack")) field("copyBack").value = typeof en.back === "string" ? en.back : "";
		if (field("copyManage")) field("copyManage").value = typeof en.manage === "string" ? en.manage : "";
		if (field("copyLater")) field("copyLater").value = typeof en.later === "string" ? en.later : "";
		if (field("copyAlwaysOn")) {
			var alwaysOnVal = typeof en.alwaysOn === "string" ? en.alwaysOn : "";
			if (!alwaysOnVal && en.categoryContent && en.categoryContent.necessary && typeof en.categoryContent.necessary.alwaysActiveLabel === "string") {
				alwaysOnVal = en.categoryContent.necessary.alwaysActiveLabel;
			}
			field("copyAlwaysOn").value = alwaysOnVal;
		}
		if (field("copyThisWebsite")) field("copyThisWebsite").value = typeof en.thisWebsite === "string" ? en.thisWebsite : "";
		if (field("copyDoNotSell")) field("copyDoNotSell").value = typeof en.doNotSell === "string" ? en.doNotSell : (sourceDoNotSellLabel || "");
		if (field("copyConsentDetails")) field("copyConsentDetails").value = typeof en.consentDetails === "string" ? en.consentDetails : "";
		if (field("copyConsentId")) field("copyConsentId").value = typeof en.consentId === "string" ? en.consentId : "";
		if (field("copyConsentDate")) field("copyConsentDate").value = typeof en.consentDate === "string" ? en.consentDate : "";
		if (field("copyCopy")) field("copyCopy").value = typeof en.copy === "string" ? en.copy : "";
		if (field("copyCopied")) field("copyCopied").value = typeof en.copied === "string" ? en.copied : "";
		if (field("copyCopyFailed")) field("copyCopyFailed").value = typeof en.copyFailed === "string" ? en.copyFailed : "";
		if (field("copyGeneralBannerDescription")) setRichFieldHtml(field("copyGeneralBannerDescription"), typeof en.generalBannerDescription === "string" ? en.generalBannerDescription : "");
		(function fillPrefIntro() {
			var pc = data && data.preferenceCenter && typeof data.preferenceCenter === "object" ? data.preferenceCenter : {};
			var global = pc.global && typeof pc.global === "object" ? pc.global : {};
			var previewGlobal =
				data &&
				data.preview &&
				data.preview.preferenceCenterView &&
				data.preview.preferenceCenterView.global &&
				typeof data.preview.preferenceCenterView.global === "object"
					? data.preview.preferenceCenterView.global
					: {};
			var hasSaved =
				Object.prototype.hasOwnProperty.call(global, "introHtml") ||
				Object.prototype.hasOwnProperty.call(previewGlobal, "introHtml");
			sourcePrefIntro = hasSaved
				? String(
						Object.prototype.hasOwnProperty.call(global, "introHtml")
							? global.introHtml
							: previewGlobal.introHtml == null
								? ""
								: previewGlobal.introHtml
					)
				: null;
			if (field("copyPrefIntro")) {
				// Missing field stays empty (placeholder shows the suggested default).
				// Explicit empty string is preserved so Save does not restore defaults.
				setRichFieldHtml(field("copyPrefIntro"), sourcePrefIntro != null ? sourcePrefIntro : "");
			}
		})();
		var privacy = data && data.legalLinks && data.legalLinks.privacyPolicy ? data.legalLinks.privacyPolicy : {};
		setCheck("showPrivacyLink", privacy.enabled === true || bs.showPrivacyLink === true);
		if (field("privacyLinkUrl")) field("privacyLinkUrl").value = privacy.url || bs.privacyLinkUrl || "";
		var privacyPageId = privacy.pageId != null ? privacy.pageId : bs.privacyPageId;
		var cookiePolicy = data && data.legalLinks && data.legalLinks.cookiePolicy ? data.legalLinks.cookiePolicy : {};
		setCheck("showCookiePolicyLink", cookiePolicy.enabled === true || bs.showCookiePolicyLink === true);
		if (field("cookiePolicyUrl")) field("cookiePolicyUrl").value = cookiePolicy.url || bs.cookiePolicyUrl || "";
		loadPrivacyPages(privacyPageId || 0);
		syncPrivacyFields();
		setCheck("showLanguageSwitcher", bs.showLanguageSwitcher === true);
		fillCategories(en.categoryContent || {});
		(function fillCategoryEnabled() {
			var vis = null;
			try {
				var pc = data && data.preferenceCenter && typeof data.preferenceCenter === "object" ? data.preferenceCenter : {};
				var g = pc.global && typeof pc.global === "object" ? pc.global : {};
				vis = (g.contentVisibility && g.contentVisibility.categories) ||
					(pc.contentVisibility && pc.contentVisibility.categories) ||
					(data.contentVisibility && data.contentVisibility.categories) ||
					null;
			} catch (eVis) {
				vis = null;
			}
			function showFor(slug) {
				if (!vis || !vis[slug] || typeof vis[slug] !== "object") return true;
				if (!Object.prototype.hasOwnProperty.call(vis[slug], "show")) return true;
				return vis[slug].show !== false && vis[slug].show !== 0 && vis[slug].show !== "0" && vis[slug].show !== "false";
			}
			setCheck("catAnalyticsEnabled", showFor("analytics"));
			setCheck("catMarketingEnabled", showFor("marketing"));
			setCheck("catPreferencesEnabled", showFor("preferences"));
		})();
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
		if (planLocked()) {
			var extraKeys = Object.keys(locales);
			if (extraKeys.length > FREE_LANGUAGE_LIMIT - 1) {
				extraKeys.slice(FREE_LANGUAGE_LIMIT - 1).forEach(function (code) {
					delete locales[code];
				});
			}
		}
		var storedDefault = String(bs.defaultLanguage || "en").toLowerCase();
		if (storedDefault === "auto" || storedDefault === "default" || !storedDefault) storedDefault = "en";
		if (availableLanguageCodes().indexOf(storedDefault) === -1) storedDefault = "en";
		// Align admin default + preview with the effective live locale (WP site language
		// when that locale is published). Prevents Italian WP sites leaving defaultLanguage=en
		// while the Languages editor/preview show Italian and the live banner shows English.
		var wpLocale = String((cfg && cfg.wpLocale) || "").toLowerCase();
		var effectiveLive = String((cfg && cfg.effectiveLiveLocale) || "").toLowerCase();
		if (effectiveLive && availableLanguageCodes().indexOf(effectiveLive) >= 0) {
			storedDefault = effectiveLive;
		} else if (wpLocale && availableLanguageCodes().indexOf(wpLocale) >= 0) {
			storedDefault = wpLocale;
		}
		if (field("defaultLanguage")) field("defaultLanguage").value = storedDefault;
		previewLocale = storedDefault;
		fillButtonTextColors(bs);
		renderLanguages();
		(function syncLiveLocaleHint() {
			var hint = document.getElementById("cookieshift-live-locale-hint");
			if (!hint) return;
			var live = String(previewLocale || storedDefault || "en").toUpperCase();
			hint.textContent = "Live visitors currently receive: " + live +
				(wpLocale ? " (WordPress site language: " + wpLocale.toUpperCase() + ")" : "") +
				". Preview uses the same language unless you change Preview language.";
		})();
		var mode = normalizeComplianceMode(data.complianceMode);
		field("complianceMode").value = mode;
		lastComplianceMode = mode;
		setCheck("strictMode", mode === "CCPA" ? false : data.strictMode !== false);
		setCheck("doNotSellEnabled", mode === "GDPR" ? false : data.doNotSellEnabled === true);
		if (mode === "CCPA" && data.doNotSellEnabled == null) setCheck("doNotSellEnabled", true);
		sourceDoNotSellLabel =
			(data.translations && data.translations.en && data.translations.en.doNotSell) ||
			(COMPLIANCE_PRESETS[mode] && COMPLIANCE_PRESETS[mode].content.doNotSell) ||
			"";
		field("consentExpirationDays").value = String(data.consentExpirationDays || 30);
		syncComplianceFields();
		setCheck("googleAnalytics", integ.googleAnalytics !== false);
		setCheck("gtm", integ.gtm !== false);
		setCheck("facebookPixel", integ.facebookPixel !== false);
		setCheck("consentModeEnabled", integ.consentModeEnabled !== false);
		syncLayout();
		applyPlanLocks();
		if (versionEl) versionEl.textContent = "v" + String(data.configVersion != null ? data.configVersion : "—");
	}

	function normalizeComplianceMode(mode) {
		var value = String(mode || "GDPR").toUpperCase();
		if (value === "GDPR" || value === "CCPA" || value === "GLOBAL") return value;
		if (value === "CPRA") return "CCPA";
		return "GDPR";
	}

	function colorValue(name) {
		var el = field(name);
		if (!el || el.getAttribute("data-omit") === "1") return undefined;
		return el.value;
	}

	function fillButtonTextColors(bs) {
		var buttons = bs && bs.buttons && typeof bs.buttons === "object" ? bs.buttons : {};
		Object.keys(BUTTON_TEXT_FIELDS).forEach(function (role) {
			var map = BUTTON_TEXT_FIELDS[role];
			var row = buttons[role] && typeof buttons[role] === "object" ? buttons[role] : {};
			var textEl = field(map.text);
			var hoverEl = field(map.hover);
			var textHex = hexOrEmpty(row.textColor);
			var hoverHex = hexOrEmpty(row.hoverTextColor);
			if (textEl) {
				if (textHex) {
					textEl.value = textHex;
					textEl.removeAttribute("data-omit");
				} else {
					textEl.setAttribute("data-omit", "1");
				}
			}
			if (hoverEl) {
				if (hoverHex) {
					hoverEl.value = hoverHex;
					hoverEl.removeAttribute("data-omit");
				} else {
					hoverEl.setAttribute("data-omit", "1");
				}
			}
		});
	}

	function collectButtonsMap() {
		var out = {};
		var lockHover = hoverColorsLocked();
		Object.keys(BUTTON_TEXT_FIELDS).forEach(function (role) {
			var map = BUTTON_TEXT_FIELDS[role];
			var text = colorValue(map.text);
			var hover = lockHover ? "" : colorValue(map.hover);
			out[role] = {
				textColor: text || "",
				hoverTextColor: hover || ""
			};
		});
		if (!out.save) out.save = { textColor: "", hoverTextColor: "" };
		return out;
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
		if (!placementTouched && sourceLayout !== "bar" && sourceLayout !== "modal" && sourceLayout !== "box") {
			layout = sourceLayout === "popup" ? "bar" : sourceLayout;
			position = sourceLayout === "popup" ? "bottom" : sourcePosition;
		}
		var buttonsMap = collectButtonsMap();
		buttonsMap.accept.enabled = !(field("btnAcceptEnabled") && !field("btnAcceptEnabled").checked);
		buttonsMap.reject.enabled = !(field("btnRejectEnabled") && !field("btnRejectEnabled").checked);
		buttonsMap.customize.enabled = !(field("btnCustomizeEnabled") && !field("btnCustomizeEnabled").checked);
		buttonsMap.accept.action = field("acceptButtonAction")
			? String(field("acceptButtonAction").value || "accept_all")
			: "accept_all";
		if (["accept_all", "necessary_only", "dismiss"].indexOf(buttonsMap.accept.action) === -1) {
			buttonsMap.accept.action = "accept_all";
		}
		var preferenceButtons = collectPreferenceButtons();
		// Keep buttons.save aligned with preference Save for older hosted banner builds.
		buttonsMap.save.enabled = preferenceButtons.save.enabled;
		if (!buttonsMap.accept.enabled && !buttonsMap.customize.enabled) {
			buttonsMap.accept.enabled = true;
			setCheck("btnAcceptEnabled", true);
			syncButtonVisibilityWarn();
		}
		if (layout === "popup") layout = "bar";
		// Free Modal/Box UI uses banner.js "box" (corner float). Never emit centered "modal".
		if (layout === "modal") layout = "box";
		var contentPadding = field("contentPadding") ? Number(field("contentPadding").value) : Number(sourceBannerExtras.contentPadding);
		var bannerRadius = field("bannerBorderRadius") ? Number(field("bannerBorderRadius").value) : sourceBannerExtras.bannerBorderRadius;
		var fontSize = field("fontSize") ? Number(field("fontSize").value) : Number(sourceBannerExtras.fontSize);
		var titleFontSize = field("titleFontSize") ? Number(field("titleFontSize").value) : Number(sourceBannerExtras.titleFontSize);
		var buttonFontSize = field("buttonFontSize") ? Number(field("buttonFontSize").value) : Number(sourceBannerExtras.buttonFontSize);
		var fontFamily = sourceBannerExtras.fontFamily || "inherit";
		var banner = {
			layout: layout || "bar",
			position: position || "bottom",
			contentLayout: checkedValue("contentLayout") || "stacked",
			width: widthValue(),
			darkMode: checkedValue("darkMode") === "1",
			// Backdrop overlay removed from free Appearance; box corners need it off.
			overlayEnabled: layout === "box" ? false : !!sourceBannerExtras.overlayEnabled,
			overlayOpacity: sourceBannerExtras.overlayOpacity != null ? Number(sourceBannerExtras.overlayOpacity) : 0.45,
			fontFamily: fontFamily || "inherit",
			fontSize: Number.isFinite(fontSize) ? fontSize : 13,
			titleFontSize: Number.isFinite(titleFontSize) ? titleFontSize : 17,
			buttonFontSize: Number.isFinite(buttonFontSize) ? buttonFontSize : 13,
			acceptButtonVariant: field("acceptButtonVariant") ? field("acceptButtonVariant").value : "filled",
			rejectButtonVariant: field("rejectButtonVariant") ? field("rejectButtonVariant").value : "outline",
			customizeButtonVariant: field("customizeButtonVariant") ? field("customizeButtonVariant").value : "outline",
			buttonRadius: field("buttonRadius") ? Number(field("buttonRadius").value) : 10,
			buttonOrder: readButtonOrder(),
			preferencesPanel: checkedValue("preferencesPanel") || "sidebar",
			showLogo: !!sourceBannerExtras.showLogo,
			logoUrl: sourceBannerExtras.logoUrl || "",
			logoPosition: sourceBannerExtras.logoPosition || "left",
			logoLayout: sourceBannerExtras.logoLayout || "above",
			contentPadding: Number.isFinite(contentPadding) ? contentPadding : 12,
			bannerBorderRadius: bannerRadius == null || bannerRadius === "" || !Number.isFinite(Number(bannerRadius)) ? null : Number(bannerRadius),
			bannerShadowPreset: sourceBannerExtras.bannerShadowPreset || "soft",
			showCloseButton: !!(field("showCloseButton") && field("showCloseButton").checked),
			closeButtonMode: field("closeButtonMode") ? field("closeButtonMode").value : "icon",
			stickyPreferenceFooter: !!(field("stickyPreferenceFooter") && field("stickyPreferenceFooter").checked),
			categoriesOnFirstLayer: !!(field("categoriesOnFirstLayer") && field("categoriesOnFirstLayer").checked),
			reloadOnConsent: !!(field("reloadOnConsent") && field("reloadOnConsent").checked),
			embedPlaceholders: !(field("embedPlaceholders") && !field("embedPlaceholders").checked),
			customCss: customCssLocked() ? "" : (field("customCss") ? field("customCss").value : ""),
			consentPolicyVersion: field("consentPolicyVersion") ? Math.max(1, Number(field("consentPolicyVersion").value) || 1) : 1,
			zIndex: sourceBannerExtras.zIndex != null ? Number(sourceBannerExtras.zIndex) || 2147483000 : 2147483000,
			showLanguageSwitcher: !!(field("showLanguageSwitcher") && field("showLanguageSwitcher").checked),
			defaultLanguage: (function () {
				var code = field("defaultLanguage") ? String(field("defaultLanguage").value || "en").toLowerCase() : "en";
				if (code === "auto" || code === "default" || !code) code = "en";
				if (availableLanguageCodes().indexOf(code) === -1) code = "en";
				return code;
			})(),
			showPrivacyLink: !!(field("showPrivacyLink") && field("showPrivacyLink").checked),
			privacyLinkUrl: field("privacyLinkUrl") ? field("privacyLinkUrl").value.trim() : "",
			privacyPageId: field("privacyPageId") ? Math.max(0, Number(field("privacyPageId").value) || 0) : 0,
			showCookiePolicyLink: !!(field("showCookiePolicyLink") && field("showCookiePolicyLink").checked),
			cookiePolicyUrl: field("cookiePolicyUrl") ? field("cookiePolicyUrl").value.trim() : "",
			showRevisitButton: !!(field("showRevisitButton") && field("showRevisitButton").checked),
			activeLocales: Object.keys(locales),
			buttons: buttonsMap,
			preferenceButtons: preferenceButtons
		};
		COLOR_FIELDS.forEach(function (name) {
			if (name.indexOf("ButtonTextColor") !== -1 || name.indexOf("HoverTextColor") !== -1) return;
			if (hoverColorsLocked() && /HoverBackground$/.test(name)) {
				banner[name] = "";
				return;
			}
			var value = colorValue(name);
			if (value !== undefined) banner[name] = value;
		});
		if (sourceBannerExtras.overlayColor) banner.overlayColor = sourceBannerExtras.overlayColor;
		syncLangEditor();
		var translations = { en: englishLocale() };
		var localeKeys = Object.keys(locales);
		if (planLocked() && localeKeys.length > FREE_LANGUAGE_LIMIT - 1) {
			localeKeys = localeKeys.slice(0, FREE_LANGUAGE_LIMIT - 1);
			banner.activeLocales = localeKeys.slice();
		}
		localeKeys.forEach(function (code) {
			translations[code] = locales[code];
		});
		var prefIntro = getPrefIntroHtml();
		function catEnabled(name, fallback) {
			var el = field(name);
			if (!el) return fallback !== false;
			return !!el.checked;
		}
		var contentVisibility = {
			categories: {
				necessary: { show: true },
				analytics: { show: catEnabled("catAnalyticsEnabled", true) },
				marketing: { show: catEnabled("catMarketingEnabled", true) },
				preferences: { show: catEnabled("catPreferencesEnabled", true) }
			}
		};
		return {
			bannerSettings: banner,
			removedLocales: removedLocales.slice(),
			legalLinks: {
				privacyPolicy: {
					enabled: banner.showPrivacyLink,
					url: banner.privacyLinkUrl,
					label: field("copyRevisit") ? field("copyRevisit").value : "Privacy",
					pageId: banner.privacyPageId
				},
				cookiePolicy: {
					enabled: banner.showCookiePolicyLink,
					url: banner.cookiePolicyUrl,
					label: field("copyCookiePolicy") ? field("copyCookiePolicy").value : "Cookie Policy"
				}
			},
			translations: translations,
			contentVisibility: contentVisibility,
			preferenceCenter: {
				global: {
					introHtml: prefIntro,
					contentVisibility: contentVisibility
				},
				contentVisibility: contentVisibility
			},
			complianceMode: (function () {
				var mode = normalizeComplianceMode(field("complianceMode") && field("complianceMode").value);
				return mode;
			})(),
			strictMode: (function () {
				var mode = normalizeComplianceMode(field("complianceMode") && field("complianceMode").value);
				if (mode === "CCPA") return false;
				return !!(field("strictMode") && field("strictMode").checked);
			})(),
			doNotSellEnabled: (function () {
				var mode = normalizeComplianceMode(field("complianceMode") && field("complianceMode").value);
				if (mode === "GDPR") return false;
				return !!(field("doNotSellEnabled") && field("doNotSellEnabled").checked);
			})(),
			consentExpirationDays: Number(field("consentExpirationDays") && field("consentExpirationDays").value),
			integrations: {
				googleAnalytics: !!(field("googleAnalytics") && field("googleAnalytics").checked),
				gtm: !!(field("gtm") && field("gtm").checked),
				facebookPixel: !!(field("facebookPixel") && field("facebookPixel").checked),
				consentModeEnabled: !!(field("consentModeEnabled") && field("consentModeEnabled").checked)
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

	/**
	 * Live Preview hosts the real banner.js renderer in a full-viewport transparent
	 * iframe (data-preview=1). Soft updates use postMessage; layout remounts via srcdoc.
	 * Clicks pass through except over the banner shell (see previewHitTest).
	 */
	function cookieshiftPrimaryColor(value, fallback) {
		var c = String(value == null ? "" : value).trim();
		var n = c.toLowerCase();
		if (!n || n === "#0f766e" || n === "#2562ff") return fallback || "#2563eb";
		return c;
	}

	function cloneJson(value) {
		try {
			return JSON.parse(JSON.stringify(value));
		} catch (e) {
			return null;
		}
	}

	function isConsentSetupTabActive() {
		var panel = document.getElementById("cs-tab-consent-setup");
		if (panel && !panel.hidden) return true;
		var hash = String(window.location.hash || "");
		return hash.indexOf("#consent-setup") === 0 || hash === "#consent-setup";
	}

	function scrubFreePreviewLayout(ui) {
		if (!ui || typeof ui !== "object") return ui;
		var layout = String(ui.layout || "").toLowerCase();
		// Popup is not offered in the free WP plugin UI.
		if (layout === "popup") {
			ui.layout = "bar";
			ui.position = "bottom";
			ui.overlayEnabled = false;
			return ui;
		}
		// Centered "modal" + backdrop is not the free Modal/Box experience.
		if (layout === "modal") {
			ui.layout = "box";
			layout = "box";
		}
		if (layout === "box") {
			ui.overlayEnabled = false;
			var pos = String(ui.position || "").toLowerCase();
			if (["bottom-left", "bottom-right", "top-left", "top-right"].indexOf(pos) === -1) {
				ui.position = "bottom-left";
			}
		}
		if (planLocked() && (layout === "modal" || layout === "box")) {
			ui.layout = "bar";
			if (String(ui.position || "") !== "top") ui.position = "bottom";
		}
		return ui;
	}

	function buildRuntimePreview() {
		var base = previewDoc && typeof previewDoc === "object" ? previewDoc : {};
		var ui = Object.assign({}, base.ui && typeof base.ui === "object" ? base.ui : {});
		if (base.bannerSettings && typeof base.bannerSettings === "object") {
			Object.keys(base.bannerSettings).forEach(function (key) {
				if (ui[key] === undefined) ui[key] = base.bannerSettings[key];
			});
		}
		var translations = base.translations && typeof base.translations === "object" ? cloneJson(base.translations) || {} : {};
		var categories = Array.isArray(base.categories) && base.categories.length
			? base.categories.slice()
			: CAT_SLUGS.slice();
		var complianceMode = normalizeComplianceMode(base.complianceMode || base.activeLawId || "GDPR");
		var pcv = base.preferenceCenterView && typeof base.preferenceCenterView === "object"
			? cloneJson(base.preferenceCenterView)
			: {
				version: 1,
				categories: CAT_SLUGS.map(function (slug) {
					return {
						id: slug,
						slug: slug,
						title: (CAT_DEFAULTS[slug] && CAT_DEFAULTS[slug].title) || slug,
						description: (CAT_DEFAULTS[slug] && CAT_DEFAULTS[slug].description) || "",
						alwaysActiveLabel: slug === "necessary" ? ((CAT_DEFAULTS.necessary && CAT_DEFAULTS.necessary.alwaysActiveLabel) || "Always active") : "",
						required: slug === "necessary",
						defaultEnabled: slug === "necessary",
						vendorCount: 0,
						cookieCount: 0,
						services: []
					};
				}),
				global: {}
			};
		var preferenceInventory = base.preferenceInventory && typeof base.preferenceInventory === "object"
			? cloneJson(base.preferenceInventory)
			: {
				disclosureEnabled: true,
				maxCookiesPerService: 40,
				maxServicesPerCategory: 25,
				maxTotalCookies: 220
			};
		var strictMode = base.strictMode !== false;
		var doNotSellEnabled = !!base.doNotSellEnabled;
		var legalLinks = base.legalLinks && typeof base.legalLinks === "object" ? cloneJson(base.legalLinks) || {} : {};
		var preferenceCenter = base.preferenceCenter && typeof base.preferenceCenter === "object"
			? cloneJson(base.preferenceCenter)
			: { global: {} };

		if (ready) {
			var draft = collect();
			var bs = draft.bannerSettings || {};
			Object.keys(bs).forEach(function (key) {
				if (bs[key] !== undefined) ui[key] = bs[key];
			});
			translations = draft.translations || translations;
			complianceMode = normalizeComplianceMode(draft.complianceMode || complianceMode);
			strictMode = draft.strictMode !== false;
			doNotSellEnabled = !!draft.doNotSellEnabled;
			if (draft.legalLinks && typeof draft.legalLinks === "object") legalLinks = draft.legalLinks;
			if (draft.preferenceCenter && typeof draft.preferenceCenter === "object") preferenceCenter = draft.preferenceCenter;
			if (draft.contentVisibility && typeof draft.contentVisibility === "object") {
				preferenceCenter = Object.assign({}, preferenceCenter || {}, {
					contentVisibility: draft.contentVisibility,
					global: Object.assign(
						{},
						preferenceCenter && preferenceCenter.global && typeof preferenceCenter.global === "object"
							? preferenceCenter.global
							: {},
						{ contentVisibility: draft.contentVisibility }
					)
				});
			}
			if (pcv && Array.isArray(pcv.categories) && draft.translations) {
				// Prefer the preview/default language category copy so Italian (etc.) is not
				// overwritten by English Content-tab values during preview.
				var previewLangForCats = String(previewLocale || (draft.bannerSettings && draft.bannerSettings.defaultLanguage) || "en").toLowerCase();
				var locCatSrc =
					previewLangForCats !== "en" &&
					draft.translations[previewLangForCats] &&
					draft.translations[previewLangForCats].categoryContent
						? draft.translations[previewLangForCats].categoryContent
						: null;
				var enCatSrc = draft.translations.en && draft.translations.en.categoryContent
					? draft.translations.en.categoryContent
					: {};
				pcv.categories = pcv.categories.map(function (cat) {
					var slug = String((cat && (cat.slug || cat.id)) || "");
					var locMeta = locCatSrc && locCatSrc[slug] && typeof locCatSrc[slug] === "object" ? locCatSrc[slug] : null;
					var enMeta = enCatSrc[slug] && typeof enCatSrc[slug] === "object" ? enCatSrc[slug] : null;
					var meta = locMeta || enMeta;
					if (!meta) return cat;
					var title = locMeta && String(locMeta.title || "").trim() ? locMeta.title : (enMeta && enMeta.title) || cat.title;
					var description = locMeta && String(locMeta.description || "").trim()
						? locMeta.description
						: (enMeta && enMeta.description) || cat.description;
					var alwaysActiveLabel = locMeta && String(locMeta.alwaysActiveLabel || "").trim()
						? locMeta.alwaysActiveLabel
						: enMeta && enMeta.alwaysActiveLabel != null
							? enMeta.alwaysActiveLabel
							: cat.alwaysActiveLabel;
					return Object.assign({}, cat, {
						title: title,
						description: description,
						alwaysActiveLabel: alwaysActiveLabel
					});
				});
			}
			if (pcv) {
				var draftIntro =
					draft.preferenceCenter &&
					draft.preferenceCenter.global &&
					typeof draft.preferenceCenter.global.introHtml === "string"
						? draft.preferenceCenter.global.introHtml
						: "";
				var draftVis =
					draft.contentVisibility ||
					(draft.preferenceCenter && draft.preferenceCenter.contentVisibility) ||
					null;
				pcv.global = Object.assign({}, pcv.global && typeof pcv.global === "object" ? pcv.global : {}, {
					introHtml: draftIntro,
					contentVisibility: draftVis || (pcv.global && pcv.global.contentVisibility) || undefined
				});
				if (draftVis) {
					pcv.contentVisibility = draftVis;
					if (Array.isArray(pcv.categories)) {
						pcv.categories = pcv.categories.map(function (cat) {
							var slug = String((cat && (cat.slug || cat.id)) || "").toLowerCase();
							var show = true;
							if (slug === "necessary") show = true;
							else if (
								draftVis.categories &&
								draftVis.categories[slug] &&
								Object.prototype.hasOwnProperty.call(draftVis.categories[slug], "show")
							) {
								show = draftVis.categories[slug].show !== false;
							}
							return Object.assign({}, cat, {
								visibility: { show: show },
								enabled: show
							});
						});
					}
				}
			}
		}

		if (complianceMode === "GDPR") doNotSellEnabled = false;
		if (complianceMode === "CCPA") strictMode = false;

		// Apply selected preview locale text onto EN payload for banner.js translations lookup.
		var langCode = previewLocale || "en";
		if (langCode !== "en" && locales[langCode]) {
			translations = Object.assign({}, translations);
			translations[langCode] = Object.assign({}, translations[langCode] || {}, locales[langCode]);
			if (!translations.en) translations.en = englishLocale();
		}
		if (translations.en && typeof translations.en === "object" && sourceDoNotSellLabel) {
			translations.en = Object.assign({}, translations.en, { doNotSell: sourceDoNotSellLabel });
		}

		ui.themeColor = cookieshiftPrimaryColor(ui.themeColor, "#2563eb");
		ui.preferenceHighlightColor = cookieshiftPrimaryColor(ui.preferenceHighlightColor || ui.themeColor, "#2563eb");
		if (!String(ui.textColor || "").trim()) ui.textColor = ui.darkMode ? "#f8fafc" : "#111827";
		if (!String(ui.backgroundColor || "").trim()) ui.backgroundColor = ui.darkMode ? "#0f172a" : "#ffffff";
		scrubFreePreviewLayout(ui);

		var jurisdictionProfile = jurisdictionProfileForMode(complianceMode, doNotSellEnabled);

		return {
			siteId: String(cfg.siteId || "preview"),
			ui: ui,
			bannerSettings: ui,
			legalLinks: legalLinks,
			translations: translations,
			categories: categories,
			complianceMode: complianceMode,
			activeLawId: complianceMode,
			strictMode: strictMode,
			doNotSellEnabled: doNotSellEnabled,
			jurisdictionProfile: jurisdictionProfile,
			lawConfig: {
				law: complianceMode,
				mode: jurisdictionProfile.engine || "opt-in",
				specialRules: jurisdictionProfile.specialRules || []
			},
			preferenceCenter: preferenceCenter || { global: { introHtml: (pcv && pcv.global && pcv.global.introHtml) || "" } },
			contentVisibility:
				(preferenceCenter && preferenceCenter.contentVisibility) ||
				(pcv && pcv.contentVisibility) ||
				undefined,
			preferenceCenterView: pcv,
			preferenceInventory: preferenceInventory,
			previewLocale: langCode
		};
	}

	function getPreviewFrame() {
		if (!frame || frame.tagName !== "IFRAME" || !document.documentElement.contains(frame)) {
			frame = document.getElementById("cookieshift-preview-frame");
		}
		if (!frame || frame.tagName !== "IFRAME") return null;
		// Mount on <body> so admin stacking contexts cannot clip the viewport overlay.
		// (Nested under .cs-tab-panel transform would resolve fixed coords to the card.)
		if (frame.parentNode !== document.body) {
			document.body.appendChild(frame);
		}
		frame.className = "cs-preview-overlay-frame";
		frame.style.setProperty("position", "fixed", "important");
		frame.style.setProperty("inset", "0", "important");
		frame.style.setProperty("top", "0", "important");
		frame.style.setProperty("left", "0", "important");
		frame.style.setProperty("width", "100vw", "important");
		frame.style.setProperty("height", "100vh", "important");
		frame.style.setProperty("z-index", "100000", "important");
		frame.style.setProperty("border", "0", "important");
		frame.style.setProperty("background", "transparent", "important");
		frame.style.setProperty("overflow", "visible", "important");
		frame.style.setProperty("transform", "none", "important");
		return frame;
	}

	function serializePreviewPayload(obj) {
		try {
			return JSON.stringify(obj).replace(/</g, "\\u003c");
		} catch (e) {
			return "null";
		}
	}

	function setPreviewInteractive(on) {
		var el = getPreviewFrame();
		if (!el) return;
		el.classList.toggle("is-interactive", !!on);
	}

	/**
	 * Only the banner shell / prefs panel should capture clicks — never the
	 * full-viewport overlay backdrop. Geometry is checked in parent coords so
	 * transparent iframe areas keep passing events through to WP admin.
	 */
	function previewInteractiveRects() {
		var el = getPreviewFrame();
		if (!el || el.hidden) return [];
		var doc = null;
		try {
			doc = el.contentDocument;
		} catch (eDoc) {
			return [];
		}
		if (!doc) return [];
		var frameRect = el.getBoundingClientRect();
		var rects = [];
		[
			"#cookieshift-banner-panel",
			"#cookieshift-prefs-sidebar",
			".cookieshift-premium-shell",
			".cookieshift-premium-btn",
			".cookieshift-revisit",
			"[data-cookieshift-revisit]"
		].forEach(function (sel) {
			Array.prototype.forEach.call(doc.querySelectorAll(sel), function (node) {
				var r = node.getBoundingClientRect();
				if (!r.width || !r.height) return;
				rects.push({
					left: frameRect.left + r.left,
					top: frameRect.top + r.top,
					right: frameRect.left + r.right,
					bottom: frameRect.top + r.bottom
				});
			});
		});
		return rects;
	}

	function previewHitTest(clientX, clientY) {
		var rects = previewInteractiveRects();
		var i;
		for (i = 0; i < rects.length; i++) {
			var r = rects[i];
			if (clientX >= r.left && clientX <= r.right && clientY >= r.top && clientY <= r.bottom) {
				return true;
			}
		}
		return false;
	}

	function bindPreviewPointerPassThrough() {
		if (window.__csPreviewPointerBound) return;
		window.__csPreviewPointerBound = true;
		var sync = function (event) {
			if (!previewEnabled || !isConsentSetupTabActive()) {
				setPreviewInteractive(false);
				return;
			}
			setPreviewInteractive(previewHitTest(event.clientX, event.clientY));
		};
		function attachFrameListeners() {
			var el = getPreviewFrame();
			if (!el) return;
			var doc = null;
			try {
				doc = el.contentDocument;
			} catch (eDoc) {
				return;
			}
			if (!doc || doc.__csPointerBound) return;
			doc.__csPointerBound = true;
			var syncFromFrame = function (event) {
				if (!previewEnabled || !isConsentSetupTabActive()) {
					setPreviewInteractive(false);
					return;
				}
				var frameRect = el.getBoundingClientRect();
				setPreviewInteractive(previewHitTest(frameRect.left + event.clientX, frameRect.top + event.clientY));
			};
			doc.addEventListener("mousemove", syncFromFrame, true);
			doc.addEventListener("pointermove", syncFromFrame, true);
			doc.addEventListener("mouseleave", function () {
				setPreviewInteractive(false);
			}, true);
		}
		var frame = getPreviewFrame();
		if (frame) {
			frame.addEventListener("load", attachFrameListeners);
			attachFrameListeners();
		}
		document.addEventListener("mousemove", sync, true);
		document.addEventListener("pointermove", sync, true);
		document.addEventListener(
			"mousedown",
			function (event) {
				if (!previewEnabled || !isConsentSetupTabActive()) {
					setPreviewInteractive(false);
					return;
				}
				// Keep Preview toggle usable even if geometry briefly overlaps.
				if (event.target && event.target.closest && event.target.closest(".cs-preview-toggle")) {
					setPreviewInteractive(false);
					return;
				}
				setPreviewInteractive(previewHitTest(event.clientX, event.clientY));
			},
			true
		);
	}

	function previewSrcDoc(payload) {
		var origin = String(cfg.origin || "https://cookieshift.com").replace(/\/+$/, "");
		var siteId = String(cfg.siteId || "preview").replace(/"/g, "");
		var sdk = origin + "/banner.js?v=" + encodeURIComponent(String(cfg.scriptVersion || "1.0.0"));
		var bridge = String(cfg.privacyBridgeUrl || "").replace(/"/g, "");
		var themeBridge = String(cfg.themeBridgeUrl || "").replace(/"/g, "");
		var prefBridge = String(cfg.prefButtonsBridgeUrl || "").replace(/"/g, "");
		var acceptBridge = String(cfg.acceptActionBridgeUrl || "").replace(/"/g, "");
		var bannerUiCssUrl = String(cfg.bannerUiCssUrl || "").replace(/"/g, "");
		var bannerUiCssText = String(cfg.bannerUiCss || "");
		var bannerFontCss = String(cfg.bannerFontCss || "");
		function tag(src) {
			return src ? "<script src=\"" + src + "\"><\/script>" : "";
		}
		/* Hosted banner.js injects styles at runtime. Pass full CSS text so the
		   theme bridge can append a trailing <style> after mount (srcdoc-safe). */
		var uiMeta = "<script>window.cookieshiftBannerUi=" +
			JSON.stringify({
				cssUrl: bannerUiCssUrl,
				cssText: bannerUiCssText,
				fontCss: bannerFontCss
			}) +
			";<\/script>";
		return "<!doctype html><html><head><meta charset=\"utf-8\">" +
			"<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">" +
			"<style>" +
			"html,body{margin:0;width:100%;height:100%;min-height:100%;background:transparent!important;overflow:hidden;pointer-events:none!important}" +
			"#cookieshift-preview-host{position:fixed;inset:0;width:100%;height:100%;min-height:100%;background:transparent;pointer-events:none!important}" +
			/* Full-viewport overlay/backdrop must never steal admin clicks. */
			"#cookieshift-banner-overlay,.cookieshift-premium-overlay,.cookieshift-premium-backdrop{pointer-events:none!important}" +
			"#cookieshift-banner-panel,#cookieshift-prefs-sidebar," +
			".cookieshift-premium-shell,.cookieshift-premium-btn,.cookieshift-banner," +
			".cookieshift-revisit,[data-cookieshift-revisit]{pointer-events:auto!important}" +
			bannerFontCss +
			"</style>" +
			"</head><body><div id=\"cookieshift-preview-host\"></div>" +
			"<script>window.__COOKIESHIFT_PREVIEW__=true;window.__COOKIESHIFT_ADMIN_PREVIEW__=true;" +
			"try{localStorage.setItem('cookieshift_preview_guard','1');}catch(e){}" +
			"window.__COOKIESHIFT_INITIAL_BANNER__=" + serializePreviewPayload(payload) + ";<\/script>" +
			uiMeta +
			"<script src=\"" + sdk + "\" data-site-id=\"" + siteId + "\" data-preview=\"1\"><\/script>" +
			tag(bridge) + tag(themeBridge) + tag(prefBridge) + tag(acceptBridge) +
			"</body></html>";
	}

	function pushPreviewConfig(payload) {
		var el = getPreviewFrame();
		if (!el) return false;
		var win = el.contentWindow;
		if (!win) return false;
		try {
			win.postMessage({
				type: "cookieshift:preview-config",
				siteId: String(cfg.siteId || "preview"),
				payload: payload
			}, "*");
			return true;
		} catch (e) {
			return false;
		}
	}

	function clearParentBannerArtifacts() {
		// Remove any leftover same-document preview nodes from earlier builds.
		["#cookieshift-admin-preview-sdk", "#cookieshift-admin-privacy-bridge", "#cookieshift-admin-theme-bridge", "#cookieshift-admin-pref-bridge", "#cookieshift-admin-accept-bridge"].forEach(function (sel) {
			var node = document.querySelector(sel);
			if (node && node.parentNode) node.parentNode.removeChild(node);
		});
	}

	function setPreviewVisible(on) {
		previewEnabled = !!on;
		if (root) root.setAttribute("data-preview-on", previewEnabled ? "1" : "0");
		document.body.classList.toggle("cookieshift-admin-preview-on", !!(previewEnabled && isConsentSetupTabActive()));
		var toggle = document.getElementById("cookieshift-preview-toggle");
		if (toggle) toggle.checked = previewEnabled;
		var el = getPreviewFrame();
		if (previewEnabled && isConsentSetupTabActive()) {
			lastPreviewLayoutKey = "";
			lastPreviewSrcKey = "";
			renderPreview();
		} else {
			if (el) {
				el.hidden = true;
				el.classList.remove("is-interactive");
				el.removeAttribute("srcdoc");
			}
			document.body.classList.remove("cookieshift-admin-preview-on");
			lastPreviewSrcKey = "";
		}
	}

	function renderPreview() {
		var el = getPreviewFrame();
		if (!previewEnabled || !isConsentSetupTabActive()) {
			document.body.classList.remove("cookieshift-admin-preview-on");
			if (el) {
				el.hidden = true;
				el.classList.remove("is-interactive");
				if (!previewEnabled) {
					el.removeAttribute("srcdoc");
					lastPreviewSrcKey = "";
				}
			}
			return;
		}
		if (!el) return;
		clearParentBannerArtifacts();
		bindPreviewPointerPassThrough();
		document.body.classList.add("cookieshift-admin-preview-on");
		var payload = buildRuntimePreview();
		// Admin-only preview: never write consent cookies / analytics.
		payload.previewMode = true;
		payload.suppressConsentPersistence = true;
		payload.adminOverlayPreview = true;
		var ui = payload.ui || payload.bannerSettings || {};
		el.hidden = false;
		el.classList.remove("is-interactive");
		var layoutKey = [
			String(ui.layout || ""),
			String(ui.position || ""),
			String(ui.contentLayout || ""),
			String(ui.width || ""),
			String(!!ui.darkMode),
			String(previewLocale || "en"),
			String(payload.complianceMode || ""),
			String(cfg.bannerUiPolishVer || cfg.scriptVersion || "")
		].join("|");
		var needsRemount = lastPreviewSrcKey !== layoutKey || !el.getAttribute("srcdoc");
		lastPreviewLayoutKey = layoutKey;
		if (needsRemount) {
			lastPreviewSrcKey = layoutKey;
			if (previewRemountTimer) clearTimeout(previewRemountTimer);
			previewRemountTimer = setTimeout(function () {
				previewRemountTimer = null;
				var live = getPreviewFrame();
				if (!live || !previewEnabled) return;
				live.srcdoc = previewSrcDoc(payload);
			}, 30);
			return;
		}
		if (!pushPreviewConfig(payload)) {
			el.srcdoc = previewSrcDoc(payload);
			lastPreviewSrcKey = layoutKey;
		}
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
		lastPreviewLayoutKey = "";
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
				setNotice(json.message || (cfg.isConnected ? "Saved." : "Configuration saved successfully."), "success");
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

	window.__csConsentRefreshPreview = function () {
		refreshDirty();
		renderPreview();
	};

	bind("cookieshift-tabs", "click", function (event) {
		var btn = closestAttr(event, "data-tab");
		if (!btn) return;
		if (btn.getAttribute("data-tab") === "consent-setup") {
			renderPreview();
		} else {
			document.body.classList.remove("cookieshift-admin-preview-on");
			var elOff = getPreviewFrame();
			if (elOff) {
				elOff.hidden = true;
				elOff.classList.remove("is-interactive");
			}
		}
	});
	window.addEventListener("hashchange", function () {
		if (isConsentSetupTabActive()) renderPreview();
		else {
			document.body.classList.remove("cookieshift-admin-preview-on");
			var elOff = getPreviewFrame();
			if (elOff) {
				elOff.hidden = true;
				elOff.classList.remove("is-interactive");
			}
		}
	});

	function bindBannerMessageEditor() {
		var previewDebounce = null;
		function onEditorChange() {
			refreshDirty();
			if (previewDebounce) clearTimeout(previewDebounce);
			previewDebounce = setTimeout(function () {
				previewDebounce = null;
				renderPreview();
			}, 100);
		}
		function attach(ed) {
			if (!ed || ed.__csBound) return;
			ed.__csBound = true;
			var handler = function () {
				try {
					if (typeof ed.save === "function") ed.save();
				} catch (eSave) {}
				onEditorChange();
			};
			ed.on("input change keyup SetContent Undo Redo", handler);
			ed.on("remove", function () {
				ed.off("input change keyup SetContent Undo Redo", handler);
				ed.__csBound = false;
			});
		}
		if (window.tinymce) {
			if (!window.__csTinyMceAddBound) {
				window.__csTinyMceAddBound = true;
				window.tinymce.on("AddEditor", function (e) {
					if (e && e.editor && e.editor.id === "cs_copy_subtitle") attach(e.editor);
				});
			}
			attach(window.tinymce.get("cs_copy_subtitle"));
		}
		if (!window.__csSubtitleDomBound) {
			window.__csSubtitleDomBound = true;
			var onDom = function (event) {
				if (event.target && event.target.id === "cs_copy_subtitle") onEditorChange();
			};
			document.addEventListener("input", onDom);
			document.addEventListener("change", onDom);
			document.addEventListener("click", function (event) {
				if (event.target && event.target.closest && event.target.closest("#wp-cs_copy_subtitle-wrap .wp-switch-editor")) {
					setTimeout(onEditorChange, 50);
				}
			});
		}
	}
	bindBannerMessageEditor();

	form.addEventListener("input", function (event) {
		if (event.target && COLOR_FIELDS.indexOf(event.target.name) !== -1) {
			event.target.removeAttribute("data-omit");
		}
		if (event.target && event.target.name === "defaultLanguage") {
			var nextDefault = String(event.target.value || "en").toLowerCase();
			if (nextDefault === "auto" || nextDefault === "default" || !nextDefault) nextDefault = "en";
			if (!previewLocale) previewLocale = nextDefault;
			renderLanguages();
		}
		if (event.target && event.target.name === "previewLanguage") {
			previewLocale = String(event.target.value || "en").toLowerCase();
		}
		syncLangEditor();
		updateLangCompletionBanner();
		syncPrivacyFields();
		syncButtonVisibilityWarn();
		syncLayout();
		refreshDirty();
		renderPreview();
	});
	form.addEventListener("change", function (event) {
		var name = event.target && event.target.name;
		if (name === "layout" || name === "position") placementTouched = true;
		if (name === "complianceMode") {
			// Apply CookieShift law-preset content/actions so Live Preview changes meaningfully.
			applyComplianceModeDefaults(event.target.value, { forceContent: true });
		} else if (name === "doNotSellEnabled" || name === "strictMode") {
			syncComplianceFields();
		}
		if (name === "privacyPageId") syncPrivacyPageUi();
		syncLangEditor();
		syncPrivacyFields();
		syncButtonVisibilityWarn();
		syncLayout();
		refreshDirty();
		renderPreview();
	});
	bind("cookieshift-privacy-create-page", "click", function (event) {
		event.preventDefault();
		createPrivacyPage();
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
		var defEl = field("defaultLanguage");
		if (defEl && String(defEl.value || "").toLowerCase() === code) {
			defEl.value = "en";
		}
		previewLocale = defEl ? String(defEl.value || "en").toLowerCase() : "en";
		renderLanguages();
		refreshDirty();
		renderPreview();
	});
	var addLangBtn = document.getElementById("cookieshift-add-lang");
	if (addLangBtn) {
		addLangBtn.addEventListener("click", function (event) {
			event.preventDefault();
			if (!canAddFreeLanguage()) {
				var proPanel = document.getElementById("cookieshift-languages-pro");
				if (proPanel && proPanel.scrollIntoView) {
					proPanel.scrollIntoView({ behavior: "smooth", block: "nearest" });
				}
				setStatus("Need more languages? Explore CookieShift Pro to add additional languages.", "warning");
				openPricing();
				return;
			}
			var input = document.getElementById("cookieshift-new-lang");
			var code = input ? String(input.value || "").trim().toLowerCase() : "";
			if (!/^[a-z]{2}(-[a-z0-9]{2,8})?$/.test(code) || code === "en" || locales[code]) {
				setStatus("Enter a valid unused language code (e.g. fr, de, es).", "warning");
				return;
			}
			locales[code] = emptyLocale();
			var removedIdx = removedLocales.indexOf(code);
			if (removedIdx !== -1) removedLocales.splice(removedIdx, 1);
			if (input) input.value = "";
			renderLanguages();
			openLangEditor(code);
			refreshDirty();
			renderPreview();
			setStatus("", "");
		});
	}
	// Banner interactions (Customize / Accept / Reject / Privacy Center) run in the
	// hosted banner.js overlay with previewMode — no mock click handlers here.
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
	function hoverColorsLocked() {
		var setup = window.cookieshiftConsentSetup || {};
		if (setup.planLocks && Object.prototype.hasOwnProperty.call(setup.planLocks, "hoverLocked")) {
			return !!setup.planLocks.hoverLocked;
		}
		return planLocked();
	}
	function customCssLocked() {
		var setup = window.cookieshiftConsentSetup || {};
		if (setup.planLocks && Object.prototype.hasOwnProperty.call(setup.planLocks, "customCssLocked")) {
			return !!setup.planLocks.customCssLocked;
		}
		return planLocked();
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
		var hoverLock = hoverColorsLocked();
		var cssLock = customCssLocked();
		Array.prototype.forEach.call(document.querySelectorAll("[data-cs-pro]"), function (node) {
			var feature = String(node.getAttribute("data-cs-pro") || "");
			var featureLocked = feature === "hoverColors" ? hoverLock : feature === "customCss" ? cssLock : locked;
			var mark = node.classList.contains("cs-pro-mark") ? node : node.querySelector(".cs-pro-mark");
			if (mark) mark.hidden = !featureLocked;
			node.classList.toggle("is-pro-locked", featureLocked);
		});
		Array.prototype.forEach.call(form.querySelectorAll("[data-cs-pro-field]"), function (el) {
			var feature = String(el.getAttribute("data-cs-pro-field") || "");
			var featureLocked = feature === "hoverColors" ? hoverLock : feature === "customCss" ? cssLock : locked;
			el.disabled = featureLocked;
			if (featureLocked && el.tagName === "TEXTAREA") el.value = "";
			if (featureLocked && el.type === "color") el.setAttribute("data-omit", "1");
		});
		var boxLayout = form.querySelector("input[name='layout'][value='box']");
		if (boxLayout) boxLayout.disabled = locked;
		var customOpt = widthPreset ? widthPreset.querySelector("option[value='custom']") : null;
		if (customOpt) customOpt.disabled = locked;
		if (!locked) {
			syncLayout();
			return;
		}
		if (checkedValue("layout") === "box" || checkedValue("layout") === "modal") setRadio("layout", "bar");
		if (widthPreset && widthPreset.value === "custom") {
			widthPreset.value = "auto";
			widthCustom.hidden = true;
			widthCustom.value = "";
		}
		syncLayout();
	}
	// Pro locks live inside the consent form (not the subtabs nav).
	form.addEventListener("click", function (event) {
		var origin = event.target && event.target.closest ? event.target : null;
		var hoverLock = origin && origin.closest && origin.closest("[data-cs-pro='hoverColors']");
		var cssLock = origin && origin.closest && origin.closest("[data-cs-pro='customCss']");
		var layoutLock = origin && origin.closest && origin.closest("[data-cs-pro='layout']");
		var widthLock = origin && origin.closest && origin.closest("[data-cs-pro='width']");
		if (hoverLock && hoverColorsLocked()) {
			event.preventDefault();
			event.stopPropagation();
			openPricing();
			return;
		}
		if (cssLock && customCssLocked()) {
			event.preventDefault();
			event.stopPropagation();
			openPricing();
			return;
		}
		if (!planLocked()) return;
		if (!layoutLock && !widthLock) return;
		event.preventDefault();
		event.stopPropagation();
		openPricing();
	}, true);
	bind("cookieshift-preview-toggle", "change", function (event) {
		setPreviewVisible(!!(event.target && event.target.checked));
	});
	applyPlanLocks();
	var buttonOrderList = document.getElementById("cookieshift-button-order");
	if (buttonOrderList) {
		buttonOrderList.addEventListener("click", function (event) {
			var origin = event.target && event.target.nodeType === 1 ? event.target : event.target && event.target.parentElement;
			if (!origin || !origin.closest) return;
			var up = origin.closest("[data-order-up]");
			var down = origin.closest("[data-order-down]");
			var row = origin.closest("[data-role]");
			if (!row) return;
			var role = row.getAttribute("data-role");
			if (up) {
				event.preventDefault();
				moveButtonOrder(role, -1);
			} else if (down) {
				event.preventDefault();
				moveButtonOrder(role, 1);
			}
		});
	}
	bind("cookieshift-lang-copy-en", "click", function (event) {
		event.preventDefault();
		if (!editingLocale || editingLocale === "en") return;
		locales[editingLocale] = normalizeLocale(englishLocale());
		openLangEditor(editingLocale);
		refreshDirty();
		renderPreview();
	});
	bind("cookieshift-lang-reset", "click", function (event) {
		event.preventDefault();
		if (!editingLocale || editingLocale === "en") return;
		locales[editingLocale] = emptyLocale();
		openLangEditor(editingLocale);
		refreshDirty();
		renderPreview();
	});
	if (saveBtn) saveBtn.addEventListener("click", save);
	bindColorFieldSync();
	renderButtonOrder(buttonOrderState);
	renderPreview();
	load();
})();
