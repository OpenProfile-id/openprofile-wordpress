=== OpenProfile Cards ===
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0

Publish current author and team profiles in WordPress. Connect people or organizations by username, permanent ID or profile URL.

== Installation ==

1. Upload the ZIP under Plugins → Add Plugin → Upload Plugin and activate OpenProfile Cards.
2. Open Settings → OpenProfile. Choose your OpenProfile server, allow profile requests and save. No API key or OpenProfile login is needed.
3. Use Test with a published profile to check the connection. The preview with Nora Winter uses fictional local data.
4. Insert an OpenProfile block, enter the profile reference and choose Connect. Save or publish your page.

== Blocks and author boxes ==

Select a connected block to choose a design or change the visible fields in the block settings. Use Refresh to recheck the profile. The block stores the stable ID URL and display settings in the post. It renders new public details on the server. No profile text or photo is copied to your post.

For a team page, put an OpenProfile block in each column of a WordPress Columns block. Each card is independent.

For author boxes, enable the option in Settings → OpenProfile and save. Connect each author under Users → Profile → OpenProfile. Clear that field and save to unlink it. Single blog posts show an automatic box if the author is connected. Posts containing a rendered manual card skip the automatic box. Feeds, password forms, lists and pages do not get an automatic box. Existing author boxes from your theme are separate.

To place the author box manually in a post or template, enable Use the post author on the block. The preview uses the saved post author. In a template the final card depends on the post.

== Shortcodes ==

[openprofile profile="poolie"]
[openprofile profile="https://openprofile.id/poolie" theme="paper" profilelink="1" vcard="1"]
[openprofile profile="poolie" theme="1337" photo="0" location="0" bio="0"]
[openprofile]

The last shortcode uses the current post author. Enter a real, published profile instead of the example username. A username is resolved to the permanent profile URL on its first successful shortcode render. The connection test also gives you a portable shortcode with the full ID URL. Use that form if you plan to move your website or change servers.

Designs include Original, Dark, Paper, Midnight, Ocean, Forest, Rose and 1337. Set theme to the lowercase name. WordPress controls the design independently of the public profile.

Photo, role, location and bio default to 1. Set photo, role, location or bio to 0 to hide them. The name is always visible. Only the city and country are shown for location. The biography is shortened to 360 characters.
Set links="1" to display up to five published web links, profilelink="1" to link to the public profile and vcard="1" to link to its complete public vCard. The vCard can include fields such as phone and email even if the card does not show them. All three options default to off.

== External service and privacy ==

Until the administrator opts in, the plugin makes no profile requests. The configured service defaults to https://openprofile.id, or one self-hosted OpenProfile instance with a valid HTTPS certificate at the root of a domain. A pasted URL must match that server. Data is public and the plugin cannot verify that a WordPress author owns an OpenProfile account. Use trusted profile references.

The WordPress server requests a public username or ID as JSON on connection, preview or rendering. It requests a public thumbnail when enabled and available. The remote service sees the requested path, the WordPress server IP and the plugin user agent. The plugin does not send visitor cookies, WordPress login details or visitor IP addresses. It uses no external scripts, fonts or tracking. A visitor following an enabled link makes a direct request to that destination.

Public data endpoints are /{handle}.json, /id/{profileId}.json and /id/{profileId}/embed/photo. The optional links use /id/{profileId} and /id/{profileId}.vcf.
Project information: https://openprofile.id/
Privacy: https://openprofile.id/site/privacy
For a custom instance, consult its operator's privacy notice.

Profile display fields, a photo fingerprint and up to five public links are temporarily cached in WordPress, with a retention period of up to one day for conditional requests. Only card data is retained. The plugin never stores the full response, email or phone arrays. It uses the public ID and the selected server to retain the association. Photos are processed locally with GD, which is optional. If a valid photo cannot be decoded within the size limits, the card displays initials.

WordPress rechecks data on the first uncached view after 5, 15 or 60 minutes. The default is 15 minutes. There is no scheduled background job. On refresh the plugin can send an ETag to avoid unnecessary transfers. Missing, mismatched and unavailable profiles render no card. Failed requests can be retried after one minute. Saving the plugin settings invalidates the card cache. A full-page cache or CDN may continue serving previously generated HTML until purged. Use a short cache lifetime for profile pages.

Removing the plugin clears its settings, user connections and stored shortcode mappings. WordPress content stays intact. Disable automatic author boxes before removing the plugin if needed. Remove shortcode text from your content if you stop using it.

== Local development ==

For a local test with DDEV, configure the OpenProfile server in Settings → OpenProfile. Only on a trusted local WordPress development site, the following wp-config.php settings allow one pinned HTTPS DDEV host on a private network. Replace the example hostname with your real DDEV address.

define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'OPENPROFILE_CARDS_LOCAL_ORIGIN', 'https://openprofile.ddev.site' );

WordPress must be able to resolve and reach this hostname and trust its certificate. Redirects are disabled. Keep TLS verification enabled. Production connections use the WordPress safe HTTP client.

== Changelog ==

= 1.0.0 =
* Dynamic Gutenberg block, automatic author boxes and shortcode.
* Public people and organizations, eight designs and field controls.
* Stable IDs, server-side image processing and conditional refreshes.
* English and German interface.
