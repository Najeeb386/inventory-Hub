# PowerShell script to fix products.php
$file = "desktop_dist\www\modules\products\products.php"
$content = Get-Content $file -Raw

# Find the position after the first closing ?>
$insertPoint = $content.IndexOf("?>`r`n")
if ($insertPoint -eq -1) {
    $insertPoint = $content.IndexOf("?>`n")
}

if ($insertPoint -ne -1) {
    # Code to insert
    $codeToInsert = @"
<?php
// Handle product addition
if(isset(`$_POST["Btnsubbmit"])) {
    `$productname = `$_POST["product_name"];
    `$category = `$_POST["category"];
    `$brand = `$_POST['brand'];
    `$stock = `$_POST["stock"];
    `$unit = `$_POST["unit"];
    `$status = `$_POST["status"];
    `$purchaseprice = `$_POST["purchase_price"];
    `$sellprice = `$_POST["sell_price"];
    `$profit = `$_POST["profit"];
    `$expirydate = `$_POST["expiry_date"];
    `$warrenty = `$_POST["warrenty"];
    `$supplier = `$_POST["supplier"];
    `$auth->add_product(`$productname, `$category, `$brand, `$stock, `$unit, `$status, `$purchaseprice, `$sellprice, `$profit, `$expirydate, `$supplier, `$warrenty);
}
?>
"@

    # Insert after the first ?>
    $newContent = $content.Substring(0, $insertPoint + 3) + $codeToInsert + $content.Substring($insertPoint + 3)
    
    # Now remove the duplicate code from lines 195-211 (search for the pattern)
    $pattern = '        \<\?php \r\n        if\(isset\(\$_POST\["Btnsubbmit"\]\)\) \{[\s\S]*?\$auth->add_product[\s\S]*?\}\r\n        \?\>'
    $newContent = $newContent -replace $pattern, ''
    
    # Save the file
    Set-Content $file $newContent -NoNewline
    Write-Host "File updated successfully!"
} else {
    Write-Host "Could not find insertion point"
}
