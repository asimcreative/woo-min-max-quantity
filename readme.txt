=== Woo Min Max Quantity ===
Contributors: asimcreative
Tags: woocommerce, minimum quantity, maximum quantity, quantity step, minimum order
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
WC requires at least: 8.0
WC tested up to: 11.3
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Minimum, maximum and step quantity rules for WooCommerce products and variations, plus minimum and maximum order amount and item count.

== Description ==

Woo Min Max Quantity lets you control how many of each product customers can buy, and how big an order can be. Quantity fields only offer valid quantities, and the cart and checkout refuse anything else with a clear notice.

= Quantity rules =

* **Minimum quantity**, **maximum quantity** and **sold in groups of** (quantity step).
* **Store-wide** defaults, overridden **per product** and **per variation**.
* **Ignore store-wide rules** for individual products.
* **Count variations together**: "at least 6 shirts, any mix of sizes".

= Order limits =

* Minimum and maximum order amount (cart subtotal, excluding or including tax).
* Minimum and maximum number of items in the cart.

= Where rules apply =

* Product page and variation picker: min, max, step and a valid default quantity.
* Shop pages: "Add to cart" buttons add the minimum quantity.
* Add to cart, cart updates, cart and checkout pages, and checkout submission.
* Cart and checkout blocks through the Store API.

= Compatibility =

Declared compatible with High-Performance Order Storage (HPOS) and the cart and checkout blocks.

= For developers =

Filters: `wmmq_product_rule`, `wmmq_order_value`, `wmmq_quantity_message`, `wmmq_order_message`. The rule engine has no WordPress dependency and is unit tested. See the README on GitHub.

= Privacy =

No external requests, no tracking, no telemetry.

== Installation ==

1. Make sure WooCommerce is installed and active.
2. Upload the `woo-min-max-quantity` folder to `/wp-content/plugins/`, or install the zip via Plugins > Add New > Upload Plugin, and activate it.
3. Set store-wide rules and order limits under WooCommerce > Settings > Min/Max Quantity.
4. Set product rules on the product's Inventory tab, and variation rules inside each variation.

== Frequently Asked Questions ==

= Is Woo Min Max Quantity free? =

Yes. It is free and open source under the GPL-2.0-or-later licence and makes no external requests.

= Can customers get around the rules by editing the quantity field? =

No. The inputs are a convenience; every add to cart, cart update and checkout is validated on the server.

= What happens to carts that were filled before I added a rule? =

Nothing is changed automatically. The cart shows a notice for each line that breaks a rule, and checkout is blocked until the shopper fixes it.

= Does the minimum order amount include shipping or coupons? =

No. It is the cart subtotal before coupons and shipping, with or without tax as you choose. Use the `wmmq_order_value` filter for anything else.

= I set minimum 5 and "groups of" 6. What happens? =

The minimum becomes 6, the first valid quantity. Likewise a maximum of 20 with groups of 6 becomes 18.

= Does it work with the WooCommerce cart and checkout blocks? =

Yes. The Store API used by the blocks reads the same quantity limits and runs the same validation hooks, so the same rules and notices apply. Without WooCommerce active the plugin only shows an admin notice.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
