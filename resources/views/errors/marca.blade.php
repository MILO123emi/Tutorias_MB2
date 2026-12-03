<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') - Tutorías UNICAH</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    {{-- Estilos en línea: la página debe verse aunque fallen los archivos compilados. --}}
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px;
            font-family: "Plus Jakarta Sans Variable", ui-sans-serif, system-ui, sans-serif;
            color: #071a4d; background: linear-gradient(160deg, #071a4d 0%, #0b2a7a 45%, #1240b5 100%);
        }
        main {
            width: 100%; max-width: 440px; background: #fff; border-radius: 24px;
            padding: 32px 28px; text-align: center; box-shadow: 0 24px 60px rgba(7, 26, 77, .35);
        }
        img { width: 140px; height: auto; }
        .codigo {
            display: inline-block; margin-top: 12px; padding: 4px 12px; border-radius: 999px;
            background: #fff3cc; color: #7a5600; font-weight: 700; font-size: 13px; letter-spacing: .04em;
        }
        h1 { margin: 14px 0 8px; font-size: 24px; line-height: 1.25; }
        p { margin: 0; color: #475569; line-height: 1.55; }
        .acciones { margin-top: 24px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        a {
            display: inline-flex; align-items: center; justify-content: center; min-height: 44px;
            padding: 0 20px; border-radius: 12px; font-weight: 700; text-decoration: none;
        }
        .principal { background: #ffc21f; color: #071a4d; }
        .secundario { border: 2px solid #c3d3f7; color: #1240b5; }
        a:focus-visible { outline: 3px solid #2f6bff; outline-offset: 2px; }
    </style>
</head>
<body>
    <main>
        <img src="/images/magnuspensando1.webp" alt="" width="140" height="140">
        <div><span class="codigo">Error @yield('codigo')</span></div>
        <h1>@yield('titulo')</h1>
        <p>@yield('mensaje')</p>
        <div class="acciones">
            <a class="principal" href="{{ url('/') }}">Ir al inicio</a>
            @hasSection('sin_volver')
            @else
                <a class="secundario" href="{{ url()->previous() === url()->current() ? url('/') : url()->previous() }}">Volver</a>
            @endif
        </div>
    </main>
</body>
</html>
