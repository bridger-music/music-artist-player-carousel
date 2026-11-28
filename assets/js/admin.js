/**
 * Music Artist Player & Carousel — admin scripts.
 *
 * Vanilla JS, no jQuery. Handles media pickers, the audio-source switcher,
 * the link repeater and the playlist track builder.
 */
(function () {
	'use strict';

	var L10N = window.MAPC_ADMIN || {};

	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	/* ------------------------------------------------------------------ *
	 * Copy shortcode
	 * ------------------------------------------------------------------ */

	function initCopy() {
		document.addEventListener('click', function (event) {
			var button = event.target.closest('[data-mapc-copy]');
			if (!button) {
				return;
			}
			var text = button.getAttribute('data-mapc-copy');
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(function () {
					var original = button.textContent;
					button.textContent = L10N.copied || 'Copied!';
					window.setTimeout(function () {
						button.textContent = original;
					}, 1500);
				});
			}
		});
	}

	/* ------------------------------------------------------------------ *
	 * Delete confirmations
	 * ------------------------------------------------------------------ */

	function initDeleteConfirm() {
		document.addEventListener('click', function (event) {
			var link = event.target.closest('.mapc-confirm-delete');
			if (!link) {
				return;
			}
			if (!window.confirm(L10N.confirmDelete || 'Delete this permanently?')) {
				event.preventDefault();
			}
		});
	}

	/* ------------------------------------------------------------------ *
	 * Cover artwork picker
	 * ------------------------------------------------------------------ */

	function initCoverPicker() {
		document.querySelectorAll('[data-mapc-cover]').forEach(function (root) {
			var idInput = root.querySelector('[data-mapc-cover-id]');
			var pick = root.querySelector('[data-mapc-cover-pick]');
			var clear = root.querySelector('[data-mapc-cover-clear]');
			var preview = root.querySelector('.mapc-cover-preview');
			var frame = null;

			if (pick) {
				pick.addEventListener('click', function (event) {
					event.preventDefault();
					if (!window.wp || !window.wp.media) {
						return;
					}
					if (frame) {
						frame.open();
						return;
					}
					frame = window.wp.media({
						title: L10N.selectCover,
						button: { text: L10N.useCover },
						library: { type: 'image' },
						multiple: false
					});
					frame.on('select', function () {
						var attachment = frame.state().get('selection').first().toJSON();
						var url = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
						if (idInput) {
							idInput.value = attachment.id;
						}
						preview.innerHTML = '';
						var img = document.createElement('img');
						img.src = url;
						img.alt = '';
						img.setAttribute('data-mapc-cover-image', '');
						preview.appendChild(img);
					});
					frame.open();
				});
			}

			if (clear) {
				clear.addEventListener('click', function (event) {
					event.preventDefault();
					if (idInput) {
						idInput.value = '';
					}
					preview.innerHTML = '<span class="mapc-cover-placeholder" aria-hidden="true">&#9835;</span>';
				});
			}
		});
	}

	/* ------------------------------------------------------------------ *
	 * Generic media pickers (local audio)
	 * ------------------------------------------------------------------ */

	function initMediaPickers() {
		document.querySelectorAll('[data-mapc-media-field]').forEach(function (root) {
			var kind = root.getAttribute('data-mapc-media-field') || 'audio';
			var urlInput = root.querySelector('[data-mapc-media-url]');
			var panel = root.closest('.mapc-provider-panel') || document;
			var idInput = panel.querySelector('[data-mapc-media-id]');
			var pick = root.querySelector('[data-mapc-media-pick]');
			var clear = root.querySelector('[data-mapc-media-clear]');
			var frame = null;

			if (pick) {
				pick.addEventListener('click', function (event) {
					event.preventDefault();
					if (!window.wp || !window.wp.media) {
						return;
					}
					if (frame) {
						frame.open();
						return;
					}
					frame = window.wp.media({
						title: kind === 'image' ? L10N.selectCover : L10N.selectAudio,
						button: { text: kind === 'image' ? L10N.useCover : L10N.useAudio },
						library: { type: kind },
						multiple: false
					});
					frame.on('select', function () {
						var attachment = frame.state().get('selection').first().toJSON();
						if (urlInput) {
							urlInput.value = attachment.url;
						}
						if (idInput) {
							idInput.value = attachment.id;
						}
					});
					frame.open();
				});
			}

			if (clear) {
				clear.addEventListener('click', function (event) {
					event.preventDefault();
					if (urlInput) {
						urlInput.value = '';
					}
					if (idInput) {
						idInput.value = '';
					}
				});
			}
		});
	}

	/* ------------------------------------------------------------------ *
	 * Audio source switcher
	 * ------------------------------------------------------------------ */

	function initSourceSwitcher() {
		var radios = document.querySelectorAll('input[name="source_type"]');
		if (!radios.length) {
			return;
		}

		function sync() {
			var checked = document.querySelector('input[name="source_type"]:checked');
			var value = checked ? checked.value : '';
			document.querySelectorAll('[data-mapc-provider-panel]').forEach(function (panel) {
				panel.hidden = panel.getAttribute('data-mapc-provider-panel') !== value;
			});

			var notice = document.querySelector('[data-mapc-cueing-unavailable]');
			if (notice) {
				var supports = !checked || checked.getAttribute('data-mapc-cueing') !== '0';
				notice.hidden = supports;
				if (!supports) {
					var label = checked.getAttribute('data-mapc-provider-label') || value;
					notice.textContent = (L10N.cueingUnavailable || 'Cueing not available for %s.').replace('%s', label);
				}
			}
		}

		radios.forEach(function (radio) {
			radio.addEventListener('change', sync);
		});

		sync();
	}

	/* ------------------------------------------------------------------ *
	 * Twitch streams repeater
	 * ------------------------------------------------------------------ */

	function initTwitchStreams() {
		document.querySelectorAll('[data-mapc-streams]').forEach(function (container) {
			var addButton = document.querySelector('[data-mapc-stream-add]');

			// Keep in step with MAPC_Twitch::MAX_PRIORITY via the rendered input.
			var existing = container.querySelector('.mapc-stream-row__priority');
			var maxPriority = existing ? parseInt(existing.getAttribute('max'), 10) || 99 : 99;

			function reindex() {
				container.querySelectorAll('.mapc-stream-row').forEach(function (row, index) {
					['priority', 'channel', 'label', 'genre'].forEach(function (field) {
						var input = row.querySelector('[name$="[' + field + ']"]');
						if (input) {
							input.name = 'streams[' + index + '][' + field + ']';
						}
					});
				});
			}

			function makeRow() {
				var row = document.createElement('div');
				row.className = 'mapc-stream-row';
				row.innerHTML =
					'<input type="number" class="mapc-stream-row__priority" name="streams[0][priority]" value="1" min="1" max="' + maxPriority + '" step="1" placeholder="1">' +
					'<input type="text" class="mapc-stream-row__channel" name="streams[0][channel]" value="" placeholder="channel name">' +
					'<input type="text" class="mapc-stream-row__label" name="streams[0][label]" value="" placeholder="DJ name (optional)">' +
					'<input type="text" class="mapc-stream-row__genre" name="streams[0][genre]" value="" placeholder="genre (e.g. house)" list="mapc-twitch-genres">' +
					'<button type="button" class="button-link mapc-stream-row__remove" data-mapc-stream-remove>' +
					(L10N.remove || 'Remove') +
					'</button>';
				return row;
			}

			if (addButton) {
				addButton.addEventListener('click', function (event) {
					event.preventDefault();
					var rows = container.querySelectorAll('.mapc-stream-row');
					var row = makeRow();
					var priority = row.querySelector('.mapc-stream-row__priority');
					if (priority) {
						priority.value = Math.min(maxPriority, rows.length + 1);
					}
					container.appendChild(row);
					reindex();
				});
			}

			container.addEventListener('click', function (event) {
				var remove = event.target.closest('[data-mapc-stream-remove]');
				if (!remove) {
					return;
				}
				event.preventDefault();
				var row = remove.closest('.mapc-stream-row');
				if (row) {
					row.remove();
					reindex();
				}
			});
		});
	}

	/* ------------------------------------------------------------------ *
	 * Links repeater
	 * ------------------------------------------------------------------ */

	function initLinksRepeater() {
		document.querySelectorAll('[data-mapc-links]').forEach(function (container) {
			var addButton = document.querySelector('[data-mapc-link-add]');

			function reindex() {
				container.querySelectorAll('.mapc-link-row').forEach(function (row, index) {
					var label = row.querySelector('input[name$="[label]"]');
					var url = row.querySelector('input[name$="[url]"]');
					if (label) {
						label.name = 'links[' + index + '][label]';
					}
					if (url) {
						url.name = 'links[' + index + '][url]';
					}
				});
			}

			function makeRow() {
				var row = document.createElement('div');
				row.className = 'mapc-link-row';
				row.innerHTML =
					'<input type="text" name="links[0][label]" placeholder="Label" value="">' +
					'<input type="url" name="links[0][url]" placeholder="https://" value="">' +
					'<button type="button" class="button-link mapc-link-row__remove" data-mapc-link-remove>' +
					(L10N.remove || 'Remove') +
					'</button>';
				return row;
			}

			if (addButton) {
				addButton.addEventListener('click', function (event) {
					event.preventDefault();
					container.appendChild(makeRow());
					reindex();
				});
			}

			container.addEventListener('click', function (event) {
				var remove = event.target.closest('[data-mapc-link-remove]');
				if (!remove) {
					return;
				}
				event.preventDefault();
				var row = remove.closest('.mapc-link-row');
				if (row) {
					row.remove();
					reindex();
				}
			});
		});
	}

	/* ------------------------------------------------------------------ *
	 * Playlist track builder
	 * ------------------------------------------------------------------ */

	function initBuilder() {
		document.querySelectorAll('[data-mapc-builder]').forEach(function (builder) {
			var available = builder.querySelector('[data-mapc-available]');
			var selected = builder.querySelector('[data-mapc-selected]');
			var search = builder.querySelector('.mapc-search');
			var searchEmpty = builder.querySelector('[data-mapc-search-empty]');
			var selectedEmpty = builder.querySelector('[data-mapc-selected-empty]');

			if (!selected) {
				return;
			}

			function updateEmpty() {
				if (selectedEmpty) {
					selectedEmpty.hidden = selected.children.length > 0;
				}
			}

			function applySearch() {
				if (!available || !search) {
					return;
				}
				var query = search.value.trim().toLowerCase();
				var visible = 0;
				available.querySelectorAll('.mapc-track-item').forEach(function (item) {
					var id = item.getAttribute('data-mapc-id');
					var isSelected = !!selected.querySelector('[data-mapc-id="' + id + '"]');
					var haystack = item.getAttribute('data-mapc-search') || '';
					var matches = !query || haystack.indexOf(query) !== -1;
					item.hidden = isSelected || !matches;
					if (!item.hidden) {
						visible += 1;
					}
				});
				if (searchEmpty) {
					searchEmpty.hidden = visible > 0;
				}
			}

			function addTrack(item) {
				var id = item.getAttribute('data-mapc-id');
				if (!id || selected.querySelector('[data-mapc-id="' + id + '"]')) {
					return;
				}
				var label = item.querySelector('.mapc-track-item__label');

				var row = document.createElement('li');
				row.className = 'mapc-track-item';
				row.setAttribute('data-mapc-id', id);
				row.setAttribute('draggable', 'true');

				var handle = document.createElement('span');
				handle.className = 'mapc-track-item__handle';
				handle.setAttribute('aria-hidden', 'true');
				handle.innerHTML = '&#9776;';

				var labelWrap = document.createElement('span');
				labelWrap.className = 'mapc-track-item__label';
				labelWrap.innerHTML = label ? label.innerHTML : '';

				var remove = document.createElement('button');
				remove.type = 'button';
				remove.className = 'button-link mapc-track-item__remove';
				remove.setAttribute('data-mapc-remove', '');
				remove.textContent = L10N.remove || 'Remove';

				var hidden = document.createElement('input');
				hidden.type = 'hidden';
				hidden.name = 'tracks[]';
				hidden.value = id;

				row.appendChild(handle);
				row.appendChild(labelWrap);
				row.appendChild(remove);
				row.appendChild(hidden);

				selected.appendChild(row);
				item.hidden = true;
				updateEmpty();
			}

			if (available) {
				available.addEventListener('click', function (event) {
					var add = event.target.closest('[data-mapc-add]');
					if (!add) {
						return;
					}
					event.preventDefault();
					addTrack(add.closest('.mapc-track-item'));
				});
			}

			selected.addEventListener('click', function (event) {
				var remove = event.target.closest('[data-mapc-remove]');
				if (!remove) {
					return;
				}
				event.preventDefault();
				var row = remove.closest('.mapc-track-item');
				if (!row) {
					return;
				}
				var id = row.getAttribute('data-mapc-id');
				row.remove();
				if (available) {
					var original = available.querySelector('[data-mapc-id="' + id + '"]');
					if (original) {
						original.hidden = false;
					}
				}
				applySearch();
				updateEmpty();
			});

			if (search) {
				search.addEventListener('input', applySearch);
			}

			var dragging = null;

			selected.addEventListener('dragstart', function (event) {
				var item = event.target.closest('.mapc-track-item');
				if (!item) {
					return;
				}
				dragging = item;
				item.classList.add('is-dragging');
				if (event.dataTransfer) {
					event.dataTransfer.effectAllowed = 'move';
					event.dataTransfer.setData('text/plain', item.getAttribute('data-mapc-id'));
				}
			});

			selected.addEventListener('dragend', function () {
				if (dragging) {
					dragging.classList.remove('is-dragging');
					dragging = null;
				}
			});

			selected.addEventListener('dragover', function (event) {
				event.preventDefault();
				if (!dragging) {
					return;
				}
				var item = event.target.closest('.mapc-track-item');
				if (!item || item === dragging) {
					selected.appendChild(dragging);
					return;
				}
				var rect = item.getBoundingClientRect();
				var after = event.clientY - rect.top > rect.height / 2;
				selected.insertBefore(dragging, after ? item.nextSibling : item);
			});

			updateEmpty();
		});
	}

	/* ------------------------------------------------------------------ *
	 * Visualiser device toggle
	 * ------------------------------------------------------------------ */

	function initVisualiser() {
		var typeSelect = document.querySelector('[data-mapc-visualiser-type]');

		if (typeSelect) {
			var groups = document.querySelectorAll('[data-mapc-visualiser-group]');
			var syncGroups = function () {
				var type = typeSelect.value;
				groups.forEach(function (group) {
					group.hidden = group.getAttribute('data-mapc-visualiser-group') !== type;
				});
			};
			typeSelect.addEventListener('change', syncGroups);
			syncGroups();
		}

		var stage = document.querySelector('[data-mapc-stage]');
		if (!stage) {
			return;
		}

		var buttons = document.querySelectorAll('[data-mapc-device]');

		buttons.forEach(function (button) {
			button.addEventListener('click', function () {
				var device = button.getAttribute('data-mapc-device');
				stage.classList.toggle('is-desktop', device === 'desktop');
				stage.classList.toggle('is-mobile', device === 'mobile');
				stage.setAttribute('data-device', device);
				buttons.forEach(function (other) {
					other.classList.toggle('is-active', other === button);
				});
			});
		});
	}

	/* ------------------------------------------------------------------ *
	 * Preview clip slider
	 * ------------------------------------------------------------------ */

	function formatSeconds(seconds) {
		seconds = Math.max(0, Math.round(seconds));
		var mins = Math.floor(seconds / 60);
		var secs = seconds % 60;
		return mins + ':' + (secs < 10 ? '0' : '') + secs;
	}

	function parseSeconds(value) {
		value = String(value || '').trim();
		if (!value) {
			return 0;
		}
		var parts = value.split(':');
		if (parts.length === 3) {
			return (parseInt(parts[0], 10) || 0) * 3600 + (parseInt(parts[1], 10) || 0) * 60 + (parseInt(parts[2], 10) || 0);
		}
		if (parts.length === 2) {
			return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
		}
		return Math.max(0, parseInt(value, 10) || 0);
	}

	/**
	 * Seek an audio element once it can actually seek, retrying while the
	 * stream buffers. Protected (streamed) files can report an empty seekable
	 * range until enough has been fetched.
	 *
	 * @param {HTMLAudioElement} audio   Audio element.
	 * @param {number}           seconds Target time.
	 * @param {Function}         onReady Called after a successful seek.
	 */
	function seekWhenReady(audio, seconds, onReady) {
		function canSeek() {
			if (audio.seekable && audio.seekable.length > 0) {
				return audio.seekable.end(audio.seekable.length - 1) >= seconds;
			}
			return isFinite(audio.duration) && audio.duration > 0;
		}

		function attempt() {
			if (!canSeek()) {
				return false;
			}
			try {
				audio.currentTime = seconds;
			} catch (e) {
				return false;
			}
			if (onReady) {
				onReady();
			}
			return true;
		}

		if (attempt()) {
			return;
		}

		var retry = function () {
			if (attempt()) {
				audio.removeEventListener('canplay', retry);
				audio.removeEventListener('progress', retry);
				audio.removeEventListener('loadedmetadata', retry);
			}
		};
		audio.addEventListener('canplay', retry);
		audio.addEventListener('progress', retry);
		audio.addEventListener('loadedmetadata', retry);
	}

	/**
	 * Volume fader for the inline test player (mirrors the frontend player).
	 *
	 * @param {Object} config Fader configuration.
	 * @return {Object}
	 */
	function createAdminFader(config) {
		var timer = null;

		function tick() {
			var position = config.getPosition();
			var duration = config.getDuration();
			var start = config.getStart();
			var end = config.getEnd();
			var volume = 1;

			if (config.fadeIn > 0 && position < start + config.fadeIn) {
				volume = Math.max(0, (position - start) / config.fadeIn);
			}

			var endAt = end > 0 ? end : duration;
			if (config.fadeOut > 0 && endAt > 0 && position > endAt - config.fadeOut) {
				volume = Math.min(volume, Math.max(0, (endAt - position) / config.fadeOut));
			}

			config.setVolume(Math.max(0, Math.min(1, volume)));
		}

		return {
			start: function () {
				if (timer || (config.fadeIn <= 0 && config.fadeOut <= 0)) {
					return;
				}
				tick();
				timer = window.setInterval(tick, 50);
			},
			stop: function () {
				if (timer) {
					window.clearInterval(timer);
					timer = null;
				}
			},
			reset: function () {
				config.setVolume(1);
			}
		};
	}

	var scAdminSdk = null;

	function loadSoundCloudSdk() {
		if (window.SC && window.SC.Widget) {
			return Promise.resolve(window.SC);
		}
		if (scAdminSdk) {
			return scAdminSdk;
		}
		scAdminSdk = new Promise(function (resolve, reject) {
			var script = document.createElement('script');
			script.src = 'https://w.soundcloud.com/player/api.js';
			script.async = true;
			script.onload = function () {
				resolve(window.SC);
			};
			script.onerror = function () {
				reject(new Error('soundcloud sdk'));
			};
			document.head.appendChild(script);
		});
		return scAdminSdk;
	}

	function detectSoundCloudLength(url, onDone) {
		if (!url) {
			onDone(null);
			return;
		}
		loadSoundCloudSdk().then(function (SC) {
			var iframe = document.createElement('iframe');
			iframe.setAttribute('frameborder', '0');
			iframe.setAttribute('scrolling', 'no');
			iframe.style.cssText = 'position:absolute;width:1px;height:1px;opacity:0;pointer-events:none;left:-9999px;';
			iframe.src = 'https://w.soundcloud.com/player/?url=' + encodeURIComponent(url) + '&auto_play=false&show_comments=false&visual=false';
			document.body.appendChild(iframe);

			var finished = false;

			function finish(seconds) {
				if (finished) {
					return;
				}
				finished = true;
				if (iframe.parentNode) {
					iframe.parentNode.removeChild(iframe);
				}
				onDone(seconds);
			}

			var widget = SC.Widget(iframe);
			widget.bind(SC.Widget.Events.READY, function () {
				widget.getDuration(function (ms) {
					finish(ms > 0 ? Math.ceil(ms / 1000) : null);
				});
			});
			window.setTimeout(function () {
				finish(null);
			}, 12000);
		}).catch(function () {
			onDone(null);
		});
	}

	function detectAudiusLength(url, onDone) {
		if (!url) {
			onDone(null);
			return;
		}
		fetch('https://api.audius.co')
			.then(function (response) {
				return response.json();
			})
			.then(function (data) {
				var host = data && data.data && data.data.length ? data.data[0] : 'https://discoveryprovider.audius.co';
				return fetch(host + '/v1/resolve?app_name=MusicArtistPlayer&url=' + encodeURIComponent(url))
					.then(function (response) {
						return response.json();
					})
					.then(function (res) {
						var duration = res && res.data ? res.data.duration : 0;
						onDone(duration > 0 ? Math.ceil(duration) : null);
					});
			})
			.catch(function () {
				onDone(null);
			});
	}

	function detectAudiusStream(url, onDone) {
		if (!url) {
			onDone(null);
			return;
		}
		fetch('https://api.audius.co')
			.then(function (response) {
				return response.json();
			})
			.then(function (data) {
				var host = data && data.data && data.data.length ? data.data[0] : 'https://discoveryprovider.audius.co';
				return fetch(host + '/v1/resolve?app_name=MusicArtistPlayer&url=' + encodeURIComponent(url))
					.then(function (response) {
						return response.json();
					})
					.then(function (res) {
						var id = res && res.data ? res.data.id : null;
						onDone(id ? host + '/v1/tracks/' + id + '/stream?app_name=MusicArtistPlayer' : null);
					});
			})
			.catch(function () {
				onDone(null);
			});
	}

	function initClipSlider() {
		document.querySelectorAll('[data-mapc-clip]').forEach(function (root) {
			var startInput = root.querySelector('[data-mapc-clip-start]');
			var endInput = root.querySelector('[data-mapc-clip-end]');
			var startValue = root.querySelector('[data-mapc-clip-start-value]');
			var endValue = root.querySelector('[data-mapc-clip-end-value]');
			var fill = root.querySelector('[data-mapc-clip-fill]');
			var label = root.querySelector('[data-mapc-clip-label]');
			var maxLabel = root.querySelector('[data-mapc-clip-max-label]');
			var lengthInput = root.querySelector('[data-mapc-clip-length]');
			var lengthHint = root.querySelector('[data-mapc-clip-length-hint]');
			var reset = root.querySelector('[data-mapc-clip-reset]');

			if (!startInput || !endInput) {
				return;
			}

			var labelFull = root.getAttribute('data-label-full') || 'Full track';
			var labelPreview = root.getAttribute('data-label-preview') || 'Preview';
			var max = parseFloat(root.getAttribute('data-max')) || 600;

			function clamp(value, lo, hi) {
				return Math.min(hi, Math.max(lo, value));
			}

			function sync() {
				var start = clamp(parseFloat(startInput.value) || 0, 0, max);
				var end = parseFloat(endInput.value);
				if (isNaN(end)) {
					end = max;
				}
				end = clamp(end, 0, max);
				if (start > end - 1) {
					start = Math.max(0, end - 1);
				}
				startInput.value = start;
				endInput.value = end;

				var startPct = max > 0 ? (start / max) * 100 : 0;
				var endPct = max > 0 ? (end / max) * 100 : 100;
				if (fill) {
					fill.style.left = startPct + '%';
					fill.style.width = Math.max(0, endPct - startPct) + '%';
				}
				if (startValue) {
					startValue.value = start;
				}
				if (endValue) {
					// 0 means "play to the end" in the data model.
					endValue.value = end >= max ? 0 : end;
				}
				if (label) {
					label.textContent = (start <= 0 && end >= max)
						? labelFull
						: labelPreview + ': ' + formatSeconds(start) + ' \u2013 ' + formatSeconds(end);
				}
			}

			function setMax(value, detected) {
				max = Math.max(60, Math.round(value));
				startInput.max = max;
				endInput.max = max;
				if (maxLabel) {
					maxLabel.textContent = formatSeconds(max);
				}
				if (lengthInput) {
					lengthInput.value = formatSeconds(max);
					if (detected) {
						lengthInput.readOnly = true;
					}
				}
				if (detected && lengthHint) {
					lengthHint.textContent = L10N.detected || '';
				}
				sync();
			}

			startInput.addEventListener('input', function () {
				var end = parseFloat(endInput.value);
				if ((parseFloat(startInput.value) || 0) > end - 1) {
					startInput.value = Math.max(0, end - 1);
				}
				sync();
			});

			endInput.addEventListener('input', function () {
				var start = parseFloat(startInput.value) || 0;
				if ((parseFloat(endInput.value) || 0) < start + 1) {
					endInput.value = Math.min(max, start + 1);
				}
				sync();
			});

			if (reset) {
				reset.addEventListener('click', function (event) {
					event.preventDefault();
					startInput.value = 0;
					endInput.value = max;
					sync();
				});
			}

			if (lengthInput) {
				lengthInput.addEventListener('change', function () {
					var seconds = parseSeconds(lengthInput.value);
					if (seconds > 0) {
						setMax(seconds, false);
					} else {
						lengthInput.value = formatSeconds(max);
					}
				});
			}

			var detectButton = root.querySelector('[data-mapc-clip-detect]');

			function currentSource() {
				var form = root.closest('form') || document;
				var checked = form.querySelector('input[name="source_type"]:checked');
				return checked ? checked.value : (root.getAttribute('data-source') || 'local');
			}

			function urlFor(source) {
				var form = root.closest('form') || document;
				var input = null;
				if (source === 'local') {
					input = form.querySelector('input[name="local_url"]');
				} else if (source === 'soundcloud') {
					input = form.querySelector('input[name="soundcloud_url"]');
				} else if (source === 'audius') {
					input = form.querySelector('input[name="audius_url"]');
				}
				return input ? input.value.trim() : '';
			}

			function finishDetect(seconds) {
				if (seconds && seconds > 0) {
					setMax(seconds, true);
				} else if (lengthHint) {
					lengthHint.textContent = L10N.detectFailed || '';
				}
			}

			function runDetection(source, url, localSrc) {
				if (lengthHint) {
					lengthHint.textContent = L10N.detecting || '';
				}
				if (source === 'local') {
					if (!localSrc) {
						finishDetect(null);
						return;
					}
					var probe = new Audio();
					probe.preload = 'metadata';
					probe.addEventListener('loadedmetadata', function () {
						finishDetect(isFinite(probe.duration) && probe.duration > 0 ? Math.ceil(probe.duration) : null);
					});
					probe.addEventListener('error', function () {
						finishDetect(null);
					});
					probe.src = localSrc;
				} else if (source === 'soundcloud') {
					detectSoundCloudLength(url, finishDetect);
				} else if (source === 'audius') {
					detectAudiusLength(url, finishDetect);
				} else {
					finishDetect(null);
				}
			}

			if (detectButton) {
				detectButton.addEventListener('click', function (event) {
					event.preventDefault();
					var source = currentSource();
					runDetection(source, urlFor(source), urlFor('local') || root.getAttribute('data-stream') || '');
				});
			}

			/* -------- Inline test player -------- */

			var tester = root.querySelector('[data-mapc-clip-tester]');

			if (tester) {
				var stage = tester.querySelector('[data-mapc-tester-stage]');
				var actions = tester.querySelector('[data-mapc-tester-actions]');
				var posEl = tester.querySelector('[data-mapc-tester-pos]');
				var loadButton = tester.querySelector('[data-mapc-tester-load]');
				var setStartButton = tester.querySelector('[data-mapc-tester-set-start]');
				var setEndButton = tester.querySelector('[data-mapc-tester-set-end]');
				var playRangeButton = tester.querySelector('[data-mapc-tester-play-range]');
				var testAudio = null;
				var testWidget = null;
				var testPosition = 0;
				var rangeStop = null;
				var emptyEl = tester.querySelector('[data-mapc-tester-empty]');
				var emptyMessage = emptyEl ? emptyEl.textContent : '';

				function setTestPosition(seconds) {
					testPosition = seconds || 0;
					if (posEl) {
						posEl.textContent = formatSeconds(testPosition);
					}
				}

				function clearTestStage() {
					if (testAudio) {
						testAudio.pause();
						testAudio = null;
					}
					testWidget = null;
					stage.innerHTML = '';
				}

				function showEmpty(message) {
					clearTestStage();
					actions.hidden = true;
					var note = document.createElement('p');
					note.className = 'mapc-muted';
					note.textContent = message || emptyMessage;
					stage.appendChild(note);
				}

				function buildAudio(src) {
					stage.innerHTML = '';
					testAudio = new Audio();
					testAudio.controls = true;
					testAudio.preload = 'metadata';
					testAudio.src = src;
					testAudio.style.width = '100%';
					stage.appendChild(testAudio);
					actions.hidden = false;
					setTestPosition(0);
					var fader = createAdminFader({
						fadeIn: L10N.fadeIn || 0,
						fadeOut: L10N.fadeOut || 0,
						getStart: function () {
							return parseFloat(startInput.value) || 0;
						},
						getEnd: function () {
							return parseFloat(endInput.value) || 0;
						},
						getPosition: function () {
							return testAudio ? testAudio.currentTime : 0;
						},
						getDuration: function () {
							return testAudio && testAudio.duration ? testAudio.duration : 0;
						},
						setVolume: function (volume) {
							if (testAudio) {
								testAudio.volume = volume;
							}
						}
					});
					testAudio.addEventListener('play', function () {
						fader.start();
					});
					testAudio.addEventListener('pause', function () {
						fader.stop();
					});
					testAudio.addEventListener('ended', function () {
						fader.stop();
						fader.reset();
					});
					testAudio.addEventListener('timeupdate', function () {
						setTestPosition(testAudio.currentTime);
						if (rangeStop !== null && testAudio.currentTime >= rangeStop) {
							testAudio.pause();
							rangeStop = null;
						}
					});
					testAudio.addEventListener('loadedmetadata', function () {
						if (isFinite(testAudio.duration) && testAudio.duration > 0) {
							setMax(Math.ceil(testAudio.duration), true);
						}
					});
					testAudio.addEventListener('error', function () {
						showEmpty(L10N.detectFailed || '');
					});
				}

				function buildSoundCloud(url) {
					stage.innerHTML = '';
					var scPos = 0;
					var scDur = 0;
					var scAt = 0;
					loadSoundCloudSdk().then(function (SC) {
						var iframe = document.createElement('iframe');
						iframe.setAttribute('frameborder', '0');
						iframe.setAttribute('scrolling', 'no');
						iframe.setAttribute('width', '100%');
						iframe.setAttribute('height', '166');
						iframe.src = 'https://w.soundcloud.com/player/?url=' + encodeURIComponent(url) + '&auto_play=false&show_comments=false&visual=false';
						stage.appendChild(iframe);
						actions.hidden = false;
						setTestPosition(0);
						testWidget = SC.Widget(iframe);

						var fader = createAdminFader({
							fadeIn: L10N.fadeIn || 0,
							fadeOut: L10N.fadeOut || 0,
							getStart: function () {
								return parseFloat(startInput.value) || 0;
							},
							getEnd: function () {
								return parseFloat(endInput.value) || 0;
							},
							getPosition: function () {
								if (!scAt) {
									return scPos;
								}
								var estimate = scPos + (Date.now() - scAt) / 1000;
								return scDur > 0 ? Math.min(scDur, estimate) : estimate;
							},
							getDuration: function () {
								return scDur;
							},
							setVolume: function (volume) {
								if (testWidget) {
									testWidget.setVolume(Math.round(volume * 100));
								}
							}
						});

						testWidget.bind(SC.Widget.Events.READY, function () {
							testWidget.getDuration(function (ms) {
								if (ms > 0) {
									setMax(Math.ceil(ms / 1000), true);
								}
							});
						});
						testWidget.bind(SC.Widget.Events.PLAY, function () {
							fader.start();
						});
						testWidget.bind(SC.Widget.Events.PAUSE, function () {
							scAt = 0;
							fader.stop();
						});
						testWidget.bind(SC.Widget.Events.FINISH, function () {
							fader.stop();
							fader.reset();
						});
						testWidget.bind(SC.Widget.Events.PLAY_PROGRESS, function (data) {
							var seconds = (data.currentPosition || 0) / 1000;
							scPos = seconds;
							scDur = (data.duration || 0) / 1000;
							scAt = Date.now();
							setTestPosition(seconds);
							if (rangeStop !== null && seconds >= rangeStop) {
								testWidget.pause();
								rangeStop = null;
							}
						});
					}).catch(function () {
						showEmpty(L10N.detectFailed || '');
					});
				}

				function loadTester() {
					clearTestStage();
					rangeStop = null;
					var source = currentSource();
					var url = urlFor(source);
					var localSrc = urlFor('local') || root.getAttribute('data-stream') || '';

					if (source === 'local') {
						if (!localSrc) {
							showEmpty();
							return;
						}
						buildAudio(localSrc);
					} else if (source === 'soundcloud') {
						if (!url) {
							showEmpty();
							return;
						}
						buildSoundCloud(url);
					} else if (source === 'audius') {
						if (!url) {
							showEmpty();
							return;
						}
						stage.innerHTML = '<p class="mapc-muted">' + (L10N.detecting || '') + '</p>';
						detectAudiusStream(url, function (streamUrl) {
							if (!streamUrl) {
								showEmpty(L10N.detectFailed || '');
								return;
							}
							buildAudio(streamUrl);
						});
					} else {
						showEmpty();
					}
				}

				function playRange() {
					var start = parseFloat(startInput.value) || 0;
					var end = parseFloat(endInput.value);
					if (isNaN(end) || end <= start) {
						end = max;
					}
					rangeStop = end;
					if (testAudio) {
						seekWhenReady(testAudio, start, function () {
							testAudio.play();
						});
					} else if (testWidget) {
						testWidget.seekTo(start * 1000);
						testWidget.play();
					}
				}

				if (loadButton) {
					loadButton.addEventListener('click', function (event) {
						event.preventDefault();
						loadTester();
					});
				}
				if (setStartButton) {
					setStartButton.addEventListener('click', function (event) {
						event.preventDefault();
						var end = parseFloat(endInput.value);
						if (isNaN(end)) {
							end = max;
						}
						startInput.value = Math.max(0, Math.min(Math.round(testPosition), Math.round(end) - 1));
						sync();
					});
				}
				if (setEndButton) {
					setEndButton.addEventListener('click', function (event) {
						event.preventDefault();
						var start = parseFloat(startInput.value) || 0;
						endInput.value = Math.max(Math.round(start) + 1, Math.round(testPosition));
						sync();
					});
				}
				if (playRangeButton) {
					playRangeButton.addEventListener('click', function (event) {
						event.preventDefault();
						playRange();
					});
				}

				loadTester();
			}

			sync();
		});
	}

	/* ------------------------------------------------------------------ *
	 * Colour picker sync
	 * ------------------------------------------------------------------ */

	function initColorFields() {
		document.querySelectorAll('[data-mapc-color]').forEach(function (colorInput) {
			var wrap = colorInput.closest('.mapc-color-field');
			var textInput = wrap ? wrap.querySelector('[data-mapc-color-text]') : null;

			if (!textInput) {
				return;
			}

			colorInput.addEventListener('input', function () {
				textInput.value = colorInput.value;
			});

			textInput.addEventListener('change', function () {
				var value = textInput.value.trim();
				if (/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/.test(value)) {
					colorInput.value = value;
				}
			});
		});
	}

	/* ------------------------------------------------------------------ *
	 * Mixtape cues repeater
	 * ------------------------------------------------------------------ */

	function initCuesRepeater() {
		document.querySelectorAll('[data-mapc-cues]').forEach(function (container) {
			var addButton = document.querySelector('[data-mapc-cue-add]');

			function reindex() {
				container.querySelectorAll('.mapc-cue-row').forEach(function (row, index) {
					row.querySelectorAll('input').forEach(function (input) {
						var name = input.getAttribute('name') || '';
						var match = name.match(/^cues\[\d+\]\[([a-z]+)\]$/);
						if (match) {
							input.setAttribute('name', 'cues[' + index + '][' + match[1] + ']');
						}
					});
				});
			}

			function makeRow() {
				var row = document.createElement('div');
				row.className = 'mapc-cue-row';
				row.innerHTML =
					'<input type="text" class="mapc-cue-row__time" name="cues[0][time]" value="" placeholder="2:30">' +
					'<input type="text" name="cues[0][title]" value="" placeholder="Track title">' +
					'<input type="text" name="cues[0][artist]" value="" placeholder="Artist">' +
					'<input type="text" class="mapc-cue-row__label" name="cues[0][label]" value="" placeholder="Buy label">' +
					'<input type="url" name="cues[0][url]" value="" placeholder="https://">' +
					'<button type="button" class="button-link mapc-cue-row__remove" data-mapc-cue-remove>' + (L10N.remove || 'Remove') + '</button>';
				return row;
			}

			if (addButton) {
				addButton.addEventListener('click', function (event) {
					event.preventDefault();
					container.appendChild(makeRow());
					reindex();
				});
			}

			container.addEventListener('click', function (event) {
				var remove = event.target.closest('[data-mapc-cue-remove]');
				if (!remove) {
					return;
				}
				event.preventDefault();
				var row = remove.closest('.mapc-cue-row');
				if (row) {
					row.remove();
					reindex();
				}
			});
		});
	}

	/* ------------------------------------------------------------------ *
	 * Track credits (release artists / composers)
	 * ------------------------------------------------------------------ */

	function initCredits() {
		var optionsTemplate = document.querySelector('[data-mapc-artist-options]');

		document.querySelectorAll('[data-mapc-credits]').forEach(function (root) {
			var field = root.getAttribute('data-field');
			var rows = root.querySelector('[data-mapc-credits-rows]');
			var totalEl = root.querySelector('[data-mapc-credits-total]');
			var addButton = root.querySelector('[data-mapc-credit-add]');
			var newButton = root.querySelector('[data-mapc-artist-new]');

			if (!rows) {
				return;
			}

			function updateTotal() {
				var total = 0;
				var any = false;
				rows.querySelectorAll('.mapc-credit-row__pct').forEach(function (input) {
					var value = parseFloat(input.value);
					if (!isNaN(value)) {
						total += value;
						any = true;
					}
				});
				if (totalEl) {
					totalEl.textContent = any ? (L10N.percentTotal || 'Total') + ': ' + (Math.round(total * 100) / 100) + '%' : '';
					totalEl.classList.toggle('is-warning', any && Math.abs(total - 100) > 0.01);
				}
			}

			function reindex() {
				rows.querySelectorAll('.mapc-credit-row').forEach(function (row, index) {
					row.querySelectorAll('select, input').forEach(function (input) {
						var name = input.getAttribute('name') || '';
						var match = name.match(/\[\d+\]\[([a-z_]+)\]$/);
						if (match) {
							input.setAttribute('name', field + '[' + index + '][' + match[1] + ']');
						}
					});
				});
				updateTotal();
			}

			function makeRow(artistId) {
				var row = document.createElement('div');
				row.className = 'mapc-credit-row';

				var select = document.createElement('select');
				select.className = 'mapc-credit-row__artist';
				select.setAttribute('name', field + '[0][artist_id]');
				if (optionsTemplate) {
					select.innerHTML = optionsTemplate.innerHTML;
				}
				if (artistId) {
					select.value = String(artistId);
				}

				var pct = document.createElement('input');
				pct.type = 'number';
				pct.className = 'mapc-credit-row__pct';
				pct.min = '0';
				pct.max = '100';
				pct.step = '0.01';
				pct.placeholder = '%';
				pct.setAttribute('name', field + '[0][percentage]');

				var remove = document.createElement('button');
				remove.type = 'button';
				remove.className = 'button-link mapc-credit-row__remove';
				remove.setAttribute('data-mapc-credit-remove', '');
				remove.textContent = L10N.remove || 'Remove';

				row.appendChild(select);
				row.appendChild(pct);
				row.appendChild(remove);
				return row;
			}

			if (addButton) {
				addButton.addEventListener('click', function (event) {
					event.preventDefault();
					rows.appendChild(makeRow());
					reindex();
				});
			}

			function createArtist(name, select) {
				var body = new URLSearchParams();
				body.append('action', 'mapc_create_artist');
				body.append('nonce', L10N.createArtistNonce || '');
				body.append('name', name);
				fetch(L10N.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
					.then(function (response) {
						return response.json();
					})
					.then(function (result) {
						if (result && result.success && result.data) {
							var exists = false;
							Array.prototype.forEach.call(select.options, function (option) {
								if (option.value === String(result.data.id)) {
									exists = true;
								}
							});
							if (!exists) {
								var option = document.createElement('option');
								option.value = result.data.id;
								option.textContent = result.data.name;
								var addNew = select.querySelector('option[value="__new__"]');
								if (addNew) {
									select.insertBefore(option, addNew);
								} else {
									select.appendChild(option);
								}
							}
							select.value = String(result.data.id);
						} else {
							if (result && result.data && result.data.message) {
								window.alert(result.data.message);
							}
							select.value = '';
						}
					});
			}

			rows.addEventListener('change', function (event) {
				var select = event.target.closest('.mapc-credit-row__artist');
				if (!select || select.value !== '__new__') {
					return;
				}
				var name = window.prompt(L10N.newArtistPrompt || 'New artist name:');
				if (!name) {
					select.value = '';
					return;
				}
				createArtist(name, select);
			});

			rows.addEventListener('click', function (event) {
				var remove = event.target.closest('[data-mapc-credit-remove]');
				if (!remove) {
					return;
				}
				event.preventDefault();
				var row = remove.closest('.mapc-credit-row');
				if (row) {
					row.remove();
					reindex();
				}
			});

			rows.addEventListener('input', updateTotal);

			reindex();
		});
	}

	ready(function () {
		initCopy();
		initDeleteConfirm();
		initCoverPicker();
		initMediaPickers();
		initSourceSwitcher();
		initTwitchStreams();
		initLinksRepeater();
		initBuilder();
		initVisualiser();
		initClipSlider();
		initColorFields();
		initCuesRepeater();
		initCredits();
	});
})();
