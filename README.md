# php-camera-project/README.md

# PHP Camera Project

This project is a web application that allows users to access their device's camera and share live video feeds in an admin dashboard.

## Project Structure

```
php-camera-project
├── src
│   ├── public
│   │   ├── index.php
│   │   ├── admin
│   │   │   └── dashboard.php
│   │   ├── css
│   │   │   └── style.css
│   │   └── js
│   │       └── camera.js
│   ├── app
│   │   ├── Controllers
│   │   │   ├── CameraController.php
│   │   │   └── AdminController.php
│   │   ├── Models
│   │   │   └── Camera.php
│   │   └── Views
│   │       ├── camera.php
│   │       └── admin.php
├── config
│   └── database.php
├── composer.json
└── README.md
```

## Installation

1. Clone the repository:
   ```
   git clone <repository-url>
   ```

2. Navigate to the project directory:
   ```
   cd php-camera-project
   ```

3. Install dependencies using Composer:
   ```
   composer install
   ```

4. Configure your database settings in `config/database.php`.

## Usage

- Access the application by navigating to `src/public/index.php` in your web browser.
- The admin dashboard can be accessed at `src/public/admin/dashboard.php`.

## Features

- Live video streaming from the device camera.
- Admin dashboard for managing video feeds.
- Responsive design with CSS styling.

## Contributing

Contributions are welcome! Please submit a pull request or open an issue for any enhancements or bug fixes.

## License

This project is licensed under the MIT License.