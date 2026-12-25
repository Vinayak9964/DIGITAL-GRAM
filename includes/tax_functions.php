<?php
// Function to calculate tax amount based on type and input
function calculateTax($conn, $type, $input_value) {
    // $input_value: area for building, business_type for trade, units for water
    $rate = 0;
    
    if ($type == 'building') {
        $res = mysqli_query($conn, "SELECT rate FROM tax_settings WHERE tax_type='building' AND category='rate_per_sqft'");
        $rate = (mysqli_fetch_assoc($res))['rate'] ?? 0;
        
        $res_pct = mysqli_query($conn, "SELECT rate FROM tax_settings WHERE tax_type='building' AND category='tax_percentage'");
        $tax_percentage = (mysqli_fetch_assoc($res_pct))['rate'] ?? 10;
        
        return $input_value * $rate * ($tax_percentage / 100);
    } 
    elseif ($type == 'trade') {
        $category_map = [
            'small' => 'small_shop',
            'medium' => 'medium_business',
            'large' => 'large_business'
        ];
        $mapped_category = $category_map[$input_value] ?? $input_value;
        $res = mysqli_query($conn, "SELECT rate FROM tax_settings WHERE tax_type='trade' AND category='$mapped_category'");
        $rate = (mysqli_fetch_assoc($res))['rate'] ?? 0;
        return $rate;
    }  
    elseif ($type == 'water') {
        $res = mysqli_query($conn, "SELECT rate FROM tax_settings WHERE tax_type='water' AND category='rate_per_unit'");
        $rate = (mysqli_fetch_assoc($res))['rate'] ?? 0;
        return $input_value * $rate;
    }
    return 0;
}

// Function to update overdue records and apply fines
function updateOverdueTax($conn) {
    $today = date('Y-m-d');
    // Find pending records past due date
    $sql = "SELECT id, amount FROM tax_records WHERE status = 'pending' AND due_date < '$today'";
    $res = mysqli_query($conn, $sql);
    
    while ($row = mysqli_fetch_assoc($res)) {
        $id = $row['id'];
        $amount = $row['amount'];
        $fine = $amount * 0.10; // 10% fine
        $total = $amount + $fine;
        
        mysqli_query($conn, "UPDATE tax_records SET status='overdue', fine_amount=$fine, total_amount=$total WHERE id=$id");
    }
}

// Function to get tax summary for dashboard
function getTaxStats($conn) {
    $stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
        SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as collected,
        SUM(CASE WHEN status IN ('pending', 'overdue') THEN amount ELSE 0 END) as pending,
        SUM(fine_amount) as total_fines,
        COUNT(CASE WHEN status = 'overdue' THEN 1 END) as overdue_count
    FROM tax_records"));
    
    return $stats;
}
?>
