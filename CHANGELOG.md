# Changelog

All notable changes to this project are documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project follows [Semantic Versioning](https://semver.org/).

## Unreleased

### Fixed

- Saving the settings tab now shows an error when the maximum order amount or maximum items in cart is set below its minimum, a combination that blocks every checkout.

## [1.0.0] - 2026-12-16

### Added

- Minimum, maximum and step ("sold in groups of") quantity rules, store-wide, per product and per variation, resolved field by field.
- "Ignore store-wide rules" per product and "Count variations together" for variable products.
- Order limits: minimum and maximum order amount (subtotal excluding or including tax) and minimum and maximum item count.
- Quantity inputs, shop-page add-to-cart buttons and the variation picker only offer valid quantities.
- Server-side validation on add to cart, cart updates, cart and checkout pages, checkout submission and the Store API (cart and checkout blocks).
- Clear, translatable notices with filters to reword them.
- WooCommerce → Settings → Min/Max Quantity tab and fields on the product Inventory tab and in each variation.
- HPOS and cart/checkout blocks compatibility declarations.
- Filters: `wmmq_product_rule`, `wmmq_order_value`, `wmmq_quantity_message`, `wmmq_order_message`.
- Uninstall cleanup of options and product meta, single site and multisite.
- Framework-free rule engine with PHPUnit tests.

[1.0.0]: https://github.com/asimcreative/woo-min-max-quantity/releases/tag/v1.0.0
