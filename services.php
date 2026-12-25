<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];
$res = mysqli_query($conn, "SELECT * FROM users WHERE user_id = '$uid'");
$user = mysqli_fetch_assoc($res);

require_once 'includes/header.php';
?>

<style>
    .services-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 2rem;
        margin-top: 2rem;
    }
    .service-card {
        background: white;
        padding: 2.5rem;
        border-radius: 20px;
        text-align: center;
        transition: all 0.3s ease;
        border: 1px solid #edf2f7;
        text-decoration: none;
        color: inherit;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        box-shadow: var(--shadow-md);
    }
    .service-card:hover {
        transform: translateY(-10px);
        box-shadow: var(--shadow-lg);
        border-color: var(--primary-blue);
    }
    .service-icon {
        width: 80px;
        height: 80px;
        background: #eff6ff;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        color: var(--primary-blue);
        margin-bottom: 1.5rem;
    }
    .service-card h3 {
        font-size: 1.4rem;
        margin-bottom: 0.8rem;
        color: var(--text-dark);
    }
    .service-card p {
        color: var(--text-muted);
        font-size: 0.95rem;
        line-height: 1.6;
    }
</style>

<div class="container" style="padding-top: 120px; padding-bottom: 80px;">
    <div style="text-align: center; margin-bottom: 4rem;">
        <h1 style="font-size: 2.5rem; color: var(--primary-blue); margin-bottom: 1rem;">Citizen Services Portal</h1>
        <p style="font-size: 1.1rem; color: var(--text-muted); max-width: 600px; margin: 0 auto;">
            Apply for various Gram Panchayat services online with quick processing and transparent tracking.
        </p>
    </div>

    <div class="services-grid">
        <a href="apply_building.php" class="service-card">
            <div class="service-icon"><i class="fa-solid fa-building-circle-check"></i></div>
            <h3>Building Approval</h3>
            <p>Apply for new construction, modifications, or building plan approvals within Panchayat limits.</p>
        </a>
        <a href="apply_trade.php" class="service-card">
            <div class="service-icon"><i class="fa-solid fa-shop"></i></div>
            <h3>Trade License</h3>
            <p>Register your business or renew existing trade licenses for commercial activities.</p>
        </a>
        <a href="apply_water.php" class="service-card">
            <div class="service-icon"><i class="fa-solid fa-faucet-drip"></i></div>
            <h3>Water Connection</h3>
            <p>Request new domestic, commercial, or agricultural water pipeline connections.</p>
        </a>
        <a href="complaint.php" class="service-card">
            <div class="service-icon"><i class="fa-solid fa-bullhorn"></i></div>
            <h3>Grievance Redressal</h3>
            <p>Submit complaints regarding roads, water, electricity, or other civic issues.</p>
        </a>
        <a href="track_status.php" class="service-card">
            <div class="service-icon" style="background: #fffafa; color: #e53e3e;"><i class="fa-solid fa-magnifying-glass-location"></i></div>
            <h3>Track Application</h3>
            <p>Check the real-time status of your submitted applications and complaints.</p>
        </a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
