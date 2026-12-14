# Clear Scanner – Online Document Scanning and PDF Converter System

A responsive web-based document scanning and PDF conversion system built with simple, modular PHP 8.2+, MySQL (PDO), Bootstrap 5, JavaScript Canvas API, and jsPDF. Compatible with XAMPP (Apache & MySQL).

## Features

### User Features
- **Authentication**: Register, Login, Logout, and Forgot Password.
- **Document Scanner**: Capture documents via webcam/mobile camera or upload JPG/JPEG/PNG images (supports multi-page scanning).
- **Image Editor**: Auto-enhance, brightness & contrast sliders, Grayscale & Black & White filters, 90° rotation, interactive cropping, and resizing.
- **PDF Converter & Preview**: Reorder pages, rename PDFs, preview in-browser, save to account, and download.
- **Document Management**: Search by filename, filter by date, rename, download, and delete documents.
- **Scanning History & Profile**: View detailed activity logs and update profile/password.

### Admin Features
- **Admin Dashboard**: View total users, scanned documents, generated PDFs, uploaded pages, a 7-day scanning activity chart (Chart.js), and recent activities.
- **User Management**: View registered users, toggle active/inactive status, or delete accounts.
- **Document Management**: Search, view/download, and delete documents across all users.
- **System Settings**: Configure site name, max upload size, allowed extensions, and user registration toggle.

## Technology Stack
- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5, Font Awesome 6, SweetAlert2, Chart.js
- **Backend**: PHP 8.2+ (procedural/modular, no frameworks)
- **Database**: MySQL / MariaDB via PDO
- **Image & PDF Processing**: HTML5 Canvas API, PHP GD Library, jsPDF

## Project Structure

```text
Clear_Scanner/
├── admin/
│   ├── dashboard.php
│   ├── documents.php
│   ├── settings.php
│   └── users.php
├── assets/
│   ├── css/style.css
│   ├── images/
│   └── js/main.js
├── config/
│   └── database.php
├── database/
│   └── clear_scanner_db.sql
├── functions/
│   ├── document_manager.php
│   ├── image_processing.php
│   ├── pdf_generator.php
│   └── upload.php
├── includes/
│   ├── auth.php
│   ├── footer.php
│   ├── header.php
│   └── navbar.php
├── uploads/
│   ├── documents/
│   └── pdf/
├── user/
│   ├── dashboard.php
│   ├── editor.php
│   ├── history.php
│   ├── my_documents.php
│   ├── preview.php
│   ├── profile.php
│   └── scanner.php
├── index.php
├── login.php
├── logout.php
├── register.php
└── README.md
```

## Setup Instructions (XAMPP)

1. Place the `Clear_Scanner` folder inside `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin` and import `database/clear_scanner_db.sql`.
4. (Optional) Adjust database credentials in `config/database.php` if your MySQL user/password differs from `root` / `""`.
5. Open `http://localhost/Clear_Scanner/` in your browser.

## Default Admin Account

- **Email**: `admin@clearscanner.local`
- **Password**: `Admin@123`
