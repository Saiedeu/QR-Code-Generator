# QR Code Generator

A powerful and customizable QR Code and Barcode generator with admin panel and SEO optimization features. This web application allows users to generate QR codes and barcodes with various customization options.

## Features

- **QR Code Generation**: Create QR codes from text, URLs, contact information, and more
- **Barcode Generation**: Generate various barcode formats
- **Admin Panel**: Manage settings, view analytics, and upload files
- **SEO Optimization**: Customize meta tags and social media previews
- **Responsive Design**: Works on desktop and mobile devices
- **User Authentication**: Secure admin login system
- **File Management**: Upload and manage images and other files

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Modern web browser

## Installation

1. **Clone the repository**
   ```bash
   git clone [your-repository-url]
   cd QR-CODE-GENERATOR
   ```

2. **Import the database**
   - Create a new MySQL database
   - Import the `QRCG-DB.sql` file into your database

3. **Configure the application**
   - Copy `includes/config.sample.php` to `includes/config.php`
   - Update the database connection settings in `includes/config.php`

4. **Set up file permissions**
   - Ensure the web server has write permissions to the `uploads/` directory and its subdirectories

5. **Access the application**
   - Open your web browser and navigate to the installation URL
   - Default admin credentials (change after first login):
     - Username: admin
     - Password: admin123

## Directory Structure

```
QR-CODE-GENERATOR/
├── admin/               # Admin panel files
├── assets/              # Static assets (images, icons)
├── Barcode/             # Barcode generation functionality
│   ├── css/             # Barcode styles
│   ├── js/              # Barcode scripts
│   └── ...
├── includes/            # Core PHP includes
├── uploads/             # User uploads
│   ├── general/         # General uploads
│   ├── logos/           # Logo uploads
│   ├── seo/             # SEO-related images
│   └── social/          # Social media images
├── index.php            # Main entry point
└── ...
```

## Usage

### Generating QR Codes
1. Navigate to the homepage
2. Enter your content (URL, text, contact info, etc.)
3. Customize the appearance (colors, size, error correction)
4. Click "Generate"
5. Download or share your QR code

### Admin Panel
Access the admin panel at `/admin` and use it to:
- View usage analytics
- Manage SEO settings
- Upload and manage files
- Configure application settings
- Test social media sharing

## Troubleshooting

### Common Issues
- **Image uploads not working**: Check file permissions on the `uploads/` directory
- **Database connection errors**: Verify your database credentials in `includes/config.php`
- **QR codes not generating**: Ensure your PHP installation has the GD library enabled

### SEO/Social Media Preview Issues
If social media previews aren't working correctly:
1. Check that the `uploads/seo/` directory is writable
2. Verify that default social images exist in the `assets/` directory
3. Ensure your server is properly configured to serve images

## Security

- Change the default admin password after installation
- Keep the application updated
- Regularly backup your database
- Use HTTPS in production
- Keep your server software updated

## Contributing

Contributions are welcome! Please fork the repository and submit a pull request with your changes.

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## Support

For support, please open an issue in the GitHub repository or contact the project maintainers.
