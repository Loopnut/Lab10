<?php
require_once __DIR__ . '/config.php';

$page = $_GET['page'] ?? 'dashboard';
$pdo = getDb();

function fetchCounts(PDO $pdo): array
{
    $cacheKey = 'northwind:counts';
    $cached = cacheGet($cacheKey);
    if ($cached !== null) {
        $counts = json_decode($cached, true);
        if (is_array($counts)) {
            return $counts;
        }
    }

    $sql = 'SELECT 
        (SELECT COUNT(*) FROM customers) AS customers,
        (SELECT COUNT(*) FROM employees) AS employees,
        (SELECT COUNT(*) FROM products) AS products,
        (SELECT COUNT(*) FROM categories) AS categories,
        (SELECT COUNT(*) FROM orders) AS orders';

    $counts = $pdo->query($sql)->fetch();
    cacheSet($cacheKey, json_encode($counts), 120);

    return $counts;
}

function fetchCustomers(PDO $pdo): array
{
    return $pdo->query('SELECT CustomerID, CompanyName, ContactName, City, Country FROM customers ORDER BY CompanyName LIMIT 200')->fetchAll();
}

function fetchEmployees(PDO $pdo): array
{
    return $pdo->query('SELECT EmployeeID, FirstName, LastName, Title, City, Country, ReportsTo FROM employees ORDER BY LastName')->fetchAll();
}

function fetchOrders(PDO $pdo): array
{
    $sql = 'SELECT o.OrderID, o.OrderDate, c.CompanyName AS Customer, e.FirstName AS EmployeeFirstName, e.LastName AS EmployeeLastName,
        o.ShipCity, o.ShipCountry, o.Freight
        FROM orders o
        LEFT JOIN customers c ON o.CustomerID = c.CustomerID
        LEFT JOIN employees e ON o.EmployeeID = e.EmployeeID
        ORDER BY o.OrderDate DESC
        LIMIT 200';
    return $pdo->query($sql)->fetchAll();
}

function fetchProducts(PDO $pdo): array
{
    $sql = 'SELECT p.ProductID, p.ProductName, c.CategoryName, p.UnitPrice, p.UnitsInStock
        FROM products p
        LEFT JOIN categories c ON p.CategoryID = c.CategoryID
        ORDER BY c.CategoryName, p.ProductName
        LIMIT 200';
    return $pdo->query($sql)->fetchAll();
}

function fetchAnalyticsData(PDO $pdo): array
{
    $categorySql = 'SELECT c.CategoryName, COUNT(p.ProductID) AS ProductCount
        FROM categories c
        LEFT JOIN products p ON p.CategoryID = c.CategoryID
        GROUP BY c.CategoryName
        ORDER BY ProductCount DESC';

    $countrySql = 'SELECT COALESCE(o.ShipCountry, "Unknown") AS ShipCountry, COUNT(*) AS OrderCount
        FROM orders o
        GROUP BY ShipCountry
        ORDER BY OrderCount DESC
        LIMIT 10';

    $revenueSql = 'SELECT YEAR(o.OrderDate) AS year,
        SUM(od.UnitPrice * od.Quantity * (1 - od.Discount)) AS total_revenue
        FROM orders o
        JOIN order_details od ON od.OrderID = o.OrderID
        WHERE o.OrderDate IS NOT NULL
        GROUP BY YEAR(o.OrderDate)
        ORDER BY YEAR(o.OrderDate)';

    $monthlySql = 'SELECT DATE_FORMAT(o.OrderDate, "%Y-%m") AS month,
        SUM(od.UnitPrice * od.Quantity * (1 - od.Discount)) AS revenue
        FROM orders o
        JOIN order_details od ON od.OrderID = o.OrderID
        WHERE o.OrderDate IS NOT NULL
        GROUP BY DATE_FORMAT(o.OrderDate, "%Y-%m")
        ORDER BY DATE_FORMAT(o.OrderDate, "%Y-%m")';

    $productRevenueSql = 'SELECT p.ProductName, SUM(od.UnitPrice * od.Quantity * (1 - od.Discount)) AS revenue
        FROM order_details od
        JOIN products p ON p.ProductID = od.ProductID
        GROUP BY p.ProductID, p.ProductName
        ORDER BY revenue DESC
        LIMIT 20';

    $topCustomersSql = 'SELECT c.CompanyName, SUM(od.UnitPrice * od.Quantity * (1 - od.Discount)) AS total_spent
        FROM order_details od
        JOIN orders o ON o.OrderID = od.OrderID
        JOIN customers c ON c.CustomerID = o.CustomerID
        GROUP BY c.CustomerID, c.CompanyName
        ORDER BY total_spent DESC
        LIMIT 10';

    return [
        'categories' => $pdo->query($categorySql)->fetchAll(),
        'orders' => $pdo->query($countrySql)->fetchAll(),
        'revenue' => $pdo->query($revenueSql)->fetchAll(),
        'monthly' => $pdo->query($monthlySql)->fetchAll(),
        'productRevenue' => $pdo->query($productRevenueSql)->fetchAll(),
        'topCustomers' => $pdo->query($topCustomersSql)->fetchAll(),
        'revenueQuery' => $revenueSql,
        'monthlyQuery' => $monthlySql,
        'productRevenueQuery' => $productRevenueSql,
        'topCustomersQuery' => $topCustomersSql,
    ];
}

