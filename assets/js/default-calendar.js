import dayjs from 'dayjs';
import utc from 'dayjs/plugin/utc';
import timezone from 'dayjs/plugin/timezone';

dayjs.extend(utc);
dayjs.extend(timezone);

jQuery(function ($) {
	/**
	 * Initialize navigation / AJAX for a single default calendar.
	 *
	 * @param {Element|jQuery} calendarEl Calendar root element.
	 */
	function initDefaultCalendarNav(calendarEl) {
		var calendar = $(calendarEl);

		if (calendar.data('simcal-nav-initialized')) {
			return;
		}
		calendar.data('simcal-nav-initialized', true);

		var id = calendar.data('calendar-id'),
			offset = calendar.data('offset'),
			start = calendar.data('events-first'),
			end = calendar.data('calendar-end'),
			nav = retroNavRoot(calendar),
			buttons = nav.find('.simcal-nav-button'),
			spinner = calendar.find('.simcal-ajax-loader'),
			current = nav.find('.simcal-current'),
			currentTime = current.data('calendar-current'),
			currentMonth = current.find('span.simcal-current-month'),
			currentYear = current.find('span.simcal-current-year'),
			currentDate = dayjs(currentTime * 1000).tz(calendar.data('timezone')),
			date,
			action;

		var isRetroGrid = calendar.hasClass('simcal-default-calendar-grid-retro');
		var isRetroList = calendar.hasClass('simcal-default-calendar-list-retro');

		if (isRetroGrid || calendar.hasClass('simcal-default-calendar-grid')) {
			action = isRetroGrid ? 'simcal_default_calendar_draw_grid_retro' : 'simcal_default_calendar_draw_grid';
			// Always use the first of the month in grid.
			date = new Date(currentDate.year(), currentDate.month());
			toggleGridNavButtons(buttons, date.getTime() / 1000, start, end);
		} else if (isRetroList) {
			action = 'simcal_default_calendar_draw_list_retro';
			toggleListNavButtons(buttons, calendar, start, end, false, currentTime);
		} else {
			action = 'simcal_default_calendar_draw_list';
			toggleListNavButtons(buttons, calendar, start, end, false, currentTime);
			toggleListHeading(calendar);
		}

		// Navigate the calendar.
		buttons.on('click', function () {
			var direction = $(this).hasClass('simcal-next') ? 'next' : 'prev';

			if (action == 'simcal_default_calendar_draw_grid' || action == 'simcal_default_calendar_draw_grid_retro') {
				// Monthly grid calendars.

				var body = calendar.find('.simcal-month'),
					newDate,
					month,
					year;

				if ('prev' == direction) {
					// Beginning of the previous month.
					newDate = new Date(date.setMonth(date.getMonth() - 1, 1));
				} else {
					// Last day of next month.
					newDate = new Date(date.setMonth(date.getMonth() + 2, 1));
					newDate.setDate(0);
					newDate.setHours(23);
					newDate.setMinutes(59);
					newDate.setSeconds(59);
				}

				month = newDate.getMonth();
				year = newDate.getFullYear();

				$.ajax({
					url: simcal_default_calendar.ajax_url,
					type: 'POST',
					dataType: 'json',
					cache: false,
					data: {
						action: action,
						month: month + 1, // month count in PHP goes 1-12 vs 0-11 in JavaScript
						year: year,
						id: id,
					},
					beforeSend: function () {
						spinner.fadeIn();
						body.attr('aria-busy', 'true');
					},
					success: function (response) {
						currentMonth.text(simcal_default_calendar.months.full[month]);
						currentYear.text(year);
						current.attr('data-calendar-current', newDate.getTime() / 1000 + offset + 1);

						toggleGridNavButtons(buttons, newDate.getTime() / 1000, start, end);

						spinner.fadeToggle();

						date = newDate;

						body.replaceWith(response.data);
						body = calendar.find('.simcal-month');
						calendar.removeAttr('aria-busy');

						if (action == 'simcal_default_calendar_draw_grid') {
							calendarBubbles(calendar);
						} else if (action == 'simcal_default_calendar_draw_grid_retro') {
							calendar.removeData('simcalRetroMode');
							clearRetroTips(calendar);
							retroCalendarBubbles(calendar);
						}
					},
					complete: function () {
						spinner.fadeOut();
						calendar.removeAttr('aria-busy');
					},
					error: function (response) {
						calendar.removeAttr('aria-busy');
						console.log(response);
					},
				});
			} else {
				// List calendars.

				var list = calendar.find('.simcal-events-list-container'),
					prev = list.data('prev'),
					next = list.data('next'),
					timestamp = direction == 'prev' ? prev : next;

				$.ajax({
					url: simcal_default_calendar.ajax_url,
					type: 'POST',
					dataType: 'json',
					cache: false,
					data: {
						action: action,
						ts: timestamp,
						id: id,
					},
					beforeSend: function () {
						spinner.fadeIn();
						calendar.attr('aria-busy', 'true');
					},
					success: function (response) {
						list.replaceWith(response.data);
						list = calendar.find('.simcal-events-list-container');
						calendar.removeAttr('aria-busy');
						current.attr('data-calendar-current', timestamp);

						if (action == 'simcal_default_calendar_draw_list_retro') {
							var retroHeading = list.data('heading');
							if (retroHeading) {
								retroNavRoot(calendar).find('.simcal-retro-heading').text(retroHeading);
							}
						} else {
							toggleListHeading(calendar);
						}
						toggleListNavButtons(buttons, calendar, start, end, direction, timestamp);

						spinner.fadeToggle();
					},
					complete: function () {
						spinner.fadeOut();
						calendar.removeAttr('aria-busy');
					},
					error: function (response) {
						list.removeAttr('aria-busy');
						console.log(response);
					},
				});
			}
		});
	}

	/**
	 * Whether a calendar is a hidden sibling inside a responsive dual-view wrapper.
	 * Uses matchMedia so deferral does not depend on CSS having painted yet.
	 *
	 * @param {jQuery} calendar
	 * @return {boolean}
	 */
	function isDeferredResponsiveSibling(calendar) {
		if (!calendar.closest('.simcal-responsive-views').length) {
			return false;
		}
		var isMobile = window.matchMedia && window.matchMedia('(max-width: 768px)').matches;
		if (isMobile) {
			return (
				calendar.hasClass('simcal-default-calendar-grid') || calendar.hasClass('simcal-default-calendar-grid-retro')
			);
		}
		return calendar.hasClass('simcal-default-calendar-list') || calendar.hasClass('simcal-default-calendar-list-retro');
	}

	/**
	 * Whether a calendar sits in a Retro pane that is not the selected view.
	 *
	 * @param {jQuery} calendar
	 * @return {boolean}
	 */
	function isHiddenRetroPane(calendar) {
		var pane = calendar.closest('.simcal-retro-pane');
		if (!pane.length) {
			return false;
		}
		return pane[0].hasAttribute('hidden') || !pane.hasClass('is-active');
	}

	/**
	 * Initialize a calendar that was skipped while hidden.
	 *
	 * @param {jQuery} calendar
	 */
	function revealDeferredCalendar(calendar) {
		if (calendar.attr('data-simcal-deferred') !== '1') {
			return;
		}
		if (isDeferredResponsiveSibling(calendar) || isHiddenRetroPane(calendar)) {
			return;
		}
		calendar.removeAttr('data-simcal-deferred');
		initDefaultCalendarNav(calendar);
		if (calendar.hasClass('simcal-default-calendar-grid-retro')) {
			retroCalendarBubbles(calendar);
		} else if (calendar.hasClass('simcal-default-calendar-grid')) {
			calendarBubbles(calendar);
			calendar.off('change.simcalBubbles').on('change.simcalBubbles', function () {
				calendarBubbles(this);
			});
		} else if (calendar.hasClass('simcal-default-calendar-list-retro')) {
			var retroHeading = calendar.find('.simcal-events-list-container').data('heading');
			if (retroHeading) {
				retroNavRoot(calendar).find('.simcal-retro-heading').text(retroHeading);
			}
		} else {
			toggleListHeading(calendar);
		}
	}

	/**
	 * Init any deferred responsive siblings that are now visible.
	 */
	function initDeferredResponsiveViews() {
		$('.simcal-responsive-views .simcal-default-calendar[data-simcal-deferred="1"]').each(function (e, el) {
			revealDeferredCalendar($(el));
		});
	}

	/**
	 * Header that holds this calendar's prev/title/next controls.
	 *
	 * Retro prints one header for every pane. Other views keep the header inside
	 * the calendar.
	 *
	 * @param {jQuery} calendar
	 * @return {jQuery}
	 */
	function retroNavRoot(calendar) {
		var header = calendar.closest('.simcal-retro-views').find('.simcal-retro-header').first();
		if (header.length) {
			return header;
		}
		return calendar.find('.simcal-calendar-head');
	}

	/**
	 * Shared Retro switcher. It lives in the header, not as a sibling of the panes.
	 *
	 * @param {jQuery} wrap
	 * @return {jQuery}
	 */
	function retroSwitcher(wrap) {
		return wrap.find('.simcal-retro-switcher');
	}

	/**
	 * Remember which Retro pane this visitor last opened.
	 *
	 * The cookie lets the next page load print that pane. localStorage covers
	 * a browser that already chose a pane before the cookie existed.
	 *
	 * @param {string} calendarId
	 * @param {string} view
	 */
	function rememberRetroView(calendarId, view) {
		if (!calendarId || !view) {
			return;
		}
		try {
			window.localStorage.setItem('simcal-retro-view-' + calendarId, view);
		} catch (err) {}
		document.cookie =
			'simcal_retro_view_' + calendarId + '=' + encodeURIComponent(view) + ';path=/;max-age=31536000;SameSite=Lax';
	}

	/**
	 * Add a pane's stylesheets if this page did not print that view.
	 *
	 * @param {Array<{handle: string, href: string}>} styles
	 * @return {jQuery.Promise}
	 */
	function ensureRetroStyles(styles) {
		var pending = [];
		(styles || []).forEach(function (style) {
			if (!style || !style.href) {
				return;
			}
			var id = style.handle ? style.handle + '-css' : '';
			if (id && document.getElementById(id)) {
				return;
			}
			var bare = style.href.split('?')[0];
			var found = false;
			$('link[rel="stylesheet"]').each(function () {
				var href = this.href || '';
				if (href.split('?')[0] === bare) {
					found = true;
				}
			});
			if (found) {
				return;
			}
			var link = document.createElement('link');
			link.rel = 'stylesheet';
			link.href = style.href;
			if (id) {
				link.id = id;
			}
			document.head.appendChild(link);
			pending.push(link);
		});
		if (!pending.length) {
			return $.Deferred().resolve().promise();
		}
		return $.when.apply(
			$,
			pending.map(function (link) {
				return $.Deferred(function (defer) {
					link.onload = function () {
						defer.resolve();
					};
					link.onerror = function () {
						defer.resolve();
					};
				}).promise();
			})
		);
	}

	/**
	 * Hide a pane's loader.
	 *
	 * The loader sits inside the pane. Leaving that pane detaches it, so a
	 * fade started on the way out would still be visible when the pane returns.
	 *
	 * @param {jQuery} root
	 */
	function hideRetroLoader(root) {
		root.find('.simcal-ajax-loader').stop(true, false).hide().css('opacity', '');
	}

	/**
	 * Keep one Retro pane in the page and initialize it.
	 *
	 * @param {jQuery} wrap
	 * @param {jQuery} pane
	 * @param {string} view
	 */
	function showRetroPane(wrap, pane, view) {
		var cache = wrap.data('simcalRetroCache') || {};
		var current = wrap.find('.simcal-retro-pane.is-active');
		hideRetroLoader(pane);

		var shell = wrap.children('.simcal-default-calendar');

		if (!pane.parent().length) {
			if (current.length) {
				current.after(pane);
			} else if (shell.length) {
				shell.append(pane);
			} else {
				wrap.append(pane);
			}
		}

		var navSlot = wrap.find('.simcal-retro-toolbar-nav');
		if (current.length && current.attr('data-view') !== view && navSlot.length) {
			current.data('simcalRetroNav', navSlot.html());
		}
		var incomingNav = pane.data('simcalRetroNav');
		if (typeof incomingNav === 'string' && navSlot.length) {
			navSlot.html(incomingNav);
		}

		if (current.length && current.attr('data-view') !== view) {
			hideRetroLoader(current);
			current.removeClass('is-active');
			cache[current.attr('data-view')] = current.detach();
		}
		wrap.data('simcalRetroCache', cache);

		retroSwitcher(wrap).find('.simcal-retro-switch').attr('aria-selected', 'false').removeClass('is-active');
		retroSwitcher(wrap)
			.find('.simcal-retro-switch')
			.filter(function () {
				return $(this).attr('data-view') === view;
			})
			.attr('aria-selected', 'true')
			.addClass('is-active');
		pane.addClass('is-active').removeAttr('hidden');
		if (shell.length) {
			shell
				.removeClass('simcal-default-calendar-grid-retro simcal-default-calendar-list-retro')
				.addClass('simcal-default-calendar-' + view);
		}

		var calendars = shell.length ? shell : pane.find('.simcal-default-calendar');
		calendars.each(function () {
			var calendar = $(this);
			if (typeof incomingNav === 'string') {
				calendar.removeData('simcal-nav-initialized');
			}
			if (!calendar.data('simcal-nav-initialized')) {
				initDefaultCalendarNav(calendar);
			}
			if (calendar.hasClass('simcal-default-calendar-grid-retro') && !calendar.data('simcalRetroBubbles')) {
				retroCalendarBubbles(calendar);
				calendar.data('simcalRetroBubbles', 1);
			}
		});
	}

	/**
	 * Show one Retro pane. Fetch it when it was not part of this page.
	 *
	 * @param {jQuery} wrap
	 * @param {string} view
	 * @param {boolean} persist
	 */
	function activateRetroView(wrap, view, persist) {
		var button = retroSwitcher(wrap)
			.find('.simcal-retro-switch')
			.filter(function () {
				return $(this).attr('data-view') === view;
			});
		if (!button.length || button.hasClass('is-active') || wrap.data('simcalRetroLoading')) {
			return;
		}

		var calendarId = wrap.attr('data-calendar-id');
		if (persist) {
			rememberRetroView(calendarId, view);
		}

		var cache = wrap.data('simcalRetroCache') || {};
		var pane =
			cache[view] ||
			wrap.find('.simcal-retro-pane').filter(function () {
				return $(this).attr('data-view') === view;
			});
		if (pane && pane.length) {
			showRetroPane(wrap, pane, view);
			return;
		}

		wrap.data('simcalRetroLoading', 1);
		wrap.attr('aria-busy', 'true');
		wrap.find('.simcal-ajax-loader').first().fadeIn();

		function finishRetroLoad() {
			wrap.removeData('simcalRetroLoading');
			wrap.removeAttr('aria-busy');
			wrap.find('.simcal-ajax-loader').fadeOut();
		}

		$.ajax({
			url: simcal_default_calendar.ajax_url,
			type: 'POST',
			dataType: 'json',
			cache: false,
			data: {
				action: 'simcal_default_calendar_draw_retro_pane',
				id: calendarId,
				view: view,
			},
		})
			.done(function (response) {
				if (!response || !response.success || !response.data || !response.data.html) {
					finishRetroLoad();
					return;
				}
				ensureRetroStyles(response.data.styles).done(function () {
					var loaded = $($.parseHTML(response.data.html)).filter('.simcal-retro-pane');
					if (loaded.length) {
						if (typeof response.data.nav === 'string') {
							loaded.first().data('simcalRetroNav', response.data.nav);
						}
						showRetroPane(wrap, loaded.first(), view);
					}
					finishRetroLoad();
				});
			})
			.fail(finishRetroLoad);
	}

	// Browse calendar pages — skip hidden dual-view siblings until shown (keeps load light).
	$('.simcal-default-calendar').each(function (e, i) {
		var calendar = $(i);

		if (isDeferredResponsiveSibling(calendar) || isHiddenRetroPane(calendar)) {
			calendar.attr('data-simcal-deferred', '1');
			return;
		}

		initDefaultCalendarNav(calendar);
	});

	/**
	 * Remove Grid Retro qTips before rebinding.
	 *
	 * @param {Element|jQuery} calendar
	 */
	function clearRetroTips(calendar) {
		if (!$.fn.qtip) {
			return;
		}
		$(calendar)
			.find('[data-hasqtip]')
			.each(function () {
				$(this).qtip('destroy', true);
			});
	}

	/**
	 * Classic grid uses a day cell under 60px as the widget / phone layout.
	 *
	 * @param {jQuery} root
	 * @return {boolean}
	 */
	function retroGridIsCompact(root) {
		var table = root.find('table.simcal-retro-table');
		if (!table.length || !root.is(':visible')) {
			return false;
		}
		return table.width() / 7 < 60;
	}

	/**
	 * Shared qTip options for Grid Retro bubbles.
	 *
	 * @param {string} bubbleTrigger
	 * @param {jQuery} target
	 * @param {Function} text
	 * @param {Function} onShow
	 * @param {Function} onHide
	 * @return {Object}
	 */
	function retroQtipOptions(bubbleTrigger, target, text, onShow, onHide) {
		return {
			content: {
				text: text,
			},
			position: {
				my: 'top center',
				at: 'bottom center',
				// Card mode: below the event card border. Compact: below the color dot.
				target: target,
				viewport: $(window),
				adjust: {
					// Shift sideways only. A vertical shift pulls a tall bubble above the event.
					method: 'shift none',
					scroll: false,
				},
			},
			style: {
				def: false,
				width: 257,
				classes: 'simcal-default-calendar simcal-event-bubble simcal-retro-bubble',
				tip: false,
			},
			show: {
				solo: true,
				effect: false,
				event: bubbleTrigger == 'hover' ? 'mouseenter' : 'click',
			},
			hide: {
				fixed: true,
				effect: false,
				event: bubbleTrigger == 'click' ? 'unfocus' : 'mouseleave',
				delay: 100,
			},
			events: {
				render: function (event, api) {
					setTimeout(function () {
						api.reposition();
					}, 10);
				},
				show: function () {
					if (onShow) {
						onShow();
					}
				},
				hide: function () {
					if (onHide) {
						onHide();
					}
				},
			},
			overwrite: false,
		};
	}

	/**
	 * Grid Retro event bubbles.
	 *
	 * Uses the same qTip trigger as Grid Classic. The setting is click or hover,
	 * check classic grid uses for a phone or widget — shows event dots.
	 * Classic binds the bubble to those dots, not the day cell. Each dot
	 * opens its own event so a day with several events stays selectable.
	 *
	 * @param {Element|jQuery} calendar
	 */
	function retroCalendarBubbles(calendar) {
		var root = $(calendar);
		var compact = retroGridIsCompact(root);
		var mode = compact ? 'compact' : 'cards';

		root.toggleClass('simcal-retro-compact', compact);

		if (!$.fn.qtip) {
			return;
		}
		if (root.data('simcalRetroMode') === mode && root.find('[data-hasqtip]').length) {
			return;
		}

		root.data('simcalRetroMode', mode);
		clearRetroTips(root);

		var bubbleTrigger = root.find('[data-event-bubble-trigger]').first().data('event-bubble-trigger');
		if (bubbleTrigger !== 'hover') {
			bubbleTrigger = 'click';
		}
		if (compact || (window.matchMedia && window.matchMedia('(max-width: 768px)').matches)) {
			bubbleTrigger = 'click';
		}

		if (compact) {
			root.find('.simcal-day-has-events').removeAttr('tabindex');
			root.find('.simcal-day-has-events').each(function () {
				var cell = $(this);
				var events = cell.find('.simcal-tooltip');
				cell.find('.simcal-event-color-dot').each(function (index) {
					var dot = $(this);
					var tip = events.eq(index);
					if (!tip.length) {
						return;
					}
					dot.attr('tabindex', '0');
					dot.qtip(
						retroQtipOptions(
							bubbleTrigger,
							dot,
							function () {
								var content = tip.find('> .simcal-tooltip-content').clone(true, true).css({ display: 'block' })[0];
								return content || 'No event info available';
							},
							function () {
								cell.addClass('simcal-retro-day-open');
							},
							function () {
								cell.removeClass('simcal-retro-day-open');
							}
						)
					);
				});
			});
			return;
		}

		root.find('.simcal-day-has-events').removeAttr('tabindex').removeClass('simcal-retro-day-open');
		root.find('.simcal-tooltip').each(function () {
			var tip = $(this);
			tip.attr('tabindex', '0');
			tip.qtip(
				retroQtipOptions(bubbleTrigger, tip, function () {
					var content = tip.find('> .simcal-tooltip-content').clone(true, true).css({ display: 'block' })[0];
					return content || 'No event info available';
				})
			);
		});
	}

	$('.simcal-default-calendar-grid-retro').each(function () {
		var calendar = $(this);
		if (
			calendar.attr('data-simcal-deferred') === '1' ||
			isDeferredResponsiveSibling(calendar) ||
			isHiddenRetroPane(calendar)
		) {
			return;
		}
		retroCalendarBubbles(calendar);
		calendar.data('simcalRetroBubbles', 1);
	});

	/**
	 * Show or hide a Grid Retro bubble from the keyboard.
	 *
	 * Hover mode listens for mouseenter and mouseleave only. Firing mouseenter
	 * from Enter/Space opens the bubble, and mouseleave never runs without a pointer.
	 *
	 * @param {jQuery} target
	 * @param {boolean} forceHide
	 */
	function toggleRetroBubble(target, forceHide) {
		if (!$.fn.qtip || !target || !target.length) {
			return false;
		}
		var api = target.qtip('api');
		if (!api) {
			return false;
		}
		var tip = api.rendered && api.tooltip ? api.tooltip[0] : null;
		var open = !!(tip && api.tooltip.is(':visible'));
		if (forceHide && !open) {
			return false;
		}
		if (forceHide || open) {
			var active = document.activeElement;
			if (tip && active && (tip === active || tip.contains(active))) {
				target.trigger('focus');
			}
			api.hide();
		} else {
			api.show();
		}
		return true;
	}

	$(document).on(
		'keydown',
		'.simcal-default-calendar-grid-retro .simcal-tooltip, .simcal-default-calendar-grid-retro.simcal-retro-compact .simcal-event-color-dot',
		function (event) {
			if (event.repeat) {
				return;
			}
			var isEscape = event.key === 'Escape' || event.key === 'Esc' || event.keyCode === 27;
			var isActivate = event.key === 'Enter' || event.key === ' ' || event.keyCode === 13 || event.keyCode === 32;
			if (!isEscape && !isActivate) {
				return;
			}
			// Enter/Space toggles in both click and hover mode. Escape only hides.
			if (isActivate) {
				event.preventDefault();
			}
			if (toggleRetroBubble($(this), isEscape)) {
				event.preventDefault();
			}
		}
	);

	// Escape still dismisses when focus has moved into the bubble.
	$(document).on('keydown', function (event) {
		if (event.repeat) {
			return;
		}
		if (event.key !== 'Escape' && event.key !== 'Esc' && event.keyCode !== 27) {
			return;
		}
		$('.simcal-retro-bubble:visible').each(function () {
			var qtipId = this.getAttribute('data-qtip-id');
			if (!qtipId) {
				return;
			}
			var target = $('[data-hasqtip]').filter(function () {
				return this.getAttribute('data-hasqtip') === qtipId;
			});
			if (toggleRetroBubble(target, true)) {
				event.preventDefault();
			}
		});
	});

	/**
	 * Enable or disable grid calendar navigation buttons.
	 *
	 * @param buttons Previous and Next buttons elements.
	 * @param time    Current time.
	 * @param min     Lower bound timestamp.
	 * @param max     Upper bound timestamp.
	 */
	function toggleGridNavButtons(buttons, time, min, max) {
		buttons.each(function (e, i) {
			var button = $(i),
				month = new Date(time * 1000);

			if (button.hasClass('simcal-prev')) {
				month = new Date(month.setMonth(month.getMonth(), 1));
				month.setDate(0);

				if (month.getTime() / 1000 <= min) {
					button.attr('disabled', 'disabled');
				} else {
					button.removeAttr('disabled');
				}
			} else {
				month = new Date(month.setMonth(month.getMonth() + 1, 1));
				month.setDate(0);
				month.setHours(23);
				month.setMinutes(59);
				month.setSeconds(59);

				if (month.getTime() / 1000 >= max) {
					button.attr('disabled', 'disabled');
				} else {
					button.removeAttr('disabled');
				}
			}
		});
	}

	/**
	 * Enable or disable grid calendar navigation buttons.
	 *
	 * @param buttons   Previous and Next button elements.
	 * @param calendar  Current calendar.
	 * @param start     Lower bound timestamp.
	 * @param end       Upper bound timestamp.
	 * @param direction Direction intent.
	 */
	function toggleListNavButtons(buttons, calendar, start, end, direction, currentTime) {
		var list = calendar.find('.simcal-events-list-container'),
			prev = list.data('prev'),
			next = list.data('next'),
			last_event = list.find('.simcal-event:last').data('start');

		buttons.each(function (e, b) {
			var button = $(b);

			// PHP disables prev/next for static calendars and calendars with no events.
			// Record that before the first toggle so page bounds cannot turn them back on.
			if (button.data('simcalServerDisabled') === undefined) {
				// Retro remembers PHP's disabled state on the button. A restored
				// header can also be disabled because the visitor reached a page edge.
				if (button.attr('data-simcal-server-disabled') !== undefined) {
					button.data('simcalServerDisabled', button.attr('data-simcal-server-disabled') === '1');
				} else {
					button.data('simcalServerDisabled', button.prop('disabled') === true);
				}
			}

			function enableButton() {
				if (!button.data('simcalServerDisabled')) {
					button.removeAttr('disabled');
				}
			}

			if (direction) {
				if (button.hasClass('simcal-prev')) {
					if (direction == 'prev') {
						if (prev <= start && currentTime <= start) {
							button.attr('disabled', 'disabled');
						}
					} else {
						enableButton();
					}
				} else if (button.hasClass('simcal-next')) {
					if (direction == 'next') {
						if ((next >= end && currentTime >= end) || last_event >= end) {
							button.attr('disabled', 'disabled');
						}
					} else {
						enableButton();
					}
				}
			} else if (button.hasClass('simcal-prev')) {
				// Initial pass: enable or disable from the current page bounds.
				if (prev <= start && currentTime <= start) {
					button.attr('disabled', 'disabled');
				} else {
					enableButton();
				}
			} else if (button.hasClass('simcal-next')) {
				if ((next >= end && currentTime >= end) || last_event >= end) {
					button.attr('disabled', 'disabled');
				} else {
					enableButton();
				}
			}
		});
	}

	/**
	 * Replace the list heading with current page.
	 *
	 * @param calendar Current calendar.
	 */
	function toggleListHeading(calendar) {
		var current = $(calendar).find('.simcal-current'),
			heading = $(calendar).find('.simcal-events-list-container'),
			small = heading.data('heading-small'),
			large = heading.data('heading-large'),
			newHeading = $('<h3 />');

		if (calendar.width() < 400) {
			newHeading.text(small);
		} else {
			newHeading.text(large);
		}

		current.html(newHeading);
	}

	var gridCalendars = $('.simcal-default-calendar-grid');

	/**
	 * Default calendar grid event bubbles.
	 *
	 * Initializes tooltips for events in grid.
	 * Adjusts UI for mobile or desktop.
	 *
	 * @param calendar The calendar element.
	 */
	function calendarBubbles(calendar) {
		var table = $(calendar).find('> table'),
			thead = table.find('thead'),
			weekDayNames = thead.find('th.simcal-week-day'),
			cells = table.find('td.simcal-day > div'),
			eventsList = table.find('ul.simcal-events'),
			eventTitles = eventsList.find('> li > .simcal-event-title'),
			eventsToggle = table.find('.simcal-events-toggle'),
			eventsDots = table.find('span.simcal-events-dots'),
			events = table.find('.simcal-tooltip-content'),
			hiddenEvents = table.find('.simcal-event-toggled'),
			bubbleTrigger = table.data('event-bubble-trigger'),
			width = cells.first().width();

		if (width < 60) {
			weekDayNames.each(function (e, w) {
				$(w).text($(w).data('screen-small'));
			});

			// Hide list of events titles and show dots.
			eventsList.hide();
			eventTitles.hide();
			if (eventsToggle != 'undefined') {
				eventsToggle.hide();
				if (hiddenEvents != 'undefined') {
					hiddenEvents.show();
				}
			}
			eventsDots.show();

			// Force click/tap on mobile.
			bubbleTrigger = 'click';
			// Adapts cells to be more squareish on mobile.
			var minH = width - 10 + 'px';
			cells.css('min-height', minH);
			table.find('span.simcal-events-dots:not(:empty)').css('min-height', minH);
		} else {
			if (width <= 240) {
				weekDayNames.each(function (e, w) {
					$(w).text($(w).data('screen-medium'));
				});
			} else {
				weekDayNames.each(function (e, w) {
					$(w).text($(w).data('screen-large'));
				});
			}

			// Hide dots and show list of events titles and toggle.
			eventsList.show();
			eventTitles.show();
			if (eventsToggle != 'undefined') {
				eventsToggle.show();
				if (hiddenEvents != 'undefined') {
					hiddenEvents.hide();
				}
			}
			eventsDots.hide();

			// Cells default min-height value.
			cells.css('min-height', width + 'px');
		}

		// Create bubbles for each cell.
		cells.each(function (e, cell) {
			var cellDots = $(cell).find('span.simcal-events-dots'),
				tooltips = $(cell).find('.simcal-tooltip'),
				eventBubbles,
				content,
				last;

			// Mobile mode.
			if (width < 60) {
				events.show();
				// Use a single bubble from dots as a whole.
				eventBubbles = cellDots;
			} else {
				events.hide();
				// Create a bubble for each event in list.
				eventBubbles = tooltips;
			}

			eventBubbles.each(function (e, i) {
				$(i).qtip({
					content: {
						text: function () {
							const isMobile = width < 60;
							const content = isMobile
								? $(cell).find('ul.simcal-events').clone(true, true).css({ display: 'block' })[0]
								: $(i).find('> .simcal-tooltip-content').clone(true, true).css({ display: 'block' })[0];
							return content || 'No event info available';
						},
					},
					position: {
						my: 'top center',
						at: 'bottom center',
						target: $(i),
						viewport: true,
						adjust: {
							method: 'shift',
							scroll: false,
						},
					},
					style: {
						def: false,
						classes: 'simcal-default-calendar simcal-event-bubble',
					},
					show: {
						solo: true,
						effect: false,
						event: bubbleTrigger == 'hover' ? 'mouseenter' : 'click',
					},
					hide: {
						fixed: true,
						effect: false,
						event: bubbleTrigger == 'click' ? 'unfocus' : 'mouseleave',
						delay: 100,
					},
					events: {
						render: function (event, api) {
							setTimeout(() => {
								api.reposition();
							}, 10); // ensures top/left are recalculated after DOM draw
						},
						show: function (event, current) {
							if (last && last.id && last.id !== current.id) {
								last.hide();
							}
							last = current;
						},
					},
					overwrite: false,
				});
			});
		});
	}

	// Event bubbles and calendar UI triggers (skip deferred/hidden dual-view grids).
	gridCalendars.each(function (e, calendar) {
		var $calendar = $(calendar);
		if (
			$calendar.attr('data-simcal-deferred') === '1' ||
			isDeferredResponsiveSibling($calendar) ||
			isHiddenRetroPane($calendar)
		) {
			return;
		}
		calendarBubbles(calendar);
		$calendar.on('change', function () {
			calendarBubbles(this);
		});
	});

	// Viewport changes: debounce, only touch visible grids, and lazy-init deferred siblings.
	var resizeTimer = null;
	window.onresize = function () {
		if (resizeTimer) {
			clearTimeout(resizeTimer);
		}
		resizeTimer = setTimeout(function () {
			initDeferredResponsiveViews();
			gridCalendars.each(function (e, calendar) {
				if ($(calendar).is(':visible')) {
					calendarBubbles(calendar);
				}
			});
			$('.simcal-default-calendar-grid-retro:visible').each(function () {
				retroCalendarBubbles(this);
			});
		}, 150);
	};

	if (window.matchMedia) {
		var responsiveViewsMq = window.matchMedia('(max-width: 768px)');
		var onResponsiveViewsChange = function () {
			initDeferredResponsiveViews();
			gridCalendars.each(function (e, calendar) {
				if ($(calendar).is(':visible')) {
					calendarBubbles(calendar);
				}
			});
			$('.simcal-default-calendar-grid-retro:visible').each(function () {
				retroCalendarBubbles(this);
			});
		};
		if (responsiveViewsMq.addEventListener) {
			responsiveViewsMq.addEventListener('change', onResponsiveViewsChange);
		} else if (responsiveViewsMq.addListener) {
			responsiveViewsMq.addListener(onResponsiveViewsChange);
		}
	}

	$(document).on('click', '.simcal-retro-switch', function () {
		var button = $(this);
		activateRetroView(button.closest('.simcal-retro-views'), button.attr('data-view'), true);
	});

	// The page printed one pane. If this browser last used another, load that one.
	$('.simcal-retro-views').each(function () {
		var wrap = $(this);
		var active = wrap.find('.simcal-retro-pane.is-active').attr('data-view');
		var saved = null;
		try {
			saved = window.localStorage.getItem('simcal-retro-view-' + wrap.attr('data-calendar-id'));
		} catch (err) {
			saved = null;
		}
		if (saved && saved !== active) {
			activateRetroView(wrap, saved, true);
		} else if (active) {
			rememberRetroView(wrap.attr('data-calendar-id'), active);
		}
	});
	/*
	 * Calendar action buttons (Export, URL, Print).
	 */
	$(document).on('click', '.simcal-print-calendar-button', function () {
		var $calendar = $(this).closest('.simcal-calendar');
		if (!$calendar.length) {
			return;
		}

		var $divToPrint = $calendar.clone(false);
		var $toHide = $('body').children().not('script').filter(':visible');
		$toHide.hide();
		$('body').append($divToPrint);
		$('body').addClass('simcal-print-calendar');

		window.print();

		$divToPrint.remove();
		$toHide.show();
		$('body').removeClass('simcal-print-calendar');
	});

	$(document).on('click', '.simcal-ics-url-button', function (e) {
		e.preventDefault();

		var $button = $(this);
		var url = $button.data('url');
		var $label = $button.find('.simcal-calendar-action-label');
		var originalLabel = $label.text();

		if (!url) {
			return;
		}

		function showCopied() {
			$label.text('Copied!');
			setTimeout(function () {
				$label.text(originalLabel);
			}, 2000);
		}

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard
				.writeText(url)
				.then(showCopied)
				.catch(function () {
					copyWithTextarea(url);
					showCopied();
				});
		} else {
			copyWithTextarea(url);
			showCopied();
		}

		function copyWithTextarea(text) {
			var $temp = $('<textarea readonly>')
				.val(text)
				.css({ position: 'fixed', top: '-9999px', left: '-9999px', opacity: 0 })
				.appendTo('body');
			$temp[0].focus();
			$temp[0].select();
			document.execCommand('copy');
			$temp.remove();
		}
	});

	/**
	 * Toggle to expand events. Delegated so AJAX-replaced and deferred
	 * sibling buttons work without re-binding.
	 */
	$(document).on('click.simcalEventsToggle', '.simcal-events-toggle', function () {
		var button = $(this);
		button.find('i').toggleClass('simcal-icon-rotate-180');
		button.prev('.simcal-events').find('.simcal-event-toggled').slideToggle();
	});
});
