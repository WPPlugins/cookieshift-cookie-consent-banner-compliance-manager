/**
 * CookieShift WordPress admin dashboard behaviors.
 *
 * Runtime config is attached with wp_add_inline_script() as window.cookieshiftAdmin.
 */
(function () {
	var cfg = window.cookieshiftAdmin || {};
	var i18n = cfg.i18n || {};

	function t(key, fallback) {
		var value = i18n[key];
		return value == null || value === "" ? fallback : value;
	}

	document.addEventListener("click", function (event) {
		var origin = event.target && event.target.nodeType === 1 ? event.target : event.target && event.target.parentElement;
		var btn = origin && origin.closest ? origin.closest("[data-cs-open-tab]") : null;
		if (!btn) return;
		var tab = btn.getAttribute("data-cs-open-tab");
		if (!tab) return;
		var tabBtn = document.querySelector('#cookieshift-tabs [data-tab="' + tab + '"]');
		if (tabBtn) tabBtn.click();
	});

	(function () {
		var connected = !!cfg.isConnected;
		if (connected) return;
		var tries = 0;
		var maxTries = 48; // ~4 minutes.
		var timer = window.setInterval(function () {
			tries += 1;
			var nonce = cfg.adminNonce;
			var url = cfg.ajaxUrl;
			var body = new URLSearchParams();
			body.set("action", "cookieshift_connection_status");
			body.set("nonce", nonce);
			fetch(url, { method: "POST", credentials: "same-origin", cache: "no-store", body: body, headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" } })
				.then(function (res) { return res.ok ? res.json() : null; })
				.then(function (json) {
					if (json && json.success && json.data && json.data.connected) {
						window.clearInterval(timer);
						window.location.reload();
						return;
					}
					if (tries >= maxTries) window.clearInterval(timer);
				})
				.catch(function () {
					if (tries >= maxTries) window.clearInterval(timer);
				});
		}, 5000);
	})();
	if (cfg.isConnected) {
	(function () {
		var syncBtn = document.getElementById("cookieshift-module-sync");
		var lastSyncEl = document.getElementById("cookieshift-last-sync");
		if (!syncBtn) return;
		syncBtn.addEventListener("click", function () {
			syncBtn.disabled = true;
			var nonce = cfg.adminNonce;
			var url = cfg.ajaxUrl;
			var body = new URLSearchParams();
			body.set("action", "cookieshift_module_sync");
			body.set("nonce", nonce);
			fetch(url, { method: "POST", credentials: "same-origin", cache: "no-store", body: body, headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" } })
				.then(function (res) { return res.json(); })
				.then(function (json) {
					if (json && json.success && lastSyncEl) {
						var at = json.data && json.data.lastSyncAt ? String(json.data.lastSyncAt) : "";
						lastSyncEl.textContent = at ? new Date(at).toLocaleString() : "—";
					}
				})
				.finally(function () { syncBtn.disabled = false; });
		});
	})();
	(function () {
		var notice = document.getElementById("cookieshift-success-notice");
		var dismissBtn = document.getElementById("cookieshift-dismiss-notice");
		var noticeKey = notice ? notice.getAttribute("data-notice-key") : "";
		if (notice && noticeKey) {
			try {
				if (window.localStorage.getItem(noticeKey) === "1") {
					notice.classList.add("is-dismissed");
				}
			} catch (e) {}
			if (dismissBtn) {
				dismissBtn.addEventListener("click", function () {
					notice.classList.add("is-dismissed");
					try { window.localStorage.setItem(noticeKey, "1"); } catch (e) {}
				});
			}
		}
	})();
	}
	if (cfg.isConnected) {
	(function () {
		var panel = document.getElementById("cookieshift-analytics-panel");
		if (!panel) return;
		var pill = document.getElementById("cookieshift-sync-pill");
		var btn = document.getElementById("cookieshift-refresh-analytics");
		var trendBody = document.getElementById("cookieshift-trend-body");
		var trendChart = document.getElementById("cookieshift-trend-chart");
		var donutChart = document.getElementById("cookieshift-breakdown-chart");
		var donutTotal = panel.querySelector("[data-donut-total]");
		var scanRing = panel.querySelector("[data-scan-ring-progress]");
		var siteIdEl = document.getElementById("cookieshift-site-id");
		var copyBtn = document.getElementById("cookieshift-copy-site-id");
		var searchInput = document.getElementById("cookieshift-ledger-search");
		var downloadBtn = document.getElementById("cookieshift-download-ledger");
		var statusEl = document.getElementById("cookieshift-analytics-status");
		var errorEl = document.getElementById("cookieshift-analytics-error");
		var retryBtn = document.getElementById("cookieshift-analytics-retry");
		var restUrl = cfg.restUrl;
		var nonce = cfg.restNonce;
		var busy = false;

		function escapeHtml(value) {
			return String(value == null ? "" : value)
				.replace(/&/g, "&amp;")
				.replace(/</g, "&lt;")
				.replace(/>/g, "&gt;")
				.replace(/"/g, "&quot;")
				.replace(/'/g, "&#39;");
		}

		function fmtIso(iso) {
			if (!iso) return "—";
			var d = new Date(iso);
			if (isNaN(d.getTime())) return String(iso);
			return d.toLocaleString();
		}

		function setMetric(name, text) {
			var el = panel.querySelector('[data-metric="' + name + '"]');
			if (el) el.textContent = text;
		}

		function setTrend(name, value) {
			var el = panel.querySelector('[data-metric="' + name + '"]');
			if (!el) return;
			if (value === null || value === undefined || value === "") {
				el.hidden = true;
				el.textContent = "";
				el.classList.remove("is-up", "is-down");
				return;
			}
			var raw = typeof value === "number" ? value : parseFloat(String(value).replace(/[^0-9.\-]/g, ""));
			var text = String(value).trim();
			if (!isNaN(raw) && text !== "") {
				var abs = Math.abs(raw);
				var formatted = Math.round(abs * 10) % 10 === 0 ? String(Math.round(abs)) : abs.toFixed(1);
				text = (raw < 0 ? "↓ " : "↑ ") + formatted + "%";
				el.classList.toggle("is-down", raw < 0);
				el.classList.toggle("is-up", raw >= 0);
			} else {
				if (text.indexOf("%") === -1) text += "%";
				el.classList.toggle("is-down", text.indexOf("-") !== -1);
				el.classList.toggle("is-up", text.indexOf("-") === -1);
			}
			el.hidden = false;
			el.textContent = text;
		}

		function readNumber(value) {
			var cleaned = String(value == null ? "" : value).replace(/[^0-9.\-]/g, "");
			var num = parseFloat(cleaned);
			return isNaN(num) ? 0 : num;
		}

		function readMetricNumber(name) {
			var el = panel.querySelector('[data-metric="' + name + '"]');
			return el ? readNumber(el.textContent) : 0;
		}

		function buildRate(total, accepted) {
			if (!total) return "—";
			return Math.round((accepted / total) * 100) + "% " + t("rate", "Rate");
		}

		function buildTrendRow(row) {
			var total = Number(row.total || 0);
			var accepted = Number(row.accepted || 0);
			var rejected = Number(row.rejected || 0);
			var customized = Number(row.customized || 0);
			return "<tr>" +
				"<td>" + escapeHtml(row.date || "") + "</td>" +
				"<td>" + escapeHtml(total) + "</td>" +
				'<td class="cs-cell--accepted">' + escapeHtml(accepted) + "</td>" +
				'<td class="cs-cell--rejected">' + escapeHtml(rejected) + "</td>" +
				'<td class="cs-cell--customized">' + escapeHtml(customized) + "</td>" +
				'<td><span class="cs-rate-pill">' + escapeHtml(buildRate(total, accepted)) + "</span></td>" +
				"</tr>";
		}

		function renderTrendChart(rows) {
			if (!trendChart) return;
			if (!rows || !rows.length) {
				trendChart.innerHTML = '<div class="cs-chart-empty">' + escapeHtml(t("noConsentEvents", "No consent events yet. Accept or reject cookies on your public site to populate analytics.")) + "</div>";
				return;
			}
			var maxTotal = rows.reduce(function (max, row) {
				return Math.max(max, Number(row.total || 0));
			}, 0) || 1;
			trendChart.innerHTML = rows.map(function (row) {
				var total = Number(row.total || 0);
				var height = total > 0 ? Math.max(12, Math.round((total / maxTotal) * 100)) : 0;
				return '<div class="cs-chart-bar">' +
					'<div class="cs-chart-bar__value">' + escapeHtml(total) + "</div>" +
					'<div class="cs-chart-bar__track"><span class="cs-chart-bar__fill" style="height:' + height + '%"></span></div>' +
					'<div class="cs-chart-bar__label">' + escapeHtml(row.date || "") + "</div>" +
					"</div>";
			}).join("");
		}

		function readTrendRowsFromDom() {
			if (!trendBody) return [];
			return Array.prototype.map.call(trendBody.querySelectorAll("tr"), function (row) {
				var cells = row.querySelectorAll("td");
				if (cells.length < 5) return null;
				return {
					date: cells[0].textContent.trim(),
					total: readNumber(cells[1].textContent),
					accepted: readNumber(cells[2].textContent),
					rejected: readNumber(cells[3].textContent),
					customized: readNumber(cells[4].textContent)
				};
			}).filter(Boolean);
		}

		function renderDonut() {
			if (!donutChart) return;
			var accepted = readMetricNumber("accepted");
			var rejected = readMetricNumber("rejected");
			var customized = readMetricNumber("customized");
			var total = accepted + rejected + customized;
			var radius = 42;
			var circumference = 2 * Math.PI * radius;
			var offset = 0;
			[
				{ key: "accepted", value: accepted },
				{ key: "rejected", value: rejected },
				{ key: "customized", value: customized }
			].forEach(function (segment) {
				var circle = donutChart.querySelector('[data-segment="' + segment.key + '"]');
				if (!circle) return;
				if (!total || !segment.value) {
					circle.setAttribute("stroke-dasharray", "0 " + circumference);
					circle.setAttribute("stroke-dashoffset", "0");
					return;
				}
				var length = circumference * (segment.value / total);
				circle.setAttribute("stroke-dasharray", length + " " + Math.max(circumference - length, 0));
				circle.setAttribute("stroke-dashoffset", String(-offset));
				offset += length;
			});
			if (donutTotal) donutTotal.textContent = String(total);
			["accepted", "rejected", "customized"].forEach(function (key) {
				var value = key === "accepted" ? accepted : key === "rejected" ? rejected : customized;
				var legend = panel.querySelector('[data-legend="' + key + '"] .cs-donut-legend__value');
				if (!legend) return;
				var pct = total ? Math.round((value / total) * 100) : 0;
				legend.textContent = value + " (" + pct + "%)";
			});
		}

		function renderScanRing() {
			if (!scanRing) return;
			var rawScore = panel.querySelector('[data-metric="scanScore"]');
			var score = rawScore ? Math.max(0, Math.min(100, readNumber(rawScore.textContent))) : 0;
			var radius = 46;
			var circumference = 2 * Math.PI * radius;
			var length = circumference * (score / 100);
			scanRing.setAttribute("stroke-dasharray", length + " " + Math.max(circumference - length, 0));
			scanRing.setAttribute("stroke-dashoffset", "0");
		}

		function applySearchFilter() {
			if (!trendBody || !searchInput) return;
			var query = searchInput.value.trim().toLowerCase();
			Array.prototype.forEach.call(trendBody.querySelectorAll("tr"), function (row) {
				var text = row.textContent.toLowerCase();
				row.style.display = !query || text.indexOf(query) !== -1 ? "" : "none";
			});
		}

		function downloadLedger() {
			if (!trendBody) return;
			var rows = Array.prototype.filter.call(trendBody.querySelectorAll("tr"), function (row) {
				return row.querySelectorAll("td").length === 6 && row.style.display !== "none";
			});
			if (!rows.length) return;
			var csv = [
				["Date", "Total Submissions", "Explicit Accepted", "Explicit Rejected", "Custom Choices", "Weighted Conversion Index"].join(",")
			];
			rows.forEach(function (row) {
				var values = Array.prototype.map.call(row.querySelectorAll("td"), function (cell) {
					return '"' + cell.textContent.trim().replace(/"/g, '""') + '"';
				});
				csv.push(values.join(","));
			});
			var blob = new Blob([csv.join("\n")], { type: "text/csv;charset=utf-8;" });
			var url = URL.createObjectURL(blob);
			var anchor = document.createElement("a");
			anchor.href = url;
			anchor.download = "cookieshift-consent-ledger.csv";
			document.body.appendChild(anchor);
			anchor.click();
			document.body.removeChild(anchor);
			URL.revokeObjectURL(url);
		}

		function renderTrends(rows) {
			if (!trendBody) return;
			if (!rows || !rows.length) {
				trendBody.innerHTML = '<tr><td colspan="6">' + escapeHtml(t("noConsentEvents", "No consent events yet. Accept or reject cookies on your public site to populate analytics.")) + "</td></tr>";
				renderTrendChart([]);
				return;
			}
			trendBody.innerHTML = rows.map(buildTrendRow).join("");
			renderTrendChart(rows);
			applySearchFilter();
		}

		function todayCounts(data) {
			var trends = data && Array.isArray(data.trends) ? data.trends : [];
			var local = cfg.today || "";
			var utc = cfg.todayUtc || "";
			var row = null;
			var utcRow = null;
			trends.forEach(function (item) {
				if (!item || !item.date) return;
				if (local && item.date === local) row = item;
				else if (utc && item.date === utc) utcRow = item;
			});
			row = row || utcRow;
			if (!row) {
				return { accepted: 0, rejected: 0, customized: 0, total: 0, rate: 0 };
			}
			var accepted = Number(row.accepted || 0);
			var rejected = Number(row.rejected || 0);
			var customized = Number(row.customized || 0);
			var total = row.total != null ? Number(row.total) : accepted + rejected + customized;
			return {
				accepted: accepted,
				rejected: rejected,
				customized: customized,
				total: total,
				rate: total > 0 ? Math.round((accepted / total) * 100) : 0
			};
		}

		function showLoadError() {
			if (statusEl) statusEl.hidden = true;
			if (errorEl) errorEl.hidden = false;
			if (pill) {
				pill.textContent = t("syncError", "Sync error");
				pill.classList.add("is-error");
				pill.classList.remove("is-syncing");
			}
		}

		function hideLoadError() {
			if (statusEl) statusEl.hidden = true;
			if (errorEl) errorEl.hidden = true;
		}

		function applyPayload(data) {
			if (!data || !data.success || data.error) return;
			var today = todayCounts(data);
			setMetric("accepted", String(today.accepted));
			setMetric("rejected", String(today.rejected));
			setMetric("customized", String(today.customized));
			setMetric("consentRate", String(today.rate) + "%");
			setTrend("acceptedTrend", data.acceptedTrend);
			setTrend("rejectedTrend", data.rejectedTrend);
			setTrend("customTrend", data.customTrend);
			setTrend("rateTrend", data.rateTrend);
			setMetric("lastConsentAt", fmtIso(data.lastConsentAt));
			var scan = data.scan || {};
			setMetric("lastScanAt", fmtIso(scan.lastScanAt));
			setMetric("scanStatus", scan.status || "—");
			if (scan.score !== undefined && scan.score !== null) {
				setMetric("scanScore", String(Math.round(scan.score)));
			} else if (scan.complianceScore !== undefined && scan.complianceScore !== null) {
				setMetric("scanScore", String(Math.round(scan.complianceScore)));
			}
			var visitors = data.visitors && data.visitors.uniqueLast30Days != null ? data.visitors.uniqueLast30Days : 0;
			setMetric("visitors", String(visitors));
			var cookieEl = document.querySelector('[data-metric="cookieCount"]');
			if (cookieEl && scan.cookiesDetected != null) {
				cookieEl.textContent = String(scan.cookiesDetected) + " " + t("detected", "detected");
			}
			var updated = document.querySelector('[data-metric="lastUpdated"]');
			if (updated) {
				updated.textContent = t("updated", "Updated:") + " " + fmtIso(data.lastUpdated);
			}
			renderTrends(data.trends || []);
			renderDonut();
			renderScanRing();
			hideLoadError();
			if (pill) {
				pill.textContent = t("liveSync", "Live sync");
				pill.classList.remove("is-syncing", "is-error");
			}
		}

		function refreshAnalytics() {
			if (busy || !restUrl) return;
			busy = true;
			if (pill) {
				pill.textContent = t("syncing", "Syncing…");
				pill.classList.add("is-syncing");
				pill.classList.remove("is-error");
			}
			var controller = typeof AbortController !== "undefined" ? new AbortController() : null;
			var timer = window.setTimeout(function () {
				if (controller) controller.abort();
			}, 8000);
			var request = {
				credentials: "same-origin",
				cache: "no-store",
				headers: { "X-WP-Nonce": nonce, Accept: "application/json" }
			};
			if (controller) request.signal = controller.signal;
			fetch(restUrl, request)
				.then(function (res) { return res.json().then(function (json) { return { ok: res.ok, json: json }; }); })
				.then(function (out) {
					if (out.ok && out.json && out.json.success && !out.json.error) {
						applyPayload(out.json);
						return;
					}
					showLoadError();
				})
				.catch(function () {
					showLoadError();
				})
				.finally(function () {
					window.clearTimeout(timer);
					busy = false;
				});
		}

		if (copyBtn && siteIdEl && navigator.clipboard) {
			copyBtn.addEventListener("click", function () {
				navigator.clipboard.writeText(siteIdEl.textContent.trim()).then(function () {
					copyBtn.classList.add("is-copied");
					window.setTimeout(function () {
						copyBtn.classList.remove("is-copied");
					}, 1600);
				}).catch(function () {});
			});
		}
		if (searchInput) searchInput.addEventListener("input", applySearchFilter);
		if (downloadBtn) downloadBtn.addEventListener("click", downloadLedger);
		if (btn) btn.addEventListener("click", refreshAnalytics);
		if (retryBtn) retryBtn.addEventListener("click", refreshAnalytics);
		if (cfg.hasAnalytics) {
			renderTrendChart(readTrendRowsFromDom());
			renderDonut();
			renderScanRing();
		}
		applySearchFilter();
		refreshAnalytics();
		window.setInterval(refreshAnalytics, 60000);
	})();
	}
})();
