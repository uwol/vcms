/*
 * Creates the dialog of the gallery on first use with DOM methods instead of parsed HTML, so that
 * it works under a Content Security Policy that requires Trusted Types, and pages without a
 * gallery load nothing for it.
 */
function createGalleryElement(tag, attributes, children){
	var element = document.createElement(tag);

	Object.keys(attributes).forEach(function(name) {
		element.setAttribute(name, attributes[name]);
	});

	(children || []).forEach(function(child) {
		element.appendChild(typeof child === "string" ? document.createTextNode(child) : child);
	});

	return element;
}

function createCarouselControl(direction, label){
	return createGalleryElement("button", {"class": "ui-carousel-control-" + direction, type: "button", "data-carousel-slide": direction}, [
		createGalleryElement("span", {"class": "ui-carousel-control-" + direction + "-icon", "aria-hidden": "true"}),
		createGalleryElement("span", {"class": "sr-only"}, [label])
	]);
}

function getGalleryModal(){
	var modal = document.getElementById("gallery-modal");

	if (modal) {
		return modal;
	}

	modal = createGalleryElement("dialog", {"class": "ui-modal ui-modal-lg", id: "gallery-modal", "aria-label": "Galerie"}, [
		createGalleryElement("div", {"class": "ui-modal-content"}, [
			createGalleryElement("div", {"class": "ui-modal-body"}, [
				createGalleryElement("div", {id: "modal-carousel", "class": "ui-carousel"}, [
					createGalleryElement("div", {"class": "ui-carousel-inner"}),
					createCarouselControl("prev", "Vorheriges Bild"),
					createCarouselControl("next", "Nächstes Bild")
				])
			]),
			createGalleryElement("div", {"class": "ui-modal-footer"}, [
				createGalleryElement("form", {method: "dialog"}, [
					createGalleryElement("button", {type: "submit", "class": "ui-btn ui-btn-outline-secondary"}, ["Schließen"])
				])
			])
		])
	]);

	modal.addEventListener("click", function(event) {
		var element = event.target instanceof Element ? event.target : null;
		var control = element ? element.closest("[data-carousel-slide]") : null;

		if (control) {
			slideCarousel(control.getAttribute("data-carousel-slide") === "next" ? 1 : -1);
		} else if (event.target === modal) {
			// A click on the backdrop closes the dialog.
			modal.close();
		}
	});

	modal.addEventListener("keydown", function(event) {
		if (event.key === "ArrowLeft") {
			slideCarousel(-1);
		} else if (event.key === "ArrowRight") {
			slideCarousel(1);
		}
	});

	(document.getElementById("content") || document.body).appendChild(modal);
	return modal;
}

function configureGalleryModal(){
	// The click is delegated, so that galleries rendered after this script ran are covered too.
	document.addEventListener("click", function(event) {
		var element = event.target instanceof Element ? event.target : null;
		var clickedAnchor = element ? element.closest(".gallery .ui-card-img .img-frame a") : null;

		if (!clickedAnchor) {
			return;
		}

		event.preventDefault();
		showGalleryModal(clickedAnchor);
	});
}

function showGalleryModal(clickedAnchor){
	var modal = getGalleryModal();
	var carouselInner = modal.querySelector(".ui-carousel-inner");

	if (!carouselInner) {
		return;
	}

	carouselInner.replaceChildren();

	document.querySelectorAll(".gallery .ui-card-img .img-frame a").forEach(function(anchor) {
		var itemDiv = createCarouselItem(carouselInner, anchor);

		if (anchor === clickedAnchor) {
			itemDiv.classList.add("active");
		}
	});

	modal.showModal();
}

function slideCarousel(direction){
	var items = Array.prototype.slice.call(document.querySelectorAll("#gallery-modal .ui-carousel-item"));
	var current = items.findIndex(function(item) {
		return item.classList.contains("active");
	});

	if (items.length === 0) {
		return;
	}

	// The carousel wraps around at both ends.
	var next = (current + direction + items.length) % items.length;

	items.forEach(function(item, index) {
		item.classList.toggle("active", index === next);
	});
}

function createCarouselItem(carouselInner, anchor){
	var imageHref = anchor.getAttribute("href");

	var itemDiv = document.createElement("div");
	itemDiv.classList.add("ui-carousel-item");
	carouselInner.appendChild(itemDiv);

	var img = document.createElement("img");
	img.setAttribute("src", imageHref);
	img.classList.add("block", "mx-auto", "max-w-full", "h-auto");
	itemDiv.appendChild(img);

	return itemDiv;
}


// --------------------


function initializeGallery(){
	configureGalleryModal();
}


if (document.readyState === "loading") {
	document.addEventListener("DOMContentLoaded", initializeGallery);
} else {
	initializeGallery();
}
