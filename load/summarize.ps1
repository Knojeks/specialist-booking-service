$culture = [System.Globalization.CultureInfo]::InvariantCulture

function Number($value) {
    ([double]$value).ToString('F3', $culture)
}

$rows = @(
    foreach ($phase in @('before', 'after')) {
        foreach ($run in 1..3) {
            $path = "$PSScriptRoot/results/$phase-$run.json"
            $result = Get-Content -LiteralPath $path -Raw |
                ConvertFrom-Json

            $metrics = $result.metrics
            $duration = $metrics.http_req_duration

            [pscustomobject]@{
                phase = $phase
                run = $run
                requests = $metrics.http_reqs.count
                rps = Number $metrics.http_reqs.rate
                avg_ms = Number $duration.avg
                p50_ms = Number $duration.med
                p95_ms = Number $duration.'p(95)'
                p99_ms = Number $duration.'p(99)'
                errors_percent = Number (
                    $metrics.http_req_failed.value * 100
                )
                dropped_iterations = $metrics.dropped_iterations.count
            }
        }
    }
)

$rows | Export-Csv "$PSScriptRoot/results/comparison.csv" `
    -NoTypeInformation -Encoding UTF8

$rows | Format-Table -AutoSize