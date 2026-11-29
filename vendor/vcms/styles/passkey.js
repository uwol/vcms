/*
 * Passkeys: login via autofill and adding a passkey to the own account.
 *
 * Login: on a page with the element data-passkey-autofill, which names the include, the browser
 * offers the passkeys of the site in the input with autocomplete="username webauthn" and logs in
 * as soon as one is chosen. The element shows a rejected login.
 *
 * Adding: a button with data-passkey="register" and the include in data-passkey-url starts the
 * ceremony; data-passkey-name holds the id of the input with the name of the passkey. The
 * surrounding element with data-passkey-container is revealed only in browsers that support
 * passkeys; it holds the element data-passkey-error for messages.
 *
 * The include returns the options with base64url-encoded binary values, the browser asks the
 * authenticator, and the response goes back to the include, which answers with a redirect or an
 * error.
 */
(function() {
	"use strict";

	function decode(value) {
		var base64 = value.replace(/-/g, "+").replace(/_/g, "/");

		while (base64.length % 4) {
			base64 += "=";
		}

		var binary = atob(base64);
		var bytes = new Uint8Array(binary.length);

		for (var i = 0; i < binary.length; i++) {
			bytes[i] = binary.charCodeAt(i);
		}

		return bytes.buffer;
	}

	function encode(buffer) {
		var bytes = new Uint8Array(buffer);
		var binary = "";

		for (var i = 0; i < bytes.length; i++) {
			binary += String.fromCharCode(bytes[i]);
		}

		return btoa(binary).replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/, "");
	}

	function post(url, data) {
		return fetch(url, {
			method: "POST",
			credentials: "same-origin",
			headers: {Accept: "application/json"},
			body: new URLSearchParams(data)
		}).then(function(response) {
			return response.json();
		}).then(function(result) {
			if (result.error) {
				throw new Error(result.error);
			}

			return result;
		});
	}

	function getMessage(error) {
		if (error && error.name === "NotAllowedError") {
			return "Der Vorgang wurde abgebrochen oder ist abgelaufen.";
		}

		if (error && error.name === "InvalidStateError") {
			return "Auf diesem Gerät ist bereits ein Passkey für Dein Konto angelegt.";
		}

		if (error && error.name === "SecurityError") {
			return "Passkeys sind nur über die Adresse der Seite und mit HTTPS möglich.";
		}

		return error && error.message ? error.message : "Der Vorgang ist fehlgeschlagen.";
	}

	/*
	 * The extra options of navigator.credentials.get(), e.g. mediation "conditional" for the
	 * autofill
	 */
	function login(url, extra) {
		return post(url, {action: "options"}).then(function(options) {
			var request = Object.assign({publicKey: options.publicKey}, extra || {});
			request.publicKey.challenge = decode(request.publicKey.challenge);

			(request.publicKey.allowCredentials || []).forEach(function(credential) {
				credential.id = decode(credential.id);
			});

			return navigator.credentials.get(request);
		}).then(function(credential) {
			var response = credential.response;

			return post(url, {
				action: "verify",
				id: encode(credential.rawId),
				clientDataJSON: encode(response.clientDataJSON),
				authenticatorData: encode(response.authenticatorData),
				signature: encode(response.signature),
				userHandle: response.userHandle ? encode(response.userHandle) : ""
			});
		});
	}

	function register(url, name) {
		return post(url, {action: "options"}).then(function(options) {
			var publicKey = options.publicKey;
			publicKey.challenge = decode(publicKey.challenge);
			publicKey.user.id = decode(publicKey.user.id);

			(publicKey.excludeCredentials || []).forEach(function(credential) {
				credential.id = decode(credential.id);
			});

			return navigator.credentials.create({publicKey: publicKey});
		}).then(function(credential) {
			return post(url, {
				action: "verify",
				clientDataJSON: encode(credential.response.clientDataJSON),
				attestationObject: encode(credential.response.attestationObject),
				name: name
			});
		});
	}

	function showError(errorBox, error) {
		if (errorBox) {
			errorBox.textContent = getMessage(error);
			errorBox.classList.remove("hidden");
		}
	}

	function startAutofill(element) {
		var url = element.getAttribute("data-passkey-autofill");

		if (!window.PublicKeyCredential || !navigator.credentials
				|| typeof PublicKeyCredential.isConditionalMediationAvailable !== "function"
				|| !document.querySelector('input[autocomplete~="webauthn"]')) {
			return;
		}

		PublicKeyCredential.isConditionalMediationAvailable().then(function(available) {
			if (!available) {
				return;
			}

			return login(url, {mediation: "conditional"}).then(function(result) {
				window.location.href = result.redirect;
			});
		}).catch(function(error) {
			// Errors of the browser stay silent, e.g. a browser that ends the autofill; only a
			// rejected login is shown
			if (!(error instanceof DOMException)) {
				showError(element, error);
			}
		});
	}

	function configure(button) {
		var container = button.closest("[data-passkey-container]");
		var errorBox = container ? container.querySelector("[data-passkey-error]") : null;
		var nameInput = document.getElementById(button.getAttribute("data-passkey-name") || "");

		if (!container || !window.PublicKeyCredential || !navigator.credentials) {
			return;
		}

		container.classList.remove("hidden");

		button.addEventListener("click", function() {
			button.disabled = true;

			if (errorBox) {
				errorBox.classList.add("hidden");
			}

			register(button.getAttribute("data-passkey-url"), nameInput ? nameInput.value : "").then(function(result) {
				window.location.href = result.redirect;
			}).catch(function(error) {
				button.disabled = false;
				showError(errorBox, error);
			});
		});
	}

	document.addEventListener("DOMContentLoaded", function() {
		document.querySelectorAll('[data-passkey="register"]').forEach(configure);
		document.querySelectorAll("[data-passkey-autofill]").forEach(startAutofill);
	});
})();
