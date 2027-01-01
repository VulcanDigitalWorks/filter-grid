# Filter Grid

A WordPress plugin that lets visitors search and narrow any post type by its taxonomies: treatments by body part, services by trade, projects by city.

[Open the demo](https://vulcandigitalworks.github.io/filter-grid/demo/)

Needs WordPress 7.0 and PHP 8.1. There is no build step and nothing else to install.

## Use it

1. [Download the plugin](https://github.com/VulcanDigitalWorks/filter-grid/releases/latest/download/filter-grid.zip), upload it under Plugins and activate it.
2. Add the **Filter Grid** block and type the post type and its taxonomies in the sidebar. In Elementor or a template, use the shortcode:

```
[filter_grid post_type="treatment" taxonomies="body-part,care-type,office"]
```

Match it to a brand with CSS:

```css
.filter-grid {
	--filter-grid-accent: #a3300b;
	--filter-grid-line: #cfd6de;
	--filter-grid-quiet: #46505f;
	--filter-grid-surface: #fff;
	--filter-grid-radius: 10px;
}
```

Two filters change what it shows. `filter_grid_item` edits one item, and `filter_grid_limit` sets how many posts load (200 to start with).

## How it works

1. **WordPress does the first pass.** PHP prints every item and applies any choices in the page address, so filters work without JavaScript and search engines see the full list.
2. **The browser takes over.** A `<filter-grid>` custom element filters in place, with no requests. Cards move to their new spots with view transitions, unless the visitor prefers reduced motion.
3. **The numbers are honest.** The count beside each choice shows how many results it leads to, given what is already picked in the other groups.
4. **Every view has an address.** Choices are saved in the URL, so a filtered list can be shared, and the Back button undoes the last choice.
5. **The layout follows its container.** Container queries put the filters beside the results when there is room and behind a toggle when there isn't, whatever the screen size.
6. **AI browsers can use it.** The form carries [WebMCP](https://developer.chrome.com/docs/ai/webmcp) attributes, so an AI agent in the browser can filter the list and get the results back as data. WebMCP is an origin trial in Chrome and may change. Other browsers ignore it.

## Good to know

- Only public post types and public taxonomies are shown.
- All items load with the page. For many hundreds of posts, filter on the server instead.
- Two grids on one page that share a taxonomy also share its choices when the page reloads.

## Tests

```
node --test tests/matching.mjs
wp eval-file tests/wordpress.php
```

`tests/cases.json` checks the PHP and JavaScript matching rules against the same cases. The WordPress test adds sample content and then deletes it, so run it on a throwaway site.

Licensed under GPL-2.0-or-later.
