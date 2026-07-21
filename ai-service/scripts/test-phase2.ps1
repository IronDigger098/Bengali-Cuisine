# Phase 2 smoke test. Run from the ai-service folder:  .\scripts\test-phase2.ps1
$ErrorActionPreference = "Stop"

$token = (Select-String -Path .env -Pattern '^INTERNAL_API_TOKEN=').Line.Split('=')[1]
$headers = @{ "X-Internal-Token" = $token; "Content-Type" = "application/json" }
$base = "http://localhost:8001"

Write-Host "`n--- 1. Index a sample dish ---" -ForegroundColor Cyan
$dish = @{
    id          = 9999
    name        = "Shorshe Ilish (TEST)"
    slug        = "shorshe-ilish-test"
    category    = "non-veg"
    description = "Hilsa fish steamed in a sharp mustard gravy - the most iconic Bengali fish dish."
    ingredients = "4 pieces ilish (hilsa) fish`n4 tbsp mustard oil`n4 green chilies`n1/2 cup water"
    spices      = "3 tbsp black mustard paste`n1 tsp turmeric powder`nsalt to taste"
    steps       = "Marinate the fish with salt and turmeric for 15 minutes.`nGrind mustard seeds with green chili and a pinch of salt.`nHeat mustard oil until it just smokes, then cool slightly.`nMix mustard paste with water and pour into the pan.`nSlide in the fish pieces and simmer gently for 10 minutes without stirring.`nFinish with a drizzle of raw mustard oil and slit green chilies."
    prep_time_minutes = 20
    cook_time_minutes = 15
    servings    = 4
    difficulty  = "medium"
} | ConvertTo-Json
Invoke-RestMethod -Uri "$base/index/dish" -Method Post -Headers $headers -Body $dish | ConvertTo-Json

Write-Host "`n--- 2. Stats (expect 24 knowledge + ~5 dish chunks) ---" -ForegroundColor Cyan
Invoke-RestMethod -Uri "$base/index/stats" -Headers $headers | ConvertTo-Json

Write-Host "`n--- 3. Search in English ---" -ForegroundColor Cyan
$q = @{ query = "I have no yogurt, what can I use?"; top_k = 3; doc_types = @("knowledge") } | ConvertTo-Json
(Invoke-RestMethod -Uri "$base/search" -Method Post -Headers $headers -Body $q).hits |
    ForEach-Object { "{0:N3}  {1}" -f $_.score, $_.text.Substring(0, [Math]::Min(90, $_.text.Length)) }

Write-Host "`n--- 4. Search in Banglish ---" -ForegroundColor Cyan
$q = @{ query = "amar doi nai"; top_k = 3; doc_types = @("knowledge") } | ConvertTo-Json
(Invoke-RestMethod -Uri "$base/search" -Method Post -Headers $headers -Body $q).hits |
    ForEach-Object { "{0:N3}  {1}" -f $_.score, $_.text.Substring(0, [Math]::Min(90, $_.text.Length)) }

Write-Host "`n--- 5. Search in Bangla ---" -ForegroundColor Cyan
$q = @{ query = "আমার পেঁয়াজ নেই"; top_k = 3; doc_types = @("knowledge") } | ConvertTo-Json
$body = [System.Text.Encoding]::UTF8.GetBytes($q)
(Invoke-RestMethod -Uri "$base/search" -Method Post -Headers $headers -Body $body).hits |
    ForEach-Object { "{0:N3}  {1}" -f $_.score, $_.text.Substring(0, [Math]::Min(90, $_.text.Length)) }

Write-Host "`n--- 6. Search scoped to the test dish ---" -ForegroundColor Cyan
$q = @{ query = "how long to marinate the fish"; top_k = 2; dish_id = 9999 } | ConvertTo-Json
(Invoke-RestMethod -Uri "$base/search" -Method Post -Headers $headers -Body $q).hits |
    ForEach-Object { "{0:N3}  [{1}]  {2}" -f $_.score, $_.metadata.doc_type, $_.text.Substring(0, [Math]::Min(80, $_.text.Length)) }

Write-Host "`n--- 7. Clean up the test dish ---" -ForegroundColor Cyan
Invoke-RestMethod -Uri "$base/index/dish/9999" -Method Delete -Headers $headers | ConvertTo-Json

Write-Host "`nPhase 2 smoke test finished." -ForegroundColor Green
