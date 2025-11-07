<?php
session_start();
include('db_connect.php'); // your existing database connection

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];

// -------------------- IMAGE UPLOAD FUNCTION --------------------
function uploadImage($file, $username) {
    global $conn;
    $uploadDir = __DIR__ . "/assets/uploads/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    if (isset($file) && $file['error'] === UPLOAD_ERR_OK) {
        $tmpName = $file['tmp_name'];
        $originalName = basename($file['name']);
        $safeOriginalName = preg_replace("/[^A-Za-z0-9_\-\.]/", "_", $originalName);
        
        // Generate unique filename for storage to avoid conflicts
        $uniquePart = bin2hex(random_bytes(4));
        $uniqueDbName = $username . "_" . time() . "_" . $uniquePart . "_" . $safeOriginalName;

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $tmpName);
        finfo_close($finfo);
        
        // Extended allowed file types
        $allowed = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'application/pdf', 'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/plain', 'application/zip', 'application/x-rar-compressed',
            'application/x-7z-compressed'
        ];
        
        if (!in_array($mime, $allowed)) {
            echo "<script>alert('Invalid file type. Allowed types: images, PDF, DOC, DOCX, XLS, XLSX, TXT, ZIP, RAR, 7Z');</script>";
            return "";
        }

        $uploadPath = $uploadDir . $safeOriginalName;
        $counter = 1;
        
        // If file exists, append number until we find a unique name
        while (file_exists($uploadPath)) {
            $pathInfo = pathinfo($safeOriginalName);
            $newName = $pathInfo['filename'] . "_" . $counter . "." . $pathInfo['extension'];
            $uploadPath = $uploadDir . $newName;
            $counter++;
        }
        
        if (move_uploaded_file($tmpName, $uploadPath)) {
            $actualFilename = basename($uploadPath);
            $stmt = $conn->prepare("INSERT INTO uploads (filename, system_filename, username, upload_date) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("sss", $actualFilename, $uniqueDbName, $username);
            $stmt->execute();
            $stmt->close();
            echo "<script>alert('File uploaded successfully!');</script>";
            return $actualFilename;
        } else {
            echo "<script>alert('Error moving uploaded file.');</script>";
        }
    } elseif (isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        echo "<script>alert('File upload error.');</script>";
    }
    return "";
}

// -------------------- HANDLE FILE UPLOAD --------------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES['task_image'])) {
    uploadImage($_FILES['task_image'], $username);
}

