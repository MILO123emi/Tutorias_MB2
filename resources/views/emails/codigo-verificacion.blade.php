<!DOCTYPE html>
<html lang="es">
<body style="font-family: Arial, sans-serif; color: #222;">
    <h2>Tutorías de becados</h2>

    @if ($tipo === 'RECUPERAR_PASS')
        <p>Use este código para restablecer su contraseña:</p>
    @elseif ($tipo === 'REVALIDAR_CORREO')
        <p>Use este código para confirmar su correo, como cada año:</p>
    @else
        <p>Use este código para verificar su correo:</p>
    @endif

    <p style="font-size: 32px; letter-spacing: 6px; font-weight: bold;">{{ $codigo }}</p>

    <p>El código vence en {{ $minutos }} minutos. Si no lo pediste tú, ignora este mensaje.</p>
</body>
</html>