# Test Chatbot Formality, Grade Level Clarification, and Follow-Up Resolution

Write-Host "===============================================================" -ForegroundColor Yellow
Write-Host "CCA Chatbot Formality and Grade-Level Clarification Test Suite" -ForegroundColor Yellow
Write-Host "===============================================================" -ForegroundColor Yellow

$allPassed = $true

# Test 1: General English Enrollment Inquiry
Write-Host "`n--- TEST 1: General English Enrollment Inquiry ('How to enroll?') ---" -ForegroundColor Cyan
$body1 = @{ message = "How to enroll?" } | ConvertTo-Json
try {
    $res1 = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/chatbot/query" -Method POST -Body $body1 -ContentType "application/json" -Headers @{"Accept"="application/json"}
    Write-Host "Intent: $($res1.intent)" -ForegroundColor Gray
    Write-Host "Reply:`n$($res1.reply)" -ForegroundColor White
    Write-Host "Suggestions: $($res1.suggestions -join ', ')" -ForegroundColor DarkCyan

    if ($res1.intent -eq 'enrollment_grade_clarification' -and $res1.reply.Contains("which specific grade level or category")) {
        Write-Host " [PASS] Chatbot correctly and formally asked for the grade level / category." -ForegroundColor Green
    } else {
        Write-Host " [FAIL] Expected enrollment_grade_clarification intent and grade inquiry prompt." -ForegroundColor Red
        $allPassed = $false
    }
} catch {
    Write-Host " [FAIL] Request error: $_" -ForegroundColor Red
    $allPassed = $false
}

# Test 2: Multi-turn Follow-up Response ('Grade 1')
Write-Host "`n--- TEST 2: Multi-turn Follow-up ('Grade 1') with Conversation ID ---" -ForegroundColor Cyan
$body2 = @{ message = "Grade 1"; conversationId = $res1.conversationId } | ConvertTo-Json
try {
    $res2 = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/chatbot/query" -Method POST -Body $body2 -ContentType "application/json" -Headers @{"Accept"="application/json"}
    Write-Host "Intent: $($res2.intent)" -ForegroundColor Gray
    Write-Host "Reply:`n$($res2.reply)" -ForegroundColor White
    Write-Host "Suggestions: $($res2.suggestions -join ', ')" -ForegroundColor DarkCyan

    if ($res2.intent -eq 'grade_specific_enrollment' -and $res2.reply.Contains("Grade 1 (Elementary)")) {
        Write-Host " [PASS] Chatbot successfully retained context and provided Grade 1 requirements." -ForegroundColor Green
    } else {
        Write-Host " [FAIL] Expected grade_specific_enrollment intent for Grade 1." -ForegroundColor Red
        $allPassed = $false
    }
} catch {
    Write-Host " [FAIL] Request error: $_" -ForegroundColor Red
    $allPassed = $false
}

# Test 3: Tagalog General Enrollment Inquiry ('Paano po mag-enroll?')
Write-Host "`n--- TEST 3: Tagalog General Enrollment ('Paano po mag-enroll?') ---" -ForegroundColor Cyan
$body3 = @{ message = "Paano po mag-enroll sa CCA?" } | ConvertTo-Json
try {
    $res3 = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/chatbot/query" -Method POST -Body $body3 -ContentType "application/json" -Headers @{"Accept"="application/json"}
    Write-Host "Intent: $($res3.intent)" -ForegroundColor Gray
    Write-Host "Reply:`n$($res3.reply)" -ForegroundColor White
    Write-Host "Suggestions: $($res3.suggestions -join ', ')" -ForegroundColor DarkCyan

    if ($res3.intent -eq 'enrollment_grade_clarification' -and $res3.reply.Contains("Magandang araw po") -and $res3.reply.Contains("aling baitang")) {
        Write-Host " [PASS] Chatbot responded in polite formal Tagalog asking for the grade level." -ForegroundColor Green
    } else {
        Write-Host " [FAIL] Expected polite Tagalog clarification with 'po'." -ForegroundColor Red
        $allPassed = $false
    }
} catch {
    Write-Host " [FAIL] Request error: $_" -ForegroundColor Red
    $allPassed = $false
}

# Test 4: Direct Kindergarten Inquiry ('What are the requirements for Kindergarten?')
Write-Host "`n--- TEST 4: Direct Kindergarten Inquiry ('What are the requirements for Kindergarten?') ---" -ForegroundColor Cyan
$body4 = @{ message = "What are the requirements for Kindergarten?" } | ConvertTo-Json
try {
    $res4 = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/chatbot/query" -Method POST -Body $body4 -ContentType "application/json" -Headers @{"Accept"="application/json"}
    Write-Host "Intent: $($res4.intent)" -ForegroundColor Gray
    Write-Host "Reply:`n$($res4.reply)" -ForegroundColor White

    if ($res4.reply.Contains("Kindergarten") -and $res4.reply.Contains("Birth Certificate")) {
        Write-Host " [PASS] Chatbot provided specific Kindergarten admission details and steps." -ForegroundColor Green
    } else {
        Write-Host " [FAIL] Expected Kindergarten specific requirements." -ForegroundColor Red
        $allPassed = $false
    }
} catch {
    Write-Host " [FAIL] Request error: $_" -ForegroundColor Red
    $allPassed = $false
}

# Test 5: General Tuition Inquiry ('How much is the tuition fee?')
Write-Host "`n--- TEST 5: General Tuition Inquiry ('How much is the tuition fee?') ---" -ForegroundColor Cyan
$body5 = @{ message = "How much is the tuition fee?" } | ConvertTo-Json
try {
    $res5 = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/chatbot/query" -Method POST -Body $body5 -ContentType "application/json" -Headers @{"Accept"="application/json"}
    Write-Host "Intent: $($res5.intent)" -ForegroundColor Gray
    Write-Host "Reply:`n$($res5.reply)" -ForegroundColor White

    if ($res5.intent -eq 'tuition_overview' -and $res5.reply.Contains("Php 5,000.00") -and $res5.reply.Contains("which grade level")) {
        Write-Host " [PASS] Chatbot provided formal tuition details and asked for the grade level." -ForegroundColor Green
    } else {
        Write-Host " [FAIL] Expected formal tuition breakdown and grade inquiry." -ForegroundColor Red
        $allPassed = $false
    }
} catch {
    Write-Host " [FAIL] Request error: $_" -ForegroundColor Red
    $allPassed = $false
}

Write-Host "`n===============================================================" -ForegroundColor Yellow
if ($allPassed) {
    Write-Host "ALL CHATBOT FORMALITY AND GRADE-LEVEL TESTS PASSED!" -ForegroundColor Green
} else {
    Write-Host "SOME TESTS FAILED!" -ForegroundColor Red
}
Write-Host "===============================================================" -ForegroundColor Yellow