// -------------------- HANDLE FILE DELETE --------------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_file'])) {
    $fileId = intval($_POST['delete_file_id']);
    
    // First, get the system filename from database
    $stmt = $conn->prepare("SELECT filename FROM uploads WHERE id = ?");
    $stmt->bind_param("i", $fileId);
    $stmt->execute();
    $stmt->bind_result($filename);
    
    if ($stmt->fetch()) {
        $stmt->close();
        
        // Define all possible locations where the file might be
        $locations = [
            __DIR__ . "/assets/uploads/" . $filename,
            __DIR__ . "/assets/images/" . $filename
        ];
        
        $fileFound = false;
        $fileDeleted = false;
        
        // Try to find and delete the file from all possible locations
        foreach ($locations as $filePath) {
            if (file_exists($filePath)) {
                $fileFound = true;
                if (@unlink($filePath)) {
                    $fileDeleted = true;
                    break;
                }
            }
        }
        
        if ($fileFound && !$fileDeleted) {
            echo "<script>alert('Error: File found but could not be deleted. Please check file permissions.'); window.location.href='file_upload.php';</script>";
            exit;
        }
        
        // Delete the database record regardless of file existence
        $stmt = $conn->prepare("DELETE FROM uploads WHERE id = ?");
        $stmt->bind_param("i", $fileId);
        $success = $stmt->execute();
        $stmt->close();
        
        if ($success) {
            if ($fileFound && $fileDeleted) {
                echo "<script>alert('File successfully deleted from both storage and database.'); window.location.href='file_upload.php';</script>";
            } else if (!$fileFound) {
                echo "<script>alert('File not found in storage but database record was deleted.'); window.location.href='file_upload.php';</script>";
            }
        } else {
            echo "<script>alert('Error: Could not delete database record.'); window.location.href='file_upload.php';</script>";
        }
    } else {
        echo "<script>alert('Error: File record not found in database.'); window.location.href='file_upload.php';</script>";
    }
    exit;
}
// -------------------- HANDLE FILE EDIT (rename) --------------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_file_name'])) {
    $fileId = intval($_POST['file_id']);
    $newName = trim($_POST['new_file_name']);
    if ($newName === "") {
        echo "<script>alert('Filename cannot be empty.');</script>";
    } else {
        $stmt = $conn->prepare("SELECT filename, system_filename FROM uploads WHERE id = ?");
        $stmt->bind_param("i", $fileId);
        $stmt->execute();
        $stmt->bind_result($oldDisplayName, $oldSystemName);
        if ($stmt->fetch()) {
            $stmt->close();
            
            $uploadDir = __DIR__ . "/assets/uploads/";
            $oldPath = $uploadDir . $oldDisplayName;  // Use display name since files are stored with it

            if (!file_exists($oldPath)) {
                // Try with system filename as fallback
                $oldPath = $uploadDir . $oldSystemName;
                if (!file_exists($oldPath)) {
                    echo "<script>alert('Original file not found on server.');</script>";
                    exit;
                }
            }

            // Keep the file extension from the original display name
            $extension = pathinfo($oldDisplayName, PATHINFO_EXTENSION);
            
            // Clean the new filename and ensure it has the correct extension
            $newName = trim(preg_replace("/[^A-Za-z0-9_\-\.]/", "_", $newName));
            $newName = pathinfo($newName, PATHINFO_FILENAME); // Remove any existing extension
            $newName = $newName . '.' . $extension; // Add the correct extension

            // Generate a new system filename while keeping the username and timestamp
            $timestamp = time();
            $uniquePart = bin2hex(random_bytes(4));
            $newSystemName = $username . "_" . $timestamp . "_" . $uniquePart . "_" . $newName;
            $newPath = $uploadDir . $newName;

            // Create a backup copy first
            if (copy($oldPath, $oldPath . '.bak')) {
                if (@rename($oldPath, $newPath)) {
                    unlink($oldPath . '.bak'); // Remove backup after successful rename
                    
                    $update = $conn->prepare("UPDATE uploads SET filename = ?, system_filename = ? WHERE id = ?");
                    $update->bind_param("ssi", $newName, $newSystemName, $fileId);
                    $update->execute();
                    $update->close();
                    echo "<script>alert('File renamed successfully!'); window.location.href='file_upload.php';</script>";
                } else {
                    // Restore from backup if rename failed
                    rename($oldPath . '.bak', $oldPath);
                    echo "<script>alert('Error renaming file. Please try again.');</script>";
                }
            } else {
                echo "<script>alert('Error creating backup before rename. Operation cancelled.');</script>";
            }
            exit;
        } else {
            echo "<script>alert('File record not found in database.');</script>";
            exit;
        }
    }
}

?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Upload File</title>
<?php include('includes/css_links.php'); ?>
</head>
<body>
<div class="page-container">
    <!-- sidebar menu -->
    <?php include('includes/sidebar.php'); ?>

    <!-- main content area start -->
    <div class="main-content">
            <?php include('includes/header_area.php'); ?>
