<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];
$res = mysqli_query($conn, "SELECT * FROM users WHERE user_id = '$uid'");
$user = mysqli_fetch_assoc($res);

require_once 'includes/header.php';
?>

<style>
    :root { --primary-blue: #004a99; --accent-green: #48bb78; }
    body { background-color: #f7fafc; }
    .guidelines-container { max-width: 1000px; margin: 120px auto 50px; padding: 0 1.5rem; }
    
    .page-header { margin-bottom: 2.5rem; border-bottom: 2px solid #e2e8f0; padding-bottom: 1.5rem; }
    .page-header h1 { color: #1e293b; display: flex; align-items: center; gap: 15px; margin: 0; font-size: 2rem; }
    .page-header p { color: #64748b; margin-top: 10px; font-size: 1.05rem; }

    .resource-card {
        background: white;
        border-radius: 15px;
        padding: 2rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 4px 6px rgba(0,0,0,0.03);
        border-left: 5px solid var(--primary-blue);
    }
    .resource-card h3 { margin-top: 0; color: #1e3a8a; display: flex; align-items: center; gap: 10px; }
    .resource-card p { color: #4a5568; line-height: 1.6; }

    .download-btn {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 0.7rem 1.5rem; background: #edf2f7; color: #2d3748;
        border-radius: 8px; text-decoration: none; font-weight: 700;
        transition: 0.2s; margin-top: 1rem;
    }
    .download-btn:hover { background: #e2e8f0; transform: translateY(-2px); }
    .download-btn.video { background: #ebf8ff; color: #2b6cb0; }
    .download-btn.video:hover { background: #bee3f8; }

    .faq-item {
        margin-bottom: 1rem; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;
    }
    .faq-question {
        background: #f8fafc; padding: 1rem 1.5rem; font-weight: 700; color: #2d3748; margin: 0;
    }
    .faq-answer {
        background: white; padding: 1.5rem; color: #4a5568; margin: 0; line-height: 1.6; border-top: 1px solid #e2e8f0;
    }
</style>

<div class="guidelines-container">
    <div class="page-header">
        <h1><i class="fa-solid fa-book-open" style="color: var(--primary-blue);"></i> Employee Guidelines & Training</h1>
        <p>Official Standard Operating Procedures (SOPs) and training resources for DGPMS staff.</p>
    </div>

    <div class="resource-card" style="border-left-color: #e53e3e;">
        <h3><i class="fa-solid fa-file-pdf" style="color: #e53e3e;"></i> New GRS Guidelines 2024</h3>
        <p>Comprehensive guide on reviewing citizen applications, handling trade licenses, and resolving grievance reports within the mandated SLA times. Please ensure you are familiar with the updated building approval parameters.</p>
        <a href="javascript:alert('Downloading PDF...')" class="download-btn">
            <i class="fa-solid fa-download"></i> Download PDF (2.4 MB)
        </a>
    </div>

    <div class="resource-card" style="border-left-color: #4299e1;">
        <h3><i class="fa-solid fa-video" style="color: #4299e1;"></i> Portal Navigation Training</h3>
        <p>An interactive video walk-through demonstrating how to use the Employee Work Queue, process pending applications, and manage the integrated tax collection dashboard effectively.</p>
        <a href="javascript:alert('Starting Video Player...')" class="download-btn video">
            <i class="fa-solid fa-play"></i> Watch Training Video (15 mins)
        </a>
    </div>

    <div class="resource-card" style="border-left-color: #48bb78;">
        <h3><i class="fa-solid fa-clipboard-check" style="color: #48bb78;"></i> Quick FAQ / Best Practices</h3>
        
        <div style="margin-top: 1.5rem;">
            <div class="faq-item">
                <p class="faq-question">Q: How do I handle an application with missing documents?</p>
                <p class="faq-answer">A: Mark the application as "Rejected" and specify the exact missing documents in the remarks field. The citizen will be notified to re-upload the correct files.</p>
            </div>
            <div class="faq-item">
                <p class="faq-question">Q: What is the SLA for Complaint Resolution?</p>
                <p class="faq-answer">A: High priority complaints must be addressed within 24 hours. Standard grievances have a 3-day resolution window. Always update the status in the Complaints tab once resolved.</p>
            </div>
            <div class="faq-item">
                <p class="faq-question">Q: A citizen wants to pay tax offline. How do I record it?</p>
                <p class="faq-answer">A: Go to the "Tax Collection" module, locate the pending bill, and click "Pay". Enter the physical receipt number given to the citizen to mark it as paid in the digital system.</p>
            </div>
        </div>
    </div>
    
    <div style="text-align: center; margin-top: 3rem;">
        <a href="employee_dashboard.php" class="download-btn" style="background: white; border: 1px solid #cbd5e0;">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>
