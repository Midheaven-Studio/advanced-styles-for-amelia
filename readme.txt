=== Advanced Styles for Amelia ===
Contributors: midheaven
Tags: amelia, booking, styles, css, customizer
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Style every part of the Amelia booking forms, not just the parts Amelia's customiser covers.

== Description ==

Amelia's customiser covers the main colours of its booking forms, but many parts can't be changed without writing CSS. Advanced Styles for Amelia works alongside the customiser: colours and fonts follow your customiser settings by default, and the plugin adds sizes, button shape, borders, layout options and overrides that reach the rest.

* Brand settings for colours, fonts, buttons and corner rounding, applied across every Amelia 2.0 form at once.
* Covers the sidebar, progress bar, package badges, event popup, payment summary, congratulations pages, customer panel popovers and more.
* Layout extras: full-width events calendar, hide the month arrows, hide the spaces-left count, and more.
* A custom CSS box, with 80+ documented CSS variables you can set.
* Styles only load on pages that show an Amelia form.

Supports the Amelia 2.0 step-by-step booking form, events calendar, events list and customer panel.

Advanced Styles for Amelia is an independent add-on, not affiliated with or endorsed by the makers of Amelia.

== Installation ==

1. Upload the plugin through Plugins → Add New → Upload Plugin, or install it from the plugin directory.
2. Activate it.
3. Go to Settings → Amelia Styles.

== Frequently Asked Questions ==

= A form on my site isn't being styled =

Tick "Load on every page" under Forms to style. This covers forms placed somewhere the plugin can't detect, such as a custom template.

= Does this replace Amelia's customiser? =

No. Colours and fonts follow what you set in Amelia → Customize. Fill in a Brand field only when you want to override Amelia's setting everywhere, including the parts the customiser can't reach.

= Can I use a custom font? =

Yes. Load the font on your site as you normally would, then type its name in the font fields.

== Updates and privacy ==

The plugin updates from Midheaven's update server rather than the WordPress plugin directory. About twice a day it sends your site's address and the installed plugin version to api.midheaven.co.uk, which replies with the latest version. The address is used only to deliver updates and count active installs; nothing else about your site or its visitors is sent.

To switch update checks off, add this to your theme's functions.php or a snippet: add_filter( 'advanced_styles_for_amelia_check_for_updates', '__return_false' );

== Changelog ==

= 1.0.0 =
* First release.