<!-- page title area start -->
            <div class="page-title-area">
                <div class="row align-items-center">
                    <div class="col-sm-6">
                        <div class="breadcrumbs-area clearfix">
                            <h4 class="page-title pull-left">Upload File</h4>
                            <ul class="breadcrumbs pull-left">
                                <li><a href="home.php">Home</a></li>
                                <li><span>Upload File</span></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-sm-6 clearfix">
                        <div class="user-profile pull-right">
                            <img class="avatar user-thumb" src="assets/images/author/avatar.png" alt="avatar">
                            <?php
                            // default to session username if DB lookup fails
                            $display_name = htmlspecialchars($username);

                            // Try common DB connection variables: $conn (mysqli), $mysqli (mysqli), $pdo (PDO)
                            if (isset($conn) && $conn instanceof mysqli) {
                                if ($stmt = $conn->prepare("SELECT name FROM users WHERE username = ? LIMIT 1")) {
                                    $stmt->bind_param("s", $username);
                                    $stmt->execute();
                                    $stmt->bind_result($db_name);
                                    if ($stmt->fetch() && $db_name) {
                                        $display_name = htmlspecialchars($db_name);
                                    }
                                    $stmt->close();
                                }
                            } elseif (isset($mysqli) && $mysqli instanceof mysqli) {
                                if ($stmt = $mysqli->prepare("SELECT name FROM users WHERE username = ? LIMIT 1")) {
                                    $stmt->bind_param("s", $username);
                                    $stmt->execute();
                                    $stmt->bind_result($db_name);
                                    if ($stmt->fetch() && $db_name) {
                                        $display_name = htmlspecialchars($db_name);
                                    }
                                    $stmt->close();
                                }
                            } elseif (isset($pdo) && $pdo instanceof PDO) {
                                $stmt = $pdo->prepare("SELECT name FROM users WHERE username = ? LIMIT 1");
                                if ($stmt->execute([$username])) {
                                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                                    if (!empty($row['name'])) {
                                        $display_name = htmlspecialchars($row['name']);
                                    }
                                }
                            }
                            ?>
                            <h4 class="user-name dropdown-toggle" data-toggle="dropdown"><?php echo $display_name; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
            <!-- page title area end -->


        <!-- page content -->
        <div class="main-content-inner">
            <div class="row">
                <div class="col-12">
                    <div class="card mt-5">
                        <div class="card-body">
                            <h4 class="header-title mb-3">Upload Files</h4>
                            <p class="text-muted mb-3">Supported formats: Images, PDF, DOC, DOCX, XLS, XLSX, TXT, ZIP, RAR, 7Z</p>

                            <form method="post" enctype="multipart/form-data" class="upload-form">
                                <div class="file-input-wrap">
                                    <input type="file" name="task_image" id="task_image" required>
                                    <label for="task_image" class="file-label">Select File</label>
                                    <div class="file-name" id="fileName">No file chosen</div>
                                </div>

                                <div class="file-preview" id="preview" aria-hidden="true">
                                    <img id="previewImg" src="" alt="" style="display:none;">
                                </div>

                                <button type="submit" class="btn-upload">Upload</button>
                            </form>

                            <script>
                            (function(){
                                var input = document.getElementById('task_image');
                                var fileName = document.getElementById('fileName');
                                var previewImg = document.getElementById('previewImg');

                                input.addEventListener('change', function(){
                                    var f = input.files && input.files[0];
                                    if (!f) {
                                        fileName.textContent = 'No file chosen';
                                        previewImg.src = '';
                                        previewImg.style.display = 'none';
                                        return;
                                    }

                                    fileName.textContent = f.name;

                                    if (f.type && f.type.indexOf('image') === 0) {
                                        var url = URL.createObjectURL(f);
                                        previewImg.src = url;
                                        previewImg.style.display = '';
                                        // revoke object URL after image loads to free memory
                                        previewImg.onload = function(){ URL.revokeObjectURL(url); };
                                    } else {
                                        previewImg.src = '';
                                        previewImg.style.display = 'none';
                                    }
                                });
                            })();
                            </script>
                            <div class="search-box pull-left">
                            <form action="#">
                                <input type="text" id="searchInput" class="form-control d-inline-block" style="width: 250px;" placeholder="Search filename or uploader..." onkeyup="searchTable()" />

