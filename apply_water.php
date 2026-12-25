<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_water'])) {
    $mobile = $_POST['mobile'];
    $aadhar = $_POST['aadhar'];

    if (!preg_match('/^\d{10}$/', $mobile)) {
        $error = "Mobile number must be exactly 10 digits.";
    } elseif (!preg_match('/^\d{12}$/', $aadhar)) {
        $error = "Aadhaar number must be exactly 12 digits.";
    } else {
        $user_id = $_SESSION['user_id'];
        
        // Prepare JSON details
        $details = [
            'full_name' => $_POST['full_name'],
            'guardian_name' => $_POST['guardian_name'],
            'mobile' => $_POST['mobile'],
            'email' => $_POST['email'],
            'aadhar' => $_POST['aadhar'],
            'business_name' => $_POST['business_name'] ?? 'N/A',
            'village' => $_POST['village'],
            'street' => $_POST['street'],
            'district' => $_POST['district'],
            'taluk' => $_POST['taluk'],
            'property_type' => $_POST['property_type'],
            'ownership' => $_POST['ownership'],
            'connection_type' => $_POST['connection_type'],
            'pipe_size' => $_POST['pipe_size'],
            'units' => $_POST['units'],
            'purpose' => $_POST['purpose']
        ];
        
        $json_details = mysqli_real_escape_string($conn, json_encode($details));
        
        // Handle File Uploads
        $target_dir = "uploads/";
        $prop_doc = "";
        $supp_doc = "";
        
        if (!empty($_FILES["property_doc"]["name"])) {
            $prop_doc = time() . "_prop_" . basename($_FILES["property_doc"]["name"]);
            move_uploaded_file($_FILES["property_doc"]["tmp_name"], $target_dir . $prop_doc);
        }
        
        if (!empty($_FILES["supporting_doc"]["name"])) {
            $supp_doc = time() . "_supp_" . basename($_FILES["supporting_doc"]["name"]);
            move_uploaded_file($_FILES["supporting_doc"]["tmp_name"], $target_dir . $supp_doc);
        }
        
        $sql = "INSERT INTO applications (user_id, type, details, document_path, status) 
                VALUES ($user_id, 'water', '$json_details', '$prop_doc', 'pending')";
                
        if (mysqli_query($conn, $sql)) {
            $success = "Water connection application submitted successfully!";
        } else {
            $error = "System error: " . mysqli_error($conn);
        }
    }
}

require_once 'includes/header.php';
?>

