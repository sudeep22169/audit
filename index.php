<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
include 'authcheck.php';
require_once 'includes/db.php';
// $allowedRoles = [1,2,3, 4]; // Allowed roles for this page
// checkAccess($allowedRoles);
// Redirect if user is not logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: " . BASE_URL . "/users/login.php");
    exit();
}

// Fetch summary data
$totalCustomersQuery = "SELECT COUNT(*) AS count FROM customers";
$totalCustomersResult = $conn->query($totalCustomersQuery);
$totalCustomers = $totalCustomersResult->fetch_assoc()['count'] ?? 0;

$totalCertificationsQuery = "SELECT COUNT(*) AS count FROM certifications";
$totalCertificationsResult = $conn->query($totalCertificationsQuery);
if (!$totalCertificationsResult) {
    die("Query failed: " . $conn->error);
}
$totalCertifications = $totalCertificationsResult->fetch_assoc()['count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ISO Compliance Dashboard</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        /* Custom responsive styles */
        body {
            overflow-x: hidden;
        }
        
        /* Fixed sidebar styling */
        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1030; /* Higher z-index to stay on top */
            overflow-y: auto;
        }
        
        /* Main content area that adjusts with screen size */
        .main-content {
            margin-left: 250px;
            width: calc(100% - 250px);
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .sidebar {
                /* For mobile: sidebar can be toggled */
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            body.sidebar-open .main-content {
                margin-left: 250px;
            }
        }
    </style>
</head>

<body class="bg-white">
    <!-- Sidebar (Left) with higher z-index -->
    <div class="sidebar bg-dark text-white">
        <?php include 'includes/sidebar.php'; ?>
    </div>

    <!-- Main Content Area -->
    <div class="main-content p-0 overflow-auto bg-white">
        <?php require_once "includes/navbar.php"; ?>
        
        <!-- Header Section -->
        <div class="container-fluid px-4 pt-4">
            <div class="row">
                <div class="col-12">
                    <h1 class="display-5 fw-bold text-dark mb-4 fs-3">
                        <span class="pb-2">ISO Compliance Management</span>
                    </h1>
                </div>
            </div>

            <!-- Stats Cards Row -->
            <div class="row g-4">
                <!-- Customers Card -->
                <div class="col-lg-6 col-md-6">
                    <div class="card h-100 border-1 rounded-4 bg-gradient">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="rounded-circle p-3 bg-primary bg-opacity-10">
                                    <i class="fas fa-user fa-2x text-primary"></i>
                                </div>
                                <h3 class="display-6 fw-bold text-primary mb-0"><?php echo $totalCustomers; ?></h3>
                            </div>
                            <h5 class="fw-semibold text-dark mb-0">Total Customers</h5>
                            <p class="text-muted small mb-0">Active customer accounts</p>
                        </div>
                    </div>
                </div>

                <!-- Certifications Card -->
                <div class="col-lg-6 col-md-6">
                    <div class="card h-100 border-1 rounded-4 bg-gradient">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="rounded-circle p-3 bg-success bg-opacity-10">
                                    <i class="fas fa-certificate fa-2x text-success"></i>
                                </div>
                                <h3 class="display-6 fw-bold text-success mb-0"><?php echo $totalCertifications; ?></h3>
                            </div>
                            <h5 class="fw-semibold text-dark mb-0">Total Certifications</h5>
                            <p class="text-muted small mb-0">Active ISO certifications</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS for sidebar toggle -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // For mobile devices: Add toggle functionality
        const toggleSidebarBtn = document.querySelector('.toggle-sidebar');
        const sidebar = document.querySelector('.sidebar');
        const body = document.body;
        
        // If toggle button exists, add event listener
        if (toggleSidebarBtn) {
            toggleSidebarBtn.addEventListener('click', function() {
                sidebar.classList.toggle('show');
                body.classList.toggle('sidebar-open');
            });
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const clickedElement = event.target;
            const isOutsideSidebar = !sidebar.contains(clickedElement) && !toggleSidebarBtn?.contains(clickedElement);
            
            if (window.innerWidth <= 768 && sidebar.classList.contains('show') && isOutsideSidebar) {
                sidebar.classList.remove('show');
                body.classList.remove('sidebar-open');
            }
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('show');
                body.classList.remove('sidebar-open');
            }
        });
    });
    </script>
    <script>
  // Ping server every 5 minutes to keep session alive
      setInterval(function () {
        fetch('/keep_alive.php');
      }, 5 * 60 * 1000); // 5 minutes
    </script>

</body>
</html>
