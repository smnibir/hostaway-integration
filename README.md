# Hostaway Property Listings Integration

A comprehensive WordPress plugin that integrates Hostaway property listings with a custom booking system and WooCommerce payment processing.

## Features

- **Property Synchronization**: Automatic daily sync of properties from Hostaway API
- **Custom Post Type**: Properties stored as WordPress posts with full meta data
- **Search & Filter**: Advanced search form with location, dates, guests, and amenities filtering
- **Interactive Maps**: Google Maps integration for property locations
- **Booking System**: WooCommerce integration for instant booking with payment processing
- **Responsive Design**: Fully mobile-friendly interface
- **Admin Dashboard**: Complete settings page for API configuration and sync management

## Requirements

- WordPress 5.8 or higher
- PHP 7.4 or higher
- WooCommerce 5.0 or higher (for booking functionality)
- Google Maps API Key (for map features)

## Installation

1. Upload the `hostaway-integration` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Settings > Hostaway to configure your API credentials
4. Enter your Hostaway Account ID and API Key
5. Click "Validate & Generate Token"
6. Enter your Google Maps API Key
7. Click "Sync Now" to import properties

## Configuration

### Hostaway API Setup

1. Log in to your Hostaway account
2. Navigate to API settings
3. Copy your Account ID and API Key
4. Paste them into the plugin settings page
5. Click "Validate & Generate Token"

### Google Maps Setup

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select existing one
3. Enable Maps JavaScript API
4. Create an API key
5. Paste the API key into the plugin settings

## Usage

### Shortcodes

**Search Form:**
```
[hostaway_search]
```

**Properties Archive:**
```
[hostaway_properties per_page="15"]
```

### Template Files

The plugin includes custom templates for:
- Single property pages (`single-property.php`)
- Property archive pages (`archive-property.php`)

These templates are automatically loaded when viewing property posts.

## Features Breakdown

### Search Form
- Location dropdown (populated from synced properties)
- Check-in/Check-out date pickers (Flatpickr)
- Guests selector with +/- buttons
- Form submission redirects to archive with URL parameters

### Properties Archive
- Responsive grid layout (3 columns desktop, 2 tablet, 1 mobile)
- Filter by amenities
- Show/Hide map toggle
- AJAX filtering without page reload
- Google Maps integration with property markers

### Single Property Page
- **Image Gallery**: Full-width gallery with thumbnails
- **Tabs**: Price | Details | Amenities | Availability | Reviews | Map
- **Booking Sidebar**: Sticky sidebar with booking form
- **Price Calculator**: Real-time price calculation based on dates and guests
- **Instant Booking**: Direct integration with WooCommerce cart

## API Integration

The plugin uses the following Hostaway API endpoints:

- `POST /v1/accessTokens` - Generate access token
- `GET /v1/listings/` - Get all listings
- `GET /v1/listings/{id}` - Get single listing details
- `GET /v1/listings/{id}/calendar` - Get availability calendar
- `GET /v1/listings/{id}/calendar/priceDetails` - Get pricing details
- `POST /v1/reservations/` - Create reservation

## WooCommerce Integration

When a user clicks "Instant Booking":
1. Product is created or retrieved
2. Booking details are stored as cart item meta
3. User is redirected to WooCommerce cart
4. After checkout, reservation is created in Hostaway
5. Order meta includes all booking details

## Customization

### Hooks & Filters

The plugin provides various WordPress hooks for customization:

**Actions:**
- `hostaway_before_search_form`
- `hostaway_after_search_form`
- `hostaway_before_property_content`
- `hostaway_after_property_content`

**Filters:**
- `hostaway_property_price_format`
- `hostaway_property_image_size`
- `hostaway_display_amenities`

## Troubleshooting

### Properties not syncing
- Check API credentials are correct
- Verify access token is generated
- Check WordPress cron is working
- Review error logs

### Maps not displaying
- Verify Google Maps API key is entered
- Check API key has Maps JavaScript API enabled
- Ensure no JavaScript errors in browser console

### Booking not working
- Ensure WooCommerce is installed and activated
- Check WooCommerce settings are configured
- Verify payment gateway is set up

## Support

For issues or questions, please check:
1. WordPress error logs
2. Browser console for JavaScript errors
3. Plugin settings page for sync status

## Changelog

### 1.0.0
- Initial release
- Property synchronization
- Search and filter functionality
- Booking system integration
- Google Maps integration

## License

This plugin is provided as-is for use with Hostaway property management system.