<style>
    body { background-color: #fdf5e6; }
    .gov-form-container {
        max-width: 900px;
        margin: 120px auto 50px;
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        overflow: hidden;
        border-top: 5px solid var(--primary-blue);
    }
    .form-header {
        background: #f8fafc;
        padding: 1.5rem 2rem;
        border-bottom: 2px solid #edf2f7;
        text-align: center;
    }
    .form-header h2 { color: var(--primary-blue); font-size: 1.8rem; margin: 0; }
    .form-section { padding: 2rem; border-bottom: 1px solid #edf2f7; }
    .section-title {
        background: #fffafa;
        color: var(--secondary-orange);
        padding: 0.5rem 1rem;
        font-weight: 700;
        border-left: 4px solid var(--secondary-orange);
        margin-bottom: 1.5rem;
        font-size: 1.1rem;
    }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1rem; }
    @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }
    
    .form-group label { font-weight: 600; color: #4a5568; margin-bottom: 0.5rem; display: block; }
    .form-control { width: 100%; border: 1.5px solid #e2e8f0; padding: 0.75rem; border-radius: 6px; }
    
    .radio-group { display: flex; gap: 1.5rem; align-items: center; }
    .radio-item { display: flex; align-items: center; gap: 0.5rem; cursor: pointer; }
    
    .upload-btn {
        background: var(--primary-blue); color: white; padding: 0.6rem 1.2rem; border-radius: 6px;
        cursor: pointer; display: inline-block; transition: all 0.3s; margin-top: 0.5rem; border: none;
    }
    .upload-btn:hover { opacity: 0.9; }
    
    .submit-btn {
        background: var(--primary-blue); color: white; padding: 1rem 3rem; font-size: 1.1rem;
        font-weight: 700; border: none; border-radius: 8px; cursor: pointer; display: block;
        margin: 2rem auto; transition: transform 0.2s;
    }
    .submit-btn:hover { transform: scale(1.02); }
</style>

<div class="container">
    <div class="gov-form-container">
        <div class="form-header">
            <h2>Apply for Water Connection</h2>
            <p>Government of Karnataka | Digital Gram Panchayat</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(229, 62, 62, 0.1); color: #e53e3e; padding: 1rem; border-radius: 8px; text-align: center; margin: 1.5rem 2.5rem 0; font-size: 1rem; font-weight: 500;">
                <i class="fa-solid fa-circle-exclamation" style="margin-right: 5px;"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div style="padding: 3rem; text-align: center;">
                <div style="color: #27ae60; font-size: 4rem; margin-bottom: 1rem;"><i class="fa-solid fa-circle-check"></i></div>
                <h3 style="margin-bottom: 1.5rem;"><?php echo $success; ?></h3>
                <a href="services.php" class="btn btn-primary">Return to Services</a>
            </div>
        <?php else: ?>

            <form method="POST" enctype="multipart/form-data">
                <!-- Applicant Details -->
                <div class="form-section">
                    <div class="section-title">Applicant Details</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" class="form-control" placeholder="Full Name" required>
                        </div>
                        <div class="form-group">
                            <label>Father // Spouse's Name</label>
                            <input type="text" name="guardian_name" class="form-control" placeholder="Guardian Name" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Mobile Number</label>
                            <input type="tel" name="mobile" class="form-control" placeholder="Mobile Number" pattern="\d{10}" title="Mobile number must be exactly 10 digits" maxlength="10" required>
                        </div>
                        <div class="form-group">
                            <label>Email ID</label>
                            <input type="email" name="email" class="form-control" placeholder="Email ID" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Aadhaar Number</label>
                            <input type="text" name="aadhar" class="form-control" placeholder="XXXX XXXX XXXX" pattern="\d{12}" title="Aadhaar number must be exactly 12 digits" maxlength="12" required>
                        </div>
                    </div>
                </div>

                <!-- Business Details (Optional) -->
                <div class="form-section">
                    <div class="section-title">Business Details (If applicable)</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Business Name</label>
                            <input type="text" name="business_name" class="form-control" placeholder="Business Name">
                        </div>
                        <div class="form-group">
                            <label>Village / Panchayat</label>
                            <input type="text" name="village" class="form-control" placeholder="Village Name" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Street / Area</label>
                            <input type="text" name="street" class="form-control" placeholder="Street / Area" required>
                        </div>
                        <div class="form-group">
                            <label>District</label>
                            <input type="text" name="district" class="form-control" placeholder="District" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Taluk</label>
                            <input type="text" name="taluk" class="form-control" placeholder="Taluk" required>
                        </div>
                    </div>
                </div>

                <!-- Property Details -->
                <div class="form-section">
                    <div class="section-title">Property Details</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Property Type</label>
                            <div class="radio-group">
                                <label class="radio-item"><input type="radio" name="property_type" value="domestic" checked> Domestic</label>
                                <label class="radio-item"><input type="radio" name="property_type" value="house"> House</label>
                                <label class="radio-item"><input type="radio" name="property_type" value="other"> Other</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Property Ownership</label>
                            <div class="radio-group">
                                <label class="radio-item"><input type="radio" name="ownership" value="owner" checked> Owner</label>
                                <label class="radio-item"><input type="radio" name="ownership" value="tenant"> Tenant</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group" style="margin-top: 1rem;">
                        <label>Property Document</label>
                        <input type="file" name="property_doc" hidden id="prop_input">
                        <button type="button" class="upload-btn" onclick="document.getElementById('prop_input').click()"><i class="fa-solid fa-upload"></i> Upload Property Document</button>
                    </div>
                </div>

                <!-- Connection Details -->
                <div class="form-section">
                    <div class="section-title">Connection Details</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Connection Type</label>
                            <div class="radio-group">
                                <label class="radio-item"><input type="radio" name="connection_type" value="domestic" checked> Domestic</label>
                                <label class="radio-item"><input type="radio" name="connection_type" value="commercial"> Commercial</label>
                                <label class="radio-item"><input type="radio" name="connection_type" value="agricultural"> Agricultural</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Pipe Size</label>
                            <select name="pipe_size" class="form-control">
                                <option value="1/2 inch">1/2 inch</option>
                                <option value="3/4 inch">3/4 inch</option>
                                <option value="1 inch">1 inch</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Expected Monthly Usage (Units)</label>
                            <input type="number" name="units" class="form-control" placeholder="e.g. 50" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Purpose of Water Connection</label>
                        <input type="text" name="purpose" class="form-control" placeholder="Describe purpose" required>
                    </div>
                    <div class="form-group" style="margin-top: 1rem;">
                        <label>Supporting Document (Aadhar card, MRT...)</label>
                        <input type="file" name="supporting_doc" hidden id="supp_input">
                        <button type="button" class="upload-btn" onclick="document.getElementById('supp_input').click()"><i class="fa-solid fa-upload"></i> Upload Supporting Document</button>
                    </div>
                </div>



                <div style="padding: 2rem; background: #fffafa; border-top: 1px solid #edf2f7;">
                    <label class="radio-item" style="font-weight: 500;">
                        <input type="checkbox" required> I confirm that all the details provided are true and correct.
                    </label>
                    <button type="submit" name="submit_water" class="submit-btn">Apply for Water Connection</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
