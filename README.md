<div align="center">
  <h1>💰 FastPay - Complete Loan Management System</h1>
  <p>A comprehensive end-to-end custom PHP MVC application designed for modern loan management, credit processing, KYC verification, peer-to-peer lending, and EMI scheduling.</p>

  [![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat&logo=php&logoColor=white)](https://php.net)
  [![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=flat&logo=mysql&logoColor=white)](https://mysql.com)
  [![License](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
</div>

---

## 🚀 Overview

**FastPay** is a powerful Loan Management and CRM solution built using Vanilla PHP in a custom lightweight MVC architecture. It offers a secure, scalable, and fully-featured backend to process loans, handle Know Your Customer (KYC) workflows, connect with Account Aggregators (AA), generate CIBIL reports, and compute EMI schedules for customers and lenders alike.

---

## ✨ Key Features

- 🔐 **Multi-Role Authentication**: Role-based access control with specialized portals for `Admin`, `Customer`, and `Lender`.
- 📝 **Interactive Loan Wizard**: A guided, step-by-step loan application process ensuring higher conversion and complete data gathering.
- 🏢 **Credit Bureau & Account Aggregator Integrations**: Support for processing CIBIL Reports, evaluating Trade Lines, and Bank AA Data metrics for eligibility evaluation.
- 📸 **Robust KYC System**: Includes basic KYC, detailed verification, documents uploading (Pan, Aadhar, Income Proof), and Biometric KYC logs.
- 🧮 **EMI Management Options**: Dynamic EMI calculators, custom schedules, tracking of payments, and disbursements.
- 📊 **Insightful Dashboards**: Specialized views displaying active loans, defaults, financial summaries, and real-time statistics.
- ⚡ **Lightweight Custom MVC**: Engineered for speed without the bloat of massive frameworks, optimized `?module=&action=` routing under the hood.

---

## 📂 Folder Structure

```
LOAN_MGMT/
├── cli/                 # Command-Line interfaces and background scripts
├── config/              # Core configuration (DB credentials, App constants)
│   ├── config.php       # Single source of truth for environment & paths
│   └── constants.php    # Global constants defined here
├── database/            # Database schema, migration scripts, and seeders
│   ├── schema.sql       # Main MySQL database dump
│   └── README.md        # DB specific setup and instructions
├── design/              # UI components, prototypes, and specifications
├── helpers/             # Application helper functions (URL rendering, formatting)
├── lib/                 # Core libraries (DB wrapper, Session Handler, Security)
├── modules/             # Business Logic / Controllers for each feature
│   ├── aa/              # Account Aggregator flow
│   ├── admin/           # Super-admin portal management
│   ├── auth/            # Sign-In/Register authentication
│   ├── customer/        # Borrower interface
│   ├── dashboard/       # Specialized analytic views
│   ├── documents/       # File upload & retrieval handling
│   ├── emi/             # Interest rates and schedule calculation
│   ├── instant_signup/  # Onboarding flow
│   ├── kyc/             # Verification flow
│   ├── landing/         # Marketing front-page
│   ├── lender/          # P2P Lender management layer
│   ├── loan/            # Loan account monitoring
│   └── loan_wizard/     # Application workflow
├── public/              # Document Root (Web-accessible)
│   ├── assets/          # CSS, JS, Images
│   └── index.php        # Core Front-Controller and Application Entry-Point
├── storage/             # Locally stored uploads (e.g. Document images, PDFs)
└── views/               # Frontend template files (HTML, PHP Snippets)
```

---

## 🛠 Prerequisites

Ensure your local development environment or server has the following stack:
- **PHP** >= 7.4 (PHP 8.x recommended)
- **MySQL** >= 5.7
- Web Server (`Apache` or `Nginx`) (e.g., via MAMP, XAMPP, or LAMP stack)
- OpenSSL PHP Extension
- PDO PHP Extension

---

## 💾 Installation & Setup

1. **Clone the Repository**
   ```bash
   git clone https://github.com/yourusername/fast-pay-loan-mgmt.git
   cd fast-pay-loan-mgmt
   ```

2. **Configure Web Server**
   Ensure your web server points the document root setup appropriately. If using a standard Apache/MAMP setup, drop the folder in `htdocs` or `www`. The main entry point to the web application is `public/index.php`.
   - Access URL: `http://localhost/Projects/LOAN_MGMT/public`

3. **Database Configuration**
   - Create a new MySQL database (e.g., `loan_mgmt`).
   - Import the schema provided:
     ```bash
     mysql -u root -p loan_mgmt < database/schema.sql
     ```
   - *Note: `schema.sql` also supports existing databases and features safe migration routines for updates.*

4. **Environment Variables Config**
   - Navigate to `config/config.php`.
   - Update your `DB_USER`, `DB_PASS`, `DB_NAME` constants.
   - Adjust `BASE_URL` to match your local setup URL.
     ```php
     define('DB_USER', 'your_db_username');
     define('DB_PASS', 'your_db_password');
     define('BASE_URL', 'http://localhost/Projects/LOAN_MGMT/public');
     ```

5. **Permissions**
   - Make sure the `storage/` directory is writable for handling document and KYC picture uploads:
     ```bash
     chmod -R 775 storage/
     ```

6. **Start Serving**
   - You can use PHP's built in server from the root of the project to test directly:
     ```bash
     php -S localhost:8000 -t public
     ```
   - Open your browser to: `http://localhost:8000`

---

## 📄 License

This project is licensed under the [MIT License](LICENSE).

---

<p align="center">Made with ❤️ for FinTech innovation.</p>
