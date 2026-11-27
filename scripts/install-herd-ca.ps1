<#
.SYNOPSIS
  Installs the Laravel Valet / Herd CA certificate into the Windows trust store
  so all *.test sites (e.g. https://cimhlocal.test) are trusted by Chrome, Edge
  and Firefox without a "Not secure" warning.

.DESCRIPTION
  Herd secures local sites with certificates issued by a private root CA
  ("Laravel Valet CA Self Signed"). The browser only trusts those sites when
  this CA is present in the Windows certificate store. This script installs it
  during client setup.

  By default it installs into the Current User store (no administrator rights
  required). Pass -LocalMachine to install machine-wide (requires an elevated
  PowerShell session).

.PARAMETER CAPath
  Path to the CA certificate (.crt). Defaults to the Herd default location and
  searches a few common paths.

.PARAMETER LocalMachine
  Install into the LocalMachine "Root" store instead of the CurrentUser store.

.EXAMPLE
  .\scripts\install-herd-ca.ps1

.EXAMPLE
  .\scripts\install-herd-ca.ps1 -CAPath "C:\herd\config\valet\CA\LaravelValetCASelfSigned.crt" -LocalMachine
#>

[CmdletBinding()]
param(
  [string]$CAPath = "",
  [switch]$LocalMachine
)

$ErrorActionPreference = 'Stop'

function Find-CACertificate {
  $candidates = @(
    "$env:USERPROFILE\.config\herd\config\valet\CA\LaravelValetCASelfSigned.crt"
    "$env:APPDATA\Herd\config\valet\CA\LaravelValetCASelfSigned.crt"
    "$env:LOCALAPPDATA\Herd\config\valet\CA\LaravelValetCASelfSigned.crt"
    "$env:USERPROFILE\.config\com.tinyapp.DBngin\..\herd\config\valet\CA\LaravelValetCASelfSigned.crt"
  )

  # Any CA file alongside the site certificates also works
  $candidates += Get-ChildItem "$env:USERPROFILE\.config\herd\config\valet\CA\*.crt" -ErrorAction SilentlyContinue | Select-Object -ExpandProperty FullName
  $candidates += Get-ChildItem "$env:USERPROFILE\.config\herd\config\valet\Certificates\*CACert*.crt" -ErrorAction SilentlyContinue | Select-Object -ExpandProperty FullName

  return $candidates | Where-Object { $_ -and (Test-Path -LiteralPath $_) } | Select-Object -First 1
}

try {
  if (-not $CAPath) {
    $CAPath = Find-CACertificate
  }

  if (-not $CAPath -or -not (Test-Path -LiteralPath $CAPath)) {
    throw "CA certificate not found. Provide it with -CAPath or install Herd first."
  }

  $cert = New-Object System.Security.Cryptography.X509Certificates.X509Certificate2
  $cert.Import($CAPath)

  Write-Host "Installing CA: $($cert.Subject)" -ForegroundColor Cyan
  Write-Host "  Thumbprint : $($cert.Thumbprint)"
  Write-Host "  NotAfter   : $($cert.NotAfter.ToString('yyyy-MM-dd'))"

  $storeName   = [System.Security.Cryptography.X509Certificates.StoreName]::Root
  $storeLoc    = if ($LocalMachine) {
    [System.Security.Cryptography.X509Certificates.StoreLocation]::LocalMachine
  } else {
    [System.Security.Cryptography.X509Certificates.StoreLocation]::CurrentUser
  }

  $store = New-Object System.Security.Cryptography.X509Certificates.X509Store($storeName, $storeLoc)
  $store.Open('ReadWrite')

  $existing = $store.Certificates.Find([System.Security.Cryptography.X509Certificates.X509FindType]::FindByThumbprint, $cert.Thumbprint, $false)

  if ($existing.Count -gt 0) {
    Write-Host "CA certificate already installed - nothing to do." -ForegroundColor Green
  } else {
    $store.Add($cert)
    Write-Host "CA certificate installed successfully." -ForegroundColor Green
  }

  $store.Close()
}
catch {
  Write-Host "FAILED: $($_.Exception.Message)" -ForegroundColor Red
  exit 1
}