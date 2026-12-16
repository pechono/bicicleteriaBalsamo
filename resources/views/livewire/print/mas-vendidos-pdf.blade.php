<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
    h1 { font-size: 16px; margin: 0 0 10px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ccc; padding: 4px 6px; }
    th { background: #eee; text-align: left; }
    td.n { text-align: right; }
</style>
</head>
<body>
    <h1>{{ $titulo }}</h1>
    <table>
        <tr>@foreach ($columnas as $c)<th>{{ $c }}</th>@endforeach</tr>
        @forelse ($filas as $f)
            <tr>
                <td class="n">{{ $f[0] }}</td><td>{{ $f[1] }}</td><td>{{ $f[2] }}</td>
                <td class="n">{{ rtrim(rtrim(number_format($f[3], 2, ',', '.'), '0'), ',') }}</td>
                <td class="n">${{ number_format($f[4], 0, ',', '.') }}</td>
                <td class="n">${{ number_format($f[5], 0, ',', '.') }}</td>
                <td class="n">{{ $f[6] }}</td>
            </tr>
        @empty
            <tr><td colspan="7">Sin ventas en el período.</td></tr>
        @endforelse
    </table>
    <p>Ingresos del período (con descuentos): ${{ number_format($total, 0, ',', '.') }}</p>
</body>
</html>
