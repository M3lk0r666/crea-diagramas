<x-mail-shell
    heading="Te compartieron un diagrama"
    :url="$openUrl"
    urlLabel="Abrir diagrama"
    preheader="{{ $sharedBy }} te compartió un diagrama en el Editor de Diagramas.">

    <p style="margin:0 0 12px;"><strong>{{ $sharedBy }}</strong> te compartió el diagrama
        <strong>{{ $diagramName }}</strong> con permiso de
        <strong>{{ $permission === 'edit' ? 'edición' : 'lectura' }}</strong>.</p>

    <p style="margin:0 0 12px;">Recibes este correo porque tienes una cuenta en el portal <strong>Editor de Diagramas</strong> de NETJER Networks y otro usuario te dio acceso a este diagrama.</p>

    <p style="margin:0;">Ábrelo desde el portal:</p>
</x-mail-shell>
