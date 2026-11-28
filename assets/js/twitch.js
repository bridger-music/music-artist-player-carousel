/**
 * Music Artist Player & Carousel — Twitch live embed.
 *
 * Uses the Twitch Embed API's ONLINE/OFFLINE events to show the player only
 * while the channel is actually live. No API key, no Twitch account needed
 * for viewers.
 *
 * Multi mode adds a grid of whoever is live (thumbnails only — no players, no
 * sound). Clicking a tile swaps that channel into the featured player, and if
 * the featured stream ends the next live one takes over automatically.
 */
(function () {
	'use strict';

	var loading = null;
	var POLL_MS = 60000;

	function loadSdk() {
		if (window.Twitch && window.Twitch.Player) {
			return Promise.resolve(window.Twitch);
		}
		if (loading) {
			return loading;
		}
		loading = new Promise(function (resolve, reject) {
			var script = document.createElement('script');
			script.src = 'https://player.twitch.tv/js/embed/v1.js';
			script.async = true;
			script.onload = function () {
				resolve(window.Twitch);
			};
			script.onerror = function () {
				reject(new Error('twitch sdk'));
			};
			document.head.appendChild(script);
		});
		return loading;
	}

	function nameFor(stream) {
		return stream && (stream.label || stream.channel) ? (stream.label || stream.channel) : '';
	}

	function init() {
		var nodes = document.querySelectorAll('[data-mapc-twitch]');

		Array.prototype.forEach.call(nodes, function (node) {
			var configEl = node.querySelector('.mapc-twitch__config');
			var frame = node.querySelector('[data-mapc-twitch-frame]');
			var offline = node.querySelector('[data-mapc-twitch-offline]');
			var grid = node.querySelector('[data-mapc-twitch-grid]');
			var nowLabel = node.querySelector('[data-mapc-twitch-now-label]');

			if (!configEl || !frame) {
				return;
			}

			var config;
			try {
				config = JSON.parse(configEl.textContent);
			} catch (e) {
				return;
			}

			if (!config.parent) {
				return;
			}

			var isMulti = config.mode === 'multi';
			var hasOfflineText = !!(config.offline && config.offline.trim() !== '');
			var live = [];
			var featured = config.featured || { channel: '', label: '' };
			var manual = false;
			var player = null;
			// Channels we've seen end this session. The server probe is cached for
			// a minute, so this bridges the gap and stops us re-selecting a stream
			// that has just gone offline (e.g. after a raid).
			var recentlyOffline = {};
			var OFFLINE_GRACE_MS = 90000;
			var lastSwitchAt = 0;
			var playTimer = null;
			// Whether the viewer has actually started playback. A channel change
			// carries this over: someone who was watching keeps watching, someone
			// who never pressed play stays paused.
			var wantsPlay = false;

			function markOffline(channel) {
				if (channel) {
					recentlyOffline[channel] = Date.now();
				}
			}

			function isOffline(channel) {
				var at = recentlyOffline[channel];
				if (!at) {
					return false;
				}
				if (Date.now() - at > OFFLINE_GRACE_MS) {
					delete recentlyOffline[channel];
					return false;
				}
				return true;
			}

			// Seed from the server-rendered tiles so selecting one works before
			// the first status poll comes back.
			if (grid) {
				Array.prototype.forEach.call(grid.querySelectorAll('.mapc-twitch__tile'), function (tile) {
					var img = tile.querySelector('.mapc-twitch__thumb');
					var name = tile.querySelector('.mapc-twitch__tile-name');
					live.push({
						channel: tile.getAttribute('data-channel'),
						label: name ? name.textContent : '',
						priority: parseInt(tile.getAttribute('data-priority'), 10) || 0,
						thumb: img ? img.src : ''
					});
				});
			}

			function setOfflineState(visible) {
				if (!offline) {
					return;
				}
				offline.textContent = visible ? (config.offline || '') : '';
				offline.hidden = !visible;
			}

			function showPlayer(show) {
				frame.hidden = !show;
				node.hidden = !show && !hasOfflineText;

				if (show) {
					setOfflineState(false);
				} else if (hasOfflineText) {
					setOfflineState(true);
				}
			}

			function updateNowLabel() {
				if (!nowLabel) {
					return;
				}
				var text = nameFor(featured);
				nowLabel.textContent = text;
				nowLabel.hidden = '' === text;
			}

			function markActiveTile() {
				if (!grid) {
					return;
				}
				grid.querySelectorAll('.mapc-twitch__tile').forEach(function (tile) {
					tile.classList.toggle('is-active', tile.getAttribute('data-channel') === featured.channel);
				});
			}

			function renderGrid() {
				if (!grid) {
					return;
				}

				var wanted = {};
				live.forEach(function (stream) {
					wanted[stream.channel] = true;
					var tile = grid.querySelector('[data-channel="' + stream.channel + '"]');
					if (!tile) {
						tile = document.createElement('li');
						tile.className = 'mapc-twitch__tile';
						tile.setAttribute('data-channel', stream.channel);
						tile.innerHTML =
							'<button type="button" class="mapc-twitch__tile-button">' +
								'<span class="mapc-twitch__thumb-wrap">' +
									'<img class="mapc-twitch__thumb" alt="" loading="lazy">' +
									'<span class="mapc-twitch__live">' + ((config.i18n && config.i18n.live) || 'Live') + '</span>' +
								'</span>' +
								'<span class="mapc-twitch__tile-name"></span>' +
							'</button>';
						grid.appendChild(tile);
					}
					tile.setAttribute('data-priority', stream.priority);
					var img = tile.querySelector('.mapc-twitch__thumb');
					if (img && stream.thumb) {
						img.src = stream.thumb;
					}
					var name = tile.querySelector('.mapc-twitch__tile-name');
					if (name) {
						name.textContent = nameFor(stream);
					}
				});

				// Drop tiles for channels that are no longer live.
				grid.querySelectorAll('.mapc-twitch__tile').forEach(function (tile) {
					var channel = tile.getAttribute('data-channel');
					if (!wanted[channel] || isOffline(channel)) {
						tile.remove();
					}
				});

				markActiveTile();
			}

			/**
			 * setChannel() loads the new channel paused, so a single play() call
			 * straight after it is ignored. Nudge it until it actually takes,
			 * giving up after a few seconds.
			 */
			function resumePlayback() {
				if (playTimer) {
					window.clearInterval(playTimer);
				}

				var attempts = 0;
				playTimer = window.setInterval(function () {
					attempts++;

					if (!player || typeof player.play !== 'function' || typeof player.isPaused !== 'function') {
						window.clearInterval(playTimer);
						playTimer = null;
						return;
					}

					if (!player.isPaused()) {
						window.clearInterval(playTimer);
						playTimer = null;
						return;
					}

					player.play();

					if (attempts >= 10) {
						window.clearInterval(playTimer);
						playTimer = null;
					}
				}, 600);
			}

			function playChannel(stream, autoplay) {
				if (!player || !stream || !stream.channel) {
					return;
				}
				featured = { channel: stream.channel, label: stream.label || '' };
				lastSwitchAt = Date.now();
				updateNowLabel();
				markActiveTile();
				player.setChannel(stream.channel);
				if (autoplay) {
					resumePlayback();
				}
			}

			/**
			 * Pick who should be featured: the guest's choice while it is still
			 * live, otherwise the highest-priority live stream.
			 */
			function selectable() {
				return live.filter(function (stream) {
					return !isOffline(stream.channel);
				});
			}

			function chooseFeatured() {
				if (manual) {
					var chosen = selectable().filter(function (stream) {
						return stream.channel === featured.channel;
					})[0];
					if (chosen) {
						return chosen;
					}
					manual = false;
				}
				return selectable()[0] || null;
			}

			function refresh(initial) {
				if (!config.ajaxUrl) {
					return;
				}

				var body = new URLSearchParams();
				body.append('action', 'mapc_twitch_status');
				body.append('genre', config.genre || '');

				fetch(config.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: body
				})
					.then(function (response) {
						return response.json();
					})
					.then(function (result) {
						if (!result || !result.success || !result.data) {
							return;
						}

						live = result.data.live || [];
						renderGrid();

						var next = chooseFeatured();
						if (!next) {
							showPlayer(false);
							return;
						}

						if (!initial && next.channel === featured.channel) {
							showPlayer(true);
							return;
						}

						playChannel(next, true);
					})
					.catch(function () {
						/* keep whatever we have */
					});
			}

			loadSdk()
				.then(function (Twitch) {
					window.MAPC = window.MAPC || {};
					window.MAPC.twitch = window.MAPC.twitch || {
						players: [],
						/**
						 * Mute Twitch so the music player can be heard. Only channels
						 * that were unmuted are touched, and we remember which ones we
						 * muted so unsilence() can undo exactly that.
						 */
						silence: function () {
							this.players.forEach(function (twitchPlayer) {
								if (typeof twitchPlayer.getMuted !== 'function' || typeof twitchPlayer.setMuted !== 'function') {
									return;
								}
								if (!twitchPlayer.getMuted()) {
									twitchPlayer.__mapcMuted = true;
									twitchPlayer.setMuted(true);
								}
							});
						},
						unsilence: function () {
							this.players.forEach(function (twitchPlayer) {
								if (twitchPlayer.__mapcMuted) {
									twitchPlayer.__mapcMuted = false;
									if (typeof twitchPlayer.setMuted === 'function') {
										twitchPlayer.setMuted(false);
									}
								}
							});
						}
					};

					player = new Twitch.Player(frame, {
						channel: featured.channel,
						parent: [config.parent],
						autoplay: config.autoplay,
						muted: config.muted,
						width: '100%',
						height: '100%'
					});

					updateNowLabel();
					markActiveTile();

					window.MAPC.twitch.players.push(player);

					player.addEventListener(Twitch.Player.PLAY, function () {
						wantsPlay = true;

						// Playing Twitch takes over from the music player.
						var music = (window.MAPC && window.MAPC.instances) || [];
						music.forEach(function (instance) {
							if (instance.isPlaying && typeof instance.pause === 'function') {
								instance.pause();
							}
						});
					});
					player.addEventListener(Twitch.Player.PAUSE, function () {
						wantsPlay = false;
					});
					player.addEventListener(Twitch.Player.ONLINE, function () {
						showPlayer(true);
						// A channel that comes online after the visitor landed should
						// start playing too, so there's always something on.
						if (config.autoplay) {
							resumePlayback();
						}
					});

					player.addEventListener(Twitch.Player.OFFLINE, function () {
						// Ignore an offline for a channel we just moved away from.
						if (Date.now() - lastSwitchAt < 1500) {
							return;
						}

						// The stream ended or raided out. Stay on our own page and roll
						// onto the next live stream in the list — the lowest priority
						// channel (e.g. a 24/7 stream) is the natural last resort.
						markOffline(featured.channel);
						live = live.filter(function (stream) {
							return stream.channel !== featured.channel;
						});
						renderGrid();

						var next = chooseFeatured();
						if (next) {
							// Continue only for a viewer who was actually watching.
							playChannel(next, wantsPlay);
						} else {
							showPlayer(false);
						}

						// Reconcile with the server so the list isn't stale next time.
						refresh(false);
					});

					if (isMulti) {
						if (grid) {
							grid.addEventListener('click', function (event) {
								var button = event.target.closest('.mapc-twitch__tile-button');
								if (!button) {
									return;
								}
								var tile = button.closest('.mapc-twitch__tile');
								var channel = tile ? tile.getAttribute('data-channel') : '';
								var stream = live.filter(function (row) {
									return row.channel === channel;
								})[0];
								if (stream) {
									manual = true;
									playChannel(stream, true);
								}
							});
						}

						window.setInterval(function () {
							refresh(false);
						}, POLL_MS);
					}
				})
				.catch(function () {
					// SDK unavailable — stay hidden.
				});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
