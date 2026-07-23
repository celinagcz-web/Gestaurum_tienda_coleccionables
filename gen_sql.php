<?php
// [Prompt usado: Hazme un script auxiliar en PHP que lea mis archivos HTML (ej. login.html), busque los valores dentro del atributo data-i18n, y me imprima en pantalla las sentencias SQL INSERT INTO dialogo para poder traducirlos rápidamente.] [Tecnología de IA: Gemini 1.5 Pro]

// Este script fue utilizado como auxiliar de desarrollo para extraer las traducciones dinámicamente.
$directorios = ['admin', 'public'];
$traducciones = [];

foreach ($directorios as $dir) {
    $archivos = glob(__DIR__ . '/' . $dir . '/*.html');
    if ($archivos) {
        foreach ($archivos as $archivo) {
            $contenido = file_get_contents($archivo);
            // Buscar coincidencias de data-i18n="clave"
            if (preg_match_all('/data-i18n=["\']([^"\']+)["\']/', $contenido, $matches)) {
                foreach ($matches[1] as $clave) {
                    if (!in_array($clave, $traducciones)) {
                        $traducciones[] = $clave;
                    }
                }
            }
        }
    }
}

// Generar el código SQL visualmente para copiar y pegar
echo "<h2>Script SQL Generado Automáticamente:</h2>";
echo "<textarea style='width:100%; height:400px; font-family: monospace;'>";
echo "INSERT IGNORE INTO `dialogo` (`clave`, `id_idioma`, `valor`) VALUES \n";

$values = [];
foreach ($traducciones as $clave) {
    // Genera la plantilla para Idioma 1 (ES) y 2 (EN)
    $values[] = "('$clave', 1, 'TRADUCCION_ES')";
    $values[] = "('$clave', 2, 'TRADUCCION_EN')";
}

echo implode(",\n", $values) . ";\n";
echo "</textarea>";
?>
