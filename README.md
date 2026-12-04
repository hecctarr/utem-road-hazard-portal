# utem-road-hazard-portal

A PHP and MySQL web portal for reporting and tracking road hazards around the UTeM campus area.

## Features
- User authentication and session management (`auth.php`)
- Interactive dashboard and map interface (`dashboard.html` / `index.html`)
- Hazard report submission and backend handling (`hazards.php`)

## Tech Stack
- **Backend:** PHP, MySQL
- **Frontend:** HTML, CSS, JavaScript
- **Local Server:** XAMPP (Apache & MySQL)

## Local Setup (XAMPP)
1. Place the project files inside `C:\xampp\htdocs\utem-portal`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Create the database in **phpMyAdmin** and verify the database settings in `db.php`.
4. Open `http://localhost/utem-portal/index.html` in your browser.
