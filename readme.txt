=== Sweetgrid Elementor Widgets ===
Contributors: aqentristech
Tags: elementor, widgets, woocommerce, video playlist, comparison table
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 3.8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds Dual Button, Vertical Timeline, Comparison Table, Video Playlist, WooCommerce Mini Cart, My Account, Checkout, User Profile, and Header widgets to Elementor.

== Description ==

Sweetgrid is a free widget pack for the Elementor page builder. It adds:

* **Packages** — pricing packages with an automatic comparison table. Add packages under Packages (grouped, e.g. Website and Web Application, SEO and Digital Marketing, Branding and Printing, Managed Care). Pricing cards with a "Most popular" badge and a comparison table are built from the features you list in each package. Buttons open a request form (name, phone, email, message) that emails the client a PDF invoice, emails you a copy, saves the request under Packages > Requests, and opens WhatsApp with the details pre-filled. Each group has its own shortcode, e.g. `[sweetgrid_packages_website]`, and the **Packages** widget.
* **Portfolio** — a built-in project manager (Portfolio menu in the dashboard) plus two widgets and a shortcode. Add each website or project with a card image, service, short description, videos, gallery, case study, key numbers and a client testimonial. **Portfolio Grid** shows the cards on any page; **Project Details** lays out a full project page. Shortcode: `[sweetgrid_portfolio]`.
* **Team Organogram** — an org chart built from a single people list, with automatic connector lines.
* **Dual Button** — two buttons with an optional divider.
* **Vertical Timeline** — a repeater-driven milestone/history timeline with configurable image position, full bullet/line styling, and per-item images.
* **Comparison Table** — a pricing/feature comparison table with any number of columns (plans) and rows (features), each cell set to a checkmark, cross, dash, or custom text. Responsive down to phone width without forcing an unnecessary scrollbar.
* **Video Playlist** — a card-based YouTube playlist widget: a main player alongside a scrollable video list, either entered manually (with one-click YouTube data autofill, no API key needed) or auto-fetched from a playlist/channel URL (requires a free YouTube Data API key — see Settings → Sweetgrid Video Playlist). Supports autoplay, "watched" indication, lazy loading, and collapses to a Video/Playlist tab switcher on mobile instead of forcing horizontal scrolling.
* **Header** — a single composite header widget (logo, menu, cart, profile icon, button) built around one shared mobile breakpoint.
* **WooCommerce widgets** — Mini Cart, My Account, Checkout, and User Profile. Thin wrappers around WooCommerce's own shortcodes and template hooks; no cart, tax, or payment logic is reimplemented.

The WooCommerce widgets only register if WooCommerce is active. Every other widget works with Elementor free — no Elementor Pro required.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install through the WordPress admin's Plugins → Add New → Upload Plugin screen.
2. Activate the plugin.
3. Edit any page with Elementor — the widgets appear under a **Sweetgrid** category in the widget panel.
4. For the Video Playlist widget's auto-fetch feature only: go to Settings → Sweetgrid Video Playlist and add a YouTube Data API v3 key (instructions are on that page).

== Frequently Asked Questions ==

= I updated the plugin but the mobile layout still looks like the old version =
Check the version number under Plugins first (should read the version in this changelog). If it's correct but the front end still looks stale, it's almost always a caching layer, not the plugin: clear any WordPress caching plugin (WP Rocket, W3 Total Cache, etc.), purge any CDN/host-level cache (Cloudflare and most managed WordPress hosts cache CSS/JS aggressively), and hard-refresh the browser tab (not just a normal reload) to bypass the browser's own cache.

= How do I show my portfolio on a page? =
Add projects under Portfolio > Add Project, then either drag the Portfolio Grid widget onto the page, or paste `[sweetgrid_portfolio]` into the page. See Portfolio > Settings for all shortcode options.

= Does this require Elementor Pro? =
No. Only Elementor (free) is required. WooCommerce is required for the four WooCommerce-specific widgets only.

= Does the Video Playlist widget need a YouTube API key? =
Only for the "Fetch Playlist / Channel" auto-fetch feature. Adding videos one at a time with the "Fetch Video Data" button needs no key — it uses YouTube's public oEmbed endpoint instead. That path can't return video duration, though; enter that by hand if you need it, or use the API-key path which fills it automatically.

= Can the Comparison Table have more than 6 columns? =
Not currently. Elementor's repeater control can't nest another repeater inside itself, so column value slots per row are capped at 6.

== Changelog ==

= 3.8.1 =
* Changed: updates now come from the GitHub repository Free-prince/Sweetgrid-WordPress-Plugin.

