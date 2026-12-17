param(
    [string]$BaseUrl = 'http://localhost:8093'
)

$ErrorActionPreference = 'Stop'
$uri = "$($BaseUrl.TrimEnd('/'))/api/catalogo.php"

function Invoke-CatalogRequest {
    param([string]$Method)

    $responseLines = & curl.exe -sS -i -X $Method $uri
    if ($LASTEXITCODE -ne 0) {
        throw "No se pudo conectar con $uri"
    }

    $response = $responseLines -join "`n"
    $parts = $response -split "`n`n", 2
    if ($parts.Count -ne 2) {
        throw "La respuesta de $Method no contiene cabeceras y body"
    }

    $statusMatch = [regex]::Match($parts[0], 'HTTP/\S+\s+(\d+)')
    if (-not $statusMatch.Success) {
        throw "No se pudo leer el status HTTP de $Method"
    }

    return [pscustomobject]@{
        Status  = [int]$statusMatch.Groups[1].Value
        Headers = $parts[0]
        Body    = $parts[1]
    }
}

$success = Invoke-CatalogRequest -Method 'GET'
if ($success.Status -ne 200) {
    throw "GET debía responder 200 y respondió $($success.Status)"
}
if ($success.Headers -notmatch '(?im)^Content-Type:\s*application/json') {
    throw 'GET no declara Content-Type application/json'
}

$successBody = $success.Body | ConvertFrom-Json
if ($successBody.ok -ne $true -or @($successBody.data).Count -lt 1) {
    throw 'GET no cumple el contrato de éxito o devuelve el catálogo vacío'
}
foreach ($song in $successBody.data) {
    if ($null -eq $song.id -or [string]::IsNullOrWhiteSpace($song.title) -or
        [string]::IsNullOrWhiteSpace($song.artist) -or
        [string]::IsNullOrWhiteSpace($song.audio_path) -or
        [string]::IsNullOrWhiteSpace($song.theme_slug) -or
        [string]::IsNullOrWhiteSpace($song.emotion_slug) -or $song.active -ne $true) {
        throw 'El catálogo contiene una canción con campos incompletos o inactiva'
    }
}

$rejected = Invoke-CatalogRequest -Method 'POST'
if ($rejected.Status -ne 405) {
    throw "POST debía responder 405 y respondió $($rejected.Status)"
}
if ($rejected.Headers -notmatch '(?im)^Allow:\s*GET\s*$') {
    throw 'La respuesta 405 no anuncia Allow: GET'
}

$errorBody = $rejected.Body | ConvertFrom-Json
if ($errorBody.ok -ne $false -or
    $errorBody.error.code -ne 'method_not_allowed' -or
    [string]::IsNullOrWhiteSpace($errorBody.error.message)) {
    throw 'POST no cumple el contrato JSON de error'
}

Write-Output "OK: GET 200 con $(@($successBody.data).Count) canciones y POST 405 con contrato de error."
