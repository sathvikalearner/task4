# 📝 PHP Blog App - Task 4 (Security + Role-based Access)

## 🛡️ Objective
Enhance the blog application to protect against common vulnerabilities and implement role-based access control, improved UI/UX, and admin features.

---

## ✅ Features Implemented

### 🔒 Security
- All SQL queries use **prepared statements** (`mysqli`) to prevent SQL injection
- Passwords securely stored using `password_hash()` and verified using `password_verify()`
- Session-based authentication with role validation
- Server-side and client-side form validations

### 👤 User Roles
- **Admin** – Full control: CRUD on posts + manage users
- **Editor** – Can create and edit any post
- **Viewer** – Can only view posts

### 🌐 Blog Features
- Post CRUD (Create, Read, Update, Delete)
- Pagination (5 posts per page)
- Search by title/content
- Post author display
- Responsive layout using Bootstrap
- Dark/Light theme toggle (saved in browser)

### 🧑‍💼 Admin Panel
- View all users and their roles
- Update user roles (excluding currently logged-in admin to prevent lockout)

---

## 👥 Role Matrix

| Role   | View | Create | Edit | Delete | Manage Users |
|--------|------|--------|------|--------|---------------|
| Admin  | ✅   | ✅     | ✅   | ✅     | ✅             |
| Editor | ✅   | ✅     | ✅   | ❌     | ❌             |
| Viewer | ✅   | ❌     | ❌   | ❌     | ❌             |

---

## 🛠️ Setup Instructions

### 1. 📁 Project Setup
- Place the project in: `C:/xampp/htdocs/myphpproject/task4`

### 2. 🗃️ Database Setup

#### Import `blog.sql` or manually run:
```sql
CREATE DATABASE blog;

USE blog;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'editor', 'viewer') NOT NULL DEFAULT 'viewer'
);

CREATE TABLE posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    user_id INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
