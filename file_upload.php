<?php
session_start();
include('db_connect.php'); // your existing database connection

// Ensure user is logged in
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['username'];
$user_id = $_SESSION['id'] ?? null;

// Constants / configuration
define('UPLOAD_DIR', __DIR__ . '/assets/uploads/');
$ALLOWED_MIMES = [
    // Images
    'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp', 'image/svg+xml',
    // Documents
    'application/pdf', 'text/plain', 'text/csv',
    // Microsoft Office (newer formats)
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document', // docx
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', // xlsx
    'application/vnd.openxmlformats-officedocument.presentationml.presentation', // pptx
    // Microsoft Office (legacy formats)
    'application/msword', // doc
    'application/vnd.ms-excel', // xls
    'application/vnd.ms-powerpoint', // ppt
    // OpenDocument formats
    'application/vnd.oasis.opendocument.text', // odt
    'application/vnd.oasis.opendocument.spreadsheet', // ods
    'application/vnd.oasis.opendocument.presentation', // odp
    // Archives
    'application/zip', 'application/x-rar-compressed', 'application/x-7z-compressed',
    // Videos
    'video/mp4', 'video/mpeg', 'video/quicktime', 'video/x-msvideo', 'video/webm',
    // Audio
    'audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/flac'
];

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf_token = $_SESSION['csrf_token'];

// Ensure upload dir exists
if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0755, true);
}

// Pull flash messages from session (set after POST handlers) and clear them
$flash_success = $_SESSION['flash_success'] ?? '';
$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

/**
 * Save uploaded file (basic validation) and record DB entry.
 * Returns array: ['ok'=>bool,'message'=>string]
 */

// helper: sanitize folder/name
function safe_name(string $s): string {
    $s = trim($s);
    $s = str_replace(' ', '_', $s);
    return preg_replace('/[^A-Za-z0-9_\-]/', '_', $s);
}

// current folder from query (sanitized)
$current_folder = '';
if (!empty($_GET['folder'])) {
    $current_folder = safe_name($_GET['folder']);
}

// Helper: full path for a folder
function folder_path(string $folder): string {
    if ($folder === '') return UPLOAD_DIR;
    return rtrim(UPLOAD_DIR, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR;
}

// Handle folder actions: create, delete, rename
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['folder_action'])) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $flash_error = 'Invalid CSRF token.';
    } else {
        $action = $_POST['folder_action'];
        if ($action === 'create') {
            $name = safe_name($_POST['folder_name'] ?? '');
            if ($name === '') {
                $flash_error = 'Folder name is required.';
            } else {
                $path = folder_path($name);
                if (is_dir($path)) {
                    $flash_error = 'Folder already exists.';
                } else {
                    if (@mkdir($path, 0755, true)) {
                        $flash_success = 'Folder created.';
                    } else {
                        $flash_error = 'Failed to create folder.';
                    }
                }
            }
        } elseif ($action === 'delete') {
            // Use the posted folder name directly but sanitize slashes to avoid path traversal
            $name = trim($_POST['folder_name'] ?? '');
            $name = str_replace(array('/', '\\', "\0"), '', $name);
            if ($name === '') {
                $flash_error = 'Folder name missing.';
            } else {
                $path = folder_path($name);
                if (!is_dir($path)) {
                    $flash_error = 'Folder not found.';
                } else {
                    // check empty
                    $files = array_diff(scandir($path), array('.', '..'));
                    if (!empty($files)) {
                        $flash_error = 'Folder not empty. Remove files first.';
                    } else {
                        if (@rmdir($path)) {
                            $flash_success = 'Folder deleted.';
                            // if current folder was deleted, clear selection
                            if ($current_folder === $name) $current_folder = '';
                        } else {
                            $flash_error = 'Failed to delete folder.';
                        }
                    }
                }
            }
        } elseif ($action === 'rename') {
            // old name comes from existing dir listing; new name we sanitize
            $old = trim($_POST['old_name'] ?? '');
            $old = str_replace(array('/', '\\', "\0"), '', $old);
            $new = safe_name($_POST['new_name'] ?? '');
            if ($old === '' || $new === '') {
                $flash_error = 'Both folder names are required.';
            } else {
                $oldPath = folder_path($old);
                $newPath = folder_path($new);
                if (!is_dir($oldPath)) {
                    $flash_error = 'Source folder not found.';
                } elseif (is_dir($newPath)) {
                    $flash_error = 'Target folder already exists.';
                } else {
                    if (@rename($oldPath, $newPath)) {
                        $flash_success = 'Folder renamed.';
                        if ($current_folder === $old) $current_folder = $new;
                    } else {
                        $flash_error = 'Failed to rename folder.';
                    }
                }
            }
        }
    }
}

