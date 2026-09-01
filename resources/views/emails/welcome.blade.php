<x-mail-shell
    heading="¡Bienvenido, {{ $name }}!"
    :url="$loginUrl"
    urlLabel="Entrar al portal"
    preheader="Tu cuenta del Editor de Diagramas ya está lista.">

    <p style="margin:0 0 12px;">Tu cuenta en <strong>Editor de Diagramas</strong> (NETJER Networks) se creó correctamente. Recibes este correo porque te registraste en el portal.</p>

    <p style="margin:0 0 12px;">Con la plataforma puedes:</p>
    <ul style="margin:0 0 12px;padding-left:20px;color:#334155;">
        <li style="margin-bottom:4px;">Diseñar topologías de red en el <strong>editor 2D</strong> (equipos, puertos, capas y conexiones).</li>
        <li style="margin-bottom:4px;">Visualizarlas en un <strong>visor 3D</strong> isométrico para tus presentaciones.</li>
        <li>Organizar todo por cliente y exportar a <strong>PDF</strong>.</li>
    </ul>

    <p style="margin:0;">Ingresa con tu correo y la contraseña que definiste:</p>
</x-mail-shell>
