# ========================================
# BLACKBOX TESTING ZYURA01 STORE
# ========================================

$baseUrl = "http://127.0.0.1:8001"
$results = @()

function Test-Endpoint {
    param(
        [string]$Name,
        [string]$Url,
        [string]$Method = "GET",
        [hashtable]$Headers = @{},
        [hashtable]$Body = $null,
        [int]$ExpectedStatus = 200
    )
    
    try {
        $params = @{
            Uri = $Url
            Method = $Method
            UseBasicParsing = $true
            TimeoutSec = 10
            Headers = $Headers
        }
        
        if ($Body -and $Method -eq "POST") {
            $params.Body = $Body
        }
        
        $response = Invoke-WebRequest @params
        $status = $response.StatusCode
        $success = ($status -eq $ExpectedStatus)
        
        $result = [PSCustomObject]@{
            Test = $Name
            URL = $Url
            Expected = $ExpectedStatus
            Actual = $status
            Status = if ($success) { "PASS" } else { "FAIL" }
            Error = $null
        }
        
        if ($success) {
            Write-Host "[PASS] $Name - $status" -ForegroundColor Green
        } else {
            Write-Host "[FAIL] $Name - Expected $ExpectedStatus, Got $status" -ForegroundColor Yellow
        }
        
    } catch {
        $result = [PSCustomObject]@{
            Test = $Name
            URL = $Url
            Expected = $ExpectedStatus
            Actual = "ERROR"
            Status = "ERROR"
            Error = $_.Exception.Message
        }
        Write-Host "[ERROR] $Name - $($_.Exception.Message)" -ForegroundColor Red
    }
    
    return $result
}

Write-Host "`n========================================" -ForegroundColor Cyan
Write-Host "TESTING HALAMAN PUBLIK" -ForegroundColor Cyan
Write-Host "========================================`n" -ForegroundColor Cyan

$results += Test-Endpoint "Homepage" "$baseUrl"
$results += Test-Endpoint "Katalog Produk" "$baseUrl/katalog"
$results += Test-Endpoint "Halaman Login Pembeli" "$baseUrl/masuk"
$results += Test-Endpoint "Halaman Register" "$baseUrl/daftar"
$results += Test-Endpoint "Halaman Login Admin" "$baseUrl/admin/masuk"
$results += Test-Endpoint "Daftar Mitra" "$baseUrl/mitra/daftar"
$results += Test-Endpoint "Daftar Bakul" "$baseUrl/bakul/daftar"

Write-Host "`n========================================" -ForegroundColor Cyan
Write-Host "TESTING AKSES TANPA LOGIN (HARUS REDIRECT)" -ForegroundColor Cyan
Write-Host "========================================`n" -ForegroundColor Cyan

# Test endpoint yang butuh autentikasi - harus redirect
$results += Test-Endpoint "Keranjang (butuh login)" "$baseUrl/keranjang" -ExpectedStatus 302
$results += Test-Endpoint "Checkout (butuh login)" "$baseUrl/checkout" -ExpectedStatus 302
$results += Test-Endpoint "Panel Mitra (butuh login)" "$baseUrl/mitra" -ExpectedStatus 302
$results += Test-Endpoint "Panel Bakul (butuh login)" "$baseUrl/bakul" -ExpectedStatus 302
$results += Test-Endpoint "Panel Admin (butuh login)" "$baseUrl/admin" -ExpectedStatus 302

Write-Host "`n========================================" -ForegroundColor Cyan
Write-Host "RINGKASAN HASIL TEST" -ForegroundColor Cyan
Write-Host "========================================`n" -ForegroundColor Cyan

$total = $results.Count
$passed = ($results | Where-Object { $_.Status -eq "PASS" }).Count
$failed = ($results | Where-Object { $_.Status -eq "FAIL" }).Count
$errors = ($results | Where-Object { $_.Status -eq "ERROR" }).Count

Write-Host "Total Tests: $total"
Write-Host "Passed: $passed" -ForegroundColor Green
Write-Host "Failed: $failed" -ForegroundColor Yellow
Write-Host "Errors: $errors" -ForegroundColor Red

Write-Host "`n========================================" -ForegroundColor Cyan
Write-Host "DETAIL HASIL" -ForegroundColor Cyan
Write-Host "========================================`n" -ForegroundColor Cyan

$results | Format-Table -AutoSize

# Export hasil ke file
$results | Export-Csv -Path "test-results-$(Get-Date -Format 'yyyyMMdd-HHmmss').csv" -NoTypeInformation
Write-Host "`nHasil disimpan ke test-results-$(Get-Date -Format 'yyyyMMdd-HHmmss').csv" -ForegroundColor Cyan
