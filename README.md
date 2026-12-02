# Kiwi Kloset – Costume Rental Staff App
![Kiwi Kloset demo](kiwi-kloset-simulated-run.gif)

A PHP and MySQL web app for a fictional costume rental business with five New Zealand branches. Staff can browse and search the costume catalogue, look up the rental history of any costume, add new costumes, and view rental statistics.

## Features

| Page | What it does |
|---|---|
| **Home** (`index.php`) | Lists every costume with size, daily rate and availability. Search by name or category. |
| **Rentals** (`rentals.php`) | Shows all rentals for a costume ID: start and end time, the customer, and a "Not Returned" flag for open rentals. |
| **Add** (`add.php`) | Adds a costume. Validates every field and picks the branch from a dropdown. |
| **Stats** (`stats.php`) | Top 10 most or least rented costumes, the top revenue costume, the top 3 categories and rentals per branch this month. |

## Tech

PHP (PDO) • MySQL / MariaDB • HTML • CSS • Apache or the PHP built-in server. There is no JavaScript and no framework.

## Setup

**Requirements:** PHP 7.4 or newer with the `pdo_mysql` extension, and MySQL or MariaDB. XAMPP (Windows) or a LAMP stack both work.

1. **Create the database.** Import `database/kiwi_kloset.sql` with phpMyAdmin, or run:
   ```
   mysql -u root -p < database/kiwi_kloset.sql
   ```
   This creates a `kiwi_kloset` database with sample branches, customers, costumes and rentals. Running it again resets the data.
2. **Add your credentials.** Copy `config.example.php` to `config.php` and edit the host, database name, user and password. `config.php` is ignored by Git, so your password is not committed.
3. **Run the app.** Either place the folder in your web server directory (for example `htdocs/kiwi-kloset` in XAMPP, or `/var/www/html/kiwi-kloset` on Apache) and open `http://localhost/kiwi-kloset/`, or run PHP's built-in server from the project folder:
   ```
   php -S localhost:8000
   ```
   and open `http://localhost:8000/`.

## Project Structure

```
kiwi-kloset/
├── index.php             Costume catalogue and search
├── rentals.php           Rental history by costume ID
├── add.php               Add a costume
├── stats.php             Rental statistics
├── db.php                Config loading, PDO connection, security headers, helpers, navbar
├── config.example.php    Template for config.php (your local credentials)
├── style.css             Styling
└── database/
    └── kiwi_kloset.sql   Schema and sample data
```

## Database

Four tables with foreign keys: `branches`, `customers`, `costumes` (belongs to a branch) and `rentals` (links a costume to a customer, with a start time and a nullable end time). Each costume row is one physical item, so a popular design appears several times in different sizes and branches.

## Security Measures

- All queries use PDO prepared statements, with emulated prepares turned off
- All output is escaped with `htmlspecialchars()`
- The Add form has a CSRF token and server-side validation, and the branch must exist
- Database errors are written to the server log, and visitors see a generic message
- Credentials are kept out of the repository
- Security headers: Content-Security-Policy, X-Frame-Options, X-Content-Type-Options and Referrer-Policy

## Limitations

- There is no login, so it should only be run locally or behind other access control
- Rentals are read-only: the app cannot record a new rental or a return
- Costumes can be added but not edited or deleted

## Troubleshooting

| Problem | Fix |
|---|---|
| "Database connection failed" | Check `config.php`, and that MySQL is running and the user can access the database. |
| "Table doesn't exist" or empty pages | Import `database/kiwi_kloset.sql` again. |
| Pages have no styling | Keep `style.css` in the same folder as the PHP files. |
| Blank page | Turn on `display_errors` in `php.ini`, or read the PHP error log. |

## Developer

**Taj Dhillon**
