=== Autuskey Jewelry Manager ===
Contributors: wpautuskey
Tags: woocommerce, jewelry, gold, making-charges, purity
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
Requires Plugins: woocommerce
WC requires at least: 6.0
WC tested up to: 11.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Comprehensive jewelry management for WooCommerce with making charges, purity settings, weight calculations, and stone management.

== Description ==

The Autuskey Jewelry Manager plugin is designed specifically for jewelry stores using WooCommerce. It provides comprehensive tools to manage jewelry products with detailed specifications including metal types, purity levels, weight calculations, making charges, stone information, and certification details.

= Key Features =

**Metal Type & Purity Management**
* Configurable metal types (Gold, Silver, Platinum, Palladium)
* Purity level selection (18K, 22K, 24K for Gold, 925/999 for Silver, etc.)
* Easy dropdown selection interface

**Weight Management**
* Gross Weight input field
* Stone Weight input field
* Automatic Net Metal Weight calculation
* All weights displayed on product pages

**Making Charges**
* Fixed amount or percentage-based making charges
* Automatic price calculation including making charges
* Clear price breakdown display for customers

**Stone Information**
* Toggle for products with stones
* Stone type specification
* Stone weight tracking
* Display stone details on product pages

**Certification & Hallmarking**
* Certification/Hallmark checkbox
* Certificate upload functionality (images or PDFs)
* Certification badge display on product pages
* Download link for certificates

**Frontend Display**
* Beautiful product detail section
* Clear specification grid layout
* Price breakdown with making charges
* Certification badges and download links
* Mobile-responsive design

**Cart & Checkout Integration**
* Jewelry specifications in cart
* Complete product details in order emails
* Order details include all jewelry information
* Proper meta data handling

= Perfect for: =
* Jewelry stores
* Gold/Silver retailers
* Custom jewelry makers
* Precious metal dealers
* Certified jewelry sellers

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/autuskey-jewelry-manager` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Make sure WooCommerce is installed and activated.
4. Go to WooCommerce > Jewelry Manager to configure your settings.
5. Start adding jewelry details to your products in the product edit screen.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =

Yes, this plugin is specifically designed for WooCommerce and requires WooCommerce to be installed and activated.

= Can I customize the metal types and purity options? =

Yes, you can fully customize metal types and their purity options from the plugin settings page under WooCommerce > Jewelry Manager.

= How are making charges calculated? =

Making charges can be calculated as either a fixed amount or as a percentage of the base product price. Choose "Use store default" on a product to apply the configured default charges, or select a custom fixed amount or percentage. A custom value of zero means no charge. Existing products retain their custom settings. Charges use the active product price, including sales, and variations inherit the parent product's charge settings.

= Can customers download certificates? =

Yes, if you upload a certificate for a product and mark it as certified, customers will see a certification badge and a download link on the product page.

= Is the plugin mobile-friendly? =

Yes, all frontend displays are fully responsive and mobile-friendly.

= Can I bulk edit jewelry information? =

Currently, jewelry information needs to be added individually to each product. Bulk editing features may be added in future versions.

== Screenshots ==

1. **Plugin Settings**  
   ![Screenshot showing the plugin settings page interface.](assets/screenshot-1.png)

2. **Plugin Settings**  
   ![Screenshot of the jewelry manager configuration options.](assets/screenshot-2.png)

3. **Jewelry Product Related Settings**  
   ![Screenshot of jewelry product settings and fields.](assets/screenshot-3.png)

4. **Product Page Showing Jewelry Information**  
   ![Screenshot of product page displaying jewelry specifications and details.](assets/screenshot-4.png)

5. **Cart Page Showing Jewelry Information**  
   ![Screenshot of cart page with jewelry product information displayed.](assets/screenshot-5.png)

6. **Checkout Page Showing Jewelry Information**  
   ![Screenshot of checkout page showing jewelry information.](assets/screenshot-6.png)

== Changelog ==


= 1.0.2 =
* Release date: 2026-12-10
* Changes in this release:
   - Fixed order line totals being overwritten, preserving quantities, discounts, and tax calculations.
   - Consolidated making-charge calculations and preserved active sale prices and WooCommerce tax display.
   - Added explicit store-default making charges while preserving existing custom charges and zero values.
   - Included parent making charges in variation prices and variation price cache keys.
   - Fixed historical order and email details to use saved order metadata.
   - Removed duplicate cart details and redundant pricing/display handlers.
   - Fixed unsaved purity selections resetting when switching tabs.
   - Added server-side validation for weights, charges, metal/purity combinations, and certificate attachments.
   - Added a visible estimated price preview and grouped stone weight with stone details.
   - Simplified settings dropdowns using native controls and aligned settings save permissions.
   - Improved certificate filename escaping and product-tab accessibility.
   - Fixed WooCommerce detection when WooCommerce is network-activated.
   - Applied WordPress coding standards and added a reusable PHPCS configuration.

= 1.0.1 =
* Release date: 2025-09-01
* Changes in this release:
   - Admin UI update: refreshed settings layout and clearer field descriptions for metal/purity configuration.
   - Bug fixes regarding adding/updating of metal types and purity options (fixes save/update regressions and validation issues).
   - Fixed certificate download handling for select PDF/image attachments.
   - Tightened input sanitization and capability checks for uploaded certificate files.

= 1.0.0 =
* Initial release
* Metal type and purity management
* Weight calculations (gross, stone, net)
* Making charges (fixed and percentage)
* Stone information tracking
* Certification and hallmarking features
* Frontend display with responsive design
* Cart and checkout integration
* Admin settings page
* Enhanced security with proper input sanitization
* WordPress Coding Standards compliance
* Proper nonce verification and capability checks

== Upgrade Notice ==

= 1.0.2 =
Fixes pricing and order totals, historical order details, and product validation. Existing custom charges remain unchanged; select "Use store default" explicitly to inherit default charges. Previously affected order totals are not changed automatically.

= 1.0.0 =
Initial release of the Autuskey Jewelry Manager plugin with comprehensive jewelry management features.

== Technical Requirements ==

* WordPress 6.5 or higher
* WooCommerce 6.0 or higher
* PHP 7.4 or higher

== Support ==

For support, updates, or feature requests, please visit [Autuskey Support](https://autuskey.com/wordpress-development-services).


== Privacy Policy ==

This plugin does not collect any personal data from your website visitors. All jewelry information is stored locally in your WordPress database as product metadata.

== Credits ==

Developed by Autuskey - https://autuskey.com
