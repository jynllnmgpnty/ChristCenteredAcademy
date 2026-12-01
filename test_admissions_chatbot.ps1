$res = Invoke-WebRequest -Uri "http://127.0.0.1:8000/admissions" -UseBasicParsing
Write-Host "HTTP Status:" $res.StatusCode
Write-Host "Page HTML Length:" $res.Content.Length

# Check 1: FAQ should NOT be present on the admissions page
if ($res.Content.Contains("Frequently Asked Questions") -or $res.Content.Contains("faq-container")) {
    Write-Host " [FAIL] FAQ section is still present in admissions page!" -ForegroundColor Red
} else {
    Write-Host " [PASS] FAQ section was successfully removed from Admissions page." -ForegroundColor Green
}

# Check 2: Verify all handbook admissions details are present
$handbookChecks = @(
    "Admissions &amp; Enrollment",
    "Welcome to the CCA Family",
    "Enrolment as a pupil in CCALCI",
    "Admission Requirements",
    "Kindergarten (Kinder)",
    "Original Birth Certificate",
    "PSA, NSO, or the Local Civil Registrar",
    "Grades 1 to 6",
    "Form 9 (Report Card / Form 138)",
    "Form 10 (Permanent Record / Form 137)",
    "Good Moral Certificate",
    "Old / Returning Pupils",
    "5-Step Enrollment Process",
    "Inquire &amp; Visit",
    "Submit Papers",
    "Assessment",
    "Fee Assessment",
    "Confirmation",
    "Payment Modes &amp; Schemes",
    "Full Payment Plan",
    "Installment Plan",
    "Php 5,000.00",
    "15th day of the month",
    "August 15 through May 15",
    "Financial Discounts &amp; Privileges",
    "Early Enrollee Discounts",
    "June 30",
    "July 30",
    "Sibling Family Discounts",
    "20% discount on Tuition Fee",
    "30% discount on Tuition Fee",
    "Referral Incentive",
    "Php 200.00 deduction",
    "Special Board Grants",
    "Refund &amp; Withdrawal Policy",
    "Before Start of Classes",
    "Php 4,000.00",
    "Within 7 Calendar Days",
    "Beyond 7 to 14 Calendar Days",
    "Beyond 14 to 30 Calendar Days",
    "Beyond 30 Days Onwards",
    "Campus Guidelines for Parents",
    "6:30 AM",
    "5:30 PM",
    "Drop-off &amp; Fetching",
    "Fetcher",
    "Php 200.00",
    "Visitor Dress Code",
    "School &amp; Admissions Calendar"
)

$allPassed = $true
foreach ($c in $handbookChecks) {
    if ($res.Content.Contains($c)) {
        Write-Host " [PASS] Found Handbook Fact: $c" -ForegroundColor Green
    } else {
        Write-Host " [FAIL] Missing Handbook Fact: $c" -ForegroundColor Red
        $allPassed = $false
    }
}

# Check 3: Chatbot queries
Write-Host "`nTesting Chatbot with Admissions FAQs via /api/chatbot/query..." -ForegroundColor Cyan

$botQueries = @(
    "How to enroll",
    "Admission requirements",
    "Tuition payment plan",
    "Sibling discounts",
    "Refund policy",
    "School hours and gate schedule"
)

foreach ($q in $botQueries) {
    $body = @{ message = $q } | ConvertTo-Json
    $botRes = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/chatbot/query" -Method POST -Body $body -ContentType "application/json" -Headers @{"Accept"="application/json"}
    if ($botRes.resolved -eq $true -and $botRes.reply.Length -gt 20) {
        Write-Host " [PASS] Chatbot replied to '$q' (Intent: $($botRes.intent))" -ForegroundColor Green
    } else {
        Write-Host " [FAIL] Chatbot failed for '$q'" -ForegroundColor Red
        $allPassed = $false
    }
}

if ($allPassed) {
    Write-Host "`nALL ADMISSIONS & CHATBOT VERIFICATIONS PASSED!" -ForegroundColor Green
} else {
    Write-Host "`nSOME TESTS FAILED!" -ForegroundColor Red
}
