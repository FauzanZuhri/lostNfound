<?php

$item_name = "";
$item_status = "";
$item_location = "";
$item_date = "";
$item_description = "";
$image_path = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Mengambil data dari form
    $item_name = $_POST["item-name"];
    $item_status = $_POST["item_status"];
    $item_location = $_POST["item_location"];
    $item_date = $_POST["item_date"];
    $item_description = $_POST["item_description"];

    // Memeriksa gambar
    if (isset($_FILES["item_image"]) && $_FILES["item_image"]["error"] == 0) {

        $image_tmp = $_FILES["item_image"]["tmp_name"];
        $image_info = getimagesize($image_tmp);

        if ($image_info !== false) {

            $mime = $image_info["mime"];

            $allowed_types = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/gif" => "gif",
                "image/webp" => "webp"
            ];

            if (isset($allowed_types[$mime])) {

                $folder = "uploads/";

                if (!is_dir($folder)) {
                    mkdir($folder, 0755, true);
                }

                $extension = $allowed_types[$mime];

                $image_name = bin2hex(random_bytes(8)) . "." . $extension;

                $image_path = $folder . $image_name;

                if (!move_uploaded_file($image_tmp, $image_path)) {
                    $image_path = "";
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Result - Lost and Found</title>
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

    <section class="result-section">

    <h2>Report Submitted Successfully!</h2>

    <p>Your item report has been received.</p>

    <div class="result-card">
        <h3>Report Information</h3>

        <!-- Report information will be displayed here -->

    </div>

</section>
</body>
</html>