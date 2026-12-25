<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_building'])) {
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
            'plot_number' => $_POST['plot_number'],
            'ownership' => $_POST['ownership'],
            'building_height' => $_POST['building_height'],
            'num_floors' => $_POST['num_floors'],
            'area_sqft' => $_POST['area_sqft'],
            'construction_type' => $_POST['construction_type'],
            'project_duration' => $_POST['project_duration'],
            'purpose' => $_POST['purpose']
        ];
        
        $json_details = mysqli_real_escape_string($conn, json_encode($details));
        
        // Handle File Uploads
        $target_dir = "uploads/";
        $prop_doc = "";
        $plan_doc = "";
        
        if (!empty($_FILES["property_doc"]["name"])) {
            $prop_doc = time() . "_bld_prop_" . basename($_FILES["property_doc"]["name"]);
            move_uploaded_file($_FILES["property_doc"]["tmp_name"], $target_dir . $prop_doc);
            $details['property_document'] = $prop_doc;
        }
        
        if (!empty($_FILES["plan_doc"]["name"])) {
            $plan_doc = time() . "_plan_" . basename($_FILES["plan_doc"]["name"]);
            move_uploaded_file($_FILES["plan_doc"]["tmp_name"], $target_dir . $plan_doc);
            $details['building_plan'] = $plan_doc;
        }

        $json_details = mysqli_real_escape_string($conn, json_encode($details));
        
        $sql = "INSERT INTO applications (user_id, type, details, document_path, status) 
                VALUES ($user_id, 'building', '$json_details', '$plan_doc', 'pending')";
                
        if (mysqli_query($conn, $sql)) {
            $success = "Building approval application submitted successfully!";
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
    .form-header p { margin: 0; color: #64748b; font-weight: 500; }
    .form-section { padding: 2.5rem; border-bottom: 1px solid #edf2f7; }
    .section-title {
        background: #fffafa;
        color: var(--secondary-orange);
        padding: 0.5rem 1rem;
        font-weight: 700;
        border-left: 4px solid var(--secondary-orange);
        margin-bottom: 2rem;
        font-size: 1.1rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 1.5rem; }
    @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }
    
    .form-group label { font-weight: 600; color: #4a5568; margin-bottom: 0.6rem; display: block; }
    .form-control { width: 100%; border: 1.5px solid #e2e8f0; padding: 0.8rem; border-radius: 8px; font-size: 1rem; }
    .form-control:focus { outline: none; border-color: var(--primary-blue); box-shadow: 0 0 0 3px rgba(0, 74, 153, 0.1); }
    
    .radio-group { display: flex; gap: 1.5rem; align-items: center; margin-top: 0.5rem; }
    .radio-item { display: flex; align-items: center; gap: 0.6rem; cursor: pointer; font-weight: 500; color: #4a5568; }
    
    .upload-btn {
        background: var(--primary-blue); color: white; padding: 0.8rem 1.5rem; border-radius: 8px;
        cursor: pointer; display: inline-block; transition: all 0.3s; margin-top: 0.5rem; border: none; font-weight: 600;
    }
    .upload-btn:hover { opacity: 0.9; transform: translateY(-1px); }
    
    .submit-btn {
        background: var(--primary-blue); color: white; padding: 1.2rem 4rem; font-size: 1.2rem;
        font-weight: 700; border: none; border-radius: 10px; cursor: pointer; display: block;
        margin: 3rem auto; transition: all 0.3s; box-shadow: 0 4px 12px rgba(0, 74, 153, 0.2);
    }
    .submit-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(0, 74, 153, 0.3); }
</style>

<div class="container">
    <div class="gov-form-container">
        <div class="form-header">
            <h2>Apply for Building Approval</h2>
            <p>Government of Karnataka | Infrastructure Development Portal</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(229, 62, 62, 0.1); color: #e53e3e; padding: 1rem; border-radius: 8px; text-align: center; margin: 1.5rem 2.5rem 0; font-size: 1rem; font-weight: 500;">
                <i class="fa-solid fa-circle-exclamation" style="margin-right: 5px;"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div style="padding: 4rem 2rem; text-align: center;">
                <div style="color: #27ae60; font-size: 5rem; margin-bottom: 1.5rem;"><i class="fa-solid fa-square-check"></i></div>
                <h3 style="margin-bottom: 2rem; font-size: 1.8rem;"><?php echo $success; ?></h3>
                <div style="display: flex; gap: 1rem; justify-content: center;">
                    <a href="services.php" class="btn btn-outline">Apply for Another Service</a>
                    <a href="track_status.php" class="btn btn-primary">Track My Status</a>
                </div>
            </div>
        <?php else: ?>

            <form method="POST" enctype="multipart/form-data">
                <!-- Applicant Details -->
                <div class="form-section">
                    <div class="section-title">1. Applicant Personal Details</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" class="form-control" placeholder="Enter Full Name" required>
                        </div>
                        <div class="form-group">
                            <label>Father // Spouse's Name</label>
                            <input type="text" name="guardian_name" class="form-control" placeholder="Enter Guardian Name" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Mobile Number</label>
                            <input type="tel" name="mobile" class="form-control" placeholder="10-digit Mobile Number" pattern="\d{10}" title="Mobile number must be exactly 10 digits" maxlength="10" required>
                        </div>
                        <div class="form-group">
                            <label>Email ID</label>
                            <input type="email" name="email" class="form-control" placeholder="Active Email Address" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Aadhaar Number</label>
                            <input type="text" name="aadhar" class="form-control" placeholder="12-digit Aadhaar" pattern="\d{12}" title="Aadhaar number must be exactly 12 digits" maxlength="12" required>
                        </div>
                    </div>
                </div>

                <!-- Property Details -->
                <div class="form-section">
                    <div class="section-title">2. Property Information</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Village / Panchayat</label>
                            <input type="text" name="village" class="form-control" placeholder="Village Name" required>
                        </div>
                        <div class="form-group">
                            <label>Plot Number</label>
                            <input type="text" name="plot_number" class="form-control" placeholder="Property Plot Number" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Street / Area</label>
                            <input type="text" name="street" class="form-control" placeholder="Street / Area Name" required>
                        </div>
                        <div class="form-group">
                            <label>Taluk</label>
                            <input type="text" name="taluk" class="form-control" placeholder="Taluk Name" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>District</label>
                            <input type="text" name="district" class="form-control" placeholder="District Name" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Property Type</label>
                            <div class="radio-group">
                                <label class="radio-item"><input type="radio" name="property_type" value="site"> Site</label>
                                <label class="radio-item"><input type="radio" name="property_type" value="residential" checked> Residential</label>
                                <label class="radio-item"><input type="radio" name="property_type" value="commercial"> Commercial</label>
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
                    <div class="form-group" style="margin-top: 1.5rem;">
                        <label>Property Document (Pata/Registry)</label>
                        <input type="file" name="property_doc" hidden id="prop_input">
                        <button type="button" class="upload-btn" onclick="document.getElementById('prop_input').click()"><i class="fa-solid fa-file-arrow-up"></i> Upload Property Document</button>
                    </div>
                </div>

                <!-- Building Details -->
                <div class="form-section">
                    <div class="section-title">3. Building Specifications</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Built-up Area (sq.ft)</label>
                            <input type="number" name="area_sqft" class="form-control" placeholder="e.g. 1500" required>
                        </div>
                        <div class="form-group">
                            <label>Building Height (meters)</label>
                            <input type="number" step="0.1" name="building_height" class="form-control" placeholder="e.g. 10.5" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Number of Floors</label>
                            <input type="number" name="num_floors" class="form-control" placeholder="e.g. 2" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Construction Type</label>
                            <div class="radio-group">
                                <label class="radio-item"><input type="radio" name="construction_type" value="new" checked> New Construction</label>
                                <label class="radio-item"><input type="radio" name="construction_type" value="renovation"> Renovation</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Project Duration</label>
                            <select name="project_duration" class="form-control">
                                <option value="6 months">6 months</option>
                                <option value="12 months">12 months</option>
                                <option value="18 months">18 months</option>
                                <option value="24 months">24 months</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Purpose of Construction</label>
                        <textarea name="purpose" class="form-control" rows="3" placeholder="Provide a brief description of the project" required></textarea>
                    </div>
                    <div class="form-group" style="margin-top: 1.5rem;">
                        <label>Building Plan or NOC</label>
                        <input type="file" name="plan_doc" hidden id="plan_input">
                        <button type="button" class="upload-btn" onclick="document.getElementById('plan_input').click()" style="background: var(--success-green);"><i class="fa-solid fa-drafting-compass"></i> Upload Plan or NOC</button>
                    </div>
                </div>



                <div style="padding: 2.5rem; background: #fffafa; border-top: 1px solid #edf2f7; text-align: center;">
                    <label class="radio-item" style="justify-content: center; margin-bottom: 1.5rem;">
                        <input type="checkbox" required> I confirm that all the details provided are true and correct as per Government norms.
                    </label>
                    <button type="submit" name="submit_building" class="submit-btn"><i class="fa-solid fa-paper-plane"></i> Apply for Building Approval</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
