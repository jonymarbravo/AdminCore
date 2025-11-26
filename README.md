# AdminCore - Secure Admin Management System

[![PHP Version](https://img.shields.io/badge/PHP-7.4%2B-blue)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-orange)](https://www.mysql.com/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-purple)](https://getbootstrap.com/)
[![License](https://img.shields.io/badge/License-MIT-green)](LICENSE)

A comprehensive web-based admin management system built with PHP, MySQL, and Bootstrap 5. AdminCore provides secure user authentication, people management, and account administration with modern UI/UX design.

## ✨ Features

### 🔐 Security & Authentication
- **Secure User Registration & Login** - Password hashing with bcrypt
- **Email Verification System** - 6-digit verification codes for password reset
- **Session Management** - Automatic timeout after 30 minutes of inactivity
- **CSRF Protection** - Tokens on all forms to prevent cross-site request forgery
- **Rate Limiting** - Protection against brute force attacks

### 👥 People Management
- **Complete CRUD Operations** - Create, Read, Update, Delete person records
- **Real-time Search** - Client-side filtering for instant results
- **Data Validation** - Server-side and client-side input validation
- **Responsive Tables** - Mobile-friendly data display

### ⚙️ User Account Management
- **Profile Settings** - Update personal and organization information
- **Password Management** - Secure password change with current password verification
- **Account Deletion** - Self-service account removal option
- **Organization Details** - Manage business/education/organization profiles

### 📊 Dashboard
- **Quick Statistics** - Overview of total people and account status
- **Quick Actions** - Fast access to common tasks
- **Modern UI** - Gradient design with smooth animations

### 📧 Password Recovery
- **Email-Based Reset** - Secure verification code system
- **Code Expiration** - 10-minute validity with countdown timer
- **Rate Limiting** - 5-minute cooldown between requests

## 🛠️ Technology Stack

- **Backend:** PHP 7.4+
- **Database:** MySQL 5.7+ / MariaDB 10.4+
- **Frontend:** HTML5, CSS3, JavaScript (ES6)
- **Framework:** Bootstrap 5.3
- **Icons:** Bootstrap Icons 1.11
- **Email:** PHPMailer 6.x

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.4+
- Apache/Nginx web server
- PHPMailer library
- SMTP server (for email functionality)

## 🚀 Installation

### Step 1: Clone the Repository
```bash
git clone https://github.com/yourusername/admincore.git
cd admincore
```

### Step 2: Database Setup
1. Open phpMyAdmin or your MySQL client
2. Import `admincore_db.sql` to create the database and tables
3. The database will be created automatically with required tables

### Step 3: Configuration
1. Open `config.php` and update database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'admincore_db');
```

2. Open `email_config.php` and configure SMTP settings:
```php
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_USERNAME', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
```

### Step 4: Install PHPMailer
Download PHPMailer and place it in the `PHPMailer/` directory, or install via Composer:
```bash
composer require phpmailer/phpmailer
```

### Step 5: Set Permissions
```bash
chmod 755 /path/to/admincore
chmod 644 /path/to/admincore/*.php
```

### Step 6: Access the System
Navigate to `http://localhost/admincore` in your web browser.

## 📱 Usage

### First Time Setup
1. Visit the homepage
2. Click **Sign Up** to create an account
3. Fill in your details and organization information
4. Login with your credentials

### Managing People
1. Navigate to **People Management** from the dashboard
2. Click **Add New** to create a person record
3. Use the search bar to filter results
4. Click **Edit** or **Delete** to modify records

### Resetting Password
1. Click **Forgot Password** on the login page
2. Enter your registered email
3. Check your email for the 6-digit verification code
4. Enter the code (valid for 10 minutes)
5. Set your new password

### Account Management
1. Go to **Settings** from the navigation
2. Update profile information or change password
3. Use **Delete Account** option if you wish to remove your account permanently

## 🗂️ Database Structure

### Users Table
Stores user account information with organization details and login security.

### People Table
Manages person records with full CRUD capabilities, linked to user accounts.

### Password Resets Table
Handles password reset verification codes with expiration tracking.

## 🔒 Security Features

- **Password Hashing:** BCrypt algorithm with salt
- **SQL Injection Protection:** Prepared statements throughout
- **XSS Prevention:** Output escaping with htmlspecialchars
- **CSRF Tokens:** Generated per session for form submissions
- **Session Security:** HTTPOnly and SameSite cookie attributes
- **Rate Limiting:** Prevents brute force and spam attacks
- **Input Validation:** Both client-side and server-side checks

## 🌐 Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (iOS Safari, Chrome Mobile)

## 📄 File Structure

```
admincore/
├── index.php              # Landing page
├── login.php              # User login
├── signup.php             # User registration
├── dashboard.php          # Main dashboard
├── people.php             # People management
├── settings.php           # Account settings
├── forgot_password.php    # Password reset request
├── verify_code.php        # Code verification
├── reset_password.php     # New password setup
├── logout.php             # Session termination
├── config.php             # Database & security config
├── email_config.php       # Email SMTP settings
├── admincore_db.sql       # Database schema
└── PHPMailer/             # Email library
```

## 🐛 Known Issues

- Email functionality requires proper SMTP configuration
- File upload features not yet implemented
- Export/import functionality pending

## 🔮 Future Enhancements

- [ ] Two-factor authentication (2FA)
- [ ] Profile picture upload
- [ ] CSV import/export for people data
- [ ] Advanced search filters
- [ ] User role management
- [ ] Activity logs
- [ ] Email notifications for account activities

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 👨‍💻 Author

**Jony Mar Barrete**
- Email: jonymarbarrete88@gmail.com

## 🙏 Acknowledgments

- Bootstrap team for the amazing UI framework
- PHPMailer contributors for email functionality
- Bootstrap Icons for the comprehensive icon library

## 📞 Support

For issues, questions, or suggestions, please open an issue in the GitHub repository or contact the author directly.

---

**⚠️ Important:** Always change default credentials and secure your SMTP settings before deploying to production. Enable HTTPS for secure data transmission.