// flash messages are used to show status to the user

/**
 * Save uploaded file (basic validation) and record DB entry.
 * Returns array: ['ok'=>bool,'message'=>string]
 */

function uploadImage(array $file, string $username, $conn, array $allowed_mimes, string $folder = ''): array {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'No file uploaded or upload error.'];
    }

    $tmpName = $file['tmp_name'];
    $originalName = basename($file['name']);
    $safeOriginalName = preg_replace('/[^A-Za-z0-9_\\-\\.]/', '_', $originalName);

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $tmpName);
    finfo_close($finfo);

    if (!in_array($mime, $allowed_mimes)) {
        return ['ok' => false, 'message' => 'Invalid file type.'];
    }

    // Prevent name collisions (inside folder if provided)
    $targetName = $safeOriginalName;
    $targetPath = folder_path($folder) . $targetName;
    $counter = 1;
    while (file_exists($targetPath)) {
        $pi = pathinfo($safeOriginalName);
        $targetName = ($pi['filename'] ?? 'file') . '_' . $counter . '.' . ($pi['extension'] ?? '');
        $targetPath = folder_path($folder) . $targetName;
        $counter++;
    }

    if (!move_uploaded_file($tmpName, $targetPath)) {
        return ['ok' => false, 'message' => 'Failed to move uploaded file.'];
    }

    // store record (system_filename optional). Include folder path in system filename to help lookup.
    $systemFilename = ($folder !== '' ? ($folder . '/') : '') . $username . '_' . time() . '_' . bin2hex(random_bytes(4)) . '_' . $targetName;
    $stmt = $conn->prepare('INSERT INTO uploads (filename, system_filename, username, upload_date) VALUES (?, ?, ?, NOW())');
    if (!$stmt) {
        @unlink($targetPath);
        return ['ok' => false, 'message' => 'DB prepare failed.'];
    }
    $stmt->bind_param('sss', $targetName, $systemFilename, $username);
    if (!$stmt->execute()) {
        $stmt->close();
        @unlink($targetPath);
        return ['ok' => false, 'message' => 'DB insert failed.'];
    }
    $stmt->close();

    return ['ok' => true, 'message' => 'File uploaded successfully.'];
}

// -------------------- HANDLE FILE UPLOAD --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['task_image'])) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $flash_error = 'Invalid CSRF token.';
    } else {
        $upload_folder = safe_name($_POST['upload_folder'] ?? '');
        $res = uploadImage($_FILES['task_image'], $username, $conn, $ALLOWED_MIMES, $upload_folder);
        if ($res['ok']) $flash_success = $res['message']; else $flash_error = $res['message'];
    }
}

