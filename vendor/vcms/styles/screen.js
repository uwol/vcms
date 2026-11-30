function animateLasteInsertId(){
	document.querySelectorAll(".last-insert-id").forEach(function(element) {
		// The element is hidden by CSS, so it is revealed first and its target height is
		// measured afterwards, which parameterizes the slide down animation.
		element.classList.add("slide-down");
		element.style.setProperty("--slide-down-height", element.scrollHeight + "px");
	});
}

function configureScrolling(){
	document.addEventListener("click", function(event) {
		var element = event.target instanceof Element ? event.target : null;
		var anchor = element ? element.closest('a[href^="#"]') : null;

		if (!anchor || !anchor.hash) {
			return;
		}

		// getElementById is used instead of querySelector, because ids such as the numeric
		// record ids of the intranet are no valid CSS selectors.
		var target = document.getElementById(decodeURIComponent(anchor.hash.substring(1)));

		if (!target) {
			return;
		}

		event.preventDefault();
		target.scrollIntoView({behavior: "smooth"});
	});
}

function configureNavigation(){
	var navbar = document.querySelector(".ui-navbar");
	var content = document.getElementById("content");

	if (navbar && content) {
		content.style.paddingTop = navbar.offsetHeight + "px";
	}
}

function toggleNavbarState(){
	var navbar = document.querySelector("nav.ui-navbar");

	if (navbar) {
		var scrolled = window.scrollY > 75;
		var wasScrolled = navbar.classList.contains("affix");

		navbar.classList.toggle("affix", scrolled);
		navbar.classList.toggle("affix-top", !scrolled);

		// back at the top the navbar is taller again, so the content offset is recalculated
		if (wasScrolled && !scrolled) {
			configureNavigation();
		}
	}
}

function reveal(){
	var items = document.querySelectorAll(".reveal");

	if (!("IntersectionObserver" in window) || window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
		return;
	}

	var io = new IntersectionObserver(function(entries) {
		entries.forEach(function(entry) {
			if (entry.isIntersecting) {
				entry.target.classList.remove("reveal-pending");
				io.unobserve(entry.target);
			}
		});
	});

	// Elements in the viewport stay visible; hidden elements have an empty rect at the top. All
	// positions are read before the first class is set, so that the layout is computed only once.
	var below = Array.prototype.filter.call(items, function(item) {
		var rect = item.getBoundingClientRect();
		return rect.bottom <= 0 || rect.top >= window.innerHeight;
	});

	below.forEach(function(item) {
		item.classList.add("reveal-pending");
		io.observe(item);
	});
}


/*
* Collapse: a button with data-ui-toggle="collapse" shows and hides the elements selected by
* its data-ui-target. The height is animated from 0 to the content height and back.
*/
function toggleCollapse(button){
	var targets = document.querySelectorAll(button.getAttribute("data-ui-target"));
	var expand = button.getAttribute("aria-expanded") !== "true";

	button.setAttribute("aria-expanded", expand ? "true" : "false");

	targets.forEach(function(target) {
		if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
			target.classList.toggle("show", expand);
			return;
		}

		var startHeight = expand ? 0 : target.getBoundingClientRect().height;

		target.classList.add("show");
		var endHeight = expand ? target.scrollHeight : 0;

		target.classList.add("ui-collapsing");
		target.style.height = startHeight + "px";
		// Reading the height applies the start height before the transition starts.
		target.getBoundingClientRect();
		target.style.height = endHeight + "px";

		var finished = false;

		var finish = function() {
			if (finished) {
				return;
			}

			finished = true;
			target.classList.remove("ui-collapsing");
			target.classList.toggle("show", expand);
			target.style.height = "";
		};

		target.addEventListener("transitionend", function onEnd(event) {
			if (event.target === target) {
				target.removeEventListener("transitionend", onEnd);
				finish();
			}
		});

		// Fallback, in case no transitionend is fired, e.g. for an element without transition.
		setTimeout(finish, 400);
	});
}

/*
* Dropdown: a link with data-ui-toggle="dropdown" opens the next .ui-dropdown-menu. A click
* outside or Escape closes it again.
*/
function closeDropdowns(except){
	document.querySelectorAll('[data-ui-toggle="dropdown"].show').forEach(function(toggle) {
		if (toggle === except) {
			return;
		}

		toggle.classList.remove("show");
		toggle.setAttribute("aria-expanded", "false");

		var menu = toggle.parentElement.querySelector(".ui-dropdown-menu");

		if (menu) {
			menu.classList.remove("show");
		}
	});
}

