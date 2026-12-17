param(
    [string]$BaseUrl = 'http://localhost:8093'
)

$ErrorActionPreference = 'Stop'
$uri = "$($BaseUrl.TrimEnd('/'))/api/disponibilidad.php"

function Invoke-AvailabilityRequest {
    param([string]$Body)

    try {
        $response = Invoke-WebRequest -Uri $uri -Method POST `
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
        if ($body.ok -ne $true -or $body.data.emotion -ne 'calma' -or
            @($body.data.themes).Count -ne 1 -or $body.data.themes[0] -ne 'cine') {
            throw 'El POST válido no devuelve el contrato de éxito esperado'
        }
    } elseif ($body.ok -ne $false -or $body.error.code -ne $ExpectedCode -or
        [string]::IsNullOrWhiteSpace($body.error.message)) {
        throw "La respuesta de error no cumple el contrato esperado ($ExpectedCode)"
    }
}

$valid = Invoke-AvailabilityRequest -Body '{"emotion":"calma","themes":["cine"]}'
Assert-ApiResponse -Response $valid -ExpectedStatus 200 -ExpectedCode ''

$invalidEmotion = Invoke-AvailabilityRequest -Body '{"emotion":"feliz"}'
Assert-ApiResponse -Response $invalidEmotion -ExpectedStatus 422 -ExpectedCode 'invalid_emotion'

$missingEmotion = Invoke-AvailabilityRequest -Body '{}'
Assert-ApiResponse -Response $missingEmotion -ExpectedStatus 422 -ExpectedCode 'invalid_emotion'

$invalidThemes = Invoke-AvailabilityRequest -Body '{"emotion":"calma","themes":"cine"}'
Assert-ApiResponse -Response $invalidThemes -ExpectedStatus 422 -ExpectedCode 'invalid_theme'

$malformedJson = Invoke-AvailabilityRequest -Body 'hola'
Assert-ApiResponse -Response $malformedJson -ExpectedStatus 400 -ExpectedCode 'invalid_json'

$jsonArray = Invoke-AvailabilityRequest -Body '[]'
Assert-ApiResponse -Response $jsonArray -ExpectedStatus 400 -ExpectedCode 'invalid_json'

Write-Output 'OK: POST válido 200; emoción/tema inválidos 422; body inválido 400.'
