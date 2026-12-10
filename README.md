# DineNest Restaurant
Restaurant Ordering and Management System

Github: https://github.com/janicewong624/Mini-Project---Restaurant

## 1. Project Information

- **Project Name:** Restaurant Ordering and Management System
- **System Name:** DineNest Restaurant

This project is a web-based Restaurant Ordering and Management System developed to help customers place food orders and allow administrators to manage restaurant operations, including customers, menus, tables, orders, payments and feedback.

## 2. Development Environment

- Operating System: Windows 11
- Programming Languages: PHP, HTML, CSS, JavaScript
- Database: MariaDB / MySQL
- Web Server: Apache (XAMPP)
- Database Management Tool: phpMyAdmin
- Code Editor: Visual Studio Code
- Web Browser: Google Chrome / Microsoft Edge
- Package Manager: Composer (for PHPMailer)

## 3. System Requirements

Before running the system, ensure the following are installed:

- XAMPP (https://www.apachefriends.org)
- Composer (https://getcomposer.org) — see Section 6
- Web Browser (Google Chrome or Microsoft Edge)
- A Gmail account (only required for sending emails) — see Section 7

## 4. Installation Guide

1. Install XAMPP on your computer.
2. Copy the project folder into the `htdocs` folder inside the XAMPP installation folder (usually `C:\xampp\htdocs\`).
3. Open the XAMPP Control Panel.
4. Start the **Apache** and **MySQL** services.

## 5. Database Setup

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click **New** and create a database named `restaurant_db`.
3. Select the newly created database.
4. Click **Import**.
5. Choose the provided database SQL file (`Database/restaurant_db.sql`), then click **Import**.
6. If the project provides `Database/menu_setup.sql`, import it in the same way after the first file.

## 6. Install Composer and Generate the `vendor` Folder

The system uses **PHPMailer** (installed through Composer) to send emails. The `vendor/` folder contains this library.

- If the `vendor/` folder is already included in the project, skip to Section 7.
- If the `vendor/` folder is missing, follow the steps below.

### Step 1: Download Composer

1. Open https://getcomposer.org/download/
2. Under **Windows Installer**, click **Composer-Setup.exe** to download it.

### Step 2: Install Composer

1. Run **Composer-Setup.exe**.
2. Choose **Install for all users** (recommended) and click **Next**.
3. When asked for the PHP command-line program, select the XAMPP PHP:
   `C:\xampp\php\php.exe`
4. Leave the proxy setting empty and click **Next** until the installation finishes.
5. **Close and reopen** VS Code / Command Prompt so the new setting takes effect.

### Step 3: Check the Installation

Open Command Prompt or the VS Code terminal and run:

```
composer --version
```

A version number such as `Composer version 2.x.x` means it is installed correctly.

### Step 4: Generate the `vendor` Folder

1. Open a terminal in the project root folder (the folder that contains `index.php`).

   Example:
   ```
   cd C:\xampp\htdocs\Mini-Project---Restaurant
   ```
2. Run:
   ```
   composer install
   ```
3. A `vendor/` folder will appear in the project root folder.

### Troubleshooting

- **`composer` is not recognised:** restart the computer, or reopen the terminal after installation.
- **"php is not recognised":** add `C:\xampp\php` to the Windows PATH, then reopen the terminal.
- **"The zip extension is missing":** open `C:\xampp\php\php.ini`, remove the `;` in front of `extension=zip`, save the file, and reopen the terminal.
- **Cannot install Composer:** copy the `vendor/` folder from the original submitted project into the project root folder.

## 7. Configuration File (`config.php`)

The project includes `config.example.php` as a template for the database and email settings.

The real `config.php` is **not included** in the submitted project because it contains private information (passwords). Each user must create their own copy.

1. Open the project root folder (the folder containing `index.php`).
2. Copy `config.example.php`.
3. Rename the copy to `config.php`.
4. Open `config.php` and update the settings:

```php
<?php
return [
    'host'    => 'localhost',
    'dbname'  => 'restaurant_db',
    'user'    => 'root',
    'pass'    => '',            // XAMPP default is empty

    // Website address, no slash at the end.
    // Change the folder name if your project folder is different.
    'app_url' => 'http://localhost/Mini-Project---Restaurant',

    // Email settings (used for receipt emails and password reset emails)
    'mail' => [
        'host'      => 'smtp.gmail.com',
        'port'      => 587,
        'username'  => 'your_email@gmail.com',
        'password'  => 'your_16_digit_app_password',
        'from_name' => 'DineNest Restaurant',
    ],
];
```

Notes:

- `dbname` must match the database created in phpMyAdmin.
- `app_url` must match the actual project folder name inside `htdocs`.
- `username` is the Gmail address used to send emails.
- `password` is a Gmail **App Password**, not the normal Gmail password (see Section 8).
- Never upload `config.php` to GitHub. It is listed in `.gitignore`.

## 8. Gmail Setup for Sending Emails (Receipt and Password Reset)

The system sends emails through Gmail. To use this function, create a Gmail **App Password**.

> Without this setup, the system still runs normally, but receipt emails and password reset emails will not be sent.

### Step 1: Prepare a Gmail Account

Use a personal Gmail account (a school or company account may block App Passwords). A separate Gmail account for this project is recommended.

### Step 2: Turn On 2-Step Verification

1. Open https://myaccount.google.com/security
2. Under **How you sign in to Google**, click **2-Step Verification**.
3. Follow the instructions to turn it on (a phone number is required).

### Step 3: Create an App Password

1. Open https://myaccount.google.com/apppasswords
2. Enter an app name, for example `DineNest`, and click **Create**.
3. Google shows a **16-character password**. Copy it immediately (it is shown only once). Spaces can be removed.

### Step 4: Put It in `config.php`

```php
'mail' => [
    'host'      => 'smtp.gmail.com',
    'port'      => 587,
    'username'  => 'yourproject@gmail.com',       // the Gmail from Step 1
    'password'  => 'abcdefghijklmnop',            // the 16-character App Password
    'from_name' => 'DineNest Restaurant',
],
```

### Step 5: Test

- Log in as an administrator, open a completed payment's receipt, and click **Email to Customer**. The customer's email must be a real address that you can open.
- Or use **Forgot password?** on the login page and check the inbox (also check the Spam folder).

### Notes

- Keep the App Password private. Never share it or upload it to GitHub.
- If the email is not delivered, check that `vendor/` exists (Section 6), the App Password is correct, and the network allows port 587.

## 9. How to Run the System

1. Ensure Apache and MySQL are running in XAMPP.
2. Ensure `config.php` has been created and configured (Section 7).
3. Ensure the `vendor/` folder exists (Section 6).
4. Open a web browser and enter:

   `http://localhost/Mini-Project---Restaurant/`

   General format: `http://localhost/PROJECT_FOLDER_NAME/`
   Replace `PROJECT_FOLDER_NAME` with the actual project folder name inside `htdocs`.

5. The DineNest Restaurant homepage will be displayed.
6. Customers can register or log in to access customer functions.
7. Administrators can log in to access administrator functions.

## 10. Login Information

**Administrator Account**

- Email: admin@gmail.com
- Password: admin1234

**Customer Account**

Customers create their own accounts through the Registration page. No default customer account is provided.

## 11. Important Notes

- Ensure Apache and MySQL are running before accessing the system.
- Make sure the database has been imported successfully.
- Make sure the database settings in `config.php` match the local XAMPP environment.
- Make sure Composer and Gmail are set up if receipt emails and password reset emails are required.
- Without `config.php`, the system cannot connect to the database.