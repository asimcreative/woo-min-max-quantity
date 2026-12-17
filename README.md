# Woo Min Max Quantity: minimum and maximum quantity rules for WooCommerce

Woo Min Max Quantity is a free, open-source WooCommerce plugin for store owners that sets minimum, maximum and "sold in groups of" quantity rules store-wide, per product and per variation, plus minimum / maximum order amount and item count. It is built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

Quantity inputs only offer valid quantities, and the cart, checkout and Store API refuse anything else with a clear notice.

**Install:** download the [latest release zip](https://github.com/asimcreative/woo-min-max-quantity/releases/latest) and upload it under **Plugins → Add New → Upload Plugin**, or `git clone https://github.com/asimcreative/woo-min-max-quantity.git` into `wp-content/plugins`.

[![CI](https://github.com/asimcreative/woo-min-max-quantity/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/woo-min-max-quantity/actions/workflows/ci.yml) [![License: GPL v2 or later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE) [![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/) [![WordPress 6.4+](https://img.shields.io/badge/WordPress-6.4%2B-21759b.svg)](https://wordpress.org/) [![WooCommerce 8.0+](https://img.shields.io/badge/WooCommerce-8.0%2B-7f54b3.svg)](https://woocommerce.com/) [![HPOS compatible](https://img.shields.io/badge/HPOS-compatible-success.svg)](#compatibility)

![Product page on a local test store (WordPress 7.2, WooCommerce 11.3): adding 1 of a product with a minimum of 3 shows "The minimum quantity for Sample cotton dupatta is 3." and the quantity box starts at 3](docs/screenshot-minimum-quantity.png)

Wholesale shops sell screws in boxes of 50, print shops have a minimum run, and limited drops cap each customer at two. The rules themselves are simple; the hard part is applying them everywhere a quantity can change: the product page, variation picker, shop-page buttons, the classic cart, the cart and checkout blocks, and the final checkout request. This plugin keeps the rules in a small, unit-tested engine and connects it to each of those places through WooCommerce's own hooks.

## Features

- **Per-product rules**: minimum, maximum and step ("sold in groups of") on **Product data → Inventory**.
- **Per-variation rules**: the same three fields inside every variation; empty fields inherit from the product.
- **Store-wide defaults** on **WooCommerce → Settings → Min/Max Quantity**; a product can opt out with "Ignore store-wide rules".
- **Count variations together**: apply a variable product's rule to the total of all its variations in the cart ("at least 6 shirts, any mix of sizes").
- **Order limits**: minimum / maximum order amount (subtotal before coupons and shipping, excluding or including tax) and minimum / maximum number of items.
- **Valid quantities up front**: `woocommerce_quantity_input_args` sets min, max, step and a valid default; shop-page "Add to cart" buttons add the minimum instead of 1; the variation picker updates min, max and step when a variation is chosen.
- **Server-side validation**: add to cart (including what is already in the cart), cart updates, cart and checkout pages, the checkout request itself, and the Store API used by the cart and checkout blocks.
- **Clear notices**: "The minimum quantity for **Screws** is 10. You already have 4 in your cart.", "**Screws** is sold in multiples of 5.", "The minimum order amount is $100.00. Your cart subtotal is $80.00."
- **Stock aware**: a rule never raises the maximum above available stock, and the minimum never exceeds it.
- **Consistent rules**: a minimum that is not a multiple of the step is rounded up to one, a maximum is rounded down, and a maximum below the minimum gives way to the minimum.
- **HPOS and cart/checkout blocks compatibility declared.** No external requests, no tracking.

## Screenshots

![WooCommerce, Settings, Min/Max Quantity tab with store-wide quantity rules and order limits](docs/screenshot-settings.png)

Screenshots are from a local test store (WordPress 7.2, WooCommerce 11.3) with sample products and a test order.

## Requirements

- WordPress 6.4 or later
- WooCommerce 8.0 or later (tested with 11.3)
- PHP 7.4 or later (8.x supported)

## Installation

1. Download the latest release zip from the [GitHub repository](https://github.com/asimcreative/woo-min-max-quantity), or clone it into `wp-content/plugins/woo-min-max-quantity`.
2. Upload it via **Plugins → Add New → Upload Plugin** and activate **Woo Min Max Quantity** (WooCommerce must be active).
3. Set store-wide rules and order limits under **WooCommerce → Settings → Min/Max Quantity**, and product rules on each product's **Inventory** tab.

```bash
cd wp-content/plugins
git clone https://github.com/asimcreative/woo-min-max-quantity.git
```

## Settings reference

### Store-wide (WooCommerce → Settings → Min/Max Quantity)

Each setting is its own option. Empty means no limit.

| Setting | Option | Value |
| --- | --- | --- |
| Minimum quantity per product | `wmmq_global_min` | whole number |
| Maximum quantity per product | `wmmq_global_max` | whole number |
| Sold in groups of | `wmmq_global_step` | whole number |
| Minimum order amount | `wmmq_min_order_value` | decimal, `,` or `.` accepted |
| Maximum order amount | `wmmq_max_order_value` | decimal |
| Order amount is | `wmmq_order_value_tax` | `excl` (default) or `incl` tax |
| Minimum items in cart | `wmmq_min_order_items` | whole number (sum of quantities) |
| Maximum items in cart | `wmmq_max_order_items` | whole number |

### Product and variation fields (post meta)

| Field | Meta key | Where |
| --- | --- | --- |
| Minimum quantity | `_wmmq_min` | product, variation |
| Maximum quantity | `_wmmq_max` | product, variation |
| Sold in groups of | `_wmmq_step` | product, variation |
| Ignore store-wide rules | `_wmmq_exclude_global` (`yes`) | product |
| Count variations together | `_wmmq_combine_variations` (`yes`) | variable product |

### How rules combine

Each field is resolved separately: **variation → product → store-wide**, first non-empty value wins. "Ignore store-wide rules" removes the last layer for the product and its variations.

With **Count variations together**, variations without their own values share one rule (the product's) and their quantities are added up; a variation with its own values is still counted alone. While building such a group, add to cart only checks the maximum, so a shopper can add sizes one by one; the minimum and step are enforced on the cart and at checkout.

Products sold individually are left to WooCommerce, which already limits them to one.

## Hooks

| Hook | Type | Arguments | Use it to |
| --- | --- | --- | --- |
| `wmmq_product_rule` | filter | `Rule $rule, WC_Product $product, array $info` | Change the rule for a product or variation (e.g. per customer role). Return an `Engine\Rule`. |
| `wmmq_order_value` | filter | `float $value, WC_Cart $cart` | Change the amount compared with the order limits (e.g. after discounts). |
| `wmmq_quantity_message` | filter | `string $message, array $violation, string $name` | Reword quantity notices. |
| `wmmq_order_message` | filter | `string $message, array $violation` | Reword order-limit notices. |

```php
use AsimSaleem\WooMinMaxQuantity\Engine\Rule;

// Wholesale customers buy in cartons of 12.
add_filter( 'wmmq_product_rule', function ( $rule, $product ) {
	if ( in_array( 'wholesale_customer', (array) wp_get_current_user()->roles, true ) ) {
		return new Rule( 12, 0, 12 );
	}
	return $rule;
}, 10, 2 );

// Compare the minimum order amount after coupons.
add_filter( 'wmmq_order_value', function ( $value, $cart ) {
	return $value - (float) $cart->get_discount_total();
}, 10, 2 );
```

WooCommerce hooks used: `woocommerce_quantity_input_args`, `woocommerce_loop_add_to_cart_args`, `woocommerce_available_variation`, `woocommerce_add_to_cart_validation`, `woocommerce_update_cart_validation`, `woocommerce_check_cart_items`, `woocommerce_product_options_inventory_product_data`, `woocommerce_admin_process_product_object`, `woocommerce_variation_options_pricing`, `woocommerce_admin_process_variation_object`, `woocommerce_settings_tabs_array` and the WooCommerce settings API.

## Compatibility

- **HPOS (custom order tables)**: declared compatible. The plugin never reads or writes orders.
- **Cart and checkout blocks**: the Store API reads quantity limits through `woocommerce_quantity_input_args` and runs `woocommerce_add_to_cart_validation` and `woocommerce_check_cart_items`, so the same rules and notices apply.
- **Classic cart**: on the cart page an input only gets a max or step attribute the line already satisfies, so the browser never refuses to submit "Update cart"; the cart notices explain what to fix.

## FAQ

### Is Woo Min Max Quantity free?

Yes. It is free and open source under the GPL-2.0-or-later licence and makes no external requests.

### Can customers get around the rules by editing the quantity field?

No. The inputs are a convenience; every add to cart, cart update and checkout is validated on the server.

### What happens to carts that were filled before I added a rule?

Nothing is changed automatically. The cart shows a notice for each line that breaks a rule, and checkout is blocked until the shopper fixes it.

### Does the minimum order amount include shipping or coupons?

No. It is the cart subtotal before coupons and shipping, with or without tax as you choose. Use the `wmmq_order_value` filter for anything else.

### I set minimum 5 and "groups of" 6. What happens?

The minimum becomes 6, the first valid quantity. Likewise a maximum of 20 with groups of 6 becomes 18.

### Does it work with the WooCommerce cart and checkout blocks?

Yes. The Store API used by the blocks reads the same quantity limits and runs the same validation hooks, so the same rules and notices apply. Without WooCommerce active the plugin only shows an admin notice.

## Development

```bash
composer install
composer test    # PHPUnit unit tests for the rule engine, settings sanitizers and uninstall
composer phpcs   # WordPress coding standards
```

The engine in `src/Engine/` (`Rule`, `RuleResolver`, `QuantityValidator`, `CartValidator`, `InputArgs`) has no WordPress or WooCommerce dependency and is covered by plain PHPUnit tests. `RuleRepository` reads options and product meta; `Frontend` and `Validation` connect the engine to WooCommerce hooks.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

---

Developed by [Asim Saleem](https://www.asimsaleem.dev).