function toggleDropdown(toggle){
	var menu = toggle.parentElement.querySelector(".ui-dropdown-menu");
	var open = !toggle.classList.contains("show");

	closeDropdowns(toggle);

	toggle.classList.toggle("show", open);
	toggle.setAttribute("aria-expanded", open ? "true" : "false");

	if (menu) {
		menu.classList.toggle("show", open);
	}
}

function configureToggles(){
	document.addEventListener("click", function(event) {
		var element = event.target instanceof Element ? event.target : null;
		var toggle = element ? element.closest("[data-ui-toggle]") : null;

		if (toggle && toggle.getAttribute("data-ui-toggle") === "collapse") {
			event.preventDefault();
			toggleCollapse(toggle);
		} else if (toggle && toggle.getAttribute("data-ui-toggle") === "dropdown") {
			event.preventDefault();
			toggleDropdown(toggle);
		} else {
			closeDropdowns(null);
		}
	});

	document.addEventListener("keydown", function(event) {
		if (event.key === "Escape") {
			var open = document.querySelector('[data-ui-toggle="dropdown"].show');

			closeDropdowns(null);

			if (open) {
				open.focus();
			}
		}
	});
}


/*
 * Instead of inline event handlers, which a strict Content Security Policy forbids:
 * data-confirm on a form or a button asks before submitting or clicking, data-submit-on-change on
 * an input or a select submits its form as soon as the value changes. The listeners are delegated,
 * so that they also apply to elements added later.
 */
function configureFormActions(){
	document.addEventListener("submit", function(event) {
		var form = event.target;

		if (form instanceof HTMLFormElement && form.hasAttribute("data-confirm")
				&& !window.confirm(form.getAttribute("data-confirm"))) {
			event.preventDefault();
		}
	});

	document.addEventListener("click", function(event) {
		var element = event.target instanceof Element ? event.target.closest("[data-confirm]") : null;

		if (element && !(element instanceof HTMLFormElement)
				&& !window.confirm(element.getAttribute("data-confirm"))) {
			event.preventDefault();
		}
	});

	document.addEventListener("change", function(event) {
		var element = event.target;

		if (element instanceof Element && element.hasAttribute("data-submit-on-change") && element.form) {
			element.form.submit();
		}
	});
}

/*
 * Share buttons (data-share-url, data-share-title): the share dialog of the browser or the
 * operating system where the Web Share API exists, otherwise the link is copied to the clipboard.
 * Buttons stay hidden in browsers with neither.
 */
function configureShareButtons(){
	var canShare = typeof navigator.share === "function";
	var canCopy = navigator.clipboard && typeof navigator.clipboard.writeText === "function";

	if (!canShare && !canCopy) {
		return;
	}

	document.querySelectorAll("[data-share-url]").forEach(function(button) {
		button.classList.remove("hidden");

		button.addEventListener("click", function() {
			var url = button.getAttribute("data-share-url");
			var title = button.getAttribute("data-share-title") || document.title;

			if (canShare) {
				// A cancelled dialog rejects the promise; there is nothing to report then
				navigator.share({title: title, url: url}).catch(function() {});
				return;
			}

			// The button shows the confirmation in place of its icon for two seconds
			navigator.clipboard.writeText(url).then(function() {
				var content = Array.prototype.slice.call(button.childNodes);
				button.textContent = "Link kopiert";

				window.setTimeout(function() {
					button.replaceChildren.apply(button, content);
				}, 2000);
			});
		});
	});
}

function adjustElementDimensions(){
	configureNavigation();
}


// --------------------


function initializeScreen(){
	animateLasteInsertId();
	configureFormActions();
	configureShareButtons();
	configureToggles();
	configureScrolling();
	reveal();

	adjustElementDimensions();

	var resizeDebounce;

	function scheduleAdjustElementDimensions() {
		clearTimeout(resizeDebounce);
		resizeDebounce = setTimeout(adjustElementDimensions, 20);
	}

	window.addEventListener("orientationchange", scheduleAdjustElementDimensions);
	window.addEventListener("resize", scheduleAdjustElementDimensions);

	window.addEventListener("scroll", toggleNavbarState, {passive: true});
	toggleNavbarState();
}


if (document.readyState === "loading") {
	document.addEventListener("DOMContentLoaded", initializeScreen);
} else {
	initializeScreen();
}
