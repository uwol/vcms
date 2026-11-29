/*
 * Login with a passkey and adding a passkey to the own account. A button with the attribute
 * data-passkey="login" or data-passkey="register" and the include in data-passkey-url starts the
 * ceremony: the include returns the options with base64url-encoded binary values, the browser
 * asks the authenticator, and the response goes back to the include, which answers with a
 * redirect or an error. The surrounding element with data-passkey-container is revealed only in
 * browsers that support passkeys; it holds the element data-passkey-error for messages. For
 * register, data-passkey-name holds the id of the input with the name of the passkey.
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

	function login(url) {
		return post(url, {action: "options"}).then(function(options) {
			var publicKey = options.publicKey;
			publicKey.challenge = decode(publicKey.challenge);

			(publicKey.allowCredentials || []).forEach(function(credential) {
				credential.id = decode(credential.id);
			});

			return navigator.credentials.get({publicKey: publicKey});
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

	function configure(button) {
		var container = button.closest("[data-passkey-container]");
		var errorBox = container ? container.querySelector("[data-passkey-error]") : null;
		var nameInput = document.getElementById(button.getAttribute("data-passkey-name") || "");

		if (!container || !window.PublicKeyCredential || !navigator.credentials) {
			return;
		}

		container.classList.remove("hidden");

		button.addEventListener("click", function() {
			var url = button.getAttribute("data-passkey-url");
			var ceremony = button.getAttribute("data-passkey") === "register"
				? register(url, nameInput ? nameInput.value : "")
				: login(url);

			button.disabled = true;

			if (errorBox) {
				errorBox.classList.add("hidden");
			}

			ceremony.then(function(result) {
				window.location.href = result.redirect;
			}).catch(function(error) {
				button.disabled = false;

				if (errorBox) {
					errorBox.textContent = getMessage(error);
					errorBox.classList.remove("hidden");
				}
			});
		});
	}

	document.addEventListener("DOMContentLoaded", function() {
		document.querySelectorAll("[data-passkey]").forEach(configure);
	});
})();
