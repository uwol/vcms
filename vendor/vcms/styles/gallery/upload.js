/*
 * Upload of gallery pictures: the file input #fileupload names the include in data-upload-url.
 * Every selected file is sent in a request of its own, which keeps a large selection below
 * post_max_size, while the progress bar #progress reports the progress of the whole selection.
 * Uploaded and rejected files are listed in #files-success and #files-danger.
 */
(function() {
	"use strict";

	function initializeUpload() {
		var input = document.getElementById("fileupload");
		var progressBar = document.querySelector("#progress .ui-progress-bar");

		if (!input) {
			return;
		}

		var url = input.getAttribute("data-upload-url");

		input.addEventListener("change", function() {
			var files = Array.prototype.slice.call(input.files || []);

			if (files.length === 0) {
				return;
			}

			var totalBytes = 0;
			var completedBytes = 0;

			files.forEach(function(file) {
				totalBytes += file.size;
			});

			function showProgress(currentBytes) {
				if (progressBar && totalBytes > 0) {
					progressBar.style.width = Math.round((completedBytes + currentBytes) / totalBytes * 100) + "%";
				}
			}

			function reportFile(file) {
				var failed = typeof file.error !== "undefined";
				var box = document.getElementById(failed ? "files-danger" : "files-success");

				if (!box) {
					return;
				}

				var paragraph = document.createElement("p");
				paragraph.textContent = failed ? file.name + ": " + file.error : file.name;

				box.appendChild(paragraph);
				box.classList.remove("hidden");
			}

			function uploadFile(index) {
				if (index >= files.length) {
					input.value = "";
					return;
				}

				var formData = new FormData();
				formData.append("files[]", files[index]);

				var xhr = new XMLHttpRequest();
				xhr.open("POST", url);
				xhr.responseType = "json";

				xhr.upload.addEventListener("progress", function(event) {
					if (event.lengthComputable) {
						showProgress(event.loaded);
					}
				});

				xhr.addEventListener("loadend", function() {
					var response = xhr.response;

					if (response && Array.isArray(response.files) && response.files.length > 0) {
						response.files.forEach(reportFile);
					} else {
						reportFile({name: files[index].name, error: "Der Upload ist fehlgeschlagen."});
					}

					completedBytes += files[index].size;
					showProgress(0);
					uploadFile(index + 1);
				});

				xhr.send(formData);
			}

			uploadFile(0);
		});
	}

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", initializeUpload);
	} else {
		initializeUpload();
	}
})();
