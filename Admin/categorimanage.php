<?php
// Assuming your database connection file is 'db_connect.php'
// You mentioned not to include it, so make sure it's linked/included correctly in your actual setup.
// Example: require_once 'db_connect.php'; // This line would be in your actual setup

// Dummy database connection for demonstration purposes (replace with your actual connection)
$servername = "localhost";
$username = "root"; // Replace with your actual DB username
$password = ""; // Replace with your actual DB password
$dbname = "freelio";   // Replace with your actual DB name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$upload_directory = "uploads/"; // Directory to save category images

// Create the upload directory if it doesn't exist
if (!is_dir($upload_directory)) {
    mkdir($upload_directory, 0777, true);
}

// --- Add Category ---
if (isset($_POST['add_category'])) {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $image = '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image_name = basename($_FILES['image']['name']);
        $target_file = $upload_directory . $image_name;
        $image_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Validate image file type
        $allowed_types = array('jpg', 'png', 'jpeg', 'gif');
        if (in_array($image_file_type, $allowed_types)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image = $image_name;
            } else {
                echo "<p class='error-message'>Error uploading image.</p>";
            }
        } else {
            echo "<p class='error-message'>Sorry, only JPG, JPEG, PNG & GIF files are allowed.</p>";
        }
    }

    $stmt = $conn->prepare("INSERT INTO categories (name, description, image) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $description, $image);

    if ($stmt->execute()) {
        echo "<p class='success-message'>Category added successfully!</p>";
    } else {
        echo "<p class='error-message'>Error: " . $stmt->error . "</p>";
    }
    $stmt->close();
}

// --- Update Category ---
if (isset($_POST['update_category'])) {
    $category_id = $_POST['category_id'];
    $name = $_POST['name'];
    $description = $_POST['description'];
    $current_image = $_POST['current_image'];
    $image = $current_image; // Default to current image

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image_name = basename($_FILES['image']['name']);
        $target_file = $upload_directory . $image_name;
        $image_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Validate image file type
        $allowed_types = array('jpg', 'png', 'jpeg', 'gif');
        if (in_array($image_file_type, $allowed_types)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image = $image_name;
                // Delete old image if it exists and is different from the new one
                if (!empty($current_image) && $current_image != $image_name && file_exists($upload_directory . $current_image)) {
                    unlink($upload_directory . $current_image);
                }
            } else {
                echo "<p class='error-message'>Error uploading new image.</p>";
            }
        } else {
            echo "<p class='error-message'>Sorry, only JPG, JPEG, PNG & GIF files are allowed for image update.</p>";
        }
    }

    $stmt = $conn->prepare("UPDATE categories SET name=?, description=?, image=? WHERE category_id=?");
    $stmt->bind_param("sssi", $name, $description, $image, $category_id);

    if ($stmt->execute()) {
        echo "<p class='success-message'>Category updated successfully!</p>";
    } else {
        echo "<p class='error-message'>Error: " . $stmt->error . "</p>";
    }
    $stmt->close();
}

