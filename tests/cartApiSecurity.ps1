param(
    [string]$BaseUrl = 'http://localhost/Projekter/First-Pro-1'
)

$ErrorActionPreference = 'Stop'
$BaseUrl = $BaseUrl.TrimEnd('/')
$apiUrl = "$BaseUrl/Api/add_to_cart.php"
$tempDirectory = Join-Path ([System.IO.Path]::GetTempPath()) ("flashfood-cart-" + [guid]::NewGuid())
New-Item -ItemType Directory -Path $tempDirectory | Out-Null
$cookieFile = Join-Path $tempDirectory 'cookies.txt'
$bodyFile = Join-Path $tempDirectory 'response.txt'
$passed = 0

try {
    # Use a fresh guest session, separate from the user's browser.
    $homeStatus = & curl.exe -sS -c $cookieFile -b $cookieFile -o $bodyFile -w '%{http_code}' "$BaseUrl/Home/home.php"
    if ($LASTEXITCODE -ne 0 -or $homeStatus -ne '200') {
        throw "Cannot load homepage (HTTP $homeStatus). Check Apache, MySQL and BaseUrl."
    }

    $html = Get-Content -LiteralPath $bodyFile -Raw
    $form = [regex]::Match($html, '(?is)<form\b[^>]*\bdata-ajax-cart\b[^>]*>.*?</form>')
    if (-not $form.Success) {
        throw 'No product cart form was found. Check that the catalog contains a product.'
    }

    $productMatch = [regex]::Match($form.Value, '(?is)name\s*=\s*"product_id"\s+value\s*=\s*"([1-9][0-9]*)"')
    $tokenMatch = [regex]::Match($form.Value, '(?is)name\s*=\s*"csrf_token"\s+value\s*=\s*"([a-f0-9]{64})"')
    if (-not $productMatch.Success -or -not $tokenMatch.Success) {
        throw 'Cannot read product ID and CSRF token from the product form.'
    }

    $productId = $productMatch.Groups[1].Value
    $token = $tokenMatch.Groups[1].Value

    function Test-CartRequest {
        param(
            [string]$Name,
            [string]$Method,
            [int]$ExpectedStatus,
            [string]$ExpectedError = '',
            [string[]]$Fields = @(),
            [int]$ExpectedCount = -1
        )

        $curlArgs = @('-sS', '-c', $cookieFile, '-b', $cookieFile, '-o', $bodyFile,
            '-w', '%{http_code}', '-X', $Method, '-H', 'Accept: application/json')

        foreach ($field in $Fields) {
            $curlArgs += @('--data-urlencode', $field)
        }

        $curlArgs += $apiUrl
        $status = & curl.exe @curlArgs
        if ($LASTEXITCODE -ne 0) {
            throw "$Name failed: curl could not reach the API."
        }

        $response = Get-Content -LiteralPath $bodyFile -Raw | ConvertFrom-Json
        if ([int]$status -ne $ExpectedStatus) {
            throw "$Name failed: expected HTTP $ExpectedStatus, got $status."
        }

        if ($ExpectedError -ne '') {
            if ($response.ok -ne $false -or $response.error -ne $ExpectedError) {
                throw "$Name failed: expected error '$ExpectedError'."
            }
        } elseif ($response.ok -ne $true -or [int]$response.count -ne $ExpectedCount) {
            throw "$Name failed: expected a successful cart count of $ExpectedCount."
        }

        Write-Host "PASS: $Name (HTTP $status)" -ForegroundColor Green
        $script:passed++
    }

    Test-CartRequest -Name 'GET is rejected' -Method GET -ExpectedStatus 405 -ExpectedError method_not_allowed
    Test-CartRequest -Name 'Missing CSRF token is rejected' -Method POST -ExpectedStatus 403 -ExpectedError invalid_csrf_token -Fields @("product_id=$productId", 'qty=1')
    Test-CartRequest -Name 'Forged CSRF token is rejected' -Method POST -ExpectedStatus 403 -ExpectedError invalid_csrf_token -Fields @("product_id=$productId", 'qty=1', 'csrf_token=invalid')
    Test-CartRequest -Name 'Malformed product ID is rejected' -Method POST -ExpectedStatus 400 -ExpectedError invalid_product_id -Fields @("product_id=${productId}abc", 'qty=1', "csrf_token=$token")
    Test-CartRequest -Name 'Array product ID is rejected' -Method POST -ExpectedStatus 400 -ExpectedError invalid_product_id -Fields @("product_id[]=$productId", 'qty=1', "csrf_token=$token")
    Test-CartRequest -Name 'Negative quantity is rejected' -Method POST -ExpectedStatus 400 -ExpectedError invalid_quantity -Fields @("product_id=$productId", 'qty=-1', "csrf_token=$token")
    Test-CartRequest -Name 'Quantity above 99 is rejected' -Method POST -ExpectedStatus 400 -ExpectedError invalid_quantity -Fields @("product_id=$productId", 'qty=100', "csrf_token=$token")
    Test-CartRequest -Name 'Decimal quantity is rejected' -Method POST -ExpectedStatus 400 -ExpectedError invalid_quantity -Fields @("product_id=$productId", 'qty=1.5', "csrf_token=$token")
    Test-CartRequest -Name 'Array quantity is rejected' -Method POST -ExpectedStatus 400 -ExpectedError invalid_quantity -Fields @("product_id=$productId", 'qty[]=1', "csrf_token=$token")
    Test-CartRequest -Name 'Valid guest cart request succeeds with count 1' -Method POST -ExpectedStatus 200 -ExpectedCount 1 -Fields @("product_id=$productId", 'qty=1', "csrf_token=$token")

    Write-Host "$passed / 10 tests passed." -ForegroundColor Green
} finally {
    # Remove only the temporary files from this isolated guest session.
    Remove-Item -LiteralPath $tempDirectory -Recurse -Force
}
