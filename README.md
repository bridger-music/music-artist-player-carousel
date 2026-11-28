# Music Artist Player & Carousel

A WordPress plugin that turns your releases into a cover-art carousel with an
integrated audio player. Built for music artists and labels — no Elementor, no jQuery,
no theme dependencies.

## Links

- **Live demo:** https://bridgerstrancemusic.co.uk
- **Printable music catalogue (Google Doc):** https://docs.google.com/document/d/e/2PACX-1vTCNH4f6oCelGjDY9lf1PFuyjJ77qdAAv94SNvThXgV8hwsEsZYn1pYz8rTZbflacifUsP4JL3vg-sm/pub
- **Music videos (YouTube):** https://www.youtube.com/@BridgerBloke
- **Companion theme:** [Bridger](https://github.com/bridger-music/bridger-wp-theme)

## What it does

- Responsive cover-art carousel: one large cover in the centre, previous and next
  releases peeking in on either side
- Reusable tracks — a track can appear in any number of playlists without duplication
- Ordered playlists with drag-and-drop sorting
- Local audio files (MP3, WAV, M4A/AAC, OGG) played natively — no conversion
- SoundCloud and Audius support, loaded lazily only when a track plays
- Extensible audio-provider system for new sources
- Per-track preview clips ("play from 2:00 to 3:00") with an in-editor test player
- Plugin-controlled cover crops (900×900 and 450×450) via `srcset`
- Only one track plays at a time; changing track stops the previous one

## Shortcodes

```
[music_artist_player]                          # carousel + player
[music_artist_player playlist="12"]            # specific playlist
[music_artist_albums]                          # release grid
[music_artist_collections]                     # collections
[music_artist_mixtape id="3"]                  # mixtape with cue list
[music_artist_twitch]                          # live streams
```

## Requirements

- WordPress 5.8+
- PHP 7.4+

## Install

1. Download `music-artist-player-carousel-x.y.z.zip` from [Releases](../../releases).
2. In WordPress: **Plugins → Add New → Upload Plugin**, choose the zip.
3. Activate **Music Artist Player & Carousel**.
4. Add tracks and playlists under the **Music** menu, then drop the shortcode into any
   page, post or widget.

Or clone into `wp-content/plugins/`:

```bash
git clone https://github.com/bridger-music/music-artist-player-carousel.git
```

## Structure

```
.
├── assets/            CSS and JS (player, twitch, admin)
├── includes/          plugin classes: shortcodes, tracks, playlists, providers, admin
│   ├── admin/
│   └── providers/     SoundCloud, Audius
├── music-artist-player-carousel.php
└── uninstall.php
```

## Versioning

Version lives in the plugin header and `MAPC_VERSION`. Releases are cut from tags:
pushing `v1.1.0` builds `music-artist-player-carousel-1.1.0.zip` and attaches it to the
GitHub release.

## Contributing

Issues with steps to reproduce are welcome, especially provider-specific playback bugs
(browser, source URL, and whether the track is public).

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE).