// -------------------- HANDLE FILE DELETE (disk) --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_file_disk'])) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $flash_error = 'Invalid CSRF token.';
    } else {
        $folder = safe_name($_POST['file_folder'] ?? '');
        $name = basename($_POST['delete_file_name'] ?? '');
        if ($folder === '' || $name === '') {
            $flash_error = 'Missing folder or filename.';
        } else {
            $path = folder_path($folder) . $name;
            if (file_exists($path) && is_file($path)) {
                $deleted = @unlink($path);
                // attempt to remove DB rows if exists
                if (isset($conn) && $conn instanceof mysqli) {
                    $stmt = $conn->prepare('DELETE FROM uploads WHERE filename = ? OR system_filename = ?');
                    if ($stmt) {
                        $stmt->bind_param('ss', $name, $name);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
                if ($deleted) $flash_success = 'File removed.'; else $flash_error = 'Failed to remove file.';
            } else {
                $flash_error = 'File not found on disk.';
            }
        }
    }
}

// -------------------- HANDLE FILE RENAME (disk) --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_file_name_disk'])) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $flash_error = 'Invalid CSRF token.';
    } else {
        $folder = safe_name($_POST['file_folder'] ?? '');
        $oldName = basename($_POST['old_name'] ?? '');
        $newRaw = trim($_POST['new_file_name'] ?? '');
        if ($folder === '' || $oldName === '' || $newRaw === '') {
            $flash_error = 'Missing parameters for rename.';
        } else {
            $ext = pathinfo($oldName, PATHINFO_EXTENSION);
            $newSafe = preg_replace('/[^A-Za-z0-9_\-]/', '_', pathinfo($newRaw, PATHINFO_FILENAME));
            $newDisplay = $newSafe . ($ext ? '.' . $ext : '');
            $oldPath = folder_path($folder) . $oldName;
            $newPath = folder_path($folder) . $newDisplay;
            if (!file_exists($oldPath)) {
                $flash_error = 'Original file not found.';
            } else {
                if (@rename($oldPath, $newPath)) {
                    // update DB if present
                    if (isset($conn) && $conn instanceof mysqli) {
                        $sys = $username . '_' . time() . '_' . bin2hex(random_bytes(4)) . '_' . $newDisplay;
                        $stmt = $conn->prepare('UPDATE uploads SET filename = ?, system_filename = ? WHERE filename = ? LIMIT 1');
                        if ($stmt) {
                            $stmt->bind_param('sss', $newDisplay, $sys, $oldName);
                            $stmt->execute();
                            $stmt->close();
                        }
                    }
                    $flash_success = 'File renamed.';
                } else {
                    $flash_error = 'Failed to rename file.';
                }
            }
        }
    }
}

// -------------------- HANDLE FILE DELETE --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_file'])) {
    // CSRF check
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $flash_error = 'Invalid CSRF token.';
    } else {
        $fileId = intval($_POST['delete_file_id']);

        // Fetch upload record and ensure ownership or admin
        $stmt = $conn->prepare('SELECT filename, system_filename, username FROM uploads WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $fileId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        if (!$row) {
            $flash_error = 'File record not found.';
        } else {
            $owner = $row['username'];
            // allow admin (id==1) or file owner
            if ($user_id != 1 && $owner !== $username) {
                $flash_error = 'You are not authorized to delete this file.';
            } else {
                // Determine which filename to delete (prefer system_filename if present)
                $toDelete = $row['system_filename'] ?: $row['filename'];
                $filePath = UPLOAD_DIR . $toDelete;
                $deletedFromDisk = false;
                if (file_exists($filePath)) {
                    $deletedFromDisk = @unlink($filePath);
                }

                // Remove DB record
                $stmt = $conn->prepare('DELETE FROM uploads WHERE id = ?');
                $stmt->bind_param('i', $fileId);
                $ok = $stmt->execute();
                $stmt->close();

                if ($ok) {
                    $flash_success = 'File record deleted.' . ($deletedFromDisk ? ' File removed from disk.' : '');
                } else {
                    $flash_error = 'Failed to delete file record.';
                }
            }
        }
    }
}