// --- Delete Category ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $category_id = $_GET['id'];

    // Get image name before deleting record
    $stmt_img = $conn->prepare("SELECT image FROM categories WHERE category_id = ?");
    $stmt_img->bind_param("i", $category_id);
    $stmt_img->execute();
    $stmt_img->bind_result($image_to_delete);
    $stmt_img->fetch();
    $stmt_img->close();

    $stmt = $conn->prepare("DELETE FROM categories WHERE category_id=?");
    $stmt->bind_param("i", $category_id);

    if ($stmt->execute()) {
        // Delete image from server
        if (!empty($image_to_delete) && file_exists($upload_directory . $image_to_delete)) {
            unlink($upload_directory . $image_to_delete);
        }
        echo "<p class='success-message'>Category deleted successfully!</p>";
    } else {
        echo "<p class='error-message'>Error: " . $stmt->error . "</p>";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Category Management</title>
    <style>
        /* Basic Reset & Body Styling */
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background-color: #f4f7f6;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 20px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        h2 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.2em;
            position: relative;
            padding-bottom: 10px;
        }

        h2::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background-color: #3498db;
            border-radius: 5px;
        }

        /* Form Styling */
        form {
            background-color: #ecf0f1;
            padding: 25px;
            border-radius: 6px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border-left: 5px solid #3498db;
        }

        form label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #34495e;
        }

        form input[type="text"],
        form textarea,
        form input[type="file"] {
            width: calc(100% - 22px);
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1em;
            transition: border-color 0.3s ease;
        }

        form input[type="text"]:focus,
        form textarea:focus,
        form input[type="file"]:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.5);
        }

        form textarea {
            resize: vertical;
            min-height: 80px;
        }

        form button {
            background-color: #2ecc71;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.1em;
            transition: background-color 0.3s ease, transform 0.2s ease;
            display: inline-block;
            margin-right: 10px;
        }

        form button:hover {
            background-color: #27ae60;
            transform: translateY(-2px);
        }

        form button[type="reset"] {
            background-color: #e74c3c;
        }

        form button[type="reset"]:hover {
            background-color: #c0392b;
        }


        /* Table Styling */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
            background-color: #ffffff;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.07);
            border-radius: 8px;
            overflow: hidden; /* Ensures rounded corners apply to content */
        }

        table th, table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        table th {
            background-color: #34495e;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        table tbody tr:nth-child(even) {
            background-color: #f8fbfd;
        }

        table tbody tr:hover {
            background-color: #eaf3f9;
            transition: background-color 0.3s ease;
        }

        .category-image {
            max-width: 80px;
            height: auto;
            border-radius: 4px;
            border: 1px solid #eee;
            box-shadow: 0 0 5px rgba(0,0,0,0.1);
        }

        /* Action Buttons in Table */
        .action-buttons a {
            display: inline-block;
            padding: 8px 12px;
            margin-right: 8px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .action-buttons .edit-btn {
            background-color: #f39c12;
            color: white;
        }

        .action-buttons .edit-btn:hover {
            background-color: #e67e22;
            transform: translateY(-2px);
        }

        .action-buttons .delete-btn {
            background-color: #e74c3c;
            color: white;
        }

        .action-buttons .delete-btn:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
        }

        /* Message Styling */
        .success-message, .error-message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-weight: bold;
            text-align: center;
            animation: fadeIn 0.5s ease-out;
        }

        .success-message {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Modal for Edit Form */
        .modal {
            display: none; /* Hidden by default */
            position: fixed; /* Stay in place */
            z-index: 1000; /* Sit on top */
            left: 0;
            top: 0;
            width: 100%; /* Full width */
            height: 100%; /* Full height */
            overflow: auto; /* Enable scroll if needed */
            background-color: rgba(0,0,0,0.4); /* Black w/ opacity */
            padding-top: 60px;
        }

        .modal-content {
            background-color: #fefefe;
            margin: 5% auto; /* 15% from the top and centered */
            padding: 30px;
            border: 1px solid #888;
            width: 80%; /* Could be more or less, depending on screen size */
            max-width: 600px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            position: relative;
        }

        .close-button {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            position: absolute;
            right: 20px;
            top: 10px;
        }

        .close-button:hover,
        .close-button:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideInUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .table-animation tbody tr {
            animation: slideInUp 0.5s ease-out backwards;
        }
        .table-animation tbody tr:nth-child(even) {
            animation-delay: 0.1s;
        }
        .table-animation tbody tr:nth-child(odd) {
            animation-delay: 0.2s;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Category Management</h2>

        <form action="" method="POST" enctype="multipart/form-data">
            <h3>Add New Category</h3>
            <label for="name">Category Name:</label>
            <input type="text" id="name" name="name" required>

            <label for="description">Description:</label>
            <textarea id="description" name="description"></textarea>

            <label for="image">Category Image:</label>
            <input type="file" id="image" name="image" accept="image/*">

            <button type="submit" name="add_category">Add Category</button>
            <button type="reset">Clear Form</button>
        </form>

        <h3>Existing Categories</h3>
        <table class="table-animation">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Image</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT category_id, name, description, image FROM categories";
                $result = $conn->query($sql);

                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . $row["category_id"] . "</td>";
                        echo "<td>" . htmlspecialchars($row["name"]) . "</td>";
                        echo "<td>" . htmlspecialchars($row["description"]) . "</td>";
                        echo "<td>";
                        if (!empty($row["image"]) && file_exists($upload_directory . $row["image"])) {
                            echo "<img src='" . $upload_directory . htmlspecialchars($row["image"]) . "' alt='" . htmlspecialchars($row["name"]) . "' class='category-image'>";
                        } else {
                            echo "No Image";
                        }
                        echo "</td>";
                        echo "<td class='action-buttons'>";
                        echo "<a href='#' class='edit-btn' onclick='openEditModal(" . json_encode($row) . ")'>Edit</a>";
                        echo "<a href='?action=delete&id=" . $row["category_id"] . "' class='delete-btn' onclick=\"return confirm('Are you sure you want to delete this category?');\">Delete</a>";
                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='5'>No categories found.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <div id="editCategoryModal" class="modal">
        <div class="modal-content">
            <span class="close-button" onclick="closeEditModal()">&times;</span>
            <h3>Edit Category</h3>
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" id="edit_category_id" name="category_id">
                <input type="hidden" id="edit_current_image" name="current_image">

                <label for="edit_name">Category Name:</label>
                <input type="text" id="edit_name" name="name" required>

                <label for="edit_description">Description:</label>
                <textarea id="edit_description" name="description"></textarea>

                <label for="edit_image">Change Image:</label>
                <input type="file" id="edit_image" name="image" accept="image/*">
                <p>Current Image: <span id="current_image_display"></span></p>
                <img id="edit_image_preview" class="category-image" style="margin-bottom: 15px; display: none;">


                <button type="submit" name="update_category">Update Category</button>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(category) {
            document.getElementById('edit_category_id').value = category.category_id;
            document.getElementById('edit_name').value = category.name;
            document.getElementById('edit_description').value = category.description;
            document.getElementById('edit_current_image').value = category.image;

            const currentImageDisplay = document.getElementById('current_image_display');
            const editImagePreview = document.getElementById('edit_image_preview');
            if (category.image) {
                currentImageDisplay.textContent = category.image;
                editImagePreview.src = '<?php echo $upload_directory; ?>' + category.image;
                editImagePreview.style.display = 'block';
            } else {
                currentImageDisplay.textContent = 'No Image';
                editImagePreview.style.display = 'none';
            }


            document.getElementById('editCategoryModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editCategoryModal').style.display = 'none';
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('editCategoryModal');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
</body>
</html>

<?php
$conn->close();
?>