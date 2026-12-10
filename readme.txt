=== Product Slider Blocks for WooCommerce — SaleMint ===
Contributors: ok9xnirab
Tags: product slider, woocommerce, carousel, product grid, blocks
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Product slider, carousel, grid and ticker blocks for WooCommerce.

== Description ==

SaleMint — Product Slider adds two blocks to the block editor: **Product Slider** and **Product Category Slider**. Pick which products to show, choose a carousel, grid or ticker, and set up the cards from the block sidebar. What you see in the editor is what shoppers get on the page.

There is a shortcode for classic themes and page builders too. It takes the same settings and prints the same markup.

The slider is built on the browser's own scroll snapping and the WordPress Interactivity API. It doesn't load jQuery, Swiper or Slick, and pages without a slider load nothing from the plugin.

> **Want sliders that sell, not just scroll?** **[Product Slider Pro](https://salemint.io/plugins/product-slider-blocks-for-woocommerce)** adds five more layouts, 15 card styles, the Smart source, swatches, countdowns, badges, auto placement, display rules and slider analytics with revenue. It's an add-on, so everything in the free plugin keeps working. Docs: [salemint.io/docs/slider/introduction](https://salemint.io/docs/slider/introduction).

= Layouts =

* **Carousel**: one row of products with arrows, swipe, drag, keyboard and autoplay support.
* **Grid**: a static grid. With page numbers, customers move between pages without a page reload. The links are real URLs, so they also work without JavaScript and on cached pages.
* **Ticker**: one row that scrolls continuously, with a pause button. It pauses on hover and keyboard focus, and stays still for visitors who prefer reduced motion.

Each paginated grid reads its own page from the URL (`salemint_ps_page_{slider id}`), so two grids on one page page independently. Two shortcodes with identical settings and no `slider_id` on the same post share their page; give each a `slider_id` to separate them.

= Slider behavior =

For the carousel, in the block's Slider panel or as shortcode attributes:

* **Autoplay** with a pause button. It pauses on hover, keyboard focus, in background tabs and off screen, and stays off for visitors who prefer reduced motion.
* **At the end**: stop, rewind to the start (default) or loop around without a jump back.
* **Movement**: animation speed, products per move, center mode and free scrolling.
* **Input**: swipe, mouse drag, arrow keys and, optionally, the mouse wheel.
* **Fade** effect (one product at a time) and adaptive height.

= Arrows and dots =

For the carousel, in the block's Navigation panel or as shortcode attributes:

* **Arrows** on the sides (over or outside the products), top right or bottom center, in circle, square, minimal or pill style, 24 to 64 px.
* **Dots** as dots, lines or squares. Long carousels show seven at a time.
* **Colors** for arrows, their hover state, dots and the active dot.
* Turn either off with `arrows="no"` or `dots="no"`.

= Columns and spacing =

In the block's Responsive panel or as shortcode attributes:

* **Columns and gap** for desktop, tablet and mobile. The panel follows the editor's device preview.
* Breakpoints follow the slider's own width, so a slider in a narrow column uses the mobile layout.
* Leave a tablet or mobile value empty (`columns_tablet=""`) to use the larger screen's value.
* **Peek** shows part of the next product in a carousel (`peek`, `peek_mobile`, 0 to 0.5 of a card).
* Set the default columns in WooCommerce > Settings > Product Slider.

= Category filter tabs =

Turn on the Filter tabs panel to put a row of category tabs ("All", "Hoodies", "Mugs"...) above a carousel or grid. Clicking a tab swaps the products without reloading the page.

* Pick the categories and drag them into order. The "All" tab is optional and its label can be changed.
* Pills, underline or buttons style, aligned left, center or right. On phones the tabs scroll sideways or turn into a dropdown.
* The chosen tab is added to the URL, so a filtered view can be shared or bookmarked. You can turn this off.
* Tabs that would show no products are left out.
* Shortcode: `tabs="yes" tabs_terms="hoodies,mugs" tabs_style="underline"`.

= Quick View =

Shoppers open a product's images, price, description and add-to-cart form in a window over the page, including the options of variable products. External and grouped products link to the product page instead.

* On by default. Set the button's label and position, and what the window shows, in WooCommerce > Settings > Product Slider > Quick View.
* Turn it off for one slider with the Card panel's "Quick View button" toggle or `quick_view="false"`.
* Themes can override `quick-view.php` in `yourtheme/salemint-product-slider/`.

= Product sources =

All standard WooCommerce sources are free:

* **Latest**, **Featured**, **On sale**, **Best selling** and **Top rated**. Each can be narrowed to categories and tags, e.g. best sellers in Hoodies.
* **Hand-picked**: search by name or SKU and drag the products into your order. Products hidden from the catalog can be picked too.
* **Categories & tags**: products in any (or all) of the chosen categories and tags, with or without child categories. If every chosen category is deleted, the slider shows nothing rather than the whole catalog.
* **Related products**: related to the product on the page (single product pages, single-product templates and product Query Loops) or to a product you pick. Elsewhere it shows the latest products or nothing.

Best selling falls back to newest first on a store with no sales yet. Top rated shows only products that have ratings.

= Order and exclusions =

These work with every source:

* **Order by** date, name, price, sales, average rating, your custom product order or random. Hand-picked and related products keep their own order.
* **Random order** changes on every page load. In a paginated grid the order stays the same from page to page, so no product repeats.
* **Exclude** out-of-stock products, free products, products without an image, or specific products, categories and tags. Out-of-stock products follow your WooCommerce inventory setting unless you change it for the slider.

= Product cards =

Choose what each card shows: image, sale badge, category, title, rating, price, short description, stock status and the add to cart button. You can also set the image size, shape and fit, the title tag and length, and the button text.

* **Add to cart** adds simple products without leaving the page and updates the mini-cart. It also works without JavaScript and follows your store's "Redirect to the cart page" setting. Products with options link to the product page.
* **Three card styles**: Classic, Minimal and Overlay. They use your theme's fonts and colors. Minimal and Overlay show the button on hover and keyboard focus, and always on touch devices. Set the default in WooCommerce > Settings > Product Slider.
* **Card colors, border and padding** are optional. Colors picked from the theme palette follow the theme.
* The **sale badge** shows WooCommerce's "Sale!" or the discount, e.g. "-20%".

= Shortcode =

Use `[salemint_product_slider]` in classic themes, the Classic Editor, widgets and page builders. It renders the same slider as the block. In the block's Advanced panel, **Copy shortcode** copies the shortcode for the block's current settings.

Attributes are the block settings in snake_case, such as `per_page`, `card_template` and `columns_tablet`:

* Yes/no settings accept `yes`, `no`, `true`, `false`, `1` and `0`.
* Lists are comma-separated, e.g. `elements="image,title,price,add-to-cart"`. `categories`, `tags`, `exclude_categories` and `exclude_tags` take term ids or slugs.
* `columns="4,2,1"` and `gap="24,16,12"` set desktop, tablet and mobile at once. A single value applies to all three.
* `order_by` accepts `default`, `date`, `title`, `price`, `popularity`, `rating`, `menu_order` and `rand`. `order` accepts `desc` and `asc`.
* `hide_out_of_stock` accepts `inherit` (the store setting), `yes` and `no`. `hide_free` and `hide_no_image` are yes/no settings.
* `exclude_ids` takes product ids.
* `elements` accepts `image`, `sale-badge`, `category`, `title`, `rating`, `price`, `excerpt`, `stock-status` and `add-to-cart`, shown in the order you list them.
* `image_size` takes a registered image size. `image_aspect_ratio` accepts `auto`, `1`, `4/3`, `3/4` and `16/9`. `image_fit` accepts `cover` and `contain`.
* `title_tag` accepts `h2` to `h6` and `p`. `title_lines` accepts `0` (no limit) to `3`.
* `sale_badge_format` accepts `text` and `percent`. `add_to_cart_text` changes the button text of simple products, and `ajax_add_to_cart` is a yes/no setting.
* `card_template` accepts `classic`, `minimal` and `overlay`. `overlay_tone` accepts `dark` and `light`.
* `card_background`, `card_border_color`, `button_background`, `button_color`, `price_color` and `sale_badge_background` take a hex color or a theme palette color such as `var:preset|color|primary`.
* `card_border_width`, `card_border_radius` and `card_padding` take a CSS length such as `8px` or `0.5em`.
* Out-of-range numbers are clamped, unknown values fall back to the default and unknown attributes are ignored.

Examples:

`[salemint_product_slider source="best-selling" per_page="10"]`
`[salemint_product_slider source="hand-picked" ids="44,12,9"]`
`[salemint_product_slider source="terms" categories="hoodies,shirts" terms_operator="any"]`
`[salemint_product_slider source="related" related_fallback="hide"]`
`[salemint_product_slider order_by="price" order="asc" hide_out_of_stock="yes"]`
`[salemint_product_slider exclude_categories="accessories" exclude_ids="44,12" hide_no_image="yes"]`
`[salemint_product_slider elements="image,sale-badge,title,price" sale_badge_format="percent"]`
`[salemint_product_slider card_template="overlay" card_border_radius="12px"]`
`[salemint_product_slider layout="grid" columns="4,2,2"]`
`[salemint_product_slider layout="grid" per_page="8" pagination="numbers" max_pages="5"]`
`[salemint_product_slider layout="ticker" ticker_speed="60" ticker_direction="right"]`

Theme developers can call `echo salemint_product_slider( array( 'per_page' => 6 ) );` with the same attributes, in snake_case or camelCase.

Themes can override the card templates by copying them to `yourtheme/salemint-product-slider/cards/`. WooCommerce > Status lists the overrides and flags outdated ones.

= Category slider =

The **Product Category Slider** block shows your categories (image, name and product count) as a carousel or grid, each linking to its category page.

* Show the top-level categories, the subcategories of one category (or of the category page the shopper is on), or categories you pick and order.
* Three card styles: tile, overlay and circle. Image, name, count and description can each be turned on or off.
* Order by your category order, name, product count or ID, and hide empty categories, categories without an image and Uncategorized.
* The carousel, arrows, dots and column settings work as in the Product Slider. Columns default to 6, 3 and 2.

It is also a shortcode, with the block settings in snake_case:

`[salemint_product_category_slider]`
`[salemint_product_category_slider category_source="hand-picked" categories="12,15"]`
`[salemint_product_category_slider category_source="children-of" parent_category="12" use_current_category="yes"]`
`[salemint_product_category_slider layout="grid" category_template="circle" count_format="brackets" order_by="count" order="desc" limit="8"]`

Hand-picked categories show in your order, even when empty. Themes can override the cards in `yourtheme/salemint-product-slider/categories/`.

= Performance and accessibility =

* Pages without a slider load none of the plugin's CSS or JavaScript. Sliders further down the page start as they come into view.
* Card images load lazily. A slider at the top of a page loads its first row at once.
* In WooCommerce > Settings > Product Slider, choose the image size and turn lazy loading off (General), or set how long product queries are cached and clear the cache (Performance).
* Developers: `salemint_product_slider_eager_images`, `salemint_product_slider_image_attributes` and `salemint_product_slider_cache_ttl` filters.

= Compatibility =

* Works with block and classic themes. Page builders (Elementor, Divi, Bricks, Beaver Builder, WPBakery) and widgets use the shortcode.
* WPML and Polylang: chosen products and categories follow the language of the page.
* Pages with sliders can be fully cached.
* If your optimization plugin delays JavaScript, exclude `salemint-product-slider`.
* If it removes unused CSS, add `salemint-ps` (and the `is-` and `has-` classes) to its safelist.
* With a currency switcher, a cached page may show prices in the default currency: follow the switcher's caching instructions. The plugin's own AJAX responses are not cached while WOOCS, CURCY or WPML multi-currency is active.
* If another plugin removes WooCommerce's cart fragments script, adding to the cart still works, but a classic mini cart may not refresh until the next page.
* Developers: `salemint_product_slider_map_ids` and `salemint_product_slider_rest_cacheable` filters.

= Product Slider Pro =

Everything above is free, with no time limit. **[Product Slider Pro](https://salemint.io/plugins/product-slider-blocks-for-woocommerce)** is an add-on for stores that want their sliders to sell. It doesn't add new blocks: the blocks you already use get more options in the same sidebar panels, and the shortcode takes them too.

**Layouts and cards**

* **Five more layouts:** multi-row carousel, hero, masonry, list and table.
* **15 more card styles**, such as Glass, Split, Ribbon, Dark and Magazine.
* **Card builder.** Drag the elements into your own order, put some over the image, and show SKU, brand, attributes, weight, dimensions or custom fields.

**Sell from the card**

* Second image on hover, product video, a sale countdown and a stock bar ("Only 4 left").
* Color and size swatches: shoppers pick a variation and add it to the cart from the card.
* Sale, New, Best seller, Low stock, Sold out and custom badges.
* Wishlist and compare buttons for YITH and TI Wishlist and YITH Compare.

**Products and placement**

* **Smart source.** Picks products for the page: upsells and related on a product page, cross-sells in the cart, best sellers on a category page, recently viewed elsewhere.
* Recently viewed, upsells, cross-sells, attribute, brand, SKU list, product type, price range, date added and custom field sources, with a fallback when a source finds nothing.
* **Auto placement** on product, shop, category, cart and thank-you pages without editing templates.
* **Display rules:** schedule a slider between two dates, and show it only on some devices or to some users.

**Look, navigation and reporting**

* Coverflow, Cube, Flip and Cards effects, hover effects and entrance animations.
* Progress bar, slide count, thumbnails and custom arrow icons.
* Load more and infinite scroll for grids, and a filter bar with categories, attributes, price, sort and search.
* **Slider analytics:** impressions, clicks, add to carts, orders and revenue for each slider, with CSV export. Nothing that identifies a visitor is stored.
* Style presets you can reuse across sliders and sites, and Elementor widgets.

Pro is a one-time payment with lifetime updates and support, and a 14-day money-back guarantee. No subscription. [1 site, $39](https://checkout.freemius.com/plugin/48384/plan/85569/licenses/1/?coupon=earlysupporters) · [3 sites, $69](https://checkout.freemius.com/plugin/48384/plan/85569/licenses/3/) · [Unlimited sites, $99](https://checkout.freemius.com/plugin/48384/plan/85569/licenses/unlimited/). See [the docs](https://salemint.io/docs/slider/introduction) for the details.

= Requirements =

* WordPress 6.5 or later
* WooCommerce, installed and active
* PHP 8.0 or later

== Installation ==

1. Install and activate WooCommerce.
2. Upload the plugin to `/wp-content/plugins/` or install it from the Plugins screen, then activate it.
3. Edit a page, add the **Product Slider** block and choose a source in its sidebar. In a classic theme or page builder, add the `[salemint_product_slider]` shortcode instead.

The [docs](https://salemint.io/docs/slider/introduction) walk through each block setting and the shortcode attributes.

== Frequently Asked Questions ==

= Does it work with my theme? =

It should. Block themes and classic themes are both supported, and the cards take their fonts and colors from the theme. In a classic theme use the shortcode in a page, widget or page builder.

= Can I use it with Elementor, Divi or another page builder? =

Yes. Add a shortcode element and paste `[salemint_product_slider]` with the attributes you need. The quickest way to get the attributes is to set up the block once and use **Copy shortcode** in its Advanced panel.

= Will it slow my site down? =

Pages that have no slider don't load any of the plugin's files. On pages that do, the script is small and sliders below the fold only start when they scroll into view. Product queries are cached and the cache is cleared when products change.

= The slider shows no products. Why? =

Check the source first. "On sale", "Featured" and "Top rated" only show products that match, and out-of-stock products may be hidden by your inventory setting. If the source is a category, make sure the category still exists and has published products.

= Can I change how the cards look? =

Pick one of the three card styles, choose which elements to show and set colors, border and padding in the Card panel. For bigger changes copy the template files to `yourtheme/salemint-product-slider/` and edit them there.

= Does it work with WPML and Polylang? =

Yes. Hand-picked products and categories are swapped for their translations on each language's page.

= Does the plugin send data anywhere? =

No. It doesn't connect to any outside service and doesn't track you or your customers. The admin screens have plain links to salemint.io (docs and the Pro add-on), but nothing is loaded from it or sent to it.

= What's the difference between the free plugin and Pro? =

The free plugin has the carousel, grid and ticker layouts, three card styles, all the standard WooCommerce product sources, category filter tabs, Quick View, the category slider and the shortcode. [Product Slider Pro](https://salemint.io/plugins/product-slider-blocks-for-woocommerce) adds more layouts and card styles, a card builder, swatches, countdowns, badges, the Smart source and ten more sources, effects, a filter bar, load more, display rules, auto placement, analytics, presets and Elementor widgets. It needs the free plugin installed, and when it's active the Pro ads in the free plugin's admin screens go away. If you deactivate Pro, your sliders keep working with the free options: Pro layouts show as a carousel and Pro cards as Classic cards.

= Where are the docs? =

At [salemint.io/docs/slider/introduction](https://salemint.io/docs/slider/introduction).

== Screenshots ==

1. A product carousel with arrows and dots, using the Classic card style.
2. The block editor: the Product Slider block with its settings in the sidebar.
3. A four-column grid with page numbers.
4. The ticker layout scrolling a row of products.
5. The Minimal card style, with the arrows at the top right.
6. The Overlay card style with rounded corners.
7. Category filter tabs above a carousel.
8. Quick View: the product's images, price and add-to-cart form in a window over the page.
9. The Product Category Slider with circle and overlay cards.
10. Settings under WooCommerce > Settings > Product Slider.

== Changelog ==

= 1.0.0 =
* Initial release.
