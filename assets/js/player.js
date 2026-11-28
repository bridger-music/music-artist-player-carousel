/**
 * Music Artist Player & Carousel — frontend player.
 *
 * Vanilla JS, no dependencies. Each [music_artist_player] instance is
 * self-contained and initialised from an embedded JSON payload.
 *
 * The player is deliberately provider-agnostic: playback is delegated to
 * handlers registered on window.MAPC.providers. Adding a new audio source
 * later is a matter of calling MAPC.registerProvider(), not rewriting the
 * carousel or transport logic.
 */
(function () {
	'use strict';

	if (window.MAPC && window.MAPC.__ready) {
		return;
	}

	var providers = {};

	window.MAPC = window.MAPC || {};
	window.MAPC.providers = providers;
	window.MAPC.instances = window.MAPC.instances || [];
	window.MAPC.__ready = true;

	/**
	 * Register an audio provider.
	 *
	 * A provider must expose create(track, ctx) returning an engine with
	 * optional play/pause/stop/seek/destroy methods and a supportsProgress
	 * flag.
	 *
	 * @param {string} id      Provider id matching the PHP provider id.
	 * @param {Object} handler Provider implementation.
	 */
	window.MAPC.registerProvider = function (id, handler) {
		providers[id] = handler;
	};

	/* ---------------------------------------------------------------- *
	 * Helpers
	 * ---------------------------------------------------------------- */

	function el(tag, className, attrs) {
		var node = document.createElement(tag);
		if (className) {
			node.className = className;
		}
		if (attrs) {
			Object.keys(attrs).forEach(function (key) {
				if (key === 'text') {
					node.textContent = attrs[key];
				} else if (key === 'html') {
					node.innerHTML = attrs[key];
				} else {
					node.setAttribute(key, attrs[key]);
				}
			});
		}
		return node;
	}

	function formatTime(seconds) {
		if (!isFinite(seconds) || seconds < 0) {
			seconds = 0;
		}
		var total = Math.floor(seconds);
		var mins = Math.floor(total / 60);
		var secs = total % 60;
		return mins + ':' + (secs < 10 ? '0' : '') + secs;
	}

	/**
	 * Compose a buy label from optional parts, e.g. "🛒 Buy £0.99".
	 * Any part can be omitted: "Buy", "Buy £0.99", "🛒 Buy".
	 */
	function formatBuyLabel(price, symbol, label) {
		var parts = [];
		if (symbol) {
			parts.push(symbol);
		}
		if (label) {
			parts.push(label);
		}
		if (price) {
			parts.push(price);
		}
		return parts.join(' ');
	}

	var SHARE_NETWORKS = {
		facebook: 'Facebook',
		x: 'X',
		whatsapp: 'WhatsApp',
		telegram: 'Telegram',
		linkedin: 'LinkedIn',
		reddit: 'Reddit',
		email: 'Email',
		copy: 'Copy link'
	};

	/**
	 * Position a popup against the viewport so a scrolling/clipping ancestor
	 * (the playlist) can't crop it.
	 */
	function placeFloatingPopup(anchor, popup) {
		// Park it first so the measurement isn't affected by the old position.
		popup.style.position = 'fixed';
		popup.style.bottom = 'auto';
		popup.style.left = '0px';
		popup.style.top = '0px';

		var rect = anchor.getBoundingClientRect();
		var width = popup.offsetWidth;
		var height = popup.offsetHeight;
		var left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
		var top = rect.top - height - 8;

		if (top < 8) {
			top = rect.bottom + 8;
		}
		if (height) {
			top = Math.min(top, window.innerHeight - height - 8);
		}

		popup.style.left = left + 'px';
		popup.style.top = Math.max(8, top) + 'px';
	}

	function buildShareUrl(network, url, title) {
		var u = encodeURIComponent(url);
		var t = encodeURIComponent(title || '');
		switch (network) {
			case 'facebook':
				return 'https://www.facebook.com/sharer/sharer.php?u=' + u;
			case 'x':
				return 'https://twitter.com/intent/tweet?url=' + u + '&text=' + t;
			case 'whatsapp':
				return 'https://api.whatsapp.com/send?text=' + t + '%20' + u;
			case 'telegram':
				return 'https://t.me/share/url?url=' + u + '&text=' + t;
			case 'linkedin':
				return 'https://www.linkedin.com/sharing/share-offsite/?url=' + u;
			case 'reddit':
				return 'https://www.reddit.com/submit?url=' + u + '&title=' + t;
			case 'email':
				return 'mailto:?subject=' + t + '&body=' + u;
		}
		return '';
	}

	function copyToClipboard(text) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text);
		}
	}

	/**
	 * Preview-clip helpers. A track may define a start and/or end (seconds);
	 * 0 means "no bound".
	 */
	function clipStart(track) {
		return track && track.clip && track.clip.start > 0 ? track.clip.start : 0;
	}

	function clipEnd(track) {
		return track && track.clip && track.clip.end > 0 ? track.clip.end : 0;
	}

	function seekAudio(audio, seconds) {
		try {
			audio.currentTime = seconds;
		} catch (e) {
			/* metadata may not be ready yet */
		}
	}

	/**
	 * Seek only when the media is ready for it.
	 *
	 * Streamed (protected) sources can report an empty seekable range until
	 * enough of the file has been fetched, so seeking once on loadedmetadata
	 * can silently miss the clip start. This returns false when the target is
	 * not seekable yet so callers can retry on canplay/progress.
	 *
	 * @param {HTMLAudioElement} audio   Audio element.
	 * @param {number}           seconds Target time.
	 * @return {boolean} Whether the seek was applied.
	 */
	function trySeek(audio, seconds) {
		if (seconds <= 0) {
			return false;
		}
		try {
			if (audio.seekable && audio.seekable.length > 0) {
				if (audio.seekable.end(audio.seekable.length - 1) < seconds) {
					return false;
				}
			} else if (!(isFinite(audio.duration) && audio.duration > 0)) {
				return false;
			}
			audio.currentTime = seconds;
			return true;
		} catch (e) {
			return false;
		}
	}

	/**
	 * Build a volume fader that works for any source.
	 *
	 * The caller supplies how to read the position/duration and how to set the
	 * volume, so the same logic drives <audio> elements and the SoundCloud
	 * widget alike. Fade out finishes at the clip end (if set) or the natural
	 * end of the track.
	 *
	 * @param {Object} config Fader configuration.
	 * @return {Object}
	 */
	function createFader(config) {
		var timer = null;

		function tick() {
			var position = config.getPosition();
			var duration = config.getDuration();
			var volume = 1;

			if (config.fadeIn > 0 && position < config.start + config.fadeIn) {
				volume = Math.max(0, (position - config.start) / config.fadeIn);
			}

			var endAt = config.end > 0 ? config.end : duration;
			if (config.fadeOut > 0 && endAt > 0 && position > endAt - config.fadeOut) {
				volume = Math.min(volume, Math.max(0, (endAt - position) / config.fadeOut));
			}

			config.setVolume(Math.max(0, Math.min(1, volume)));
		}

		return {
			active: config.fadeIn > 0 || config.fadeOut > 0,
			start: function () {
				if (timer || !this.active) {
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

	var audiusHostPromise = null;

	/**
	 * Discover an Audius discovery node so we can resolve a track and stream
	 * it through a plain <audio> element (which is what makes preview clips
	 * and progress work). Falls back to a well-known node.
	 *
	 * @return {Promise<string>}
	 */
	function getAudiusHost() {
		if (audiusHostPromise) {
			return audiusHostPromise;
		}
		audiusHostPromise = fetch('https://api.audius.co')
			.then(function (response) {
				return response.json();
			})
			.then(function (data) {
				if (data && data.data && data.data.length) {
					return data.data[0];
				}
				return 'https://discoveryprovider.audius.co';
			})
			.catch(function () {
				return 'https://discoveryprovider.audius.co';
			});
		return audiusHostPromise;
	}

	/**
	 * Resolve an Audius track URL to a direct streaming URL.
	 *
	 * @param {string} url Canonical Audius track URL.
	 * @return {Promise<string>}
	 */
	function resolveAudiusStream(url) {
		return getAudiusHost().then(function (host) {
			var resolveUrl = host + '/v1/resolve?app_name=MusicArtistPlayer&url=' + encodeURIComponent(url);
			return fetch(resolveUrl)
				.then(function (response) {
					return response.json();
				})
				.then(function (data) {
					var id = data && data.data ? data.data.id : null;
					if (!id) {
						throw new Error('Audius resolve failed');
					}
					return host + '/v1/tracks/' + id + '/stream?app_name=MusicArtistPlayer';
				});
		});
	}

	var scSdkPromise = null;

	/**
	 * Lazily load the SoundCloud Widget API — only ever requested the first
	 * time a SoundCloud track is actually played.
	 *
	 * @return {Promise} Resolves with window.SC.
	 */
	function loadSoundCloudSdk() {
		if (window.SC && window.SC.Widget) {
			return Promise.resolve(window.SC);
		}
		if (scSdkPromise) {
			return scSdkPromise;
		}
		scSdkPromise = new Promise(function (resolve, reject) {
			var script = document.createElement('script');
			script.src = 'https://w.soundcloud.com/player/api.js';
			script.async = true;
			script.onload = function () {
				resolve(window.SC);
			};
			script.onerror = function () {
				reject(new Error('SoundCloud SDK failed to load'));
			};
			document.head.appendChild(script);
		});
		return scSdkPromise;
	}

	var ytApiPromise = null;

	/**
	 * Lazily load the YouTube IFrame Player API — only when a YouTube track
	 * is actually played.
	 *
	 * @return {Promise} Resolves with window.YT.
	 */
	function loadYouTubeApi() {
		if (window.YT && window.YT.Player) {
			return Promise.resolve(window.YT);
		}
		if (ytApiPromise) {
			return ytApiPromise;
		}
		ytApiPromise = new Promise(function (resolve) {
			var previous = window.onYouTubeIframeAPIReady;
			window.onYouTubeIframeAPIReady = function () {
				if (typeof previous === 'function') {
					previous();
				}
				resolve(window.YT);
			};
			var script = document.createElement('script');
			script.src = 'https://www.youtube.com/iframe_api';
			script.async = true;
			document.head.appendChild(script);
		});
		return ytApiPromise;
	}

	/* ---------------------------------------------------------------- *
	 * Built-in providers
	 * ---------------------------------------------------------------- */

	providers.local = {
		supportsProgress: true,
		create: function (track, ctx) {
			var audio = new Audio();
			audio.controls = true;
			audio.preload = 'metadata';
			audio.src = track.source.src;
			ctx.sourceBarEl.innerHTML = '';
			ctx.sourceBarEl.appendChild(audio);

			var start = clipStart(track);
			var end = clipEnd(track);
			var fade = ctx.settings || {};
			var fadeScale = 1;
			function applyVolume() {
				var user = ctx.getVolume ? ctx.getVolume() : 1;
				audio.volume = Math.max(0, Math.min(1, user * fadeScale));
			}
			var fader = createFader({
				fadeIn: fade.fadeIn || 0,
				fadeOut: fade.fadeOut || 0,
				start: start,
				end: end,
				getPosition: function () {
					return audio.currentTime;
				},
				getDuration: function () {
					return audio.duration || 0;
				},
				setVolume: function (scale) {
					fadeScale = scale;
					applyVolume();
				}
			});

			function ensureStart() {
				if (start > 0 && audio.currentTime < start - 0.15) {
					trySeek(audio, start);
				}
			}

			audio.addEventListener('loadedmetadata', function () {
				ensureStart();
				ctx.onProgress(audio.currentTime, audio.duration || 0);
			});
			audio.addEventListener('canplay', ensureStart);
			audio.addEventListener('progress', ensureStart);
			audio.addEventListener('play', function () {
				if (end > 0 && audio.currentTime >= end) {
					trySeek(audio, start > 0 ? start : 0);
				} else {
					ensureStart();
				}
			});
			audio.addEventListener('timeupdate', function () {
				if (end > 0 && audio.currentTime >= end) {
					audio.pause();
					ctx.onClipEnd();
					return;
				}
				ctx.onProgress(audio.currentTime, audio.duration || 0);
			});
			audio.addEventListener('ended', function () {
				ctx.onEnded();
			});
			audio.addEventListener('error', function () {
				ctx.onError();
			});

			return {
				supportsProgress: true,
				applyVolume: applyVolume,
				play: function () {
					ensureStart();
					var result = audio.play();
					if (result && result.catch) {
						result.catch(function (error) {
							// Autoplay blocking is not an error — just show as paused.
							if (error && error.name === 'NotAllowedError') {
								ctx.onPause();
							} else {
								ctx.onError();
							}
						});
					}
					fader.start();
				},
				pause: function () {
					audio.pause();
					fader.stop();
				},
				stop: function () {
					audio.pause();
					fader.stop();
					fader.reset();
					try {
						audio.currentTime = 0;
					} catch (e) {
						/* ignore */
					}
				},
				seek: function (ratio) {
					if (audio.duration) {
						audio.currentTime = ratio * audio.duration;
						return true;
					}
					return false;
				},
				skip: function (delta) {
					seekAudio(audio, Math.max(0, audio.currentTime + delta));
				},
				destroy: function () {
					audio.pause();
					fader.stop();
					audio.removeAttribute('src');
					try {
						audio.load();
					} catch (e) {
						/* ignore */
					}
				}
			};
		}
	};

	providers.soundcloud = {
		supportsProgress: true,
		create: function (track, ctx) {
			var iframe = el('iframe', null, {
				width: '100%',
				height: '166',
				frameborder: '0',
				scrolling: 'no',
				allow: 'autoplay',
				title: track.title
			});
			iframe.src = track.source.embed;

			ctx.sourceBarEl.innerHTML = '';
			ctx.sourceBarEl.appendChild(iframe);

			var widget = null;
			var ready = false;
			var readyTimer = null;
			var wantsPlay = false;
			var destroyed = false;
			var clipEnded = false;
			var start = clipStart(track);
			var end = clipEnd(track);

			var lastPosition = 0;
			var lastDuration = 0;
			var lastProgressAt = 0;
			var fade = ctx.settings || {};
			var fadeScale = 1;
			function applyVolume() {
				if (widget) {
					var user = ctx.getVolume ? ctx.getVolume() : 1;
					widget.setVolume(Math.round(Math.max(0, Math.min(1, user * fadeScale)) * 100));
				}
			}

			/**
			 * Cache the widget's duration. PLAY_PROGRESS doesn't include it, and
			 * the cue system (and the progress bar) need it to convert a seek to
			 * a ratio.
			 */
			function readDuration() {
				if (!widget || typeof widget.getDuration !== 'function') {
					return;
				}
				widget.getDuration(function (ms) {
					if (ms) {
						lastDuration = ms / 1000;
					}
				});
			}
			var fader = createFader({
				fadeIn: fade.fadeIn || 0,
				fadeOut: fade.fadeOut || 0,
				start: start,
				end: end,
				getPosition: function () {
					if (!lastProgressAt) {
						return lastPosition;
					}
					// Interpolate between PLAY_PROGRESS events for a smooth fade.
					var drift = (Date.now() - lastProgressAt) / 1000;
					var estimate = lastPosition + drift;
					return lastDuration > 0 ? Math.min(lastDuration, estimate) : estimate;
				},
				getDuration: function () {
					return lastDuration;
				},
				setVolume: function (scale) {
					fadeScale = scale;
					applyVolume();
				}
			});

			loadSoundCloudSdk()
				.then(function (SC) {
					if (destroyed) {
						return;
					}
					widget = SC.Widget(iframe);

					// A widget that loads but never becomes ready is silent otherwise:
					// no progress, so cues can never highlight or jump.
					readyTimer = window.setTimeout(function () {
						if (!ready && !destroyed) {
							ctx.setStatus((ctx.i18n && ctx.i18n.embedBlocked) || '');
						}
					}, 8000);

					widget.bind(SC.Widget.Events.READY, function () {
						ready = true;
						if (readyTimer) {
							window.clearTimeout(readyTimer);
							readyTimer = null;
						}
						// The widget's PLAY_PROGRESS event carries only the position,
						// so fetch the duration once here.
						readDuration();
						if (start > 0) {
							window.setTimeout(function () {
								if (widget && !destroyed) {
									widget.seekTo(start * 1000);
								}
							}, 300);
						}
						if (wantsPlay) {
							widget.play();
						}
					});
					widget.bind(SC.Widget.Events.PLAY, function () {
						ctx.onPlay();
						fader.start();
					});
					widget.bind(SC.Widget.Events.PAUSE, function () {
						lastProgressAt = 0;
						fader.stop();
						ctx.onPause();
					});
					widget.bind(SC.Widget.Events.FINISH, function () {
						ctx.onEnded();
					});
					widget.bind(SC.Widget.Events.PLAY_PROGRESS, function (data) {
						var position = (data.currentPosition || 0) / 1000;

						// Older SDK builds included duration here; current ones don't.
						if (data.duration) {
							lastDuration = data.duration / 1000;
						} else if (!lastDuration) {
							readDuration();
						}

						lastPosition = position;
						lastProgressAt = Date.now();
						if (end > 0 && position >= end) {
							clipEnded = true;
							widget.pause();
							ctx.onClipEnd();
							return;
						}
						ctx.onProgress(position, lastDuration);
					});
				})
				.catch(function () {
					ctx.onError();
				});

			return {
				supportsProgress: true,
				applyVolume: applyVolume,
				play: function () {
					wantsPlay = true;
					if (widget) {
						if (clipEnded) {
							clipEnded = false;
							widget.seekTo(start > 0 ? start * 1000 : 0);
						}
						widget.play();
					}
					fader.start();
				},
				pause: function () {
					wantsPlay = false;
					lastProgressAt = 0;
					fader.stop();
					if (widget) {
						widget.pause();
					}
				},
				stop: function () {
					wantsPlay = false;
					lastProgressAt = 0;
					fader.stop();
					fader.reset();
					if (widget) {
						widget.pause();
					}
				},
				seek: function (ratio) {
					if (ready && widget && widget.getDuration) {
						widget.getDuration(function (duration) {
							if (duration) {
								widget.seekTo(ratio * duration);
							}
						});
						return true;
					}
					return false;
				},
				skip: function (delta) {
					if (widget && widget.getPosition) {
						widget.getPosition(function (ms) {
							widget.seekTo(Math.max(0, ms + delta * 1000));
						});
					}
				},
				destroy: function () {
					destroyed = true;
					if (readyTimer) {
						window.clearTimeout(readyTimer);
						readyTimer = null;
					}
					fader.stop();
					try {
						if (widget) {
							widget.pause();
						}
					} catch (e) {
						/* ignore */
					}
					ctx.sourceBarEl.innerHTML = '';
				}
			};
		}
	};

	providers.audius = {
		supportsProgress: true,
		create: function (track, ctx) {
			var start = clipStart(track);
			var end = clipEnd(track);
			var audio = new Audio();
			audio.controls = true;
			var destroyed = false;
			var ready = false;
			var wantsPlay = false;
			var usedFallback = false;
			ctx.sourceBarEl.innerHTML = '';
			ctx.sourceBarEl.appendChild(audio);
			var fade = ctx.settings || {};
			var fadeScale = 1;
			function applyVolume() {
				var user = ctx.getVolume ? ctx.getVolume() : 1;
				audio.volume = Math.max(0, Math.min(1, user * fadeScale));
			}
			var fader = createFader({
				fadeIn: fade.fadeIn || 0,
				fadeOut: fade.fadeOut || 0,
				start: start,
				end: end,
				getPosition: function () {
					return audio.currentTime;
				},
				getDuration: function () {
					return audio.duration || 0;
				},
				setVolume: function (scale) {
					fadeScale = scale;
					applyVolume();
				}
			});

			function embedFallback() {
				if (usedFallback || destroyed) {
					return;
				}
				usedFallback = true;
				var iframe = el('iframe', null, {
					width: '100%',
					height: '160',
					frameborder: '0',
					allow: 'autoplay',
					title: track.title
				});
				iframe.src = track.source.embed;
				ctx.sourceBarEl.innerHTML = '';
				ctx.sourceBarEl.appendChild(iframe);
				if (wantsPlay) {
					ctx.onPlay();
				}
			}

			function ensureStart() {
				if (start > 0 && audio.currentTime < start - 0.15) {
					trySeek(audio, start);
				}
			}

			function bindAudio() {
				audio.addEventListener('loadedmetadata', function () {
					ensureStart();
					ctx.onProgress(audio.currentTime, audio.duration || 0);
				});
				audio.addEventListener('canplay', ensureStart);
				audio.addEventListener('progress', ensureStart);
				audio.addEventListener('play', function () {
					if (end > 0 && audio.currentTime >= end) {
						trySeek(audio, start > 0 ? start : 0);
					} else {
						ensureStart();
					}
				});
				audio.addEventListener('timeupdate', function () {
					if (end > 0 && audio.currentTime >= end) {
						audio.pause();
						ctx.onClipEnd();
						return;
					}
					ctx.onProgress(audio.currentTime, audio.duration || 0);
				});
				audio.addEventListener('ended', function () {
					ctx.onEnded();
				});
				audio.addEventListener('error', function () {
					embedFallback();
				});
			}

			function playAudio() {
				ensureStart();
				var result = audio.play();
				if (result && result.catch) {
					result.catch(function (error) {
						if (error && error.name === 'NotAllowedError') {
							ctx.onPause();
						} else {
							embedFallback();
						}
					});
				}
				fader.start();
			}

			resolveAudiusStream(track.source.source)
				.then(function (streamUrl) {
					if (destroyed) {
						return;
					}
					audio.src = streamUrl;
					bindAudio();
					ready = true;
					if (wantsPlay) {
						playAudio();
					}
				})
				.catch(function () {
					embedFallback();
				});

			return {
				supportsProgress: true,
				applyVolume: applyVolume,
				play: function () {
					wantsPlay = true;
					if (usedFallback) {
						return;
					}
					if (ready) {
						playAudio();
					}
				},
				pause: function () {
					wantsPlay = false;
					fader.stop();
					audio.pause();
				},
				stop: function () {
					wantsPlay = false;
					fader.stop();
					fader.reset();
					audio.pause();
					try {
						audio.currentTime = 0;
					} catch (e) {
						/* ignore */
					}
				},
				seek: function (ratio) {
					if (audio.duration) {
						audio.currentTime = ratio * audio.duration;
						return true;
					}
					return false;
				},
				skip: function (delta) {
					seekAudio(audio, Math.max(0, audio.currentTime + delta));
				},
				destroy: function () {
					destroyed = true;
					fader.stop();
					audio.pause();
					audio.removeAttribute('src');
					ctx.sourceBarEl.innerHTML = '';
				}
			};
		}
	};

	providers.youtube = {
		supportsProgress: true,
		create: function (track, ctx) {
			var start = clipStart(track);
			var end = clipEnd(track);
			var audioOnly = !(track.source && track.source.showVideo);
			var container = el('div', 'mapc-youtube' + (audioOnly ? ' mapc-youtube--audio-only' : ''));
			ctx.sourceBarEl.innerHTML = '';
			ctx.sourceBarEl.appendChild(container);

			var player = null;
			var ready = false;
			var playing = false;
			var wantsPlay = false;
			var destroyed = false;
			var clipEnded = false;
			var fade = ctx.settings || {};
			var fadeScale = 1;

			function applyVolume() {
				if (player && typeof player.setVolume === 'function') {
					var user = ctx.getVolume ? ctx.getVolume() : 1;
					player.setVolume(Math.round(Math.max(0, Math.min(1, user * fadeScale)) * 100));
				}
			}

			var fader = createFader({
				fadeIn: fade.fadeIn || 0,
				fadeOut: fade.fadeOut || 0,
				start: start,
				end: end,
				getPosition: function () {
					return player && typeof player.getCurrentTime === 'function' ? player.getCurrentTime() : 0;
				},
				getDuration: function () {
					return player && typeof player.getDuration === 'function' ? player.getDuration() : 0;
				},
				setVolume: function (scale) {
					fadeScale = scale;
					applyVolume();
				}
			});

			loadYouTubeApi().then(function (YT) {
				if (destroyed) {
					return;
				}
				player = new YT.Player(container, {
					videoId: track.source.videoId,
					playerVars: {
						autoplay: 0,
						controls: 1,
						modestbranding: 1,
						rel: 0,
						playsinline: 1
					},
					events: {
						onReady: function () {
							ready = true;
							applyVolume();
							if (wantsPlay) {
								player.playVideo();
							}
						},
						onStateChange: function (event) {
							if (event.data === YT.PlayerState.PLAYING) {
								playing = true;
								ctx.onPlay();
								fader.start();
								if (start > 0 && player.getCurrentTime() < start - 0.5) {
									player.seekTo(start, true);
								}
							} else if (event.data === YT.PlayerState.PAUSED) {
								playing = false;
								fader.stop();
								ctx.onPause();
							} else if (event.data === YT.PlayerState.ENDED) {
								playing = false;
								fader.stop();
								ctx.onEnded();
							}
						},
						onError: function () {
							ctx.onError();
						}
					}
				});
			}).catch(function () {
				ctx.onError();
			});

			var timer = window.setInterval(function () {
				if (destroyed || !ready || !player || typeof player.getCurrentTime !== 'function') {
					return;
				}
				var position = player.getCurrentTime() || 0;
				var duration = player.getDuration() || 0;
				if (playing && end > 0 && position >= end) {
					player.pauseVideo();
					clipEnded = true;
					ctx.onClipEnd();
					return;
				}
				ctx.onProgress(position, duration);
			}, 250);

			return {
				supportsProgress: true,
				applyVolume: applyVolume,
				play: function () {
					wantsPlay = true;
					if (ready && player) {
						if (clipEnded) {
							clipEnded = false;
							player.seekTo(start > 0 ? start : 0, true);
						}
						player.playVideo();
					}
				},
				pause: function () {
					wantsPlay = false;
					if (player && typeof player.pauseVideo === 'function') {
						player.pauseVideo();
					}
				},
				stop: function () {
					wantsPlay = false;
					fader.stop();
					fader.reset();
					if (player && typeof player.pauseVideo === 'function') {
						player.pauseVideo();
					}
				},
				seek: function (ratio) {
					if (ready && player && typeof player.getDuration === 'function') {
						var duration = player.getDuration();
						if (duration) {
							player.seekTo(ratio * duration, true);
							return true;
						}
					}
					return false;
				},
				skip: function (delta) {
					if (player && typeof player.getCurrentTime === 'function') {
						player.seekTo(Math.max(0, player.getCurrentTime() + delta), true);
					}
				},
				destroy: function () {
					destroyed = true;
					window.clearInterval(timer);
					fader.stop();
					try {
						if (player && typeof player.destroy === 'function') {
							player.destroy();
						}
					} catch (e) {
						/* ignore */
					}
					ctx.sourceBarEl.innerHTML = '';
				}
			};
		}
	};

	/* ---------------------------------------------------------------- *
	 * Player
	 * ---------------------------------------------------------------- */

	function Player(root) {
		this.root = root;
		this.data = JSON.parse(root.querySelector('.mapc-player__data').textContent);
		this.tracks = this.data.tracks || [];
		this.index = 0;
		this.engine = null;
		this.engineToken = 0;
		this.isPlaying = false;
		this.seeking = false;
		this.volume = 1;
		this.cues = this.data.cues || [];
		this.cueIndex = -1;
		this.pendingSeek = null;

		var settings = this.data.settings || {};
		this.settings = {
			playPosition: settings.play_position || 'cover',
			playShape: settings.play_shape || 'circle',
			playSize: settings.play_size || 'medium',
			playerMode: settings.player_mode || 'full',
			coverShape: settings.cover_shape || 'square',
			playbarPosition: settings.playbar_position || 'under_carousel',
			showSkip: settings.show_skip !== 'no',
			skipSeconds: parseInt(settings.skip_seconds, 10) || 15,
			fadeIn: parseFloat(settings.fade_in) || 0,
			fadeOut: parseFloat(settings.fade_out) || 0,
			playlistThumbs: settings.playlist_thumbs !== 'no'
		};

		if (!this.tracks.length) {
			return;
		}

		if (window.MAPC.instances) {
			window.MAPC.instances.push(this);
		}

		this.build();
		this.bind();
		this.update(0);

		if (this.data.autoplay) {
			this.play();
		}
	}

	Player.prototype.build = function () {
		var self = this;
		var i18n = this.data.i18n;
		var app = this.root.querySelector('.mapc-player__app');
		app.innerHTML = '';

		var carousel = el('div', 'mapc-carousel');
		var stage = el('div', 'mapc-stage');
		var track = el('div', 'mapc-track');

		this.slideEls = [];
		this.tracks.forEach(function (trackData, i) {
			var slide = self.createSlide(i);
			self.slideEls.push(slide);
			track.appendChild(slide);
		});

		this.trackEl = track;
		this.stageEl = stage;
		stage.appendChild(track);

		this.coverPlay = el('button', 'mapc-cover-play', {
			type: 'button',
			'aria-label': i18n.play
		});
		this.coverPlayIcon = el('span', 'mapc-play__icon');
		this.coverPlay.appendChild(this.coverPlayIcon);

		this.prevBtn = el('button', 'mapc-nav mapc-nav--prev', {
			type: 'button',
			'aria-label': i18n.prev,
			html: '&#8249;'
		});
		this.nextBtn = el('button', 'mapc-nav mapc-nav--next', {
			type: 'button',
			'aria-label': i18n.next,
			html: '&#8250;'
		});

		stage.appendChild(this.prevBtn);
		stage.appendChild(this.nextBtn);
		stage.appendChild(this.coverPlay);

		carousel.appendChild(stage);

		// Little waveform under the cover showing play status.
		this.waveformEl = el('div', 'mapc-waveform', {
			'data-mapc-waveform': '',
			'aria-hidden': 'true'
		});
		this.waveBars = [];
		for (var b = 0; b < 48; b++) {
			var bar = el('span', 'mapc-waveform__bar');
			bar.style.animationDelay = (b * 0.035) + 's';
			this.waveBars.push(bar);
			this.waveformEl.appendChild(bar);
		}
		carousel.appendChild(this.waveformEl);

		// The source's own player (SoundCloud widget, native audio controls).
		this.sourceBarEl = el('div', 'mapc-sourcebar', { 'data-mapc-sourcebar': '' });
		carousel.appendChild(this.sourceBarEl);

		// Playlist — click a track to move the carousel to it and play.
		if (this.data.mixtape) {
			this.cueEls = [];
			this.playlistEl = el('ul', 'mapc-playlist mapc-cues');
			this.cues.forEach(function (cue, i) {
				var li = el('li', 'mapc-cue');
				var btn = el('button', 'mapc-cue__button', { type: 'button' });
				btn.appendChild(el('span', 'mapc-cue__time', { text: formatTime(cue.time) }));
				var label = el('span', 'mapc-cue__label');
				label.appendChild(el('span', 'mapc-cue__title', { text: cue.title || '' }));
				if (cue.artist) {
					label.appendChild(el('span', 'mapc-cue__artist', { text: cue.artist }));
				}
				btn.appendChild(label);
				btn.addEventListener('click', function () {
					self.goCue(cue.time);
				});
				li.appendChild(btn);

				if (cue.url) {
					li.appendChild(el('a', 'mapc-playlist__buy', {
						href: cue.url,
						target: '_blank',
						rel: 'noopener noreferrer',
						text: cue.label || (self.data.i18n.buy || 'Buy')
					}));
				}

				self.cueEls.push(li);
				self.playlistEl.appendChild(li);
			});
			carousel.appendChild(this.playlistEl);
		} else {
			this.playlistEl = el('ul', 'mapc-playlist');
			this.playlistItems = [];
			this.tracks.forEach(function (trackData, i) {
				var item = self.createPlaylistItem(trackData, i);
				self.playlistItems.push(item);
				self.playlistEl.appendChild(item);
			});
			carousel.appendChild(this.playlistEl);
		}

		this.carousel = carousel;

		var body = el('div', 'mapc-body');
		var meta = el('div', 'mapc-meta');

		this.releaseEl = el('p', 'mapc-release');
		this.titleEl = el('h3', 'mapc-title');
		this.artistEl = el('p', 'mapc-artist');
		this.descEl = el('p', 'mapc-desc');
		this.previewEl = el('span', 'mapc-preview');
		this.previewEl.hidden = true;
		meta.appendChild(this.releaseEl);
		meta.appendChild(this.titleEl);
		meta.appendChild(this.artistEl);
		meta.appendChild(this.previewEl);
		meta.appendChild(this.descEl);

		var controls = el('div', 'mapc-controls');
		this.playBtn = el('button', 'mapc-play', {
			type: 'button',
			'aria-label': i18n.play
		});
		this.playIcon = el('span', 'mapc-play__icon');
		this.playBtn.appendChild(this.playIcon);

		this.backBtn = el('button', 'mapc-skip mapc-skip--back', {
			type: 'button',
			'aria-label': (i18n.back || 'Jump back') + ' ' + this.settings.skipSeconds + 's'
		});
		this.backBtn.appendChild(document.createTextNode('\u2212' + this.settings.skipSeconds + 's'));
		this.fwdBtn = el('button', 'mapc-skip mapc-skip--forward', {
			type: 'button',
			'aria-label': (i18n.forward || 'Jump forward') + ' ' + this.settings.skipSeconds + 's'
		});
		this.fwdBtn.appendChild(document.createTextNode('+' + this.settings.skipSeconds + 's'));

		var progress = el('div', 'mapc-progress');
		this.seek = el('input', 'mapc-seek', {
			type: 'range',
			min: '0',
			max: '1000',
			step: '1',
			value: '0',
			'aria-label': 'Seek'
		});
		this.timeEl = el('div', 'mapc-time');
		this.currentTimeEl = el('span', 'mapc-time__current', { text: '0:00' });
		this.durationEl = el('span', 'mapc-time__duration', { text: '0:00' });
		this.timeEl.appendChild(this.currentTimeEl);
		this.timeEl.appendChild(document.createTextNode(' / '));
		this.timeEl.appendChild(this.durationEl);
		progress.appendChild(this.seek);
		progress.appendChild(this.timeEl);
		this.progressEl = progress;

		controls.appendChild(this.backBtn);
		controls.appendChild(this.playBtn);
		controls.appendChild(this.fwdBtn);
		controls.appendChild(progress);

		this.volumeEl = el('input', 'mapc-volume', {
			type: 'range',
			min: '0',
			max: '100',
			step: '1',
			value: '100',
			'aria-label': i18n.volume || 'Volume'
		});
		controls.appendChild(this.volumeEl);

		this.controlsEl = controls;

		this.buyEl = el('a', 'mapc-buy');
		this.buyEl.hidden = true;

		this.statusEl = el('p', 'mapc-status');
		this.statusEl.hidden = true;

		this.linksEl = el('ul', 'mapc-links');
		this.linksEl.hidden = true;

		this.shareEl = this.buildShare();

		body.appendChild(meta);
		body.appendChild(controls);
		body.appendChild(this.buyEl);
		if (this.shareEl) {
			body.appendChild(this.shareEl);
		}
		body.appendChild(this.statusEl);
		body.appendChild(this.linksEl);

		this.dotsEl = el('div', 'mapc-dots');
		this.tracks.forEach(function (track, i) {
			var dot = el('button', 'mapc-dot', {
				type: 'button',
				'aria-label': track.title
			});
			dot.addEventListener('click', function () {
				self.go(i);
			});
			self.dotsEl.appendChild(dot);
		});

		app.appendChild(carousel);
		app.appendChild(body);
		app.appendChild(this.dotsEl);

		this.applyTypography();
		this.applySettings();
	};

	/**
	 * Apply the Typography settings to the track title / artist as inline
	 * styles. Anything left blank is not set at all, so the theme's own h3 and
	 * paragraph styles win.
	 */
	Player.prototype.applyTypography = function () {
		var settings = this.data.settings || {};

		var titleSize = parseInt(settings.title_size, 10) || 0;
		var artistSize = parseInt(settings.artist_size, 10) || 0;

		if (titleSize > 0 && this.titleEl) {
			this.titleEl.style.fontSize = titleSize + 'px';
		}
		if (artistSize > 0 && this.artistEl) {
			this.artistEl.style.fontSize = artistSize + 'px';
		}
		if (settings.font_color) {
			if (this.titleEl) {
				this.titleEl.style.color = settings.font_color;
			}
			if (this.artistEl) {
				this.artistEl.style.color = settings.font_color;
			}
		}
	};

	Player.prototype.applySettings = function () {
		var settings = this.settings;
		// In "cover only" mode the play button always sits on the cover.
		var coverMode = settings.playPosition === 'cover' || settings.playerMode === 'cover';

		this.coverPlay.hidden = !coverMode;
		this.playBtn.hidden = coverMode;
		this.backBtn.hidden = !settings.showSkip;
		this.fwdBtn.hidden = !settings.showSkip;

		if (settings.playbarPosition === 'page_bottom') {
			this.setupDock('source');
		} else if (settings.playbarPosition === 'both') {
			this.setupDock('controls');
		}
	};

	Player.prototype.setupDock = function (mode) {
		if (window.MAPC.__docked || this.dockEl) {
			return;
		}
		window.MAPC.__docked = true;

		var dock = el('div', 'mapc-dock');
		var inner = el('div', 'mapc-dock__inner');
		this.dockTitle = el('div', 'mapc-dock__title');
		inner.appendChild(this.dockTitle);

		if (mode === 'source') {
			inner.appendChild(this.sourceBarEl);
		}
		inner.appendChild(this.controlsEl);
		// The dock needs its own play button even in cover-only mode.
		this.playBtn.hidden = false;

		var dockShare = this.buildShare();
		if (dockShare) {
			dockShare.classList.add('mapc-dock__share');
			inner.appendChild(dockShare);
		}

		dock.appendChild(inner);

		// The dock lives outside the player, so carry the theme variables over.
		var inline = this.root.getAttribute('style');
		if (inline) {
			dock.setAttribute('style', inline);
		}
		dock.classList.add('mapc-shape-' + this.settings.playShape);
		dock.classList.add('mapc-size-' + this.settings.playSize);

		document.body.appendChild(dock);
		document.body.classList.add('mapc-has-dock');
		this.dockEl = dock;
	};

	Player.prototype.createSlide = function (index) {
		var slide = el('div', 'mapc-slide', { 'data-index': index });
		slide.appendChild(el('img', 'mapc-slide__img', { alt: '', loading: 'lazy' }));
		slide.appendChild(el('div', 'mapc-slide__placeholder', { html: '&#9835;' }));
		return slide;
	};

	Player.prototype.createPlaylistItem = function (track, index) {
		var self = this;
		var item = el('li', 'mapc-playlist__item', { 'data-index': index });
		var button = el('button', 'mapc-playlist__button', { type: 'button' });

		if (self.settings.playlistThumbs && track.cover && track.cover.src) {
			var thumb = el('img', 'mapc-playlist__thumb', { alt: '', loading: 'lazy' });
			thumb.src = track.cover.src;
			if (track.cover.srcset) {
				thumb.srcset = track.cover.srcset;
				thumb.sizes = '36px';
			}
			button.appendChild(thumb);
		}

		button.appendChild(el('span', 'mapc-playlist__index', { text: String(index + 1) }));

		var label = el('span', 'mapc-playlist__label');
		var titleRow = el('span', 'mapc-playlist__titlerow');
		titleRow.appendChild(el('span', 'mapc-playlist__title', { text: track.title || '' }));
		if (track.clip && (track.clip.start > 0 || track.clip.end > 0)) {
			titleRow.appendChild(el('span', 'mapc-playlist__preview', { text: self.data.i18n.preview || 'Preview' }));
		}
		label.appendChild(titleRow);
		if (track.artist) {
			label.appendChild(el('span', 'mapc-playlist__artist', { text: track.artist }));
		}
		button.appendChild(label);

		button.addEventListener('click', function () {
			self.go(index);
			self.play();
		});

		// Per-track share icon, sitting before the thumbnail and number.
		var shareControl = self.buildShare(track);
		if (shareControl) {
			item.appendChild(shareControl);
		}

		item.appendChild(button);

		// Optional buy / listen buttons for this track.
		var buys = [];
		if (track.buy && track.buy.url) {
			buys.push({
				url: track.buy.url,
				label: formatBuyLabel(track.buy.price, track.buy.symbol, track.buy.label || (self.data.i18n.buy || 'Buy')),
				external: false
			});
		}
		if (track.links && track.links.length) {
			track.links.forEach(function (link) {
				if (link.url) {
					buys.push({
						url: link.url,
						label: link.label || (self.data.i18n.buy || 'Buy'),
						external: true
					});
				}
			});
		}
		buys.forEach(function (buy) {
			var attrs = { href: buy.url, text: buy.label };
			if (buy.external) {
				attrs.target = '_blank';
				attrs.rel = 'noopener noreferrer';
			}
			item.appendChild(el('a', 'mapc-playlist__buy', attrs));
		});

		return item;
	};

	Player.prototype.setSlide = function (slide, track) {
		var img = slide.querySelector('.mapc-slide__img');
		var placeholder = slide.querySelector('.mapc-slide__placeholder');
		var cover = track && track.cover ? track.cover : null;

		if (cover && cover.src) {
			img.src = cover.src;
			if (cover.srcset) {
				img.srcset = cover.srcset;
				img.sizes = cover.sizes || '';
			} else {
				img.removeAttribute('srcset');
				img.removeAttribute('sizes');
			}
			img.alt = cover.alt || track.title || '';
			img.style.display = 'block';
			placeholder.style.display = 'none';
		} else {
			img.removeAttribute('src');
			img.removeAttribute('srcset');
			img.removeAttribute('sizes');
			img.style.display = 'none';
			placeholder.style.display = 'flex';
		}
	};

	Player.prototype.bind = function () {
		var self = this;

		this.prevBtn.addEventListener('click', function () {
			self.prev();
		});
		this.nextBtn.addEventListener('click', function () {
			self.next();
		});
		this.playBtn.addEventListener('click', function () {
			self.toggle();
		});
		this.coverPlay.addEventListener('click', function () {
			self.toggle();
		});
		this.backBtn.addEventListener('click', function () {
			self.skip(-self.settings.skipSeconds);
		});
		this.fwdBtn.addEventListener('click', function () {
			self.skip(self.settings.skipSeconds);
		});

		this.volumeEl.addEventListener('input', function () {
			self.setVolume(parseFloat(self.volumeEl.value) / 100);
		});

		// Optional: the cover art links to the buy page.
		this.carousel.addEventListener('click', function (event) {
			if (!self.currentBuyUrl || !self.root.classList.contains('mapc-cover-link')) {
				return;
			}
			if (event.target.closest('.mapc-cover-play') || event.target.closest('.mapc-nav')) {
				return;
			}
			var slide = event.target.closest('.mapc-slide');
			if (slide && slide.classList.contains('is-active')) {
				window.location.href = self.currentBuyUrl;
			}
		});

		if (this.waveformEl) {
			this.waveformEl.addEventListener('click', function (event) {
				var rect = self.waveformEl.getBoundingClientRect();
				if (!rect.width) {
					return;
				}
				var ratio = Math.max(0, Math.min(1, (event.clientX - rect.left) / rect.width));
				self.seekToRatio(ratio);
				self.setWaveProgress(ratio);
			});
		}

		this.seek.addEventListener('input', function () {
			self.seeking = true;
		});
		this.seek.addEventListener('change', function () {
			self.seekToRatio(parseFloat(self.seek.value) / 1000);
			self.seeking = false;
		});

		var startX = null;
		this.carousel.addEventListener('pointerdown', function (event) {
			startX = event.clientX;
		});
		this.carousel.addEventListener('pointerup', function (event) {
			if (startX === null) {
				return;
			}
			var delta = event.clientX - startX;
			if (Math.abs(delta) > 40) {
				if (delta < 0) {
					self.next();
				} else {
					self.prev();
				}
			}
			startX = null;
		});
		this.carousel.addEventListener('pointercancel', function () {
			startX = null;
		});

		this.root.addEventListener('keydown', function (event) {
			if (event.target === self.seek) {
				return;
			}
			if (event.key === 'ArrowLeft') {
				self.prev();
			} else if (event.key === 'ArrowRight') {
				self.next();
			}
		});

		window.addEventListener('resize', function () {
			self.positionTrack();
		});
	};

	/**
	 * Move to a track.
	 *
	 * @param {number}  index    Target index.
	 * @param {boolean} autoplay Force playback on/off. When omitted the current
	 *                           playing state is carried over, so skipping while
	 *                           playing keeps playing and skipping while paused
	 *                           stays paused.
	 */
	Player.prototype.go = function (index, autoplay) {
		var total = this.tracks.length;
		if (total < 1) {
			return;
		}
		index = ((index % total) + total) % total;
		if (index === this.index && this.engine) {
			return;
		}

		var keepPlaying = typeof autoplay === 'boolean' ? autoplay : this.isPlaying;

		this.update(index);

		if (keepPlaying) {
			this.play();
		}
	};

	Player.prototype.next = function (autoplay) {
		this.go(this.index + 1, autoplay);
	};

	Player.prototype.prev = function (autoplay) {
		this.go(this.index - 1, autoplay);
	};

	Player.prototype.update = function (index) {
		this.stopEngine();
		this.pendingSeek = null;

		var total = this.tracks.length;
		this.index = index;
		var current = this.tracks[index];
		var self = this;

		this.slideEls.forEach(function (slide, i) {
			self.setSlide(slide, self.tracks[i]);
			slide.classList.toggle('is-active', i === index);
		});

		this.renderWaveform(current);

		var embedProvider = current.source ? current.source.provider : '';
		var audioOnlyYoutube = embedProvider === 'youtube' && !(current.source && current.source.showVideo);

		// Embeds draw their own progress UI, so hide our waveform for them —
		// unless YouTube is in audio-only mode, where the waveform is all we show.
		if (this.waveformEl) {
			this.waveformEl.hidden = embedProvider === 'soundcloud' || (embedProvider === 'youtube' && !audioOnlyYoutube);
		}

		if (this.sourceBarEl) {
			this.sourceBarEl.classList.toggle('mapc-sourcebar--audio-only', audioOnlyYoutube);
		}

		this.titleEl.textContent = current.title || '';
		this.artistEl.textContent = current.artist || '';
		this.artistEl.hidden = !current.artist;
		this.releaseEl.textContent = current.release || '';
		this.releaseEl.hidden = !current.release;
		this.descEl.textContent = this.data.showDesc ? (current.description || '') : '';
		this.descEl.hidden = !this.descEl.textContent;

		var clip = current.clip || {};
		if (clip.start > 0 || clip.end > 0) {
			var range = '';
			if (clip.start > 0 && clip.end > 0) {
				range = ' ' + formatTime(clip.start) + '–' + formatTime(clip.end);
			} else if (clip.start > 0) {
				range = ' ' + formatTime(clip.start) + '+';
			} else {
				range = ' 0:00–' + formatTime(clip.end);
			}
			this.previewEl.textContent = (this.data.i18n.preview || 'Preview') + range;
			this.previewEl.hidden = false;
		} else {
			this.previewEl.hidden = true;
		}

		if (current.buy && current.buy.url) {
			this.buyEl.href = current.buy.url;
			this.buyEl.textContent = formatBuyLabel(current.buy.price, current.buy.symbol, current.buy.label);
			this.buyEl.hidden = false;
			this.currentBuyUrl = current.buy.url;
		} else {
			this.buyEl.hidden = true;
			this.buyEl.removeAttribute('href');
			this.currentBuyUrl = '';
		}
		this.linksEl.innerHTML = '';

		if (current.source && current.source.type === 'external' && current.source.url && current.source.showLink) {
			var externalLi = el('li');
			externalLi.appendChild(
				el('a', 'mapc-external', {
					href: current.source.url,
					target: '_blank',
					rel: 'noopener noreferrer',
					text: current.source.label || 'Listen'
				})
			);
			this.linksEl.appendChild(externalLi);
		}

		var isExternalSource = !!(current.source && current.source.type === 'external');

		if (!isExternalSource && this.data.showLinks && current.links && current.links.length) {
			current.links.forEach(function (link) {
				var li = el('li');
				li.appendChild(
					el('a', null, {
						href: link.url,
						target: '_blank',
						rel: 'noopener noreferrer',
						text: link.label
					})
				);
				this.linksEl.appendChild(li);
			}, this);
		}

		this.linksEl.hidden = !this.linksEl.children.length;

		this.setProgress(0, 0);
		this.progressEl.hidden = false;

		var hasSource = !!current.source;
		var playable  = !!(current.source && current.source.type !== 'external');
		this.playBtn.disabled = !playable;
		this.coverPlay.disabled = !playable;
		this.backBtn.disabled = !playable;
		this.fwdBtn.disabled = !playable;
		this.setStatus(hasSource ? '' : this.data.i18n.noSource);

		if (this.dockTitle) {
			this.dockTitle.textContent = current.title + (current.artist ? ' \u2014 ' + current.artist : '');
		}

		this.prevBtn.disabled = total < 2;
		this.nextBtn.disabled = total < 2;
		// No next arrow on the last track, no prev arrow on the first.
		this.prevBtn.hidden = index <= 0;
		this.nextBtn.hidden = index >= total - 1;

		var dots = this.dotsEl.querySelectorAll('.mapc-dot');
		Array.prototype.forEach.call(dots, function (dot, i) {
			dot.classList.toggle('is-active', i === index);
			dot.setAttribute('aria-current', i === index ? 'true' : 'false');
		});

		if (this.playlistItems) {
			this.playlistItems.forEach(function (item, i) {
				item.classList.toggle('is-active', i === index);
			});
		}

		if (this.data.mixtape) {
			this.cueIndex = -1;
			this.updateCue(0);
		}

		this.positionTrack();
	};

	/**
	 * Translate the track so the active slide is centred, leaving the
	 * neighbouring covers peeking at the edges.
	 */
	Player.prototype.positionTrack = function () {
		if (!this.trackEl || !this.slideEls || !this.slideEls.length) {
			return;
		}

		var slide = this.slideEls[this.index];
		if (!slide) {
			return;
		}

		var carouselWidth = this.carousel.clientWidth;
		var slideWidth = slide.offsetWidth;

		// Layout may not be ready yet (hidden tabs, late paint) — retry.
		if (!carouselWidth || !slideWidth) {
			var self = this;
			if (!this.positionRetry) {
				this.positionRetry = true;
				window.requestAnimationFrame(function () {
					self.positionRetry = false;
					self.positionTrack();
				});
			}
			return;
		}

		var styles = window.getComputedStyle(this.trackEl);
		var gap = parseFloat(styles.columnGap || styles.gap) || 0;
		var slideCenter = this.index * (slideWidth + gap) + slideWidth / 2;
		var offset = carouselWidth / 2 - slideCenter;

		this.trackEl.style.transform = 'translateX(' + offset + 'px)';
	};

	/**
	 * Draw a stable pseudo-waveform for a track (same shape every time).
	 */
	Player.prototype.renderWaveform = function (track) {
		if (!this.waveBars || !this.waveBars.length) {
			return;
		}
		var seed = track && track.id ? track.id : 1;
		this.waveBars.forEach(function (bar, i) {
			var value = Math.abs(Math.sin((seed + i) * 12.9898) * 43758.5453) % 1;
			bar.style.height = Math.round(22 + value * 78) + '%';
			bar.classList.remove('is-played');
		});
	};

	/**
	 * Fill the waveform up to the playback position.
	 */
	Player.prototype.setWaveProgress = function (ratio) {
		if (!this.waveBars || !this.waveBars.length) {
			return;
		}
		ratio = Math.max(0, Math.min(1, ratio || 0));
		var played = Math.round(ratio * this.waveBars.length);
		this.waveBars.forEach(function (bar, i) {
			bar.classList.toggle('is-played', i < played);
		});
	};

	Player.prototype.updateCue = function (time) {
		if (!this.data.mixtape || !this.cues.length) {
			return;
		}

		var index = -1;
		for (var i = 0; i < this.cues.length; i++) {
			if (this.cues[i].time <= time + 0.3) {
				index = i;
			} else {
				break;
			}
		}

		if (index === this.cueIndex) {
			return;
		}
		this.cueIndex = index;

		if (this.cueEls) {
			this.cueEls.forEach(function (el, i) {
				el.classList.toggle('is-active', i === index);
			});
		}

		var cue = index >= 0 ? this.cues[index] : null;
		if (!cue) {
			return;
		}

		this.titleEl.textContent = cue.title || (this.tracks[0] ? this.tracks[0].title : '');
		this.artistEl.textContent = cue.artist || '';
		this.artistEl.hidden = !cue.artist;

		if (cue.url) {
			this.buyEl.href = cue.url;
			this.buyEl.textContent = formatBuyLabel('', '', cue.label || (this.data.i18n.buy || 'Buy'));
			this.buyEl.hidden = false;
			this.currentBuyUrl = cue.url;
		} else {
			this.buyEl.hidden = true;
			this.buyEl.removeAttribute('href');
			this.currentBuyUrl = '';
		}
	};

	Player.prototype.seekToSeconds = function (seconds) {
		if (this.engine && this.engine.seek && this.progressDuration > 0) {
			return this.engine.seek(seconds / this.progressDuration) !== false;
		}
		return false;
	};

	/**
	 * Seek to a cue. Embeds (SoundCloud, YouTube) don't report a duration — and
	 * so can't accept a seek — until they are playing, so the request is queued
	 * and applied on the first progress event.
	 */
	Player.prototype.goCue = function (seconds) {
		this.pendingSeek = seconds;
		this.play();
		this.flushPendingSeek();
	};

	Player.prototype.flushPendingSeek = function () {
		if (null === this.pendingSeek) {
			return;
		}

		var seconds = this.pendingSeek;
		if (this.seekToSeconds(seconds)) {
			this.pendingSeek = null;
		}
	};

	Player.prototype.setProgress = function (current, duration) {
		if (!isFinite(current) || current < 0) {
			current = 0;
		}
		if (!isFinite(duration) || duration < 0) {
			duration = 0;
		}

		this.progressDuration = duration;

		// A queued cue seek can only be honoured once the engine reports a length.
		this.flushPendingSeek();

		var track = this.tracks[this.index] || {};
		var clip = track.clip || {};
		var clipStart = clip.start > 0 ? clip.start : 0;
		var clipEnd = clip.end > 0 ? clip.end : 0;
		var ratio;

		if (clipEnd > clipStart) {
			// Preview: show the clip's own length, not the full track.
			var clipLength = clipEnd - clipStart;
			ratio = (current - clipStart) / clipLength;
			this.currentTimeEl.textContent = formatTime(Math.max(0, current - clipStart));
			this.durationEl.textContent = formatTime(clipLength);
		} else {
			ratio = duration > 0 ? current / duration : 0;
			this.currentTimeEl.textContent = formatTime(current);
			this.durationEl.textContent = formatTime(duration);
		}

		ratio = Math.max(0, Math.min(1, ratio));
		if (!this.seeking) {
			this.seek.value = Math.round(ratio * 1000);
		}
		this.setWaveProgress(ratio);
		this.updateCue(current);
	};

	/**
	 * Seek by a 0–1 ratio. When a preview clip is set the ratio maps to the
	 * clip's range rather than the whole track.
	 */
	Player.prototype.seekToRatio = function (ratio) {
		if (!this.engine || !this.engine.seek) {
			return;
		}

		var track = this.tracks[this.index] || {};
		var clip = track.clip || {};
		var clipStart = clip.start > 0 ? clip.start : 0;
		var clipEnd = clip.end > 0 ? clip.end : 0;

		if (clipEnd > clipStart && this.progressDuration > 0) {
			var absolute = clipStart + ratio * (clipEnd - clipStart);
			this.engine.seek(absolute / this.progressDuration);
		} else {
			this.engine.seek(ratio);
		}
	};

	/**
	 * Build a share control. Pass a track to get a compact, icon-only control
	 * that shares that specific track — used for the playlist rows.
	 */
	Player.prototype.buildShare = function (track) {
		var share = this.data.share;
		if (!share || !share.networks || !share.networks.length) {
			return null;
		}

		var self = this;
		var iconOnly = !!track;
		var wrap = el('div', 'mapc-share' + (iconOnly ? ' mapc-share--track' : ''));
		var btn = el('button', 'mapc-share__button' + (iconOnly ? ' mapc-share__button--icon' : ''), {
			type: 'button',
			'aria-expanded': 'false'
		});

		if (iconOnly) {
			btn.setAttribute('aria-label', (share.label || 'Share') + ': ' + (track.title || ''));
			btn.title = share.label || 'Share';
		}

		btn.appendChild(el('span', 'mapc-share__icon', { html: '&#128257;' }));
		if (!iconOnly) {
			btn.appendChild(el('span', 'mapc-share__label', { text: share.label || 'Share' }));
		}

		var popup = el('div', 'mapc-share__popup');
		popup.hidden = true;

		share.networks.forEach(function (network) {
			var item = el('button', 'mapc-share__item', {
				type: 'button',
				text: SHARE_NETWORKS[network] || network
			});
			item.addEventListener('click', function (event) {
				event.stopPropagation();
				self.doShare(network, track || null);
			});
			popup.appendChild(item);
		});

		wrap.appendChild(btn);
		wrap.appendChild(popup);

		btn.addEventListener('click', function (event) {
			event.stopPropagation();
			var willOpen = popup.hidden;
			popup.hidden = !willOpen;
			btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
			if (willOpen && iconOnly) {
				// The playlist scrolls and clips, so anchor this popup to the
				// viewport instead of the row.
				placeFloatingPopup(btn, popup);
			}
		});

		document.addEventListener('click', function (event) {
			if (!wrap.contains(event.target)) {
				popup.hidden = true;
				btn.setAttribute('aria-expanded', 'false');
			}
		});

		this.shareWraps = this.shareWraps || [];
		this.shareWraps.push({ wrap: wrap, btn: btn, popup: popup });

		return wrap;
	};

	Player.prototype.closeShare = function () {
		(this.shareWraps || []).forEach(function (share) {
			share.popup.hidden = true;
			share.btn.setAttribute('aria-expanded', 'false');
		});
	};

	Player.prototype.shareUrl = function () {
		var share = this.data.share || {};
		return share.url || window.location.href;
	};

	Player.prototype.doShare = function (network, track) {
		var url = this.shareUrl();
		var current = track || this.tracks[this.index];
		var title = current && current.title ? current.title : document.title;

		if (network === 'copy') {
			copyToClipboard(url);
			this.setStatus('Link copied');
			this.closeShare();
			return;
		}

		var target = buildShareUrl(network, url, title);
		if (target) {
			window.open(target, '_blank', 'noopener,noreferrer');
		}
		this.closeShare();
	};

	Player.prototype.setVolume = function (value) {		this.volume = Math.max(0, Math.min(1, value));
		if (this.volumeEl) {
			this.volumeEl.value = Math.round(this.volume * 100);
		}
		if (this.engine && this.engine.applyVolume) {
			this.engine.applyVolume();
		}
	};

	Player.prototype.setStatus = function (message) {
		this.statusEl.textContent = message || '';
		this.statusEl.hidden = !message;
	};

	Player.prototype.setPlaying = function (playing) {
		this.isPlaying = !!playing;
		this.root.classList.toggle('is-playing', this.isPlaying);
		if (this.dockEl) {
			this.dockEl.classList.toggle('is-playing', this.isPlaying);
		}
		var label = this.isPlaying ? this.data.i18n.pause : this.data.i18n.play;
		this.playBtn.setAttribute('aria-label', label);
		this.coverPlay.setAttribute('aria-label', label);
		if (this.waveformEl) {
			this.waveformEl.classList.toggle('is-playing', this.isPlaying);
		}
	};

	Player.prototype.skip = function (delta) {
		if (this.engine && this.engine.skip) {
			this.engine.skip(delta);
		}
	};

	Player.prototype.engineContext = function (token) {
		var self = this;

		function alive() {
			return token === self.engineToken;
		}

		return {
			sourceBarEl: this.sourceBarEl,
			settings: this.settings,
			i18n: this.data.i18n || {},
			getVolume: function () {
				return self.volume;
			},
			onPlay: function () {
				if (alive()) {
					self.setPlaying(true);
				}
			},
			onPause: function () {
				if (alive()) {
					self.setPlaying(false);
				}
			},
			onEnded: function () {
				if (alive()) {
					self.setPlaying(false);
					// Continuous playback (per playlist, on by default). When it's
					// off we simply stop on the track that just finished.
					if (self.data.continuous !== false) {
						self.next(true);
					}
				}
			},
			onClipEnd: function () {
				if (alive()) {
					self.setPlaying(false);
					self.setStatus(self.data.i18n.previewEnded);
				}
			},
			onProgress: function (current, duration) {
				if (alive()) {
					self.setProgress(current, duration);
				}
			},
			onError: function () {
				if (alive()) {
					self.setPlaying(false);
					self.setStatus(self.data.i18n.noSource);
				}
			},
			setStatus: function (message) {
				if (alive()) {
					self.setStatus(message);
				}
			}
		};
	};

	/**
	 * Mute any Twitch embed on the page so it doesn't play over the music.
	 */
	function silenceTwitch() {
		if (window.MAPC && window.MAPC.twitch && typeof window.MAPC.twitch.silence === 'function') {
			window.MAPC.twitch.silence();
		}
	}

	/**
	 * Give Twitch its audio back, but only once no music is playing.
	 */
	function unsilenceTwitch() {
		var list = (window.MAPC && window.MAPC.instances) || [];
		var stillPlaying = list.some(function (instance) {
			return instance.isPlaying;
		});

		if (stillPlaying) {
			return;
		}

		if (window.MAPC && window.MAPC.twitch && typeof window.MAPC.twitch.unsilence === 'function') {
			window.MAPC.twitch.unsilence();
		}
	}

	Player.prototype.pauseOthers = function () {
		var list = window.MAPC.instances || [];
		list.forEach(function (other) {
			if (other !== this && other.isPlaying && typeof other.pause === 'function') {
				other.pause();
			}
		}, this);
	};

	Player.prototype.play = function () {
		var current = this.tracks[this.index];
		if (!current || !current.source || current.source.type === 'external') {
			return;
		}

		// Only one player on the page plays at a time — including Twitch.
		this.pauseOthers();
		silenceTwitch();

		if (!this.engine) {
			var handler = providers[current.source.provider];
			if (!handler) {
				this.setStatus(this.data.i18n.noSource);
				return;
			}
			this.engineToken += 1;
			this.engine = handler.create(current, this.engineContext(this.engineToken));
			this.progressEl.hidden = !handler.supportsProgress;
		}

		if (this.engine.applyVolume) {
			this.engine.applyVolume();
		}
		this.engine.play();
		this.setPlaying(true);
		this.setStatus('');
	};

	Player.prototype.pause = function () {
		if (this.engine) {
			this.engine.pause();
		}
		this.setPlaying(false);
		unsilenceTwitch();
	};

	Player.prototype.toggle = function () {
		if (this.isPlaying) {
			this.pause();
		} else {
			this.play();
		}
	};

	Player.prototype.stopEngine = function () {
		if (this.engine) {
			try {
				this.engine.stop();
				this.engine.destroy();
			} catch (e) {
				/* ignore */
			}
			this.engine = null;
		}
		this.engineToken += 1;
		if (this.sourceBarEl) {
			this.sourceBarEl.innerHTML = '';
		}
		this.progressEl.hidden = false;
		this.setPlaying(false);
	};

	/* ---------------------------------------------------------------- *
	 * Boot
	 * ---------------------------------------------------------------- */

	function initCollections() {
		var roots = document.querySelectorAll('[data-mapc-collections]');
		Array.prototype.forEach.call(roots, function (root) {
			var cards = root.querySelectorAll('[data-mapc-collection]');

			Array.prototype.forEach.call(cards, function (card) {
				card.addEventListener('click', function () {
					var target = card.getAttribute('data-mapc-collection');
					var panels = root.querySelectorAll('.mapc-collection-panel');

					Array.prototype.forEach.call(panels, function (panel) {
						panel.hidden = panel.id !== target;
					});
					Array.prototype.forEach.call(cards, function (other) {
						other.classList.toggle('is-active', other === card);
					});

					// The carousel was hidden, so re-centre it now it is visible.
					window.dispatchEvent(new Event('resize'));

					var panel = document.getElementById(target);
					if (panel && panel.scrollIntoView) {
						panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
					}
				});
			});
		});
	}

	function initStandaloneShare() {
		var nodes = document.querySelectorAll('[data-mapc-share]');

		Array.prototype.forEach.call(nodes, function (node) {
			var configEl = node.querySelector('.mapc-share__config');
			if (!configEl) {
				return;
			}

			var config;
			try {
				config = JSON.parse(configEl.textContent);
			} catch (e) {
				return;
			}

			if (!config.networks || !config.networks.length) {
				return;
			}

			var url = config.url || window.location.href;
			var wrap = el('div', 'mapc-share');
			var btn = el('button', 'mapc-share__button', {
				type: 'button',
				'aria-expanded': 'false'
			});
			btn.appendChild(el('span', 'mapc-share__icon', { html: '&#128257;' }));
			btn.appendChild(el('span', 'mapc-share__label', { text: config.label || 'Share' }));

			var popup = el('div', 'mapc-share__popup');
			popup.hidden = true;

			config.networks.forEach(function (network) {
				var item = el('button', 'mapc-share__item', {
					type: 'button',
					text: SHARE_NETWORKS[network] || network
				});
				item.addEventListener('click', function (event) {
					event.stopPropagation();
					popup.hidden = true;
					if (network === 'copy') {
						copyToClipboard(url);
						return;
					}
					var target = buildShareUrl(network, url, document.title);
					if (target) {
						window.open(target, '_blank', 'noopener,noreferrer');
					}
				});
				popup.appendChild(item);
			});

			wrap.appendChild(btn);
			wrap.appendChild(popup);

			btn.addEventListener('click', function (event) {
				event.stopPropagation();
				var willOpen = popup.hidden;
				popup.hidden = !willOpen;
				btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
			});

			document.addEventListener('click', function (event) {
				if (!wrap.contains(event.target)) {
					popup.hidden = true;
					btn.setAttribute('aria-expanded', 'false');
				}
			});

			node.appendChild(wrap);
		});
	}

	function init() {
		var nodes = document.querySelectorAll('[data-mapc-player]');
		Array.prototype.forEach.call(nodes, function (node) {
			if (node.dataset.mapcInitialised) {
				return;
			}
			node.dataset.mapcInitialised = '1';
			new Player(node);
		});

		initCollections();
		initStandaloneShare();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}

	window.MAPC.init = init;
})();
