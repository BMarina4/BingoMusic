param(
    [string]$BaseUrl = 'http://localhost:8093'
)

$ErrorActionPreference = 'Stop'
$uri = "$($BaseUrl.TrimEnd('/'))/api/disponibilidad.php"
$sessionUri = "$($BaseUrl.TrimEnd('/'))/api/session.php"
$webSession = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$session = Invoke-WebRequest -Uri $sessionUri -Method GET -WebSession $webSession -UseBasicParsing
$csrf = ($session.Content | ConvertFrom-Json).data.csrf_token

function Invoke-AvailabilityRequest {
    param([string]$Body)

    try {
        $response = Invoke-WebRequest -Uri $uri -Method POST `
            -WebSession $webSession -Headers @{ 'X-CSRF-Token' = $csrf } `
            -ContentType 'application/json' -Body $Body -UseBasicParsing
        return [pscustomobject]@{
            Status = [int]$response.StatusCode
            Body   = $response.Content
        }
    } catch {
        $webResponse = $_.Exception.Response
        if ($null -eq $webResponse) {
            throw "No se pudo conectar con $uri. $($_.Exception.Message)"
        }

        $responseBody = $_.ErrorDetails.Message
        if ([string]::IsNullOrWhiteSpace($responseBody)) {
            $reader = New-Object System.IO.StreamReader($webResponse.GetResponseStream())
            try {
                $responseBody = $reader.ReadToEnd()
            } finally {
                $reader.Dispose()
            }
        }

        return [pscustomobject]@{
            Status = [int]$webResponse.StatusCode
            Body   = $responseBody
        }
    }
}

function Assert-ApiResponse {
    param(
        [pscustomobject]$Response,
        [int]$ExpectedStatus,
        [string]$ExpectedCode
    )

    if ($Response.Status -ne $ExpectedStatus) {
        throw "Se esperaba HTTP $ExpectedStatus y se recibió $($Response.Status)"
    }

    $body = $Response.Body | ConvertFrom-Json
    if ($ExpectedStatus -eq 200) {
        if ($body.ok -ne $true -or $body.data.modo -ne 'simple' -or
            $body.data.total_sorteo -ne 9 -or $body.data.disponible -ne $true) {
            throw 'El POST válido no devuelve el contrato de éxito esperado'
        }
    } elseif ($body.ok -ne $false -or $body.error.code -ne $ExpectedCode -or
        [string]::IsNullOrWhiteSpace($body.error.message)) {
        throw "La respuesta de error no cumple el contrato esperado ($ExpectedCode)"
    }
}

$valid = Invoke-AvailabilityRequest -Body '{"modo":"simple","emociones":["calma"],"temas":[],"total_sorteo":9}'
Assert-ApiResponse -Response $valid -ExpectedStatus 200 -ExpectedCode ''

$invalidEmotion = Invoke-AvailabilityRequest -Body '{"modo":"simple","emociones":["feliz"],"temas":[],"total_sorteo":9}'
Assert-ApiResponse -Response $invalidEmotion -ExpectedStatus 422 -ExpectedCode 'invalid_emotions'

$missingEmotion = Invoke-AvailabilityRequest -Body '{"modo":"simple","emociones":[],"temas":[],"total_sorteo":9}'
Assert-ApiResponse -Response $missingEmotion -ExpectedStatus 422 -ExpectedCode 'invalid_emotions'

$invalidThemes = Invoke-AvailabilityRequest -Body '{"modo":"simple","emociones":["calma"],"temas":"cine","total_sorteo":9}'
Assert-ApiResponse -Response $invalidThemes -ExpectedStatus 422 -ExpectedCode 'invalid_themes'

$invalidSize = Invoke-AvailabilityRequest -Body '{"modo":"simple","emociones":["calma"],"temas":[],"total_sorteo":8}'
Assert-ApiResponse -Response $invalidSize -ExpectedStatus 422 -ExpectedCode 'invalid_draw_size'

$malformedJson = Invoke-AvailabilityRequest -Body 'hola'
Assert-ApiResponse -Response $malformedJson -ExpectedStatus 400 -ExpectedCode 'invalid_json'

$jsonArray = Invoke-AvailabilityRequest -Body '[]'
Assert-ApiResponse -Response $jsonArray -ExpectedStatus 400 -ExpectedCode 'invalid_json'

Write-Output 'OK: disponibilidad válida 200; filtros/tamaño inválidos 422; body inválido 400.'