<script>
function searchTable() {
    var input = document.getElementById("searchInput");
    var filter = input.value.toLowerCase();
    var table = document.querySelector(".table-bordered");
    var tr = table.getElementsByTagName("tr");

    for (var i = 1; i < tr.length; i++) {
        var filename = tr[i].getElementsByTagName("td")[0];
        var uploader = tr[i].getElementsByTagName("td")[1];
        if (filename && uploader) {
            var filenameText = filename.textContent || filename.innerText;
            var uploaderText = uploader.textContent || uploader.innerText;
            if (filenameText.toLowerCase().indexOf(filter) > -1 || 
                uploaderText.toLowerCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }
    }
}
</script>
                                <i class="ti-search"></i>
                            </form>
                        </div>
                            <!-- uploaded files table -->
                            <h4 class="mt-4">Uploaded Files</h4>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Filename</th>
                                            <th>Uploaded By</th>
                                            <th>Office</th>
                                            <th>Date</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $result = $conn->query("SELECT * FROM uploads");
                                        while ($row = $result->fetch_assoc()):
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['filename']); ?></td>
                                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                                            <?php
                                            if (isset($conn) && $conn instanceof mysqli) {
                                                if ($stmtOffice = $conn->prepare("SELECT office FROM users WHERE username = ? LIMIT 1")) {
                                                    $stmtOffice->bind_param("s", $row['username']);
                                                    $stmtOffice->execute();
                                                    $stmtOffice->bind_result($officeDb);
                                                    if ($stmtOffice->fetch() && !empty($officeDb)) {
                                                        $office = $officeDb;
                                                    }
                                                    $stmtOffice->close();
                                                }
                                            }
                                            ?>
                                            <td><?php echo htmlspecialchars($office); ?></td>
                                            <td><?php echo htmlspecialchars($row['upload_date']); ?></td>
                                            <td>
                                                <?php
                                                $filePath = 'assets/uploads/' . htmlspecialchars($row['filename']);
                                                $fileExt = strtolower(pathinfo($row['filename'], PATHINFO_EXTENSION));
                                                // File types that can be viewed in browser
                                                $viewableTypes = [
                                                    'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                                                    'pdf' => ['pdf'],
                                                    'text' => ['txt', 'csv'],
                                                    'code' => ['js', 'css', 'html', 'xml', 'json']
                                                ];
                                                
                                                $isViewable = false;
                                                foreach ($viewableTypes as $types) {
                                                    if (in_array($fileExt, $types)) {
                                                        $isViewable = true;
                                                        break;
                                                    }
                                                }
                                                ?>
                                                <a href="<?php echo $filePath; ?>" 
                                                   class="btn btn-primary btn-sm" 
                                                   target="_blank"
                                                   <?php if (!$isViewable) echo 'download'; ?>>
                                                    Open
                                                </a>

                                                <button type="button"
                                                class="btn btn-info btn-sm editBtn"
                                                data-id="<?php echo $row['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($row['filename']); ?>">
                                                    Edit
                                                </button>

                                                <form method="post" style="display:inline;">
                                                    <input type="hidden" name="delete_file_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" name="delete_file" 
                                                            class="btn btn-danger btn-sm" 
                                                            onclick="return confirm('Are you sure you want to delete this file?');">
                                                        Delete
                                                    </button>  
                                                </form>
                                            </td>
                                            
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>
        
        <!-- main content area end -->
    </div>
</div>

<?php include('includes/script_links.php'); ?>
<script>
$(document).ready(function(){
    // Use event delegation for dynamically added elements
    $(document).on('click', '.editBtn', function(){
        var fileId = $(this).data('id');
        var fileName = $(this).data('name');
        $('#file_id').val(fileId);
        $('#new_file_name').val(fileName);
        
        // Make sure Bootstrap modal is available
        if(typeof $('#editModal').modal === 'function') {
            $('#editModal').modal('show');
        } else {
            console.error('Bootstrap modal not initialized');
        }
    });
    
    // Initialize Bootstrap modal
    if(typeof $.fn.modal === 'undefined') {
        console.error('Bootstrap modal plugin not loaded');
    }

    // Handle fullscreen state
    var isFullScreen = false;
    
    function enterFullScreen() {
        var elem = document.documentElement;
        if (elem.requestFullscreen) {
            elem.requestFullscreen();
        } else if (elem.webkitRequestFullscreen) {
            elem.webkitRequestFullscreen();
        } else if (elem.msRequestFullscreen) {
            elem.msRequestFullscreen();
        }
        isFullScreen = true;
        $('#full-view').hide();
        $('#full-view-exit').show();
    }

    function exitFullScreen() {
        if (document.exitFullscreen) {
            document.exitFullscreen();
        } else if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
        } else if (document.msExitFullscreen) {
            document.msExitFullscreen();
        }
        isFullScreen = false;
        $('#full-view').show();
        $('#full-view-exit').hide();
    }

    $('#full-view').click(function(e){
        e.preventDefault();
        e.stopPropagation();
        enterFullScreen();
    });

    $('#full-view-exit').click(function(e){
        e.preventDefault();
        e.stopPropagation();
        exitFullScreen();
    });

    $('#sidebarToggle').click(function(e){
        e.preventDefault();
        e.stopPropagation();
        $('body').toggleClass('sidebar-collapsed');
    });

    // Listen for fullscreen change events
    document.addEventListener('fullscreenchange', function() {
        if (!document.fullscreenElement) {
            isFullScreen = false;
            $('#full-view').show();
            $('#full-view-exit').hide();
        }
    });
});
</script>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header">
          <h5 class="modal-title">Edit File Name</h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="file_id" id="file_id">
          <div class="form-group">
            <label>New Filename</label>
            <input type="text" name="new_file_name" id="new_file_name" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="update_file_name" class="btn btn-primary">Save</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

</body>
</html>
