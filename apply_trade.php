<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_trade'])) {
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
            'business_name' => $_POST['business_name'],
            'nature_of_business' => $_POST['nature_of_business'],
            'type_of_business' => $_POST['business_type'],
            'business_scale' => $_POST['business_scale'],
            'shop_no' => $_POST['shop_no'],
            'village' => $_POST['village'],
            'street' => $_POST['street'],
            'district' => $_POST['district'],
            'taluk' => $_POST['taluk'],
            'pincode' => $_POST['pincode'],
            'license_type' => $_POST['license_type'],
            'license_duration' => $_POST['license_duration'],
            'num_employees' => $_POST['num_employees']
        ];
        
        $json_details = mysqli_real_escape_string($conn, json_encode($details));
        
        // Handle File Uploads
        $target_dir = "uploads/";
        $files_meta = [];
        
        foreach (['aadhar_card', 'shop_photo', 'rental_doc'] as $key) {
            if (!empty($_FILES[$key]["name"])) {
                $f_name = time() . "_" . $key . "_" . basename($_FILES[$key]["name"]);
                move_uploaded_file($_FILES[$key]["tmp_name"], $target_dir . $f_name);
                $files_meta[$key] = $f_name;
                $details[$key] = $f_name; // Add to details for admin review
            }
        }
        
        $doc_path = $files_meta['shop_photo'] ?? "";
        $json_details = mysqli_real_escape_string($conn, json_encode($details));
        
        $sql = "INSERT INTO applications (user_id, type, details, document_path, status) 
                VALUES ($user_id, 'trade', '$json_details', '$doc_path', 'pending')";
                
        if (mysqli_query($conn, $sql)) {
            $success = "Trade License application submitted successfully!";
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
        max-width: 950px;
        margin: 120px auto 50px;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 15px 40px rgba(0,0,0,0.12);
        overflow: hidden;
        border-top: 6px solid var(--primary-blue);
    }
    .form-header {
        background: #f8fafc;
        padding: 2rem;
        border-bottom: 2px solid #edf2f7;
        text-align: center;
        background-image: linear-gradient(to right, #f8fafc, #eff6ff);
    }
    .form-header h2 { color: var(--primary-blue); font-size: 2rem; margin-bottom: 0.5rem; }
    .form-header p { margin: 0; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; font-size: 0.9rem; }
    .form-section { padding: 2.5rem; border-bottom: 1px solid #edf2f7; }
    .section-title {
        background: #fffafa;
        color: var(--secondary-orange);
        padding: 0.6rem 1.2rem;
        font-weight: 800;
        border-left: 5px solid var(--secondary-orange);
        margin-bottom: 2rem;
        font-size: 1.15rem;
        text-transform: uppercase;
    }
    .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 2rem; margin-bottom: 1.5rem; }
    .form-row-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; margin-bottom: 1.5rem; }
    @media (max-width: 768px) { .form-row, .form-row-3 { grid-template-columns: 1fr; } }
    
    .form-group label { font-weight: 600; color: #334155; margin-bottom: 0.7rem; display: block; font-size: 0.95rem; }
    .form-control { width: 100%; border: 1.5px solid #cbd5e1; padding: 0.85rem; border-radius: 8px; font-size: 1rem; transition: all 0.2s; }
    .form-control:focus { outline: none; border-color: var(--primary-blue); box-shadow: 0 0 0 3px rgba(0, 74, 153, 0.15); }
    
    .radio-group { display: flex; gap: 2rem; align-items: center; padding: 0.5rem 0; }
    .radio-item { display: flex; align-items: center; gap: 0.7rem; cursor: pointer; font-weight: 600; color: #475569; }
    
    .upload-box {
        border: 1.5px dashed #cbd5e1; padding: 1.5rem; border-radius: 10px; text-align: center;
        background: #f8fafc; transition: all 0.3s; cursor: pointer;
    }
    .upload-box:hover { border-color: var(--primary-blue); background: #eff6ff; }
    .upload-box i { font-size: 1.8rem; color: var(--primary-blue); margin-bottom: 0.8rem; display: block; }
    .upload-box span { font-weight: 600; font-size: 0.9rem; color: #64748b; }
    
    .fee-card {
        background: #fdf2f2; border: 1px solid #fee2e2; border-radius: 12px; padding: 1.5rem;
        text-align: right; margin-top: 1rem;
    }
    .fee-card .label { font-weight: 600; color: #991b1b; margin-right: 1rem; }
    .fee-card .amount { font-size: 1.8rem; font-weight: 800; color: #b91c1c; }

    .submit-btn {
        background: var(--primary-blue); color: white; padding: 1.25rem 4.5rem; font-size: 1.25rem;
        font-weight: 700; border: none; border-radius: 12px; cursor: pointer; display: block;
        margin: 3rem auto; transition: all 0.3s; box-shadow: 0 5px 20px rgba(0, 74, 153, 0.25);
    }
    .submit-btn:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0, 74, 153, 0.35); }
</style>

<div class="container">
    <div class="gov-form-container">
        <div class="form-header">
            <h2>Apply for Trade License</h2>
            <p>Government of Karnataka | Department of Commerce & Industries</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(229, 62, 62, 0.1); color: #e53e3e; padding: 1rem; border-radius: 8px; text-align: center; margin: 1.5rem 2.5rem 0; font-size: 1rem; font-weight: 500;">
                <i class="fa-solid fa-circle-exclamation" style="margin-right: 5px;"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div style="padding: 5rem 2rem; text-align: center;">
                <div style="color: var(--success-green); font-size: 6rem; margin-bottom: 2rem;"><i class="fa-solid fa-circle-check"></i></div>
                <h3 style="margin-bottom: 2.5rem; font-size: 2rem; color: #1e293b;"><?php echo $success; ?></h3>
                <div style="display: flex; gap: 1.5rem; justify-content: center;">
                    <a href="services.php" class="btn btn-primary" style="padding: 1rem 2.5rem;">Return to Services</a>
                    <a href="track_status.php" class="btn btn-outline" style="padding: 1rem 2.5rem;">Track Application</a>
                </div>
            </div>
        <?php else: ?>

            <form method="POST" enctype="multipart/form-data">
                <!-- Applicant Details -->
                <div class="form-section">
                    <div class="section-title">Applicant Details</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" class="form-control" placeholder="Owner/Applicant Name" required>
                        </div>
                        <div class="form-group">
                            <label>Father / Owner's Name</label>
                            <input type="text" name="guardian_name" class="form-control" placeholder="Guardian Name" required>
                        </div>
                    </div>
                    <div class="form-row-3">
                        <div class="form-group">
                            <label>Mobile Number</label>
                            <input type="tel" name="mobile" class="form-control" placeholder="Mobile" pattern="\d{10}" title="Mobile number must be exactly 10 digits" maxlength="10" required>
                        </div>
                        <div class="form-group">
                            <label>Email ID</label>
                            <input type="email" name="email" class="form-control" placeholder="Email" required>
                        </div>
                        <div class="form-group">
                            <label>Aadhaar Number</label>
                            <input type="text" name="aadhar" class="form-control" placeholder="XXXX XXXX XXXX" pattern="\d{12}" title="Aadhaar number must be exactly 12 digits" maxlength="12" required>
                        </div>
                    </div>
                </div>

                <!-- Business Details -->
                <div class="form-section">
                    <div class="section-title">Business Details</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Business Name</label>
                            <input type="text" name="business_name" class="form-control" placeholder="Firm/Shop Name" required>
                        </div>
                        <div class="form-group">
                            <label>Nature of Business</label>
                            <input type="text" name="nature_of_business" class="form-control" placeholder="e.g. Retail, Food, Services" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Type of Business</label>
                            <select name="business_type" class="form-control">
                                <option value="Shop">Shop</option>
                                <option value="Hotel">Hotel</option>
                                <option value="Restaurant">Restaurant</option>
                                <option value="Service Provider">Service Provider</option>
                                <option value="Small Scale Industry">Small Scale Industry</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Business Scale (For Tax Calculation)</label>
                            <select name="business_scale" class="form-control" required>
                                <option value="small">Small (Shop/Small Business)</option>
                                <option value="medium">Medium (Showroom/Medium Enterprise)</option>
                                <option value="large">Large (Industry/Large Establishment)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Business Address -->
                <div class="form-section">
                    <div class="section-title">Business Address</div>
                    <div class="form-row-3">
                        <div class="form-group">
                            <label>Shop/Room No.</label>
                            <input type="text" name="shop_no" class="form-control" placeholder="Shop No" required>
                        </div>
                        <div class="form-group">
                            <label>Street / Area</label>
                            <input type="text" name="street" class="form-control" placeholder="Street Name" required>
                        </div>
                        <div class="form-group">
                            <label>Village / Panchayat</label>
                            <input type="text" name="village" class="form-control" placeholder="Village" required>
                        </div>
                    </div>
                    <div class="form-row-3">
                        <div class="form-group">
                            <label>Taluk</label>
                            <input type="text" name="taluk" class="form-control" placeholder="Taluk" required>
                        </div>
                        <div class="form-group">
                            <label>District</label>
                            <input type="text" name="district" class="form-control" placeholder="District" required>
                        </div>
                        <div class="form-group">
                            <label>Pincode</label>
                            <input type="text" name="pincode" class="form-control" placeholder="Pincode" required>
                        </div>
                    </div>
                </div>

                <!-- License Details -->
                <div class="form-section">
                    <div class="section-title">License Parameters</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>License Category</label>
                            <div class="radio-group">
                                <label class="radio-item"><input type="radio" name="license_type" value="new" checked> New License</label>
                                <label class="radio-item"><input type="radio" name="license_type" value="renewal"> Renewal</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>License Duration</label>
                            <div class="radio-group">
                                <label class="radio-item"><input type="radio" name="license_duration" value="1 Year" checked> 1 Year</label>
                                <label class="radio-item"><input type="radio" name="license_duration" value="3 Years"> 3 Years</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Number of Employees</label>
                            <input type="number" name="num_employees" class="form-control" placeholder="Count" required>
                        </div>
                    </div>
                </div>

                <!-- Documents Section -->
                <div class="form-section">
                    <div class="section-title">Upload Documents</div>
                    <div class="form-row-3">
                        <div class="upload-box" onclick="document.getElementById('aadhaar_up').click()">
                            <i class="fa-solid fa-address-card"></i>
                            <span>Upload Aadhaar Card</span>
                            <input type="file" name="aadhar_card" hidden id="aadhaar_up">
                        </div>
                        <div class="upload-box" onclick="document.getElementById('shop_up').click()">
                            <i class="fa-solid fa-store"></i>
                            <span>Upload Shop Photo</span>
                            <input type="file" name="shop_photo" hidden id="shop_up">
                        </div>
                        <div class="upload-box" onclick="document.getElementById('rental_up').click()">
                            <i class="fa-solid fa-file-contract"></i>
                            <span>Rental Agreement/NOC</span>
                            <input type="file" name="rental_doc" hidden id="rental_up">
                        </div>
                    </div>
                </div>

                <div style="padding: 3rem; background: #fffafa; border-top: 1px solid #edf2f7; text-align: center;">
                    <label class="radio-item" style="justify-content: center; margin-bottom: 2rem;">
                        <input type="checkbox" required> I hereby declare that the information provided is correct to the best of my knowledge.
                    </label>
                    <button type="submit" name="submit_trade" class="submit-btn">Apply for Trade License</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
