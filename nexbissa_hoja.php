<?php
/**
 * NEXBISSA · Reenvío de las solicitudes web a la hoja «Expedientes» (Google Apps Script).
 * Se incluye desde enviar.php DESPUÉS de validar el formulario y enviar el correo.
 * Si Google no responde, la web sigue funcionando: el error solo se anota en el log de PHP.
 * Versión 1.1 · 07/11/2026 (también recibe las solicitudes del área privada)
 */

const NXB_HOJA_URL   = 'https://script.google.com/macros/s/AKfycbxgCcue36AcpRtNMYTX9GSAnMq9FeKYhsmPNlPQPGVs_qvejAaX3s8Zxs_pnSveQ79G/exec';
const NXB_HOJA_TOKEN = '4bf5beb0f58b42b391ec1e319460a3e0';

function nxb_etiqueta($campo, $valor) {
    static $L = [
        'rol' => ['promotor' => 'Fundador o promotor', 'directivo' => 'Directivo con poder de decisión', 'intermediario' => 'Asesor o intermediario'],
        'sector' => ['energia' => 'Energía y recursos naturales', 'infraestructura' => 'Infraestructuras e industria', 'tecnologia' => 'Tecnología y negocio digital',
                     'logistica' => 'Logística y suministro', 'startups' => 'Startups', 'crecimiento' => 'Crecimiento y expansión', 'otro' => 'Otro'],
        'fase' => ['idea' => 'Idea o diseño', 'piloto' => 'Prototipo o piloto', 'ingresos' => 'Primeros ingresos', 'crecimiento' => 'En crecimiento',
                   'industrial' => 'Proyecto industrial o de infraestructura en desarrollo'],
        'mercado' => ['menos-10m' => '< 10 M USD', '10-100m' => '10 – 100 M USD', '100m-1b' => '100 – 1.000 M USD', 'mas-1b' => '> 1.000 M USD'],
        'fuente_mercado' => ['terceros' => 'estudio de terceros o datos oficiales', 'propio' => 'estudio propio documentado', 'estimacion' => 'estimación propia'],
        'perfil' => ['grupo' => 'Grupo empresarial o corporación', 'empresa' => 'Empresa mediana o grande', 'family-office' => 'Family office con actividad empresarial',
                     'operador' => 'Operador industrial o técnico', 'otro' => 'Otro'],
        'capacidad' => ['menos-1m' => '< 1 M USD', '1-5m' => '1 – 5 M USD', '5-25m' => '5 – 25 M USD', '25-100m' => '25 – 100 M USD', 'mas-100m' => '> 100 M USD'],
        'colaboracion' => ['alianza' => 'Alianza comercial', 'distribucion' => 'Distribución o suministro', 'jv' => 'Joint venture o empresa conjunta',
                           'entrada' => 'Entrada en un nuevo mercado', 'operador' => 'Socio industrial u operador en proyectos'],
        'horizonte' => ['menos-3m' => '< 3 meses', '3-12m' => '3 – 12 meses', 'mas-12m' => '> 12 meses'],
        'busca' => ['socio' => 'Socio estratégico', 'industrial' => 'Socio industrial u operador', 'distribucion' => 'Distribución o suministro', 'clientes' => 'Clientes o pilotos'],
    ];
    if (is_array($valor)) {
        return implode(', ', array_map(function ($v) use ($campo) { return nxb_etiqueta($campo, $v); }, $valor));
    }
    $valor = trim((string) $valor);
    return $L[$campo][$valor] ?? $valor;
}

function nxb_reenviar_a_hoja(array $p) {
    $v = function ($k) use ($p) { return isset($p[$k]) ? $p[$k] : ''; };
    $empresa = ($v('tipo') === 'empresa');

    $extra = [];
    if ($empresa) {
        if ($v('descripcion')) $extra[] = trim($v('descripcion'));
        if ($v('perfil'))      $extra[] = 'Perfil: ' . nxb_etiqueta('perfil', $v('perfil'));
        if ($v('capacidad'))   $extra[] = 'Capacidad declarada: ' . nxb_etiqueta('capacidad', $v('capacidad'));
        if ($v('horizonte'))   $extra[] = 'Horizonte: ' . nxb_etiqueta('horizonte', $v('horizonte'));
        if ($v('mercados'))    $extra[] = 'Mercados: ' . nxb_etiqueta('mercados', $v('mercados'));
        if ($v('experiencia')) $extra[] = 'Experiencia internacional: ' . $v('experiencia');
    } else {
        if ($v('descripcion')) $extra[] = trim($v('descripcion'));
        if ($v('fuente_mercado')) $extra[] = 'Fuente del mercado: ' . nxb_etiqueta('fuente_mercado', $v('fuente_mercado'));
        if ($v('plazo'))       $extra[] = 'Plazo: ' . $v('plazo');
    }
    if ($v('origen_web')) array_unshift($extra, $v('origen_web'));
    if ($v('lang')) $extra[] = 'Idioma de la web: ' . $v('lang');

    $datos = [
        'token'         => NXB_HOJA_TOKEN,
        'tipo'          => $empresa ? 'empresa' : 'oportunidad',
        'nombre'        => $v('nombre'),
        'empresa'       => $v('entidad'),
        'pais'          => $v('pais'),
        'correo'        => $v('email'),
        'telefono'      => $v('telefono'),
        'papel'         => $empresa ? '' : nxb_etiqueta('rol', $v('rol')),
        'cargo'         => $v('cargo'),
        'mandato'       => $v('mandato') ? 'si' : 'no',
        'sector'        => $empresa ? nxb_etiqueta('sector', $v('sectores')) : nxb_etiqueta('sector', $v('sector')),
        'fase'          => nxb_etiqueta('fase', $v('fase')),
        'busca'         => $empresa ? nxb_etiqueta('colaboracion', $v('colaboracion')) : nxb_etiqueta('busca', $v('busca')),
        'mercado'       => nxb_etiqueta('mercado', $v('mercado')),
        'documentacion' => is_array($v('documentos')) ? implode(', ', $v('documentos')) : $v('documentos'),
        'descripcion'   => implode("\n", $extra),
    ];

    if (!function_exists('curl_init')) { error_log('NEXBISSA hoja: cURL no disponible'); return false; }
    $ch = curl_init(NXB_HOJA_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($datos),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 12,
    ]);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($res === false || strpos((string) $res, '"ok":true') === false) {
        error_log('NEXBISSA hoja: no se pudo registrar la solicitud · ' . ($err ?: substr((string) $res, 0, 200)));
        return false;
    }
    return true;
}
