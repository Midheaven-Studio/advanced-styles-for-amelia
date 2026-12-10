# Advanced Styles for Amelia

Style every part of the [Amelia](https://wpamelia.com) booking forms, not just the parts Amelia's customiser covers.

Free, open source, and made by [Midheaven](https://midheaven.co.uk).

> Advanced Styles for Amelia is an independent add-on. It isn't affiliated with or endorsed by the makers of Amelia.

## What it does

- **Brand settings** for colours, fonts, buttons and corner rounding, applied across every Amelia 2.0 form at once.
- **Covers the parts the customiser misses**: sidebar headings, the progress bar, package badges, the event popup, payment summary, congratulations pages, customer panel popovers and more.
- **Layout extras** the customiser can't do: full-width events calendar, hiding the month arrows or the spaces-left count, and more.
- **Custom CSS box** for anything else, with 80+ documented CSS variables to set.
- **Only loads where needed**: the styles load on pages that show an Amelia form, not across your whole site.

Supported forms (Amelia 2.0):

| Form | Shortcode |
| --- | --- |
| Step-by-step booking | `[ameliastepbooking]` |
| Events calendar | `[ameliaeventscalendarbooking]` |
| Events list | `[ameliaeventslistbooking]` |
| Customer panel | `[ameliacustomerpanel]` |

## Installing

1. Download the latest release zip from the [Releases page](https://github.com/Midheaven-Studio/advanced-styles-for-amelia/releases).
2. In WordPress, go to **Plugins → Add New → Upload Plugin** and upload the zip.
3. Activate it, then go to **Settings → Amelia Styles**.

## Updates

Once installed, the plugin updates like any other from **Plugins** or **Dashboard → Updates**. Updates come from Midheaven's update server (api.midheaven.co.uk), not the WordPress plugin directory. About twice a day the plugin sends the site's address and its installed version to that server; they're used only to deliver updates and count active installs. To turn checks off:

```php
add_filter( 'advanced_styles_for_amelia_check_for_updates', '__return_false' );
```

Install from a release zip rather than GitHub's "Download ZIP" where you can. A "Download ZIP" copy still updates: the updater keeps the plugin in whichever folder it's installed in.

## How the styling works

The plugin works alongside Amelia → Customize rather than replacing it. Colours and fonts follow what you set in the customiser until you choose to override them; the plugin adds sizes, button shape, borders, shadows and layout options on top, and reaches the parts the customiser can't.

The stylesheets in [`assets/css`](assets/css) are built on CSS variables in two layers:

1. **Brand tokens** (`--amx-…`) in `00-amelia-brand-tokens.css`: your palette, fonts and button style. Colour and font tokens are off by default, so Amelia's customiser settings apply; the Brand settings on the settings page switch them on.
2. **Form variables** (`--sb-…` step booking, `--ev-…` events, `--el-…` events list, `--cp-…` customer panel) at the top of each form's stylesheet. Each points at a brand token by default, so you can override one part of one form without touching the rest.

To change a form variable, add it to the Custom CSS box:

```css
:root {
    --sb-footer-background: #000;
}
```

Every rule in the stylesheets has a comment saying which part of the form it targets.

### Using the CSS without the plugin

The stylesheets work on their own. Load `00-amelia-brand-tokens.css` first, then the form files you need, and edit the variables at the top of each file.

## For developers: extending the plugin

Add-ons (such as a future Pro version) can extend the plugin through these hooks. Hook them inside `advanced_styles_for_amelia_loaded`, which also tells you the free plugin is active.

| Hook | Type | Use it to |
| --- | --- | --- |
| `advanced_styles_for_amelia_loaded` | action | Know the plugin is active; receives the `Settings` object. Version: `Midheaven\AdvancedStylesForAmelia\PLUGIN_VERSION`. |
| `advanced_styles_for_amelia_settings_sections` | filter | Add settings sections or fields. Values are saved in the plugin's option and sanitised by type; a field with a `css_variable` is written to the `:root` overrides automatically. |
| `advanced_styles_for_amelia_sanitise_field` | filter | Sanitise a field type of your own (`$clean, $raw, $field_definition, $field_id`). Unhandled types are discarded. |
| `advanced_styles_for_amelia_render_field` | action | Render a field type of your own (`$field_id, $field_definition, $saved_value, $html_name, $html_id`). |
| `advanced_styles_for_amelia_extra_stylesheets` | filter | Load stylesheets after the form stylesheets: items of `handle`, `src`, `version`. |
| `advanced_styles_for_amelia_extra_css` | filter | Add CSS after the layout extras and before the user's Custom CSS. |
| `advanced_styles_for_amelia_styles_enqueued` | action | Run code once the styles are enqueued, e.g. load fonts. |
| `advanced_styles_for_amelia_settings_sidebar` | action | Add a box to the top of the settings page sidebar. |
| `advanced_styles_for_amelia_show_more_for_amelia_card` | filter | Return false to hide the "More for Amelia" card. |
| `advanced_styles_for_amelia_load_on_current_page` | filter | Force the styles on or off for the current page. |

`Settings::sanitise_colour()`, `sanitise_single_css_value()` and `sanitise_css_code()` are public for reuse.

## Contributing

Found a part of an Amelia form you can't style? Issues and pull requests are welcome.

When adding a rule:

- Put it in the stylesheet for the form it belongs to, under the matching section.
- Add a comment saying which part of the form it targets.
- Use a variable for any colour, font or size, pointing at a brand token where one fits.
- Match Amelia's specificity (`.amelia-v2-booking #amelia-container …`) and use `!important`, as the existing rules do.

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE).
