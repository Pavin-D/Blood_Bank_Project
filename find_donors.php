<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['hospital_id'])) {
    header('Location: hospital_login.php');
    exit;
}

$hospital_id = (int)$_SESSION['hospital_id'];
$hospital_name = htmlspecialchars($_SESSION['hospital_name'] ?? 'Hospital');

// Handle donor search
$search_results = [];
$search_performed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $blood_group = strtoupper(trim($_POST['blood_group'] ?? ''));
    $city = trim($_POST['city'] ?? '');
    
    $where_conditions = [];
    $params = [];
    $types = '';
    
    if ($blood_group) {
        $where_conditions[] = "blood_group = ?";
        $params[] = $blood_group;
        $types .= 's';
    }
    
    if ($city) {
        $where_conditions[] = "city LIKE ?";
        $params[] = "%$city%";
        $types .= 's';
    }
    
    if (!empty($where_conditions)) {
        $sql = "SELECT id, name, blood_group, phone, email, city FROM donors WHERE " . implode(' AND ', $where_conditions);
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $search_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $search_performed = true;
    }
}

// Get all unique blood groups and cities for filters
$stmt_bg = $conn->prepare("SELECT DISTINCT blood_group FROM donors WHERE blood_group IS NOT NULL ORDER BY blood_group");
$stmt_bg->execute();
$blood_groups = $stmt_bg->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt_cities = $conn->prepare("SELECT DISTINCT city FROM donors WHERE city IS NOT NULL AND city != '' ORDER BY city");
$stmt_cities->execute();
$cities = $stmt_cities->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Donors - LifeStream</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1976d2;
            --primary-dark: #1565c0;
            --primary-light: #42a5f5;
            --primary-ultralight: #e3f2fd;
            --secondary: #2196f3;
            --accent: #2962ff;
            --success: #2e7d32;
            --warning: #ed6c02;
            --info: #0288d1;
            --light-bg: #f8fbff;
        }
        
        body { 
            font-family: 'Poppins', sans-serif; 
            background: linear-gradient(135deg, #f8fbff 0%, #e8f4fe 100%);
            min-height: 100vh;
        }
        
        .navbar { 
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; 
            box-shadow: 0 4px 20px rgba(25, 118, 210, 0.3);
            padding: 1rem 0;
            border-bottom: 3px solid var(--primary-light);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.6rem;
        }
        
        .nav-link {
            font-weight: 500;
            padding: 10px 18px !important;
            border-radius: 8px;
            transition: all 0.3s ease;
            color: rgba(255,255,255,0.9) !important;
        }
        
        .nav-link:hover {
            background: rgba(255,255,255,0.15);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255,255,255,0.1);
        }
        
        .nav-link.active {
            background: rgba(255,255,255,0.2);
            box-shadow: 0 4px 15px rgba(255,255,255,0.15);
        }
        
        .card { 
            border: none; 
            border-radius: 16px; 
            box-shadow: 0 8px 32px rgba(25, 118, 210, 0.15);
            transition: all 0.3s ease;
            overflow: hidden;
            margin-bottom: 1.5rem;
            border: 2px solid #e3f2fd;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(25, 118, 210, 0.25);
            border-color: var(--primary-light);
        }
        
        .card-header {
            border-bottom: 1px solid rgba(0,0,0,0.05);
            font-weight: 600;
            padding: 1.5rem 2rem;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
        }
        
        .card-header.bg-success {
            background: linear-gradient(135deg, var(--success) 0%, #4caf50 100%) !important;
        }
        
        .btn-primary { 
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); 
            border: none; 
            border-radius: 10px;
            font-weight: 600;
            padding: 14px 28px;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(25, 118, 210, 0.3);
            font-size: 1rem;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(25, 118, 210, 0.4);
        }
        
        .btn-sm {
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 0.9rem;
        }
        
        .donor-card { 
            border-left: 4px solid var(--primary); 
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .donor-card:hover {
            border-left-color: var(--accent);
            transform: translateX(5px);
        }
        
        .search-section {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 40px rgba(25, 118, 210, 0.12);
            border: 2px solid #e3f2fd;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            padding: 14px 16px;
            border: 2px solid #e3f2fd;
            transition: all 0.3s ease;
            font-size: 1rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 0.2rem rgba(66, 165, 245, 0.15);
            transform: translateY(-2px);
        }
        
        .results-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 1.5rem 2rem;
            border-radius: 16px 16px 0 0;
        }
        
        .donor-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.4rem;
            margin-right: 1rem;
            box-shadow: 0 4px 15px rgba(25, 118, 210, 0.3);
        }
        
        .donor-info {
            flex: 1;
        }
        
        .donor-name {
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
        }
        
        .donor-details {
            color: #757575;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        .blood-group-badge {
            background: linear-gradient(135deg, #d32f2f 0%, #f44336 100%);
            color: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.85rem;
            box-shadow: 0 4px 12px rgba(244, 67, 54, 0.3);
        }
        
        .city-badge {
            background: linear-gradient(135deg, #757575 0%, #9e9e9e 100%);
            color: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .contact-info {
            background: var(--primary-ultralight);
            border-radius: 12px;
            padding: 1.25rem;
            margin-top: 1rem;
            border: 1px solid #bbdefb;
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            margin-bottom: 0.75rem;
            font-size: 0.95rem;
        }
        
        .contact-item:last-child {
            margin-bottom: 0;
        }
        
        .contact-item i {
            width: 24px;
            color: var(--primary);
            margin-right: 0.75rem;
            font-size: 1rem;
        }
        
        .no-results {
            text-align: center;
            padding: 5rem 2rem;
            color: #757575;
        }
        
        .no-results i {
            font-size: 5rem;
            margin-bottom: 2rem;
            opacity: 0.6;
        }
        
        .results-count {
            background: rgba(255,255,255,0.2);
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .page-title {
            color: white;
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
        }
        
        .page-subtitle {
            color: rgba(255,255,255,0.9);
            font-size: 1.2rem;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 4rem 0;
            border-radius: 0 0 24px 24px;
            margin-bottom: 3rem;
            box-shadow: 0 8px 32px rgba(25, 118, 210, 0.2);
        }
        
        .floating-action {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 100;
        }
        
        .floating-btn {
            width: 70px;
            height: 70px;
            border-radius: 20px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            border: none;
            box-shadow: 0 10px 30px rgba(25, 118, 210, 0.4);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }
        
        .floating-btn:hover {
            transform: translateY(-5px) scale(1.1);
            box-shadow: 0 15px 40px rgba(25, 118, 210, 0.6);
        }
        
        .stats-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 8px 25px rgba(25, 118, 210, 0.15);
            margin-bottom: 1.5rem;
            border: 2px solid #e3f2fd;
        }
        
        .stats-number {
            font-size: 3rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .stats-label {
            color: #757575;
            font-weight: 600;
            font-size: 1rem;
        }
        
        .search-icon {
            color: var(--primary);
            margin-right: 10px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 8px;
            padding: 10px 20px;
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.3s ease;
            color: white;
            font-weight: 500;
        }
        
        .user-info:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-1px);
        }
        
        .user-info i {
            margin-right: 10px;
            font-size: 1.2rem;
        }
        
        @media (max-width: 768px) {
            .hero-section {
                padding: 3rem 0;
            }
            
            .search-section {
                padding: 2rem;
            }
            
            .card-header {
                padding: 1.25rem 1.5rem;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .stats-number {
                font-size: 2.5rem;
            }
        }
        
        .contact-btn {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 24px;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(25, 118, 210, 0.3);
            width: 100%;
        }
        
        .contact-btn:hover {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(25, 118, 210, 0.4);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="hospital_dashboard.php">
                <i class="fas fa-tint me-2"></i>
                LifeStream
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="hospital_dashboard.php">
                    <i class="fas fa-home me-1"></i> Dashboard
                </a>
                <a class="nav-link active" href="find_donors.php">
                    <i class="fas fa-search me-1"></i> Find Donors
                </a>
                <a class="nav-link" href="hospital_request_history.php">
                    <i class="fas fa-history me-1"></i> Request History
                </a>
                <div class="user-info ms-3">
                    <i class="fas fa-hospital-user"></i>
                    <span><?php echo $hospital_name; ?></span>
                </div>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="page-title">Find Blood Donors</h1>
                    <p class="page-subtitle">Search our database to find compatible blood donors for your patients</p>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="stats-number"><?= $search_performed ? count($search_results) : '0' ?></div>
                        <div class="stats-label">Donors Found</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        <div class="search-section">
            <h4 class="mb-4"><i class="fas fa-search search-icon"></i>Search Filters</h4>
            <form method="POST" class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <label class="form-label">Blood Group</label>
                    <select name="blood_group" class="form-select">
                        <option value="">All Blood Groups</option>
                        <?php foreach ($blood_groups as $bg): ?>
                            <option value="<?= htmlspecialchars($bg['blood_group']) ?>" 
                                <?= isset($_POST['blood_group']) && $_POST['blood_group'] === $bg['blood_group'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($bg['blood_group']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 col-lg-4">
                    <label class="form-label">City</label>
                    <select name="city" class="form-select">
                        <option value="">All Cities</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= htmlspecialchars($city['city']) ?>"
                                <?= isset($_POST['city']) && $_POST['city'] === $city['city'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($city['city']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-12 col-lg-4 d-flex align-items-end">
                    <button type="submit" name="search" class="btn btn-primary w-100 py-3">
                        <i class="fas fa-search me-2"></i>Search Donors
                    </button>
                </div>
            </form>
        </div>
        
        <?php if ($search_performed): ?>
            <div class="card">
                <div class="results-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-users me-2"></i>Search Results</h5>
                    <span class="results-count"><?= count($search_results) ?> donors found</span>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($search_results)): ?>
                        <div class="row g-4">
                            <?php foreach ($search_results as $donor): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="card donor-card h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-start mb-3">
                                                <div class="donor-avatar">
                                                    <?= strtoupper(substr($donor['name'], 0, 1)) ?>
                                                </div>
                                                <div class="donor-info">
                                                    <h6 class="donor-name"><?= htmlspecialchars($donor['name']) ?></h6>
                                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                                        <span class="blood-group-badge"><?= htmlspecialchars($donor['blood_group']) ?></span>
                                                        <span class="city-badge"><?= htmlspecialchars($donor['city']) ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="contact-info">
                                                <div class="contact-item">
                                                    <i class="fas fa-phone"></i>
                                                    <span><?= htmlspecialchars($donor['phone']) ?></span>
                                                </div>
                                                <div class="contact-item">
                                                    <i class="fas fa-envelope"></i>
                                                    <span><?= htmlspecialchars($donor['email']) ?></span>
                                                </div>
                                            </div>
                                            
                                            <div class="mt-3">
                                                <button class="contact-btn" onclick="contactDonor(<?= $donor['id'] ?>)">
                                                    <i class="fas fa-phone me-2"></i>Contact Donor
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-results">
                            <i class="fas fa-search"></i>
                            <h4>No Donors Found</h4>
                            <p class="text-muted">Try adjusting your search criteria to find more results.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-search fa-4x text-muted mb-4"></i>
                    <h4 class="text-muted">Ready to Search</h4>
                    <p class="text-muted">Use the filters above to find blood donors in our database.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="floating-action">
        <button class="floating-btn" onclick="document.querySelector('form').scrollIntoView({behavior: 'smooth'})" title="Search Donors">
            <i class="fas fa-search"></i>
        </button>
    </div>

    <script>
        function contactDonor(donorId) {
            const donor = document.querySelector(`[onclick="contactDonor(${donorId})"]`).closest('.donor-card');
            const donorName = donor.querySelector('.donor-name').textContent;
            const donorPhone = donor.querySelector('.contact-item:nth-child(1) span').textContent;
            const donorEmail = donor.querySelector('.contact-item:nth-child(2) span').textContent;
            
            const contactMessage = `
                Contact Information for ${donorName}:
                
                📞 Phone: ${donorPhone}
                📧 Email: ${donorEmail}
                
                Please use this information to contact the donor directly.
            `;
            
            // Create a custom modal-like alert
            const modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 1050;
            `;
            
            modal.innerHTML = `
                <div style="
                    background: white;
                    padding: 2.5rem;
                    border-radius: 20px;
                    max-width: 500px;
                    width: 90%;
                    box-shadow: 0 20px 60px rgba(0,0,0,0.2);
                    border: 2px solid #e3f2fd;
                ">
                    <h4 style="color: var(--primary); margin-bottom: 1.5rem; font-weight: 600;">
                        <i class="fas fa-phone me-2"></i>Contact Donor
                    </h4>
                    <div style="white-space: pre-line; margin-bottom: 2rem; line-height: 1.6; font-size: 1rem;">
                        ${contactMessage}
                    </div>
                    <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                        <button onclick="this.closest('div').remove()" style="
                            padding: 12px 24px;
                            border: 2px solid #757575;
                            background: transparent;
                            color: #757575;
                            border-radius: 10px;
                            cursor: pointer;
                            font-weight: 500;
                            transition: all 0.3s ease;
                        " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.1)'" 
                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">Close</button>
                        <button onclick="window.location.href='tel:${donorPhone}'" style="
                            padding: 12px 24px;
                            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
                            color: white;
                            border: none;
                            border-radius: 10px;
                            cursor: pointer;
                            font-weight: 600;
                            transition: all 0.3s ease;
                            box-shadow: 0 4px 15px rgba(25, 118, 210, 0.3);
                        " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 8px 25px rgba(25, 118, 210, 0.4)'" 
                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(25, 118, 210, 0.3)'">
                            <i class="fas fa-phone me-1"></i>Call Now
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Close modal when clicking outside
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        }
        
        // Add some interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Add loading animation to search button
            const searchBtn = document.querySelector('button[name="search"]');
            if (searchBtn) {
                searchBtn.addEventListener('click', function() {
                    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Searching...';
                    setTimeout(() => {
                        this.innerHTML = '<i class="fas fa-search me-2"></i>Search Donors';
                    }, 2000);
                });
            }
            
            // Add hover effects to form controls
            const formControls = document.querySelectorAll('.form-control, .form-select');
            formControls.forEach(control => {
                control.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                });
                control.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
            // Add pulse animation to floating button
            const floatingBtn = document.querySelector('.floating-btn');
            setInterval(() => {
                floatingBtn.style.transform = 'scale(1.05)';
                setTimeout(() => {
                    floatingBtn.style.transform = '';
                }, 500);
            }, 3000);
        });
    </script>

    <script>
  window.embeddedChatbotConfig = {
    chatbotId: "6q1GKQRNW6o9qz55St4PV", // New Chatbase Agent ID
    domain: "www.chatbase.co"
  };
  function openChatbase() {
    const iframe = document.querySelector("iframe[title='chatbot']");
    if (iframe) {
      iframe.contentWindow.postMessage({ action: "open" }, "*");
    }
  }
</script>
<script src="https://www.chatbase.co/embed.min.js" 
        chatbotId="6q1GKQRNW6o9qz55St4PV" 
        domain="www.chatbase.co" 
        defer>
</script>
</body>
</html>

         