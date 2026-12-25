<?php
session_start();
require_once 'db.php';
require_once 'includes/header.php';

$schemes = mysqli_query($conn, "SELECT * FROM schemes ORDER BY created_at DESC");
?>

<style>
    :root { --primary-green: #2d6a4f; --accent-gold: #f4a261; }
    body { background-color: #f7fafc; }
    
    .schemes-hero { 
        background: linear-gradient(135deg, #1a365d 0%, #2d3748 100%); 
        padding: 120px 0 60px; color: white; text-align: center; margin-bottom: -50px;
    }
    
    .scheme-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 2.5rem; padding: 2rem; max-width: 1200px; margin: 0 auto; }
    
    .scheme-card { 
        background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.05); 
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); border: 1px solid #edf2f7; position: relative;
    }
    .scheme-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
    
    .scheme-img { width: 100%; height: 220px; object-fit: cover; background: #e2e8f0; }
    .scheme-content { padding: 2rem; }
    .scheme-tag { background: #ebf8ff; color: #2b6cb0; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; margin-bottom: 1rem; display: inline-block; }
    
    .scheme-title { font-size: 1.4rem; color: #1a365d; margin-bottom: 1rem; font-weight: 800; line-height: 1.2; }
    .scheme-desc { color: #4a5568; font-size: 0.95rem; line-height: 1.6; margin-bottom: 1.5rem; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    
    .info-strip { display: flex; justify-content: space-between; border-top: 1px solid #edf2f7; padding-top: 1.5rem; margin-top: 1.5rem; }
    .info-item { font-size: 0.8rem; color: #718096; }
    .info-item strong { display: block; color: #2d3748; font-size: 0.9rem; }

    /* Modal Styling */
    .modal-scheme { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); z-index: 2000; backdrop-filter: blur(8px); padding: 20px; }
    .modal-inner { background: white; max-width: 900px; margin: 50px auto; border-radius: 25px; overflow-y: auto; max-height: 85vh; position: relative; }
    .modal-banner { height: 300px; width: 100%; object-fit: cover; }
    .modal-body { padding: 3rem; }
    .close-modal { position: absolute; top: 20px; right: 20px; width: 40px; height: 40px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,0.2); z-index: 10; font-size: 1.2rem; }

    .benefit-item { display: flex; align-items: start; gap: 15px; margin-bottom: 1.5rem; }
    .benefit-icon { width: 32px; height: 32px; background: #f0fff4; color: #38a169; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
</style>

<section class="schemes-hero">
    <div class="container">
        <h1 style="font-size: 3rem; font-weight: 900; margin-bottom: 1rem;">Public Welfare Schemes</h1>
        <p style="font-size: 1.1rem; opacity: 0.9; max-width: 600px; margin: 0 auto;">Empowering citizens through various government initiatives and employment programs.</p>
    </div>
</section>

<div class="container" style="padding-top: 100px; padding-bottom: 80px;">
    <div class="scheme-grid">
        <?php while($row = mysqli_fetch_assoc($schemes)): ?>
        <div class="scheme-card" onclick='openScheme(<?php echo json_encode($row); ?>)'>
            <?php 
// Check if scheme has uploaded image, otherwise use predefined images or default
if (!empty($row['image_path']) && file_exists('uploads/' . $row['image_path'])) {
    $imageSrc = 'uploads/' . $row['image_path'];
} else {
    // Use uploaded images based on scheme type
    $schemeImages = [
        'PM Awas Yojana' => 'img/Gemini_Generated_Image_f3ycqnf3ycqnf3yc.png',
        'Old Age Pension' => 'img/Gemini_Generated_Image_rfrphkrfrphkrfrp.png',
        'Free Water Connection' => 'img/Gemini_Generated_Image_wysf5dwysf5dwysf.png',
        'Skill Development' => 'img/Gemini_Generated_Image_f3ycqnf3ycqnf3yc.png'
    ];
    $imageSrc = $schemeImages[$row['scheme_name']] ?? 'img/karnataka_logo.jpg';
}
?>
<img src="<?php echo $imageSrc; ?>" class="scheme-img" alt="<?php echo htmlspecialchars($row['scheme_name']); ?>" onerror="this.src='img/karnataka_logo.jpg'">
            <div class="scheme-content">
                <span class="scheme-tag">Central Gov.</span>
                <h3 class="scheme-title"><?php echo htmlspecialchars($row['scheme_name']); ?></h3>
                <p class="scheme-desc"><?php echo htmlspecialchars($row['description']); ?></p>
                
                <div class="info-strip">
                    <div class="info-item">Last Date<strong><?php echo date('d M Y', strtotime($row['last_date'])); ?></strong></div>
                    <div class="info-item" style="text-align: right;">Benefits<strong>Social Security</strong></div>
                </div>
            </div>
            <div style="padding: 0 2rem 2rem;">
                <button class="btn btn-primary" style="width: 100%; background: #1a365d; border: none; border-radius: 12px; font-weight: 700;">View Full Details</button>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Details Modal -->
<div id="schemeModal" class="modal-scheme">
    <div class="modal-inner">
        <div class="close-modal" onclick="closeModal()">&times;</div>
        <img id="m_img" src="" class="modal-banner">
        <div class="modal-body">
            <h2 id="m_title" style="font-size: 2.2rem; color: #1a365d; margin-bottom: 1.5rem; font-weight: 900;"></h2>
            
            <div style="display: grid; grid-template-columns: 2fr 1.2fr; gap: 3rem;">
                <div>
                    <h4 style="text-transform: uppercase; color: #718096; letter-spacing: 1px; font-size: 0.8rem; margin-bottom: 1rem;">Introduction</h4>
                    <p id="m_desc" style="line-height: 1.8; color: #4a5568; margin-bottom: 2.5rem;"></p>
                    
                    <h4 style="text-transform: uppercase; color: #718096; letter-spacing: 1px; font-size: 0.8rem; margin-bottom: 1.5rem;">Key Benefits & Uses</h4>
                    <div id="m_benefits"></div>

                    <div id="m_extra_content" style="margin-top: 2rem; display:none;">
                        <h4 style="text-transform: uppercase; color: #718096; letter-spacing: 1px; font-size: 0.8rem; margin-bottom: 1rem;">Community Engagement</h4>
                        <img src="uploads/mgnrega_work.jpg" style="width: 100%; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                    </div>

                    <div style="margin-top: 2rem; border-top: 2px dashed #e2e8f0; padding-top: 2rem;">
                        <h4 style="color: #1a365d; margin-bottom: 1rem;"><i class="fa-solid fa-landmark"></i> Role of Panchayat in Schemes</h4>
                        <p style="font-size: 0.9rem; color: #4a5568; line-height: 1.6;">
                            The Panchayat is the main local authority responsible for these initiatives. They:
                            <ul style="padding-left: 1.2rem; margin-top: 0.5rem; color: #4a5568;">
                                <li>Accept applications from citizens</li>
                                <li>Verify eligibility of beneficiaries</li>
                                <li>Monitor construction and progress</li>
                                <li>Disburse benefits as per government norms</li>
                            </ul>
                        </p>
                    </div>
                </div>
                
                <div style="background: #f8fafc; padding: 2rem; border-radius: 20px;">
                    <h4 style="margin-top: 0; margin-bottom: 1.5rem; color: #1a365d;">Eligibility criteria</h4>
                    <div id="m_eligibility" style="font-size: 0.9rem; color: #4a5568; line-height: 1.6;"></div>
                    
                    <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 2rem 0;">
                    
                    <div style="background: #ebf8ff; padding: 1rem; border-radius: 12px; color: #2b6cb0; font-size: 0.85rem; font-weight: 600;">
                        <i class="fa-solid fa-circle-info"></i> For application procedures, please visit the Panchayat Office in person.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function openScheme(s) {
        document.getElementById('m_title').innerText = s.scheme_name;
        document.getElementById('m_desc').innerText = s.description;
        document.getElementById('m_img').src = 'uploads/' + (s.image_path || 'scheme_default.jpg');
        
        // Benefits
        let bHtml = "";
        let bList = s.benefits.split(/\d+\./).filter(x => x.trim());
        bList.forEach(text => {
            bHtml += `
                <div class="benefit-item">
                    <div class="benefit-icon"><i class="fa-solid fa-check"></i></div>
                    <div style="color: #2d3748; font-weight: 600; font-size: 0.95rem;">${text.trim()}</div>
                </div>
            `;
        });
        document.getElementById('m_benefits').innerHTML = bHtml;

        // Eligibility
        let eHtml = "<ul style='padding-left: 1rem;'>";
        let eList = s.eligibility.split(/\d+\./).filter(x => x.trim());
        eList.forEach(text => { eHtml += `<li style='margin-bottom: 10px'>${text.trim()}</li>`; });
        eHtml += "</ul>";
        document.getElementById('m_eligibility').innerHTML = eHtml;

        
        // Show extra work image for MGNREGA
        if(s.scheme_name.includes('MGNREGA')) {
            document.getElementById('m_extra_content').style.display = 'block';
        } else {
            document.getElementById('m_extra_content').style.display = 'none';
        }

        document.getElementById('schemeModal').style.display = 'block';
    }

    function closeModal() { document.getElementById('schemeModal').style.display = 'none'; }
    
    window.onclick = function(event) {
        if (event.target == document.getElementById('schemeModal')) closeModal();
    }
</script>

<?php require_once 'includes/footer.php'; ?>
