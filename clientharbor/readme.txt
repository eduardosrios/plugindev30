=== ClientHarbor ===
Contributors: eduardosrios
Tags: dashboard, admin-pages, client-workspace, branding
Requires at least: 7.2
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create focused client dashboards, private admin pages and branded WordPress workspaces.

== Description ==

ClientHarbor helps agencies prepare client dashboards and private admin pages for existing WordPress accounts. Choose audiences, arrange widgets, use the WordPress block editor or the optional free Elementor editor, and configure useful administration, branding, login, help and support controls.

The complete offline user guide is bundled at documentation/index.html. Open Instructions under ClientHarbor for a quick reference and the full-guide link.

Selected settings and owned layouts can be exported and imported with explicit existing-account and local-media mappings. SMTP credentials and private mail history are excluded from those exports.

Optional YouTube video widgets contact YouTube when the selected video frame loads. Optional SendGrid SMTP requires the customer's own valid account configuration and sends the configured email envelope and message to that service. Both features are controlled by the customer's saved choices. No external account is created automatically.

== Installation ==

1. Upload the clientharbor directory to wp-content/plugins/.
2. Activate ClientHarbor in Plugins.
3. Open the ClientHarbor menu and create an inactive dashboard or admin page.
4. Select its audience, review the preview and activate it when ready.

The current build is validated on PHP 8.3 and WordPress 7.2. The selected Elementor integration requires Elementor to be installed and active; other content modes remain available without it.

== Frequently Asked Questions ==

= Does a new dashboard replace every user's Dashboard automatically? =

No. It must be active and its saved audience must match the current account. Empty audiences deny assignment.

= What happens when an optional module is disabled? =

Its selected presentation or integration stops while its saved source and settings are retained. Tools provides manager recovery controls.

= Is data removed when the plugin is deactivated? =

No. Uninstall also retains data by default. A manager can explicitly choose deletion in Advanced, Email & Privacy before uninstalling.

= Where are the bundled asset notices? =

See assets/credits.txt, LICENSE-GPL-2.0.txt and the unchanged SimpleBar MIT notice in assets/vendor/simplebar/LICENSE.

== Changelog ==

= 1.0.0 =

* Initial release with client dashboards, private admin pages, navigation, branding, help, support and optional mail controls.
