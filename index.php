<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lost and Found</title>
    <link rel="stylesheet" href="css/style_web.css">
</head>
<body>
   <header>
    <h2>Lost and Found</h2>
    <nav>
        <a href="index.php">Home</a>
        <a href="barang_hilang.php">Lost Items</a>
        <a href="barang_ditemukan.php">Found Items</a>
        <a href="report.php">Report Item</a>
    </nav>
    <a href="login.php">Login</a>
   </header>
   <section class="hero">
        <h1>Lost and Found</h1>
        <p>
            Find your lost items or report items
            that have been found at school.
        </p>
        <a href="barang_temuan.php" class="btn-search">Find Items</a>
   </section>
    <section class="search-items">
        <h2>Find Your Items</h2>
        <p>Search for lost or found items at school.</p>
        <input type="text" placeholder="Search item name...">
        <button type="button">Search</button>
    </section>
    <section class="recent-items">
        <h2>Recently Found Items</h2>
        <p>Here are some items recently found at school.</p>
    </section>
    <div class="item-container">
        <div class="item-card">
            <img src="images/botol_minum.jpeg" alt="Water Bottle">
            <h3>Water Bottle</h3>
            <p>Location: Classroom X</p>
            <span class="status-found">Found</span>
            <a href="#" class="btn-details">View Details</a>
        </div>
         <div class="item-card">
            <img src="images/tas_hitam.jpeg" alt="Black Backpack">
            <h3>Black Backpack</h3>
            <p>Location: School Yard</p>
            <span class="status-found">Found</span>
            <a href="#" class="btn-details">View Details</a>
        </div>
         <div class="item-card">
            <img src="images/hoddie_hitam.jpeg" alt="Black Hoodie">
            <h3>Black Hoddie</h3>
            <p>Location: School Hall</p>
            <span class="status-found">Found</span>
            <a href="#" class="btn-details">View Details</a>
        </div>
         <div class="item-card">
            <img src="images/tempat_pencil.jpeg" alt="Pencil Case">
            <h3>Pencil Case </h3>
            <p>Location: Library</p>
            <span class="status-found">Found</span>
            <a href="#" class="btn-details">View Details</a>
        </div>
    </div>
    <footer>
        <h3>Lost and Found</h3>
        <p>Helping students find their lost belongings at school.</p>
            <p>&copy; 2026 Lost and Found. All rights reserved.</p>
    </footer>
</body>
</html>