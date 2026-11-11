<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Item - Lost and Found</title>
    <link rel="stylesheet" href="css/style_web.css">
</head>
<body>
    <header>
    <h2>Lost and Found</h2>

    <nav>
        <a href="index.php">Home</a>
        <a href="index.php">Lost Items</a>
        <a href="index.php">Found Items</a>
        <a href="report.php">Report Item</a>
    </nav>

    <a href="#">Login</a>
</header>
<section class="report-section">
    
    <h2>Report an Item</h2>

    <p>
        fill in the from below to report
        a last or found item at school.
    </p>

   <form action="process_report.php" method="POST" enctype="multipart/form-data">
        <label for="item-name">Item Name:</label>

        <select id="item_status" name="item_status" required>
            <option value="">Select item status</option>
            <option value="lost">Lost</option>
            <option value="found">Found</option>
        </select>

        <input
            type="text"
            id="item-name"
            name="item-name"
            placeholder="Enter item name..."
            required
        >

        <label for="item_location">Location</label>

        <input
             type="text"
             id="item_location"
             name="item_location"
             placeholder="Enter item location"
             required
        >

        <label for="item_date">Date</label>

        <input
            type="date"
            id="item_date"
            name="item_date"
            required
        >

        <label for="item_description">Description</label>

        <textarea
            id="item_description"
            name="item_description"
            placeholder="Describe the item..."
            required
        ></textarea>

        <label for="item_image">Item Photo</label>

        <input
            type="file"
            id="item_image"
            name="item_image"
            accept="image/*"
        >
        <button type="submit">Submit Report</button>
    </from>
</section>
</body>
</html>