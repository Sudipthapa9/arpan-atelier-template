param(
    [string]$ProductDir = ".\uploads\products",
    [int]$MaxSize = 900,
    [long]$Quality = 82
)

Add-Type -AssemblyName System.Drawing

$jpegCodec = [System.Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() |
    Where-Object { $_.MimeType -eq "image/jpeg" }

$encoder = [System.Drawing.Imaging.Encoder]::Quality
$encoderParameters = New-Object System.Drawing.Imaging.EncoderParameters(1)
$encoderParameters.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter($encoder, $Quality)

$converted = @()

Get-ChildItem -Path $ProductDir -File |
    Where-Object { $_.Extension -match '^\.(png|jpg|jpeg)$' -and $_.Name -like 'arpan-*' } |
    ForEach-Object {
        $source = $_
        $targetName = [System.IO.Path]::GetFileNameWithoutExtension($source.Name) + ".jpg"
        $targetPath = Join-Path $source.DirectoryName $targetName

        $image = [System.Drawing.Image]::FromFile($source.FullName)
        try {
            $scale = [Math]::Min(1, $MaxSize / [Math]::Max($image.Width, $image.Height))
            $width = [Math]::Max(1, [int]($image.Width * $scale))
            $height = [Math]::Max(1, [int]($image.Height * $scale))

            $bitmap = New-Object System.Drawing.Bitmap($width, $height)
            try {
                $graphics = [System.Drawing.Graphics]::FromImage($bitmap)
                try {
                    $graphics.Clear([System.Drawing.Color]::FromArgb(248, 245, 239))
                    $graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
                    $graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
                    $graphics.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
                    $graphics.DrawImage($image, 0, 0, $width, $height)
                } finally {
                    $graphics.Dispose()
                }

                $bitmap.Save($targetPath, $jpegCodec, $encoderParameters)
                $converted += [PSCustomObject]@{
                    OldName = $source.Name
                    NewName = $targetName
                    OldBytes = $source.Length
                    NewBytes = (Get-Item $targetPath).Length
                }
            } finally {
                $bitmap.Dispose()
            }
        } finally {
            $image.Dispose()
        }
    }

$converted | Sort-Object OldName | Format-Table -AutoSize
$oldTotal = ($converted | Measure-Object OldBytes -Sum).Sum
$newTotal = ($converted | Measure-Object NewBytes -Sum).Sum
Write-Output "Converted $($converted.Count) images. Old bytes: $oldTotal New bytes: $newTotal"
