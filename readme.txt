=== Music Artist Player & Carousel ===
Contributors: tudor
Tags: music, audio player, carousel, playlist, soundcloud, audius
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display music releases as a cover-art carousel with an integrated audio player. Manage reusable tracks and ordered playlists, then drop in a shortcode.

== Description ==

Music Artist Player & Carousel is built for music artists and record labels. It shows your releases as a responsive cover-art carousel with a built-in audio player — one large cover in the centre with the previous and next releases peeking in on either side.

The plugin is completely theme-independent and does not require Elementor or jQuery. It works anywhere shortcodes run: pages, posts, custom post types and widgets.

**Core features**

* Shortcode: `[music_artist_player]`
* Optional playlist selection: `[music_artist_player playlist="12"]`
* Reusable tracks — a track can appear in any number of playlists without being duplicated
* Ordered playlists with drag-and-drop track sorting
* Local audio files (MP3, WAV, M4A/AAC, OGG) played natively by the browser — no conversion
* SoundCloud and Audius support, loaded lazily only when a track actually plays
* An extensible audio-provider system so new sources can be added without rewriting the player
* Per-track preview clips ("play from 2:00 to 3:00") with an inline test player in the editor so you can listen and set the points
* Plugin-controlled cover crops: its own 900×900 and 450×450 squares served via srcset, so phones get the small file and desktops the large one
* Only one track plays at a time; changing tracks stops the previous one
* Responsive layout with touch/swipe support
* Visualiser screen: preview any playlist exactly as it renders on the frontend, with desktop/phone toggles
* Settings screen: accent colour, play button position (centred on the cover or in the play bar), shape (circle or bare icon), size, jump back / forward buttons, and the progress bar either under the cover or docked to the bottom of the page
* Optional WooCommerce shop: sell tracks without creating products by hand — the plugin generates hidden, virtual, downloadable products and sends buyers into the normal WooCommerce cart
* Protected local audio: uploads go into WooCommerce's protected `woocommerce_uploads` directory (never the public Media Library) and stream through a token-gated endpoint with HTTP Range support
* Purchased files are stored in WooCommerce's protected uploads directory
* Optional album name, description and purchase/streaming links per track

**Shortcode attributes**

* `playlist` — playlist id or slug
* `tracks` — comma-separated track ids
* `artist` — only include tracks by this artist
* `limit` — maximum number of tracks (0 = all)
* `title` — optional heading
* `autoplay` — yes|no (default no)
* `links` — yes|no show purchase/streaming links (default yes)
* `description` — yes|no show track description (default yes)

== Installation ==

1. Upload the `music-artist-player-carousel` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** screen.
3. Go to **Music Player → Add Track** to create your first track.
4. Go to **Music Player → Add Playlist** to build a playlist.
5. Copy the shortcode from the dashboard and paste it into any page or post.

== Frequently Asked Questions ==

= Does it convert my audio files? =

No. Uploaded files are served as-is and played by the browser's native audio element.

= Do SoundCloud and Audius players load on every page? =

No. Third-party player iframes (and the SoundCloud SDK) are only loaded when a track using that provider is actually played.

= Can I add another audio provider later? =

Yes. Providers are registered through a small registry, and the frontend player exposes `MAPC.registerProvider()`. Adding a source does not require changing the carousel or transport logic.

= How do preview clips work? =

On the Add/Edit Track screen, drag the two-handle slider in the **Preview / sample** panel to set the segment (e.g. 2:00 to 3:00). The track length is detected automatically — local files are measured in the browser, SoundCloud via its player API, and Audius via the Audius API — and you can override it with the **Track length** field or the **Detect length** button. A built-in **Test player** loads the source right there: press play, then use **Set start here** / **Set end here** to capture the current position, or **Play preview range** to hear exactly what visitors will hear. Audius tracks are resolved through the Audius API to a direct stream so clips work there too; if the API is unavailable the track falls back to the standard Audius embed (no clip limit).

= What image size should cover art be? =

Square, at least 900×900 — 3000×3000 is fine. The plugin generates its own 900×900 and 450×450 square crops and serves the right one per device via srcset. Images uploaded before the plugin was activated fall back to WordPress' Large size; regenerating thumbnails adds the plugin sizes.

= Where do I preview a playlist? =

**Music Player → Visualiser**. Pick a playlist, toggle desktop/phone, and see exactly what the frontend renders, with the shortcode ready to copy.

= What can I change in Settings? =

**Music Player → Settings** controls the player look and feel: accent colour (play button, progress bar, Buy button), whether the play button sits centred on the cover or in the play bar, whether it is a circle or a bare icon, its size, whether jump back / forward buttons are shown and by how many seconds, and whether the progress bar sits underneath the cover or is docked to the bottom of the page so it stays visible while scrolling. Open the Visualiser to preview every change live.

= How does the WooCommerce shop work? =

WooCommerce is optional. When it is active, open **Music Player → Shop** to choose the Buy button label and what happens on click (add to cart then cart, straight to cart, or straight to checkout). Then tick **Sell this track** and set a price on any track. Saving the track automatically creates a hidden, virtual, downloadable WooCommerce product — you never touch the WooCommerce product screen. The frontend player shows a **Buy** button that drops the product straight into the WooCommerce cart.

= Where are local audio files stored? =

Local audio uses the **Protected audio file** field in the track editor, which stores the file in WooCommerce's protected `woocommerce_uploads` directory using the same mechanism WooCommerce uses for downloadable product files — not the public Media Library. Because that directory is denied by `.htaccess`, the player streams the file through a token-gated endpoint (`?mapc_stream=…&token=…`) that supports HTTP Range requests, so seeking and preview clips still work while the raw file cannot be fetched directly. The product's downloadable file points at the same protected file. If WooCommerce is inactive, the plugin falls back to a `mapc-private` directory with the same protection.

= What if I already uploaded a file to the Media Library? =

Media Library files are public — that is how WordPress serves them. If a track is sellable and uses a Media Library file, the plugin copies it into the protected directory for the paid download, but the original public copy remains. For full protection, use the **Protected audio file** upload field instead.

= What if WooCommerce is not installed? =

Everything except the shop works normally. The Shop screen shows a notice, and any sell/price settings you already saved are kept for when WooCommerce is activated.

== Changelog ==

= 1.0.0 =
* Initial release: track management, playlist management, carousel shortcode, local/SoundCloud/Audius providers.
