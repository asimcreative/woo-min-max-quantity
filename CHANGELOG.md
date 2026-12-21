# Changelog

All notable changes to this project are documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project follows [Semantic Versioning](https://semver.org/).

## [1.0.1] - 2026-12-21

### Fixed

- Order amounts typed with lakh grouping (`1,00,000`) or with a point for thousands and a comma for decimals (`1.250,50`) were saved as empty, which switched the limit off without a message. Both are now read correctly.
- Grouped products: every child with a rule (or all of them, with a store-wide rule) started at its minimum quantity and could not be set to 0, so one click added all of them to the cart. Children now start empty again, as WooCommerce intends; the maximum and step still apply to the input, and the minimum is checked when adding to the cart.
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

[1.0.1]: https://github.com/asimcreative/woo-min-max-quantity/releases/tag/v1.0.1
[1.0.0]: https://github.com/asimcreative/woo-min-max-quantity/releases/tag/v1.0.0