// -------------------- HANDLE FILE RENAME --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_file_name'])) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $flash_error = 'Invalid CSRF token.';
    } else {
        $fileId = intval($_POST['file_id']);
        $newNameRaw = trim($_POST['new_file_name'] ?? '');
        if ($newNameRaw === '') {
            $flash_error = 'Filename cannot be empty.';
        } else {
            $stmt = $conn->prepare('SELECT filename, system_filename, username FROM uploads WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $fileId);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $stmt->close();

            if (!$row) {
                $flash_error = 'File record not found.';
            } else {
                if ($user_id != 1 && $row['username'] !== $username) {
                    $flash_error = 'You are not authorized to edit this file.';
                } else {
                    $oldFile = UPLOAD_DIR . ($row['filename'] ?: $row['system_filename']);
                    if (!file_exists($oldFile)) {
                        $flash_error = 'Original file not found on server.';
                    } else {
                        $ext = pathinfo($row['filename'], PATHINFO_EXTENSION);
                        $newSafe = preg_replace('/[^A-Za-z0-9_\\-]/', '_', pathinfo($newNameRaw, PATHINFO_FILENAME));
                        $newDisplay = $newSafe . ($ext ? '.' . $ext : '');
                        $newPath = UPLOAD_DIR . $newDisplay;

                        if (@rename($oldFile, $newPath)) {
                            $newSystem = $username . '_' . time() . '_' . bin2hex(random_bytes(4)) . '_' . $newDisplay;
                            $upd = $conn->prepare('UPDATE uploads SET filename = ?, system_filename = ? WHERE id = ?');
                            $upd->bind_param('ssi', $newDisplay, $newSystem, $fileId);
                            $upd->execute();
                            $upd->close();
                            $flash_success = 'File renamed successfully.';
                        } else {
                            $flash_error = 'Error renaming file.';
                        }
                    }
                }
            }
        }
    }
}

