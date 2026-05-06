# Freelio — Freelance Platform

Freelio is a full-stack freelance marketplace web application that connects clients with freelancers. It supports three user roles: **Admin**, **Freelancer**, and **Client (User)**.

---

## Features

### Client (User)
- Register & login
- Browse freelancers and gig listings
- Filter gigs by category
- View freelancer profiles
- Send messages to freelancers
- Submit projects and view submissions
- Manage personal profile

### Freelancer
- Register & login
- Create, edit, and manage gigs
- View and respond to client messages
- Manage profile and portfolio
- Track active projects

### Admin
- Dashboard with platform overview
- Manage users and freelancers
- Manage categories
- Activate/deactivate gigs
- View all platform activity

---

## Tech Stack

| Layer      | Technology                        |
|------------|-----------------------------------|
| Frontend   | HTML, CSS, Bootstrap 5, Tailwind CSS |
| Backend    | PHP (procedural)                  |
| Database   | MySQL                             |
| Server     | Apache (XAMPP / WAMP recommended) |

---

## Project Structure

```
Freelio/
├── Admin/              # Admin panel pages
├── Component/          # Shared header/footer components
├── Freelancer/         # Freelancer portal pages
├── user/               # Client portal pages
├── src/                # Static assets (images, videos, logos)
├── connection.php      # Database connection (excluded from repo)
├── freelioDB.sql       # Database schema & seed data
└── main.php            # Landing page
```

---

## Getting Started

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) or any Apache + PHP + MySQL stack
- PHP >= 7.4
- MySQL >= 5.7

### Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/sanjana-adithya/Freelio.git
   ```

2. **Move to your server's web root**
   ```
   Copy the Freelio folder into: xampp/htdocs/Freelio
   ```

3. **Import the database**
   - Open [phpMyAdmin](http://localhost/phpmyadmin)
   - Create a new database named `freelio`
   - Import `freelioDB.sql`

4. **Configure the database connection**
   - Create `connection.php` in the root directory:
   ```php
   <?php
   $host = "localhost";
   $user = "root";
   $pwd  = "";        // your MySQL password
   $db   = "freelio";
   $conp = mysqli_connect($host, $user, $pwd, $db);
   if (mysqli_connect_error()) {
       die('Database Connection failed: ' . mysqli_connect_error());
   }
   ?>
   ```

5. **Run the application**
   - Start Apache and MySQL in XAMPP
   - Visit: [http://localhost/Freelio/main.php](http://localhost/Freelio/main.php)

---

## Default Access

| Role       | URL                              |
|------------|----------------------------------|
| Landing    | `/main.php`                      |
| User Login | `/user/login.php`                |
| Freelancer | `/Freelancer/login.php`          |
| Admin      | `/Admin/Login.php`               |

---

## Notes

- `connection.php` is excluded from version control — create it manually (see step 4).
- User-uploaded files (`Uploads/`, `Freelancer/uploads/`, etc.) are excluded from the repo.
- The `src/` folder contains static media assets used on the landing page.

---

## Team

**Group D** — Final Project  
Platform: Freelio
