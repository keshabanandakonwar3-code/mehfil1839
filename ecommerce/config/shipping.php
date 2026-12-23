<?php
/**
 * Shipping provider configuration.
 * Set these values in your hosting environment or edit this file.
 * Never expose these credentials in HTML or JavaScript.
 */
if (!defined('SHIPROCKET_EMAIL')) define('SHIPROCKET_EMAIL', getenv('SHIPROCKET_EMAIL') ?: '');
if (!defined('SHIPROCKET_PASSWORD')) define('SHIPROCKET_PASSWORD', getenv('SHIPROCKET_PASSWORD') ?: '');
if (!defined('SHIPROCKET_PICKUP_LOCATION')) define('SHIPROCKET_PICKUP_LOCATION', getenv('SHIPROCKET_PICKUP_LOCATION') ?: 'Primary');

// Shiprocket pickup address is managed in the Shiprocket account; use its exact pickup location name above.

// Optional: set to 1 to send customer status emails using PHP mail().
if (!defined('SHIPPING_EMAIL_NOTIFICATIONS')) define('SHIPPING_EMAIL_NOTIFICATIONS', getenv('SHIPPING_EMAIL_NOTIFICATIONS') ?: '0');

// Flat checkout shipping fee in INR per customer order. Set 0 for free shipping.
if (!defined('SHIPPING_FLAT_RATE')) define('SHIPPING_FLAT_RATE', (float)(getenv('SHIPPING_FLAT_RATE') !== false ? getenv('SHIPPING_FLAT_RATE') : 0));