// Post/Redirect/Get: preserve flash messages in session and redirect to avoid form resubmission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($flash_success)) $_SESSION['flash_success'] = $flash_success;
    if (!empty($flash_error)) $_SESSION['flash_error'] = $flash_error;
    $loc = 'file_upload.php';
    if (!empty($current_folder)) {
        $loc .= '?folder=' . rawurlencode($current_folder);
    }
    header('Location: ' . $loc);
    exit;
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
<?php
                            $display_office = '';
                            if (isset($conn) && $conn instanceof mysqli) {
                                if ($stmt = $conn->prepare("SELECT office FROM users WHERE username = ? LIMIT 1")) {
                                    $stmt->bind_param("s", $username);
                                    $stmt->execute();
                                    $stmt->bind_result($db_office);
                                    if ($stmt->fetch() && $db_office) {
                                        $display_office = htmlspecialchars($db_office);
                                    }
                                    $stmt->close();
                                }
                            }
                            ?>
                            <p class="user-name dropdown-toggle">(<?php echo $display_office; ?>)</p>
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
                            <?php if ($current_folder === ''): ?>
                                <h4 class="header-title mb-3">Folders</h4>
                                <p class="text-muted mb-3">Create and manage folders for uploads.</p>

                                <!-- create folder -->
                                <form method="post" class="form-inline mb-3">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    <input type="hidden" name="folder_action" value="create">
                                    <input type="text" name="folder_name" class="form-control mr-2" placeholder="New folder name" required>
                                    <button class="btn btn-primary" type="submit">Create Folder</button>
                                </form>

                                <!-- list folders -->
                                <div class="folder-list d-flex flex-wrap">
                                    <?php
                                    $dirs = array_values(array_filter(scandir(UPLOAD_DIR), function($d){ return $d !== '.' && $d !== '..' && is_dir(UPLOAD_DIR . $d); }));
                                    if (empty($dirs)) {
                                        echo '<div class="text-muted">No folders yet. Create one above.</div>';
                                    }
                                    foreach ($dirs as $d):
                                    ?>
                                    <div class="folder-tile mr-3 mb-3" data-folder="<?php echo htmlspecialchars($d, ENT_QUOTES); ?>" role="link" tabindex="0">
                                        <div class="tile-header">
                                            <div class="folder-icon" aria-hidden="true">
                                                <svg width="22" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">                                                </svg>
                                            </div>
                                            <div class="dropdown">
                                                <button class="three-dot" type="button" id="menu-<?php echo md5($d); ?>" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">⋮</button>
                                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="menu-<?php echo md5($d); ?>">
                                                    <a class="dropdown-item" href="#" onclick="renameFolder('<?php echo htmlspecialchars($d, ENT_QUOTES); ?>'); return false;">Rename</a>
                                                    <form method="post" class="px-3 py-1 mb-0" onsubmit="return confirm('Delete folder <?php echo htmlspecialchars($d, ENT_QUOTES); ?>?');">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                        <input type="hidden" name="folder_action" value="delete">
                                                        <input type="hidden" name="folder_name" value="<?php echo htmlspecialchars($d, ENT_QUOTES); ?>">
                                                        <button class="btn btn-link text-danger p-0" type="submit">Delete</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="folder-preview" aria-hidden="true">
                                            <!-- placeholder preview: simple folder icon centered -->
                                            <svg width="48" height="36" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                <path d="M3 7a2 2 0 0 1 2-2h4l2 2h6a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z" fill="#f1c40f" />
                                            </svg>
                                        </div>

                                        <div class="folder-name">
                                            <a href="?folder=<?php echo rawurlencode($d); ?>" class="folder-link"><?php echo htmlspecialchars($d); ?></a>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>

                                <script>
                                function renameFolder(oldName) {
                                    var newName = prompt('Rename folder "' + oldName + '" to:', oldName);
                                    if (!newName) return;
                                    var form = document.createElement('form');
                                    form.method = 'post';
                                    form.style.display = 'none';
                                    var csrf = document.createElement('input'); csrf.name = 'csrf_token'; csrf.value = '<?php echo $csrf_token; ?>'; form.appendChild(csrf);
                                    var act = document.createElement('input'); act.name = 'folder_action'; act.value = 'rename'; form.appendChild(act);
                                    var oldi = document.createElement('input'); oldi.name = 'old_name'; oldi.value = oldName; form.appendChild(oldi);
                                    var newi = document.createElement('input'); newi.name = 'new_name'; newi.value = newName; form.appendChild(newi);
                                    document.body.appendChild(form);
                                    form.submit();
                                }

                                // Make the whole folder tile clickable, but ignore clicks on interactive controls
                                document.addEventListener('click', function(e){
                                    var tile = e.target.closest('.folder-tile');
                                    if (!tile) return;
                                    // if clicked inside dropdown/menu/form/button/link, do nothing
                                    if (e.target.closest('.dropdown') || e.target.closest('button') || e.target.closest('a') || e.target.closest('form') || e.target.closest('input')) return;
                                    var folder = tile.getAttribute('data-folder');
                                    if (folder) {
                                        window.location.href = '?folder=' + encodeURIComponent(folder);
                                    }
                                });

                                // keyboard activation (Enter/Space)
                                document.addEventListener('keydown', function(e){
                                    if (e.key !== 'Enter' && e.key !== ' ') return;
                                    var active = document.activeElement;
                                    if (!active) return;
                                    if (active.classList && active.classList.contains('folder-tile')) {
                                        e.preventDefault();
                                        var folder = active.getAttribute('data-folder');
                                        if (folder) window.location.href = '?folder=' + encodeURIComponent(folder);
                                    }
                                });
                                </script>

                            <?php else: ?>
                            <h4 class="header-title mb-3">Upload Files in "<?php echo htmlspecialchars($current_folder); ?>"</h4>

                            <form method="post" enctype="multipart/form-data" class="upload-form">
                                <input type="hidden" name="upload_folder" value="<?php echo htmlspecialchars($current_folder); ?>">
                                <div class="file-input-wrap">
                                    <input type="file" name="task_image" id="task_image" required>
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    <label for="task_image" class="file-label">Select File</label>
                                    <div class="file-name" id="fileName">No file chosen</div>
                                </div>

                                <div class="file-preview" id="preview" aria-hidden="true">
                                    <img id="previewImg" src="" alt="" style="display:none; max-width:200px;">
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
                                <form class="form" action="#" onsubmit="return false;" aria-label="Search files">
                                    <input type="search" id="searchInput" class="input" placeholder="Search File or Uploader" onkeyup="searchTable()" aria-label="Search input">
                                    <button type="button" class="reset" aria-label="Clear search" title="Clear" onclick="document.getElementById('searchInput').value=''; searchTable();">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#8b8ba7" stroke-width="2">
                                            <line x1="18" y1="6" x2="6" y2="18"></line>
                                            <line x1="6" y1="6" x2="18" y2="18"></line>
                                        </svg>
                                    </button>
                                </form>
                            </div>

                            <script>
                            function searchTable() {
                                var input = document.getElementById("searchInput");
                                var filter = (input && input.value || '').toLowerCase();
                                
                                // Search in table (list view)
                                var table = document.querySelector(".table-bordered");
                                if (table) {
                                    var tr = table.getElementsByTagName("tr");
                                    for (var i = 1; i < tr.length; i++) {
                                        var tds = tr[i].getElementsByTagName("td");
                                        if (tds.length < 2) continue;
                                        var filenameText = (tds[0].textContent || tds[0].innerText || '').toLowerCase();
                                        var uploaderText = (tds[1].textContent || tds[1].innerText || '').toLowerCase();
                                        if (filenameText.indexOf(filter) > -1 || uploaderText.indexOf(filter) > -1) {
                                            tr[i].style.display = "";
                                        } else {
                                            tr[i].style.display = "none";
                                        }
                                    }
                                }
                                
                                // Search in grid (card view)
                                var gridCards = document.querySelectorAll('.files-grid .file-card');
                                gridCards.forEach(function(card) {
                                    var fileName = (card.querySelector('.file-name')?.textContent || '').toLowerCase();
                                    var uploader = (card.querySelector('.text-muted')?.textContent || '').toLowerCase();
                                    if (fileName.indexOf(filter) > -1 || uploader.indexOf(filter) > -1) {
                                        card.parentElement.style.display = "";
                                    } else {
                                        card.parentElement.style.display = "none";
                                    }
                                });
                            }
                            </script>
                            <!-- uploaded files table -->
                            <h4 class="mt-4">Uploaded Files</h4>
                            <?php if ($flash_success): ?>
                                <div class="alert alert-success"><?php echo htmlspecialchars($flash_success); ?></div>
                            <?php endif; ?>
                            <?php if ($flash_error): ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($flash_error); ?></div>
                            <?php endif; ?>
                            <?php
                                // Prepare file list from disk
                                $path = folder_path($current_folder);
                                $files = array_values(array_filter(scandir($path), function($f) use ($path){ return $f !== '.' && $f !== '..' && is_file($path . $f); }));
                                $fileRows = [];
                                $viewableTypes = [
                                    'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                                    'pdf' => ['pdf'],
                                    'text' => ['txt', 'csv'],
                                ];
                                foreach ($files as $file) {
                                    $uploader = '';
                                    $upload_date = date('Y-m-d H:i:s', filemtime($path . $file));
                                    if (isset($conn) && $conn instanceof mysqli) {
                                        $stmt = $conn->prepare('SELECT username, upload_date FROM uploads WHERE filename = ? OR system_filename = ? LIMIT 1');
                                        if ($stmt) {
                                            $stmt->bind_param('ss', $file, $file);
                                            $stmt->execute();
                                            $res = $stmt->get_result();
                                            if ($r = $res->fetch_assoc()) {
                                                $uploader = $r['username'] ?? '';
                                                if (!empty($r['upload_date'])) $upload_date = $r['upload_date'];
                                            }
                                            $stmt->close();
                                        }
                                    }
                                    $office = '';
                                    // Try to resolve the uploader's display name and office from users table
                                    $displayUploader = $uploader;
                                    if ($uploader && isset($conn) && $conn instanceof mysqli) {
                                        if ($stmtUser = $conn->prepare("SELECT name, office FROM users WHERE username = ? LIMIT 1")) {
                                            $stmtUser->bind_param("s", $uploader);
                                            $stmtUser->execute();
                                            $stmtUser->bind_result($nameDb, $officeDb);
                                            if ($stmtUser->fetch()) {
                                                if (!empty($nameDb)) $displayUploader = $nameDb;
                                                if (!empty($officeDb)) $office = $officeDb;
                                            }
                                            $stmtUser->close();
                                        }
                                    }
                                    $fileExt = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                                    $isViewable = false;
                                    foreach ($viewableTypes as $types) { if (in_array($fileExt, $types)) { $isViewable = true; break; } }
                                    $filePath = 'assets/uploads/' . rawurlencode($current_folder) . '/' . rawurlencode($file);
                                    $fileRows[] = [
                                        'name'=>$file,
                                        // prefer resolved display name, fall back to uploader username
                                        'uploader'=>($displayUploader ?: $uploader ?: $username),
                                        'office'=>$office,
                                        'date'=>$upload_date,
                                        'ext'=>$fileExt,
                                        'viewable'=>$isViewable,
                                        'path'=>$filePath
                                    ];
                                }
                            ?>

                            <div class="files-controls d-flex align-items-center mb-3">
                                <div class="btn-group mr-2" role="group" aria-label="View mode">
                                    <button type="button" id="viewListBtn" class="btn btn-sm btn-outline-secondary">List</button>
                                    <button type="button" id="viewGridBtn" class="btn btn-sm btn-outline-secondary active">Grid</button>
                                </div>
                                <small class="text-muted"><?php echo count($fileRows); ?> file(s)</small>
                            </div>

                            <div class="files-container">
                                <div class="files-grid">
                                    <div class="row">
                                    <?php foreach ($fileRows as $r): ?>
                                        <div class="file-col mb-3">
                                            <div class="file-card card">
                                                <div class="card-body p-2 d-flex flex-column" style="height:200px;">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div class="file-icon">
                                                            <?php if ($r['viewable'] && in_array($r['ext'], ['jpg','jpeg','png','gif','webp'])): ?>
                                                                <img src="<?php echo $r['path']; ?>" alt="" style="max-width:48px; max-height:48px; object-fit:cover;">
                                                            <?php else: ?>
                                                                <div style="width:36px;height:36px;background:#eef2f6;border-radius:6px;display:flex;align-items:center;justify-content:center;color:#6b6b6b;font-weight:600;"><?php echo strtoupper(htmlspecialchars($r['ext']?:'')); ?></div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div>
                                                            <button class="three-dot btn btn-link p-0" type="button" data-toggle="dropdown" data-boundary="viewport">⋮</button>
                                                            <div class="dropdown-menu dropdown-menu-right">
                                                                <a class="dropdown-item" href="<?php echo $r['path']; ?>" target="_blank">Open</a>
                                                                <a class="dropdown-item" href="<?php echo $r['path']; ?>" download>Download</a>
                                                                <button type="button" class="dropdown-item editDiskBtn" data-name="<?php echo htmlspecialchars($r['name'], ENT_QUOTES); ?>" data-folder="<?php echo htmlspecialchars($current_folder, ENT_QUOTES); ?>">Edit</button>
                                                                <a href="#" class="dropdown-item text-danger deleteFileBtn" data-name="<?php echo htmlspecialchars($r['name'], ENT_QUOTES); ?>" data-folder="<?php echo htmlspecialchars($current_folder, ENT_QUOTES); ?>">Delete</a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="file-meta mt-2" style="flex:1;">
                                                        <div class="file-name" style="font-weight:700;"><?php echo htmlspecialchars($r['name']); ?></div>
                                                        <div class="text-muted small"><?php echo htmlspecialchars($r['uploader']); ?> <br> <?php echo htmlspecialchars($r['date']); ?></div>
                                                    </div>
                                                    <div class="file-actions mt-2 text-right">
                                                        <a href="<?php echo $r['path']; ?>" class="btn btn-sm btn-primary" <?php if (!$r['viewable']) echo 'download'; ?>>Open</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="files-list" style="display:none;">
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
                                            <?php foreach ($fileRows as $r): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($r['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($r['uploader']); ?></td>
                                                    <td><?php echo htmlspecialchars($r['office']); ?></td>
                                                    <td><?php echo htmlspecialchars($r['date']); ?></td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-toggle="dropdown" data-boundary="viewport" aria-haspopup="true" aria-expanded="false">
                                                                Actions
                                                            </button>
                                                            <div class="dropdown-menu">
                                                                <a class="dropdown-item" href="<?php echo $r['path']; ?>" target="_blank">Open</a>
                                                                <a class="dropdown-item" href="<?php echo $r['path']; ?>" download>Download</a>
                                                                <button type="button" class="dropdown-item editDiskBtn" data-name="<?php echo htmlspecialchars($r['name'], ENT_QUOTES); ?>" data-folder="<?php echo htmlspecialchars($current_folder, ENT_QUOTES); ?>">Edit</button>
                                                                <div class="dropdown-divider"></div>
                                                                <a href="#" class="dropdown-item text-danger deleteFileBtn" data-name="<?php echo htmlspecialchars($r['name'], ENT_QUOTES); ?>" data-folder="<?php echo htmlspecialchars($current_folder, ENT_QUOTES); ?>">Delete</a>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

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
        $('#old_name').val('');
        $('#modal_file_folder').val('');
        $('#modal_submit').attr('name', 'update_file_name');
        
        // Make sure Bootstrap modal is available
        if(typeof $('#editModal').modal === 'function') {
            $('#editModal').modal('show');
        } else {
            console.error('Bootstrap modal not initialized');
        }
    });
    $(document).on('click', '.editDiskBtn', function(){
        var fileName = $(this).data('name');
        var folder = $(this).data('folder');
        $('#file_id').val('');
        $('#new_file_name').val(fileName);
        $('#old_name').val(fileName);
        $('#modal_file_folder').val(folder);
        $('#modal_submit').attr('name', 'update_file_name_disk');
        if(typeof $('#editModal').modal === 'function') {
            $('#editModal').modal('show');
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

    // View toggle: switch between grid and list views
    $('#viewGridBtn').on('click', function(e){
        e.preventDefault();
        $('.files-grid').show();
        $('.files-list').hide();
        $('#viewGridBtn').addClass('active');
        $('#viewListBtn').removeClass('active');
    });

    $('#viewListBtn').on('click', function(e){
        e.preventDefault();
        $('.files-list').show();
        $('.files-grid').hide();
        $('#viewListBtn').addClass('active');
        $('#viewGridBtn').removeClass('active');
    });
});
</script>

<!-- Delete Confirmation Modal and handler -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <form method="post" id="deleteModalForm">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="delete_file_disk" value="1">
                    <input type="hidden" name="delete_file_name" id="modal_delete_file_name">
                    <input type="hidden" name="file_folder" id="modal_delete_file_folder">
                    <p class="mb-0">Are you sure you want to delete <strong id="modal_delete_filename_text"></strong>?</p>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Open modal when delete buttons are clicked, populate hidden inputs
$(document).on('click', '.deleteFileBtn', function(e){
        e.preventDefault();
        var name = $(this).data('name');
        var folder = $(this).data('folder') || '';
        $('#modal_delete_file_name').val(name);
        $('#modal_delete_file_folder').val(folder);
        $('#modal_delete_filename_text').text(name);
        if (typeof $('#deleteModal').modal === 'function') {
                $('#deleteModal').modal('show');
        } else {
                // fallback behaviour if Bootstrap modal not available
                var form = $('<form>', { method: 'post', style: 'display:none;' });
                form.append($('<input>', { type: 'hidden', name: 'csrf_token', value: '<?php echo $csrf_token; ?>' }));
                form.append($('<input>', { type: 'hidden', name: 'delete_file_disk', value: '1' }));
                form.append($('<input>', { type: 'hidden', name: 'delete_file_name', value: name }));
                form.append($('<input>', { type: 'hidden', name: 'file_folder', value: folder }));
                form.appendTo('body');
                form.submit();
        }
});

// No additional JS needed for the modal form submit — it posts normally and PRG will redirect.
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
          <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="old_name" id="old_name">
                    <input type="hidden" name="file_folder" id="modal_file_folder">
          <div class="form-group">
            <label>New Filename</label>
            <input type="text" name="new_file_name" id="new_file_name" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
                    <button type="submit" id="modal_submit" class="btn btn-primary">Save</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

</body>
</html>