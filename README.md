# Sweetgrid Elementor Widgets (v3.8.1)

16 widgets: Packages, Portfolio Grid, Project Details, Team Organogram, Dual Button,
Vertical Timeline, Comparison Table, Video Playlist, Woo Mini Cart,
Woo My Account, Woo Checkout, Woo User Profile, a composite Header, and
(with the Episode Manager plugin) Episode Grid, Episode Player, Guest Grid.

Built by Aqentris Tech: https://aqentristech.com

For the WordPress.org-format changelog, see `readme.txt`.

## Portfolio (new in 3.4.0)

**Adding projects.** Dashboard > Portfolio > Add Project.
- Title, and the full description in the main editor.
- **Card image** = the Featured Image (right sidebar). This is the only image on the card.
- **Services** (right sidebar): tick one or more. Edit labels under Portfolio > Services.
  Each service has an optional "Card label (short)", e.g. "Websites" for
  "Website and Web Application".
- **Card summary** box: the short description shown on the card, and an optional
  custom button link (empty = opens the project's own page).
- **Project details** box (tabs): Overview facts and tools, Videos, Gallery,
  Case study (+ key numbers), Testimonial, Display (Featured flag).
- **Order**: Page Attributes > Order (lower first).

**Showing the cards.**
- Elementor: drag **Portfolio Grid** (Sweetgrid category). Includes an optional
  header ("Ideas made visible." + "View Portfolio" button), service filter tabs,
  and full style controls.
- Anywhere else: `[sweetgrid_portfolio]`. Options: `limit`, `columns`, `service`
  (slugs, comma separated), `featured="yes"`, `filter="yes"`, `button_text`,
  `show_category`, `show_description`, `desc_words`, `arrow`, `ratio`, `orderby`,
  `order`. Example Portfolio page: `[sweetgrid_portfolio limit="-1" filter="yes"]`.

**Project pages.** Clicking a card opens `/project/your-project/`. By default Sweetgrid
adds a ready-made layout (videos, description, key features, case study, gallery with
lightbox, testimonial, details sidebar, "More projects"). To design it yourself:
turn the layout off in Portfolio > Settings, then either edit a project with Elementor,
or (Elementor Pro) build a Single template using the **Project Details** widget.

Notes: the project URL base is `project` (filter `sweetgrid_portfolio_slug` changes it).
Self-hosted video supports MP4/WebM/OGV; YouTube/Vimeo use WordPress oEmbed.

## Renamed from "Custom Elementor Widgets"

Only the user-facing parts changed: plugin display name, folder/slug
(`sweetgrid`), main file (`sweetgrid.php`), and the Text Domain header
(`sweetgrid`) plus every `esc_html__()` / `__()` textdomain argument
across all files. Internal PHP namespace (`\CEW\...`) and constant
prefix (`CEW_...`) were deliberately left alone — they're invisible to
users and to WordPress.org's review process, and a full internal rename
would have added real risk of breaking something for zero user-facing
benefit.

**If you're upgrading from Custom Elementor Widgets**, this is a new
folder/slug, not an in-place update. Deactivate and delete the old
plugin, then install this one. Any pages already using the old widgets
will keep working (the widget names themselves — `cew-header`,
`cew-vertical-timeline`, etc. — didn't change), but WordPress won't
show this as an "update" to the old plugin since the slug is different.

## Video Playlist widget — read before deploying

- **Two separate data paths.** Manual video entry with the per-item
  "Fetch Video Data" button uses YouTube's public oEmbed endpoint — no
  API key, but no duration data either (oEmbed doesn't return it).
  "Fetch Playlist / Channel" uses the YouTube Data API v3, which
  **requires a key** from Settings → Sweetgrid Video Playlist, and
  returns duration automatically.
- **The editor-panel Fetch buttons are the least-tested part of this
  plugin.** They're built on Elementor's `$e.run()` / `view.getContainer()`
  APIs, which are real and documented but not guaranteed identical
  across every Elementor version. I could not test this against a live
  Elementor install while building it (no environment access here) —
  if a Fetch button doesn't populate fields, open the browser console;
  the code logs at each failure point rather than failing silently.
  The top-level "Fetch Playlist / Channel" button is on more solid
  ground than the per-row "Fetch Video Data" button, since widget-level
  container resolution is Elementor's most standard, oldest-supported
  pattern — a repeater row's container resolution is newer and more
  version-sensitive.
- **YouTube Data API quota.** Each playlist/channel fetch costs a few
  quota units (playlistItems.list + videos.list, and for handles/custom
  URLs an extra channels.list or search.list call to resolve the
  channel first). Results are cached for 6 hours via WordPress
  transients to avoid re-fetching on every editor page load. The free
  tier (10,000 units/day) comfortably covers normal editing use.
- **Autoplay is muted by design.** Browsers block unmuted autoplay
  outright; when "Autoplay On Load" is on, the player loads muted
  rather than silently failing to play at all.
- **Mobile doesn't stack the two panels — it tabs between them.** This
  was a deliberate choice over stacking (which would push the playlist
  list far down the page) or horizontal scroll (which was the exact
  bug fixed in the Comparison Table earlier). Style these tabs under
  Style → Tabs (Mobile).

## Design notes / known limitations carried over from earlier widgets

- WooCommerce widgets are wrappers, not reimplementations — see
  `class-woo-mini-cart-widget.php`, `class-woo-my-account-widget.php`,
  etc. for specifics.
- Header reuses Mini Cart / User Profile via public static `output()`
  methods, not object instantiation — instantiating Elementor's
  `Widget_Base` outside its own registration pipeline caused a real
  crash in an earlier version of this plugin (see readme.txt v2.0.0
  changelog) and should not be reintroduced.
- Comparison Table caps at 6 columns — Elementor's Repeater control
  can't nest a Repeater inside itself, so a true row × column matrix
  isn't buildable with native controls.

## Packages (new in 3.5.0)

**Set up once** (Packages > Settings): business name, logo (PNG/JPG), address, payment details,
invoice prefix, your WhatsApp number (e.g. `2348012345678`), the email that should receive new
requests, and the default button action. Use "Send me a sample invoice" to test email + PDF.
Install an SMTP plugin (Brevo, WP Mail SMTP) so emails reach inboxes.

**Add packages** (Packages > Add Package):
- Pick the **group** (Packages > Groups holds Website and Web Application, SEO and Digital
  Marketing, Branding and Printing, Managed Care; add more any time).
- Name, tagline, price (typed exactly as shown, any currency), billing, optional old price.
- **Most popular** toggle (and custom badge text).
- **Button**: use the default, open the request form, open WhatsApp directly, or go to a page.
- **What's included**: list every feature. Each row = section, feature name, value (included,
  not included, or text such as "10 pages") and "On card". Use "Paste many lines at once":
  `## Section`, `Feature`, `Feature: value`, `- Not included feature`, trailing `*` = show on card.

**Comparison table.** Built automatically from the rows of all packages in the group, matched by
feature name (case and spacing ignored). A feature one package lacks shows a dash. Keep names
consistent; suggestions appear as you type.

**Show it.** Elementor: drag the **Packages** widget and choose the group. Shortcodes (shown with
a Copy button on each group): `[sweetgrid_packages_website]`, `[sweetgrid_packages_seo_marketing]`,
`[sweetgrid_packages_branding_printing]`, `[sweetgrid_packages_managed_care]`, and one for every
group you add later. Options: `view="cards"` or `view="table"`, `title="..."`, `show_title="no"`.
The generic form `[sweetgrid_packages group="slug"]` also works.

**When a visitor clicks the button** (form mode): popup with name, phone, email, and a message
pre-filled with the package; on send they get the invoice PDF by email, you get a copy, the request
is saved (Packages > Requests, with status and notes), and the visitor lands in WhatsApp with
the package, invoice number and their details pre-written. Spam protection is built in; to add
another anti-spam plugin, hook the `sweetgrid_packages_is_spam` filter.

Notes: prices and details always come from the database, never from the browser. PDF
generation uses the bundled Dompdf (`lib/dompdf`) and needs the PHP `dom` and `mbstring`
extensions (standard on almost all hosts).

### Packages page (new in 3.6.0)

**Packages → Page setup** manages the main "Packages & Pricing" landing page: a hero, one box for
each package group with a "Learn More" link to that group's own page, a "Request a Quote" section and
a closing call to action. It is a normal WordPress page built with Elementor.

1. *Your Packages page*: create it from the starter design, or pick a page you already have (tick
   "Also put the starter design on this page" to fill it). You then get **Edit with Elementor**, **Edit in
   WordPress**, **Quick Edit**, **View/Preview** and **Move to Trash** buttons for it. Applying the design
   to a page that already has content saves the old design first; **Restore previous design** brings it back.
2. *Each group's own page*: choose the page where each group's widget/shortcode lives. Those become
   the "Learn More" links when the design is applied (or change the links in Elementor later).
3. *Contact links*: the CTA buttons use the Contact page from Packages → Settings.

After creation the plugin never touches the page again: delete or change any box, text, button or
section in Elementor. The design needs Elementor's Container layout (standard in current Elementor).
The same design ships as `assets/templates/packages-page.json` (Elementor → Templates → Import).

**Request form.** Fields: name, phone, email (required) and optional business name, "tell us about your
business" and message. WhatsApp placeholders: `{client_business}` and `{about}` (their lines are skipped
if the client leaves them empty).

## Updates from GitHub

The plugin checks this repository's **Releases** and shows the normal "Update available" notice on
the WordPress Plugins screen (with an update link and a "Check for updates" link under the plugin).
Updates replace the plugin's files only. Your pages, portfolio, packages, requests and settings are
stored in the database and are never touched.

**Publishing a new version**

1. Change the version in two places: the `Version:` line in `sweetgrid.php` and `define( 'CEW_VERSION', ... )`
   (same number), and add a note to the changelog in `readme.txt`.
2. Commit and push to `main`.
3. Tag and push the tag (the tag must be `v` plus the same version):
   ```
   git tag v3.8.2
   git push origin v3.8.2
   ```
4. GitHub Actions builds `sweetgrid-3.7.1.zip` and publishes a Release. Within about 12 hours (or immediately
   after clicking "Check for updates" under the plugin on the Plugins screen) your sites show the update.

**Different repository, or a private one?** In `wp-config.php`:
```php
define( 'SWEETGRID_UPDATE_REPO', 'https://github.com/your-account/your-repo/' );
define( 'SWEETGRID_GITHUB_TOKEN', 'github_pat_...' ); // only needed if the repository is private
```
The repository address is set in `includes/class-updater.php` (`DEFAULT_REPO`) and in the `Update URI`
line of `sweetgrid.php`.

Update checking uses [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker)
(MIT licence) by Janis Elsts, bundled in `lib/plugin-update-checker`.

## Portfolio page and project pages (3.8.0)

**Portfolio → Page setup** manages the page that shows all your projects and the design of each project page.

1. *Portfolio page*: create it from the starter design, or choose a page you already have (optionally putting the
   starter design on it; the previous design is backed up and can be restored). Buttons: Edit with Elementor,
   Edit in WordPress, Quick Edit, View, Move to Trash. The page uses the **Portfolio Grid** widget: you can move,
   restyle or delete anything.
2. *Project pages*: each project can be edited with Elementor ("Edit with Elementor" on the project screen).
   New projects get the starter project design automatically (a switch controls this). **Projects you already
   have are not changed** unless you press "Give the starter design to projects that do not have one".
   The design shows the project's own details (title, video, description, gallery, case study...) through the
   **Project Details** widget, so every project fills the same design with its own content.
3. *Web addresses*: projects open under the Portfolio page, e.g. `/portfolio/my-project/`. Old `/project/...` links
   redirect.

The project **description** is written in Project details → Overview. If a project has no description there, the
older main-editor text is used.

