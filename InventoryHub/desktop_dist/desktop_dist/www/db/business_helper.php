<?php
// Helper function to get business settings
function get_business_info($DB_con)
{
    try {
        $stmt = $DB_con->prepare("SELECT business_name, logo FROM admin LIMIT 1");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            return [
                'business_name' => $result['business_name'] ?? 'Japan Solar & Batteries',
                'logo' => $result['logo'] ?? 'logo.png'
            ];
        }

        return [
            'business_name' => 'Japan Solar & Batteries',
            'logo' => 'logo.png'
        ];
    } catch (PDOException $e) {
        return [
            'business_name' => 'Japan Solar & Batteries',
            'logo' => 'logo.png'
        ];
    }
}
?>