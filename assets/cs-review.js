(function () {
	"use strict";
	var cfg = window.cookieshiftReview || {};
	var root = document.getElementById("cs-review");

	function send(choice) {
		if (!cfg.ajaxUrl) return;
		var body = new window.FormData();
		body.append("action", "cookieshift_review_prompt");
		body.append("nonce", cfg.nonce || "");
		body.append("choice", choice);
		window.fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: body }).catch(function () {});
	}
	function hide() {
		if (root) root.hidden = true;
	}
	document.addEventListener("click", function (event) {
		var btn = event.target && event.target.closest ? event.target.closest("[data-cs-review]") : null;
		if (!btn) return;
		var choice = btn.getAttribute("data-cs-review");
		if (choice === "rate") send("rate");
		if (choice === "dismiss") {
			event.preventDefault();
			send("dismiss");
			hide();
		}
		if (choice === "rate") hide();
	});
})();