function fetchCalendarEvents(PDO $pdo): array
{
    $cacheKey = 'northwind:calendar:events';
    
    $cached = cacheGet($cacheKey);
    if ($cached !== null) {
        $decoded = json_decode($cached, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }

    $sql = 'SELECT o.OrderID, o.OrderDate, COALESCE(c.CompanyName, "Unknown") AS CompanyName, o.ShipCountry,
        SUM(od.UnitPrice * od.Quantity * (1 - od.Discount)) AS totalValue
        FROM orders o
        LEFT JOIN customers c ON o.CustomerID = c.CustomerID
        LEFT JOIN order_details od ON o.OrderID = od.OrderID
        WHERE o.OrderDate IS NOT NULL
        GROUP BY o.OrderID, o.OrderDate, c.CompanyName, o.ShipCountry
        ORDER BY o.OrderDate DESC
        LIMIT 120';

    $events = [];
    foreach ($pdo->query($sql)->fetchAll() as $row) {
        $totalValue = round((float)$row['totalValue'], 2);
        $events[] = [
            'title' => sprintf('Order #%s — %s — $%s', 
                $row['OrderID'], 
                $row['CompanyName'],
                number_format($totalValue, 2)
            ),
            'start' => substr($row['OrderDate'], 0, 10),
            'extendedProps' => [
                'customerName' => $row['CompanyName'],
                'shipCountry' => $row['ShipCountry'],
                'totalValue' => $totalValue,
            ],
        ];
    }

    cacheSet($cacheKey, json_encode($events), 3600);

    return $events;
}

$counts = fetchCounts($pdo);
$customers = [];
$employees = [];
$orders = [];
$products = [];
$analyticsData = ['categories' => [], 'orders' => []];
$calendarEvents = [];
$redisStatus = redisAvailable() ? 'Available' : 'Unavailable';
$title = 'Dashboard';

switch ($page) {
    case 'customers':
        $customers = fetchCustomers($pdo);
        $title = 'Customers';
        break;
    case 'employees':
        $employees = fetchEmployees($pdo);
        $title = 'Employees';
        break;
    case 'orders':
        $orders = fetchOrders($pdo);
        $title = 'Orders';
        break;
    case 'products':
        $products = fetchProducts($pdo);
        $title = 'Products';
        break;
    case 'analytics':
        $analyticsData = fetchAnalyticsData($pdo);
        $title = 'Analytics';
        break;
    case 'calendar':
        $calendarEvents = fetchCalendarEvents($pdo);
        $title = 'Calendar';
        break;
    default:
        $title = 'Dashboard';
        break;
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIA01 Laboratory Activity 10</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.js"></script>
    <?php if ($page === 'analytics'): ?>
        <script>
            window.analyticsData = <?= json_encode($analyticsData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        </script>
    <?php endif; ?>
    <?php if ($page === 'calendar'): ?>
        <script>
            window.calendarEvents = <?= json_encode($calendarEvents, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        </script>
    <?php endif; ?>
    <script src="app.js" defer></script>
</head>
<body>
    <div class="container">
        <header>
            <div class="hero-bar">
                <div>
                    <span class="hero-badge">SIA01 Laboratory Activity 10</span>
                    <h1>Northwind Dashboard</h1>
                    <p class="hero-text">does it look nice?</p>
                </div>
                <div class="hero-summary">
                    <div>
                        <span>Redis</span>
                        <strong><?= h($redisStatus) ?></strong>
                    </div>
                    <div>
                        <span>DB</span>
                        <strong><?= h($counts['orders']) ?> orders</strong>
                    </div>
                </div>
            </div>

            <nav>
                <?php
                $navItems = [
                    'dashboard' => 'Dashboard',
                    'customers' => 'Customers',
                    'employees' => 'Employees',
                    'orders' => 'Orders',
                    'products' => 'Products',
                    'analytics' => 'Analytics',
                    'calendar' => 'Calendar',
                ];
                foreach ($navItems as $slug => $label):
                    $activeClass = $page === $slug ? 'active' : '';
                ?>
                    <a href="?page=<?= $slug ?>" class="<?= $activeClass ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
        </header>

        <?php if ($page === 'dashboard'): ?>
            <section class="count-boxes">
                <div class="count-box">
                    <strong>Customers</strong>
                    <div><?= h((string)$counts['customers']) ?></div>
                </div>
                <div class="count-box">
                    <strong>Employees</strong>
                    <div><?= h((string)$counts['employees']) ?></div>
                </div>
                <div class="count-box">
                    <strong>Products</strong>
                    <div><?= h((string)$counts['products']) ?></div>
                </div>
                <div class="count-box">
                    <strong>Categories</strong>
                    <div><?= h((string)$counts['categories']) ?></div>
                </div>
                <div class="count-box">
                    <strong>Orders</strong>
                    <div><?= h((string)$counts['orders']) ?></div>
                </div>
            </section>
            <p>Use the links above to browse the Northwind data. This page confirms the database connection and basic tables.</p>
            <p class="small-note">Redis cache status: <strong><?= h($redisStatus) ?></strong>. When Redis is installed and the PHP Redis extension is enabled, dashboard counts are cached for 2 minutes.</p>
        <?php elseif ($page === 'customers'): ?>
            <h2>Customers</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Company</th>
                        <th>Contact</th>
                        <th>City</th>
                        <th>Country</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td><?= h($customer['CustomerID']) ?></td>
                            <td><?= h($customer['CompanyName']) ?></td>
                            <td><?= h($customer['ContactName']) ?></td>
                            <td><?= h($customer['City']) ?></td>
                            <td><?= h($customer['Country']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif ($page === 'employees'): ?>
            <h2>Employees</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Title</th>
                        <th>City</th>
                        <th>Country</th>
                        <th>Reports To</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $employee): ?>
                        <tr>
                            <td><?= h($employee['EmployeeID']) ?></td>
                            <td><?= h($employee['FirstName'] . ' ' . $employee['LastName']) ?></td>
                            <td><?= h($employee['Title']) ?></td>
                            <td><?= h($employee['City']) ?></td>
                            <td><?= h($employee['Country']) ?></td>
                            <td><?= h($employee['ReportsTo'] ?? 'N/A') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif ($page === 'orders'): ?>
            <h2>Orders</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Order Date</th>
                        <th>Customer</th>
                        <th>Employee</th>
                        <th>Ship City</th>
                        <th>Ship Country</th>
                        <th>Freight</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?= h($order['OrderID']) ?></td>
                            <td><?= h($order['OrderDate']) ?></td>
                            <td><?= h($order['Customer']) ?></td>
                            <td><?= h($order['EmployeeFirstName'] . ' ' . $order['EmployeeLastName']) ?></td>
                            <td><?= h($order['ShipCity']) ?></td>
                            <td><?= h($order['ShipCountry']) ?></td>
                            <td><?= h($order['Freight']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif ($page === 'products'): ?>
            <h2>Products</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= h($product['ProductID']) ?></td>
                            <td><?= h($product['ProductName']) ?></td>
                            <td><?= h($product['CategoryName']) ?></td>
                            <td><?= h(number_format((float)$product['UnitPrice'], 2)) ?></td>
                            <td><?= h($product['UnitsInStock']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif ($page === 'analytics'): ?>
            <h2>Analytics</h2>
            <p>This page uses <strong>Chart.js</strong> to display Northwind analytics data.</p>
            <div class="analytics-summary">
                <p><strong>Total Revenue by Year</strong></p>
            </div>
            <div class="chart-row">
                <div class="chart-card chart-wide">
                    <h3>Total Revenue Per Year</h3>
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
            <div class="analytics-summary">
                <p><strong>Best-Selling Product Revenue Trend (YYYY-MM)</strong></p>
            </div>
            <div class="chart-row">
                <div class="chart-card chart-wide">
                    <h3>Monthly Revenue Trend</h3>
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
            <div class="analytics-summary">
                <p><strong>Revenue by Product (Top 20)</strong></p>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product Name</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($analyticsData['productRevenue'] as $k => $row): ?>
                            <tr>
                                <td><?= $k + 1 ?></td>
                                <td><?= h($row['ProductName']) ?></td>
                                <td><?= number_format((float)$row['revenue'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="chart-row">
                <div class="chart-card chart-wide">
                    <h3>Revenue by Product</h3>
                    <canvas id="productRevenueChart"></canvas>
                </div>
            </div>
            <div class="analytics-summary">
                <p><strong>Top 10 Customers by Amount Spent</strong></p>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Company Name</th>
                            <th>Total Spent</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($analyticsData['topCustomers'] as $k => $row): ?>
                            <tr>
                                <td><?= $k + 1 ?></td>
                                <td><?= h($row['CompanyName']) ?></td>
                                <td><?= number_format((float)$row['total_spent'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="chart-row">
                <div class="chart-card chart-wide">
                    <h3>Top 10 Customers by Spending</h3>
                    <canvas id="topCustomersChart"></canvas>
                </div>
            </div>
            <div class="chart-row">
                <div class="chart-card">
                    <h3>Products per Category</h3>
                    <canvas id="categoryChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3>Orders by Ship Country</h3>
                    <canvas id="ordersChart"></canvas>
                </div>
            </div>
        <?php elseif ($page === 'calendar'): ?>
            <h2>Order Calendar</h2>
            <p>This page uses <strong>FullCalendar</strong> to show order dates. Each event displays the order number, customer name, and total order value.</p>
            <div id="fullCalendar" class="calendar-container"></div>
        <?php else: ?>
            <p>Page not found.</p>
        <?php endif; ?>

        <footer>
            <p>hey :]</p>
        </footer>
    </div>
</body>
</html>
