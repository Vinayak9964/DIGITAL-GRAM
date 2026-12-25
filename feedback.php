<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: login.php");
    exit();
}

$success = "";
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_feedback'])) {
    $service_type = mysqli_real_escape_string($conn, $_POST['service_type']);
    $rating = (int) $_POST['rating'];
    $comments = mysqli_real_escape_string($conn, $_POST['comments']);
    
    $sql = "INSERT INTO feedback (user_id, subject, rating, message) VALUES ($user_id, '$service_type', $rating, '$comments')";
    if (mysqli_query($conn, $sql)) {
        $success = "Thank you for your feedback! Your review has been submitted.";
    }
}

// Fetch past feedback
$feedbacks = mysqli_query($conn, "SELECT * FROM feedback WHERE user_id = $user_id ORDER BY created_at DESC");

require_once 'includes/header.php';
?>

<style>
    body { background-color: #fdf5e6; }
    .feedback-container {
        max-width: 800px;
        margin: 120px auto 50px;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        overflow: hidden;
        border-left: 5px solid #ecc94b;
    }
    .f-header { background: #fffff0; padding: 2rem; border-bottom: 1px solid #fef08a; }
    .f-header h2 { color: #b7791f; display: flex; align-items: center; gap: 1rem; }
    .f-section { padding: 2rem; }
    .form-group label { font-weight: 700; color: #4a5568; margin-bottom: 0.6rem; display: block; }
    .f-submit-btn {
        background: #ecc94b; color: #744210; padding: 1rem 3rem; font-size: 1.1rem;
        font-weight: 700; border: none; border-radius: 8px; cursor: pointer; display: block;
        width: 100%; transition: all 0.3s;
    }
    .f-submit-btn:hover { background: #d69e2e; }
    
    .star-rating {
        display: flex;
        flex-direction: row-reverse;
        justify-content: flex-end;
        gap: 0.5rem;
    }
    .star-rating input { display: none; }
    .star-rating label {
        font-size: 2rem;
        color: #cbd5e0;
        cursor: pointer;
        transition: color 0.2s;
    }
    .star-rating label:hover,
    .star-rating label:hover ~ label,
    .star-rating input:checked ~ label {
        color: #ecc94b;
    }
</style>

<div class="container">
    <div class="feedback-container">
        <div class="f-header">
            <h2><i class="fa-solid fa-star"></i> Rate Our Services</h2>
            <p style="margin: 0; color: #718096;">Let us know how you feel about the services provided by DGPMS.</p>
        </div>
        
        <div class="f-section">
            <?php if ($success): ?>
                <div style="text-align: center; padding: 2rem;">
                    <div style="color: #ecc94b; font-size: 4rem; margin-bottom: 1rem;"><i class="fa-solid fa-face-smile-beam"></i></div>
                    <h3 style="color: #b7791f; margin-bottom: 2rem;"><?php echo $success; ?></h3>
                    <div style="display: flex; gap: 1rem; justify-content: center;">
                        <a href="citizen_dashboard.php" class="btn btn-primary">Back to Dashboard</a>
                        <a href="feedback.php" class="btn btn-outline">Write Another Review</a>
                    </div>
                </div>
            <?php else: ?>
                <form method="POST">
                    <div class="form-row" style="display: grid; grid-template-columns: 1fr; gap: 1.5rem;">
                        <div class="form-group">
                            <label>Which service are you reviewing?</label>
                            <select name="service_type" class="form-control" required>
                                <option value="" disabled selected>Select a service</option>
                                <option value="Building Plan">Building Plan Approval</option>
                                <option value="Trade License">Trade License</option>
                                <option value="Water Connection">Water Connection</option>
                                <option value="Tax Payment">Property/Water Tax Payment</option>
                                <option value="Grievance Redressal">Grievance Redressal</option>
                                <option value="General D-GRAM Portal">General D-GRAM Portal</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>How would you rate your experience?</label>
                            <div class="star-rating">
                                <input type="radio" id="star5" name="rating" value="5" required /><label for="star5" title="5 stars"><i class="fa-solid fa-star"></i></label>
                                <input type="radio" id="star4" name="rating" value="4" /><label for="star4" title="4 stars"><i class="fa-solid fa-star"></i></label>
                                <input type="radio" id="star3" name="rating" value="3" /><label for="star3" title="3 stars"><i class="fa-solid fa-star"></i></label>
                                <input type="radio" id="star2" name="rating" value="2" /><label for="star2" title="2 stars"><i class="fa-solid fa-star"></i></label>
                                <input type="radio" id="star1" name="rating" value="1" /><label for="star1" title="1 star"><i class="fa-solid fa-star"></i></label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-top: 1.5rem;">
                        <label>Your Comments</label>
                        <textarea name="comments" class="form-control" style="min-height: 120px;" placeholder="Tell us how you feel and what we can improve..." required></textarea>
                    </div>
                    <button type="submit" name="submit_feedback" class="f-submit-btn">Submit Feedback</button>
                </form>
            <?php endif; ?>
            
            <?php if (mysqli_num_rows($feedbacks) > 0): ?>
            <div style="margin-top: 4rem; border-top: 1px solid #edf2f7; padding-top: 2rem;">
                <h3 style="color: #4a5568; margin-bottom: 1.5rem;">Your Past Reviews</h3>
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php while($f = mysqli_fetch_assoc($feedbacks)): ?>
                        <div style="background: #f8fafc; padding: 1.5rem; border-radius: 8px; border: 1px solid #e2e8f0;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                                <strong style="color: #2d3748; font-size: 1.1rem;"><?php echo htmlspecialchars($f['subject']); ?></strong>
                                <div style="color: #ecc94b;">
                                    <?php 
                                        for($i=0; $i<$f['rating']; $i++) echo '<i class="fa-solid fa-star"></i>'; 
                                        for($i=0; $i<(5-$f['rating']); $i++) echo '<i class="fa-regular fa-star"></i>'; 
                                    ?>
                                </div>
                            </div>
                            <p style="color: #4a5568; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($f['message']); ?></p>
                            <span style="font-size: 0.8rem; color: #a0aec0;"><?php echo date('M d, Y g:i A', strtotime($f['created_at'])); ?></span>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
