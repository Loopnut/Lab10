# Lab10 Northwind PHP App

This is a starter application for the Northwind database.

## Setup
1. Place this folder under your XAMPP `htdocs` directory.
2. Confirm that the Northwind database is imported in MySQL.
3. Open `config.php` and update `$db_name`, `$db_user`, and `$db_pass` if needed.
4. Browse to `http://localhost/Lab10/`.

## Features
- Dashboard counts for Customers, Orders, Products, Employees, Categories
- Customer and employee listing
- Order listing with customer and shipping details
- Product list grouped by category
- Analytics page using Chart.js
- Calendar page using FullCalendar
- Optional Redis caching support for dashboard counts

## New pages
- `?page=analytics` — product and order charts
- `?page=calendar` — calendar view of order dates

## Redis support
This app includes optional Redis support. If Redis and the PHP Redis extension are installed, the dashboard count query is cached for 2 minutes.

### Install Redis on Windows
Follow the official Redis Windows instructions:
- https://redis.io/docs/latest/operate/oss_and_stack/install/archive/install-redis/install-redis-on-windows/

### Quick Windows steps
1. Download the Windows Redis archive or install via WSL.
2. Extract the package and run `redis-server.exe`.
3. Verify with `redis-cli.exe ping` (should return `PONG`).

### PHP Redis extension
1. Install the `php_redis` extension for your XAMPP PHP version.
2. Enable it in `php.ini` with:
   ```ini
   extension=redis
   ```
3. Restart Apache/XAMPP.
4. Confirm with `php -m | findstr redis`.

If Redis is not available, the app still works normally without caching.

## Libraries used
- FullCalendar: https://fullcalendar.io/
- Chart.js: https://www.chartjs.org/
- Highcharts integration info: https://www.highcharts.com/integrations/javascript/
