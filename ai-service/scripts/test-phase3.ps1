# Phase 3 chat test. Run from ai-service:  .\scripts\test-phase3.ps1 *> phase3-output.txt
$ErrorActionPreference = "Stop"

$token = (Select-String -Path .env -Pattern '^INTERNAL_API_TOKEN=').Line.Split('=')[1]
$headers = @{ "X-Internal-Token" = $token; "Content-Type" = "application/json; charset=utf-8" }
$base = "http://localhost:8001"

$dish = @{
    id          = 9999
    name        = "Shorshe Ilish (TEST)"
    slug        = "shorshe-ilish-test"
    category    = "non-veg"
    description = "Hilsa fish steamed in a sharp mustard gravy."
    ingredients = "4 pieces ilish (hilsa) fish`n4 tbsp mustard oil`n4 green chilies`n1/2 cup water"
    spices      = "3 tbsp black mustard paste`n1 tsp turmeric powder`nsalt to taste"
    steps       = "Marinate the fish with salt and turmeric for 15 minutes.`nGrind mustard seeds with green chili and a pinch of salt.`nHeat mustard oil until it just smokes, then cool slightly.`nMix mustard paste with water and pour into the pan.`nSlide in the fish pieces and simmer gently for 10 minutes without stirring.`nFinish with a drizzle of raw mustard oil and slit green chilies."
    prep_time_minutes = 20
    cook_time_minutes = 15
    servings    = 4
    difficulty  = "medium"
}

function Ask($label, $body) {
    Write-Host "`n=== $label ===" -ForegroundColor Cyan
    Write-Host ("USER: " + $body.message)
    $json = [System.Text.Encoding]::UTF8.GetBytes(($body | ConvertTo-Json -Depth 6))
    $r = Invoke-RestMethod -Uri "$base/chat" -Method Post -Headers $headers -Body $json
    Write-Host ("AI  [" + $r.language + ", kb_hits=" + $r.retrieved + ", query='" + $r.normalized_query + "']")
    Write-Host ("     " + $r.reply)
    if ($r.new_constraints.Count -gt 0) { Write-Host ("NEW CONSTRAINTS: " + ($r.new_constraints -join ", ")) -ForegroundColor Yellow }
    # Free tier: 5 requests/min and each chat = 2 Gemini calls. Pace ourselves.
    Start-Sleep -Seconds 30
    return $r
}

Ask "1. Recipe fact (EN) - must come from recipe, not general knowledge" @{
    message = "How long should I marinate the fish?"
    session_id = "test"; dish = $dish
}

Ask "2. Banglish + constraint extraction" @{
    message = "amar mustard oil nai, ki korbo?"
    session_id = "test"; dish = $dish
}

Ask "3. Constraint memory - must NOT suggest mustard oil" @{
    message = "What oil should I finish the dish with at the end?"
    session_id = "test"; dish = $dish
    constraints = @("no mustard oil")
}

Ask "4. Cooking mistake" @{
    message = "My gravy became too watery, help!"
    session_id = "test"; dish = $dish
}

Ask "5. Step mode - what's next after step 3" @{
    message = "done, what's next?"
    session_id = "test"; dish = $dish
    current_step = 3; total_steps = 6
    history = @(
        @{ role = "user"; content = "I'm on step 3" },
        @{ role = "assistant"; content = "Step 3: Heat mustard oil until it just smokes, then cool slightly." }
    )
}

Ask "6. Off-recipe question - should use general knowledge and say so" @{
    message = "Can I serve this with luchi instead of rice?"
    session_id = "test"; dish = $dish
}

Write-Host "`nPhase 3 test finished." -ForegroundColor Green
