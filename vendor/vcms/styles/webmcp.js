/*
 * Registers the WebMCP tools of the modules with the model context of the browser or of an agent
 * extension. A tool is an include of api.php: requested with the parameter definition it returns
 * name, description and input schema, otherwise it runs with the arguments of the agent as GET
 * parameters and returns its result as JSON. Browsers without a model context request nothing.
 */
(function() {
	"use strict";

	function getModelContext() {
		var candidates = [navigator.modelContext, document.modelContext];

		for (var i = 0; i < candidates.length; i++) {
			if (candidates[i] && typeof candidates[i].registerTool === "function") {
				return candidates[i];
			}
		}

		return null;
	}

	function requestInclude(query, signal) {
		return fetch("api.php?" + query.toString(), {
			credentials: "same-origin",
			headers: {Accept: "application/json"},
			signal: signal
		}).then(function(response) {
			if (!response.ok) {
				throw new Error("HTTP " + response.status);
			}

			return response.json();
		});
	}

	function runTool(iid, input, signal) {
		var query = new URLSearchParams({iid: iid});

		// Scalar arguments only; iid and definition select the include and its mode
		Object.keys(input || {}).forEach(function(key) {
			var value = input[key];

			if (value !== undefined && value !== null && typeof value !== "object" && key !== "iid" && key !== "definition") {
				query.set(key, String(value));
			}
		});

		return requestInclude(query, signal).then(function(result) {
			return {
				content: [{type: "text", text: JSON.stringify(result)}],
				structuredContent: result,
				isError: Boolean(result && result.error)
			};
		}, function(error) {
			if (signal && signal.aborted) {
				throw error;
			}

			return {
				content: [{type: "text", text: "Das Werkzeug ist nicht erreichbar: " + error.message}],
				isError: true
			};
		});
	}

	function registerTool(context, iid) {
		requestInclude(new URLSearchParams({iid: iid, definition: "1"})).then(function(definition) {
			return context.registerTool({
				name: definition.name,
				title: definition.title,
				description: definition.description,
				inputSchema: definition.inputSchema,
				annotations: definition.annotations,
				execute: function(input, client) {
					return runTool(iid, input, client && client.signal ? client.signal : undefined);
				}
			});
		}).catch(function(error) {
			console.warn("WebMCP: the tool " + iid + " could not be registered.", error);
		});
	}

	var context = getModelContext();
	var element = document.getElementById("webmcp-tools");

	if (context && element) {
		JSON.parse(element.textContent || "[]").forEach(function(iid) {
			registerTool(context, iid);
		});
	}
})();
