$rows = @(Import-Csv "$PSScriptRoot/hotspots.csv")
$culture = [System.Globalization.CultureInfo]::InvariantCulture
function Number($value) { ([double]$value).ToString($culture) }
function Escape($value) { [System.Security.SecurityElement]::Escape([string]$value) }

$svg = [System.Collections.Generic.List[string]]::new()
$svg.Add(@"
<svg xmlns="http://www.w3.org/2000/svg" width="1240" height="790" viewBox="0 0 1240 790">
<rect width="1240" height="790" fill="#ffffff"/>
<g font-family="Arial, sans-serif" fill="#172b4d">
<text x="45" y="45" font-size="25" font-weight="bold">Hotspots: частота изменений и сложность</text>
<text x="45" y="76" font-size="15" fill="#52647c">17 файлов · точки с одинаковыми координатами объединены</text>
<rect x="730" y="105" width="475" height="605" rx="12" fill="#f5f7fb"/>
<text x="752" y="136" font-size="18" font-weight="bold">Файлы по номерам точек</text>
<text x="80" y="124" font-size="16">Сумма CCN2 методов</text>
"@)

foreach ($tick in 0..10) {
    $y = 660 - $tick * 49
    $svg.Add("<line x1='100' y1='$y' x2='690' y2='$y' stroke='#e1e7ef'/>")
    $svg.Add("<text x='81' y='$($y + 5)' text-anchor='end' font-size='15'>$tick</text>")
}
foreach ($tick in 0..3) {
    $x = 130 + $tick * 170
    $svg.Add("<line x1='$x' y1='170' x2='$x' y2='660' stroke='#e1e7ef'/>")
    $svg.Add("<text x='$x' y='690' text-anchor='middle' font-size='15'>$tick</text>")
}
$svg.Add("<text x='395' y='729' text-anchor='middle' font-size='16'>Количество коммитов</text>")

$colors = @('#245dcc', '#008577', '#b45309', '#8b3db8', '#be3655', '#436b21', '#087e9b', '#a44b22', '#6954c0', '#376b83', '#727020', '#596579')
$points = $rows | Group-Object commits, ccn2
$pointId = 0
$legendY = 171
foreach ($point in $points) {
    $pointId++
    $row = $point.Group[0]
    $x = Number (130 + [int]$row.commits * 170)
    $y = Number (660 - [int]$row.ccn2 * 49)
    $textY = Number ([double]$y + 5)
    $color = $colors[($pointId - 1) % $colors.Count]
    $title = Escape ($point.Group.file -join ', ')
    $svg.Add("<circle cx='$x' cy='$y' r='13' fill='$color' stroke='white' stroke-width='2'><title>$title</title></circle>")
    $svg.Add("<text x='$x' y='$textY' text-anchor='middle' fill='white' font-size='12' font-weight='bold'>$pointId</text>")
    $svg.Add("<circle cx='765' cy='$($legendY - 5)' r='12' fill='$color'/>")
    $svg.Add("<text x='765' y='$legendY' text-anchor='middle' fill='white' font-size='12' font-weight='bold'>$pointId</text>")
    foreach ($file in $point.Group.file) {
        $name = Escape ([System.IO.Path]::GetFileNameWithoutExtension($file))
        $svg.Add("<text x='788' y='$legendY' font-size='14'>$name</text>")
        $legendY += 24
    }
    $legendY += 9
}
$svg.Add("<text x='45' y='773' font-size='13' fill='#52647c'>Чем правее и выше точка, тем чаще менялся и сложнее файл. Номер связывает точку с легендой.</text>")
$svg.Add('</g></svg>')
[System.IO.File]::WriteAllText("$PSScriptRoot/hotspots.svg", ($svg -join "`n"), [System.Text.UTF8Encoding]::new($true))