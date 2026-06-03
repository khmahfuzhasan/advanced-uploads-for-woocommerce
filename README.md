# Advanced Uploads for WooCommerce

Professional file uploads for WooCommerce products and checkout with drag & drop uploads, upload progress, image previews, secure file handling, smart email delivery, and order attachment management.

## 🚀 Features

### Product & Checkout Uploads

- Upload files on product pages
- Upload files during checkout
- Multiple file uploads
- Required or optional uploads
- Per-product upload settings
- Drag & drop uploader
- AJAX upload support
- Upload progress indicator (0% – 100%)

### File Preview

- Image thumbnail previews
- Lightbox preview support
- Open preview in new tab when lightbox is disabled
- Hover tooltip displaying file name
- Remove attachment button (×)

### Cart & Checkout

- Show uploaded files in cart
- Show uploaded files in checkout
- Remove uploads directly from cart
- Remove uploads directly from checkout
- Theme compatibility fallbacks
- Porto theme compatibility improvements

### Order Management

- Save uploads to WooCommerce orders
- Display uploads in order admin
- Display uploads on order received page
- Customer can view uploads in order details
- Invoice plugin compatibility

### Email Integration

- Attach small files to admin emails
- Smart attachment size threshold
- Download links for large files
- Show uploaded files in order emails
- Secure file access

### Security

- MIME type validation
- File extension validation
- Randomized filenames
- Nonce verification
- Protected upload directories
- Temporary upload cleanup
- Secure download handling

### Blocked File Types

The plugin automatically blocks dangerous file types:

```text
php
phtml
js
html
htm
py
exe
bat
cmd
sh
svg
```

### Frontend Styling

Customize upload UI directly from settings:

- Upload button color
- Upload button text color
- Upload button font size
- Upload area background color
- Upload area border color
- Label color
- Label font size
- Preview label text

### Upload Styles

Includes 3 upload styles:

1. Modern Card
2. Dashed Dropzone
3. Compact Layout

---

## 📦 Installation

### Automatic Installation

1. Upload the plugin ZIP file
2. Activate the plugin
3. Ensure WooCommerce is installed and activated
4. Navigate to:

```text
WooCommerce → Advanced Uploads
```

### Manual Installation

Upload the plugin folder to:

```text
wp-content/plugins/advanced-uploads-for-woocommerce/
```

Then activate the plugin from:

```text
WordPress Admin → Plugins
```

---

## ⚙️ Configuration

Navigate to:

```text
WooCommerce → Advanced Uploads
```

Available settings:

### General

- Enable uploads
- Upload location
- Multiple uploads
- Maximum files
- Maximum file size
- Required uploads

### Frontend

- Upload style
- Button colors
- Typography
- Upload box styling
- Preview label

### Email

- Attach files to emails
- Attachment size threshold
- Download links
- Customer email support

### Security

- Allowed file types
- Temporary file cleanup
- Secure download settings

---

## 🗂 Upload Workflow

```text
Customer Upload
      │
      ▼
Temporary Upload
      │
      ▼
Add to Cart
      │
      ▼
Checkout
      │
      ▼
Order Creation
      │
      ▼
Admin Order
      │
      ▼
Email / Invoice
```

---

## 🔒 Security Architecture

### Upload Validation

Every uploaded file is checked for:

- File extension
- MIME type
- File size
- Upload limits
- Allowed formats

### Secure Storage

Files are stored using:

```text
wp-content/uploads/advanced-uploads-for-woocommerce/
```

Features:

- Random filenames
- Protected directories
- No executable uploads
- Temporary upload cleanup

---

## 📧 Email Logic

### Smart Attachment System

Example:

```text
Attachment Limit: 10 MB
```

Behavior:

```text
≤ 10 MB
→ Attach file to email

> 10 MB
→ Include secure download link
```

---

## 🎨 Theme Compatibility

Tested with:

- Porto
- Storefront
- Astra
- Kadence
- OceanWP
- GeneratePress
- Flatsome
- WoodMart

Additional fallback hooks are used to improve compatibility with custom WooCommerce themes.

---

## 🔧 Developer Friendly

Uses WooCommerce hooks including:

```php
woocommerce_add_cart_item_data
woocommerce_get_cart_item_from_session
woocommerce_get_item_data
woocommerce_checkout_create_order_line_item
woocommerce_after_order_itemmeta
woocommerce_email_attachments
```

---

## 🛣 Roadmap

### Upcoming Features

- Cloud storage (Amazon S3)
- Google Drive integration
- Dropbox integration
- PDF preview support
- Customer file revisions
- Conditional upload fields
- Watermarking
- Image editor
- Cropping support
- Upload analytics
- Multi-step uploads

---

## 📋 Requirements

- WordPress 6.0+
- WooCommerce 8.0+
- PHP 7.4+
- MySQL 5.7+

Recommended:

- PHP 8.0+
- WooCommerce HPOS Enabled

---

## 👨‍💻 Author

**Kh. Mahfuz Hasan**

GitHub:
https://github.com/khmahfuzhasan/

Plugin URI:
https://github.com/khmahfuzhasan/advanced-uploads-for-woocommerce

---

## 📄 License

GPL v2 or later

This plugin is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License.

---

## ⭐ Support the Project

If you find this plugin useful:

- Star the GitHub repository
- Report issues
- Submit pull requests
- Share feedback

Thank you for using **Advanced Uploads for WooCommerce**.
