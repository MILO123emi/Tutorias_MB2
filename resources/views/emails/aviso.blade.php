<!DOCTYPE html>
<html lang="es">
<body style="margin: 0; padding: 24px; background: #f4f6fb; font-family: Arial, sans-serif; color: #222;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 28px; border-top: 6px solid #f5c400;">
        <p style="margin: 0 0 4px; font-size: 13px; color: #1d3a8a; font-weight: bold;">Magnus Academy · UNICAH</p>
        <h2 style="margin: 0 0 16px; color: #1d3a8a;">{{ $titulo }}</h2>
        <p>Hola, {{ $nombre }}.</p>
        <p style="white-space: pre-line;">{{ $mensaje }}</p>
        @if ($detalles)
            <table role="presentation" style="width: 100%; border-collapse: collapse; margin: 16px 0;">
                @foreach ($detalles as $etiqueta => $valor)
                    <tr>
                        <td style="padding: 8px 12px 8px 0; font-weight: bold; vertical-align: top; white-space: nowrap;">{{ $etiqueta }}</td>
                        <td style="padding: 8px 0; white-space: pre-line;">{{ $valor }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
        <p style="margin: 24px 0;">
            <a href="{{ $enlace }}" style="background: #1d3a8a; color: #ffffff; padding: 12px 20px; border-radius: 8px; text-decoration: none; font-weight: bold;">Abrir Magnus Academy</a>
        </p>
        <p style="font-size: 12px; color: #666;">También puede ver este aviso en la app. Este correo se envió de forma automática; no lo responda.</p>
    </div>
</body>
</html>