= 3.8.0 =
* Fixed: project pages now open under your Portfolio page (for example yoursite.com/portfolio/my-project/) instead of a "/project/" address that is not a real page. Old /project/... links redirect automatically. Links are rebuilt automatically, and Portfolio > Page setup has a "Refresh links" button.
* Fixed: the Portfolio page you choose is no longer empty. A normal page shows all projects with filter tabs automatically; an Elementor page can be created from, or given, the new starter design.
* New: Portfolio > Page setup. Create the Portfolio page from a starter Elementor design (hero, filterable project grid, call to action) or apply it to an existing page (the previous design is backed up and can be restored), with Edit with Elementor, Edit in WordPress, Quick Edit, View and Trash links.
* New: every project can be edited with Elementor. New projects get a starter project design automatically (switchable); existing projects get it with one button, and are never changed otherwise. Each project keeps its own design.
* New: the project description has its own field (Project details > Overview), so it is kept when a project is designed with Elementor. Existing descriptions are used until you save them.
* New: "Secondary text color" control on the Project Details widget.

= 3.7.0 =
* New: updates from GitHub. New versions published as a GitHub Release appear as a normal "Update available" notice on the Plugins screen. Updates only replace plugin files: portfolio, packages, requests, pages and settings are not touched.
* Changed: plugin author is now Aqentris Tech (https://aqentristech.com).

= 3.6.0 =
* New: Packages > Page setup. Creates your main "Packages & Pricing" page from a bundled Elementor template (hero, one box per package group linking to its own page, and two call-to-action sections), or applies it to a page you already have (the previous design is backed up and can be restored). Edit with Elementor, Edit in WordPress, Quick Edit, View and Trash links for the page are on the same screen. The template is also included as assets/templates/packages-page.json for Elementor > Templates > Import.
* New: choose the page for each package group; the "Learn More" links in the boxes use them.
* New: the request form has optional "Business name" and "Tell us about your business" fields. They are saved with the request, printed on the invoice, included in your notification email and the WhatsApp message (lines are skipped when empty), and shown in Packages > Requests.
* Changed: the default WhatsApp message includes the client's business details. A message you have customised is never changed.

= 3.5.0 =
* New: Packages module. Package groups, packages with price, billing, "Most popular" toggle and a feature list; pricing cards and a comparison table built automatically from each package's features; a shortcode created automatically for every group; Packages widget.
* New: request popup with spam protection (hidden trap field, minimum fill time, per-visitor limit, server-side checks). Sends the client an invoice PDF by email, sends you a copy, saves the request, and redirects to WhatsApp with the package and client details pre-filled.
* New: Packages > Requests (status, private notes, download or resend the invoice PDF, WhatsApp link) and Packages > Settings (business and invoice details, WhatsApp number, notification email, sample-invoice test).
* New: bundles Dompdf (LGPL) in lib/dompdf for PDF invoices. PHP "dom" and "mbstring" extensions are required for PDFs.

= 3.4.0 =
* New: Portfolio module. A "Portfolio" menu with a Project post type and a Services category (Website and Web Application, UI/UX, Digital Marketing, SEO, Branding and Printing, Managed Services). Each project has a card summary, featured-image card, videos (YouTube, Vimeo or uploaded), drag-to-order gallery with lightbox, case study (challenge, solution, results, key numbers), testimonial, and project facts.
* New: Portfolio Grid widget (cards with image, service label, title, description, button, hover effect, optional section header and service filter tabs).
* New: Project Details widget for building project pages with Elementor.
* New: `[sweetgrid_portfolio]` shortcode, and Portfolio > Settings (portfolio page link, built-in project layout, "More projects").

= 3.3.0 =
* New: Team Organogram widget.

= 3.1.2 =
* Guest Grid now applies each guest's individual "Photo Position" setting (from Episode Manager 1.2.0+) to their thumbnail, so a specific guest's badly-cropped photo can be corrected without a widget-wide setting affecting everyone else's already-fine photos.

= 3.1.1 =
* Fixed: Episode Player had a hardcoded 16:9 ratio on the iframe itself, so vertical video (YouTube Shorts, Reels-style content) rendered squashed/wrong. Added a responsive "Aspect Ratio" Style control (16:9, 9:16, 1:1, 4:3, 21:9) that can differ per breakpoint, and moved the ratio to the wrapper element with the iframe/video now filling whatever box that produces.

= 3.1.0 =
* New: Guest Grid widget — drag-and-drop directory grid of Guest posts (photo, name, role, optional bio), filterable by Guest Role. Requires Episode Manager v1.1.0+.
* Registered as its own conditional check (post_type_exists('guest')), separate from the Episode-widgets check, so sites on an older Episode Manager still get Episode Grid/Player without Guest Grid attempting to register against a post type that doesn't exist yet.

= 3.0.8 =
* Fixed: Episode Grid's Publish Date and Teaser text had no Style controls — added color + typography controls for both, matching the pattern already used for Title and Guest.

= 3.0.7 =
* New: Episode Grid widget — drag-and-drop grid of Episode post-type cards, filterable by Topic and Episode Type. Requires the companion Episode Manager plugin.
* New: Episode Player widget — auto-detecting video player (self-hosted/YouTube/Vimeo) for the single-episode Theme Builder template. Requires the companion Episode Manager plugin.
* Both widgets register conditionally, same pattern as the existing WooCommerce widgets — no effect on sites without Episode Manager active.

= 3.0.6 =
* Hardened: mobile stacking rules (flex-direction: column, full-width sections) now use !important, so a theme or page-builder stylesheet with equal or higher specificity can't silently win and put the main video and playlist list back side by side on small screens.

= 3.0.5 =
* Added: a "Main Video Info" style section — the guest name, the big title, and the teaser text shown below the main video had no style controls at all in previous versions (an outright gap, not a hidden setting). Now has full typography and color for all three, plus margin on the title and padding on the section.

= 3.0.4 =
* Changed: removed the mobile/tablet Video/Playlist tab switcher entirely, per feedback that it forced an unnecessary extra click and looked broken. Both sections now always stack in one column on smaller screens — no tabs, no JS toggling, nothing hidden. The "Tabs (Mobile)" style section is gone from the Style tab since there's nothing left for it to style.
* Changed: renamed the widget's "Playlist Title" field and each video's "Title" field so they're no longer both just labeled "Title" — that naming collision was the likely cause of confusion about which field controls what.

= 3.0.3 =
* Fixed: on mobile/tablet, the Video Playlist widget showed only the Video/Playlist tabs with nothing underneath — the server-rendered markup gave the "Video" tab button an active state but never gave the matching video panel the same class, and the mobile CSS hides every panel except the active one. The initial panel now matches its tab's active state on page load.
* Fixed: the Videos repeater's collapsed-row title label used a JS-style fallback expression (`title_override || video_url || "Video"`) that Elementor's title_field templating cannot evaluate — it only does literal single-field lookups, not expressions. Simplified to a plain field reference so the row header actually reflects the title.

= 3.0.2 =
* Fixed: both Video Playlist "Fetch" buttons did nothing at all when clicked (not even an error) — the editor script registered its click handlers immediately at load time instead of waiting for Elementor's editor app to finish its own asynchronous initialization, so `elementor.channels.editor` could be undefined at that moment and silently abort the whole script. Handler registration now waits for the `elementor:init` event, with a check for the (real) race condition where that event already fired before the listener attached. Also added console logging at every step and more fallback strategies for resolving a control's settings container, so future failures are diagnosable instead of silent.

= 3.0.1 =
* Renamed display name from "Sweetgrid – Widgets for Elementor" to "Sweetgrid Elementor Widgets" (slug, folder, and text domain unchanged — still `sweetgrid`).

= 3.0.0 =
* Renamed the plugin from "Custom Elementor Widgets" to "Sweetgrid – Widgets for Elementor" (folder, slug, and text domain all updated to match; internal PHP namespace/constants were left as-is since they're not user-facing).
* Added: Video Playlist widget — card-based YouTube playlist with a main player and video list, manual entry with oEmbed autofill, playlist/channel auto-fetch via the YouTube Data API, autoplay/next-up/watched-state/lazy-load options, and a full style control set (layout direction, playlist name, item, duration, icon, section, and mobile tab styling).
* Added: admin settings page (Settings → Sweetgrid Video Playlist) for the optional YouTube Data API key.

= 2.1.0 =
* Fixed: Comparison Table forced a horizontal scrollbar on tablet and mobile even for a simple 2-column table.
* Added: Feature Column Title control for the Comparison Table.

= 2.0.0 =
* Added: Comparison Table widget.
* Added: Full typography, hover states, and margin controls for Vertical Timeline.
* Fixed: Header widget crash (blank editor canvas / 500 error on save).

= 1.0.0 =
* Initial release: Dual Button, Vertical Timeline, Woo Mini Cart, Woo My Account, Woo Checkout, Woo User Profile, Header.

== Upgrade Notice ==

= 3.0.6 =
Hardens mobile stacking against theme CSS conflicts. If your site still shows the side-by-side layout on mobile after updating, it's very likely a caching issue, not a code issue — see the FAQ.
