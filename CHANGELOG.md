# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2025-07-02

### Added
- Initial release of Autuskey Jewelry Manager
- Metal type and purity management system
- Weight calculations (gross, stone, net metal weight)
- Making charges system (fixed amount and percentage-based)
- Stone information tracking and display
- Certification and hallmarking features
- Certificate upload functionality
- Frontend product display integration
- Cart and checkout integration
- Admin settings page for configuration
- Enhanced security with proper input sanitization
- WordPress Coding Standards compliance
- Proper nonce verification and capability checks
- Secure output escaping for all user-facing content
- Comprehensive data validation and error handling
- Responsive design for mobile devices
- WordPress plugin directory compliance
- Internationalization support (i18n ready)
- Security measures and data sanitization
- Proper WordPress coding standards implementation

### Features
- Configurable metal types (Gold, Silver, Platinum, Palladium)
- Purity level selection with dynamic options
- Automatic net weight calculation
- Price breakdown display with making charges
- Certification badge display
- Certificate download functionality
- Clean admin interface
- Mobile-responsive frontend
- Order meta data integration
- Proper WordPress hooks and filters

### Technical
- Compatible with WordPress 6.5+
- Compatible with WooCommerce 6.0+
- Requires PHP 7.4+
- Follows WordPress coding standards
- Proper sanitization and validation
- Secure file handling
- Optimized database queries

## [1.0.1] - 2025-09-01

### Changed
- Admin UI update: refreshed settings layout and clearer field descriptions for metal/purity configuration.

### Fixed
- Bug fixes regarding adding/updating of metal types and purity options (fixes save/update regressions and validation issues).
- Fixed certificate download handling for select PDF/image attachments.
- Tightened input sanitization and capability checks for certificate uploads.
