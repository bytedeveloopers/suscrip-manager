<?php

class Csv
{
    /**
     * Genera y envía un CSV como respuesta HTTP
     *
     * @param array $data Array de arrays asociativos con los datos
     * @param array $headers Array de nombres de columna
     * @param string $filename Nombre del archivo (sin extensión)
     * @return void
     */
    public static function export(array $data, array $headers, string $filename): void
    {
        // Configurar headers HTTP para descarga de archivo
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: 0');

        // Abrir stream de salida
        $output = fopen('php://output', 'w');

        // Escribir BOM para UTF-8 (compatibilidad con Excel)
        fwrite($output, "\xEF\xBB\xBF");

        // Escribir headers como primera fila
        fputcsv($output, $headers);

        // Escribir cada fila de datos
        foreach ($data as $row) {
            // Asegurar que la fila tiene el mismo orden que los headers
            $orderedRow = [];
            foreach ($headers as $header) {
                $orderedRow[] = $row[$header] ?? '';
            }
            fputcsv($output, $orderedRow);
        }

        fclose($output);
        exit;
    }

    /**
     * Genera headers específicos para cada tipo de agrupación
     *
     * @param string $groupBy Tipo de agrupación
     * @return array Array de nombres de columna
     */
    public static function getHeaders(string $groupBy): array
    {
        switch ($groupBy) {
            case 'none':
                return [
                    'Fecha',
                    'Cliente',
                    'App',
                    'Correo',
                    'Meses',
                    'Monto',
                    'Boleta',
                    'Autorizacion'
                ];

            case 'day':
                return [
                    'Fecha',
                    'Registros',
                    'MontoTotal'
                ];

            case 'app':
                return [
                    'App',
                    'Registros',
                    'MontoTotal'
                ];

            case 'cliente':
                return [
                    'Cliente',
                    'Registros',
                    'MontoTotal'
                ];

            default:
                throw new InvalidArgumentException("Tipo de agrupación no válido: {$groupBy}");
        }
    }

    /**
     * Mapea datos de base de datos a formato CSV según agrupación
     *
     * @param array $data Datos de la consulta
     * @param string $groupBy Tipo de agrupación
     * @return array Datos formateados para CSV
     */
    public static function formatData(array $data, string $groupBy): array
    {
        $formatted = [];

        foreach ($data as $row) {
            switch ($groupBy) {
                case 'none':
                    $formatted[] = [
                        'Fecha' => $row['pagado_at'],
                        'Cliente' => $row['cliente_nombre'],
                        'App' => $row['app'],
                        'Correo' => $row['correo'],
                        'Meses' => $row['meses'],
                        'Monto' => number_format($row['monto'], 2, '.', ''),
                        'Boleta' => $row['num_boleta'] ?? '',
                        'Autorizacion' => $row['num_autorizacion'] ?? ''
                    ];
                    break;

                case 'day':
                    $formatted[] = [
                        'Fecha' => $row['fecha'],
                        'Registros' => $row['registros'],
                        'MontoTotal' => number_format($row['monto_total'], 2, '.', '')
                    ];
                    break;

                case 'app':
                    $formatted[] = [
                        'App' => $row['app'],
                        'Registros' => $row['registros'],
                        'MontoTotal' => number_format($row['monto_total'], 2, '.', '')
                    ];
                    break;

                case 'cliente':
                    $formatted[] = [
                        'Cliente' => $row['cliente_nombre'],
                        'Registros' => $row['registros'],
                        'MontoTotal' => number_format($row['monto_total'], 2, '.', '')
                    ];
                    break;

                default:
                    throw new InvalidArgumentException("Tipo de agrupación no válido: {$groupBy}");
            }
        }

        return $formatted;
    }

    /**
     * Genera nombre de archivo basado en filtros
     *
     * @param string $desde Fecha de inicio (YYYY-MM-DD)
     * @param string $hasta Fecha de fin (YYYY-MM-DD)
     * @param string|null $groupBy Tipo de agrupación
     * @return string Nombre del archivo sin extensión
     */
    public static function generateFilename(string $desde, string $hasta, ?string $groupBy = 'none'): string
    {
        $suffix = $groupBy && $groupBy !== 'none' ? "_{$groupBy}" : '';
        return "reporte_ingresos_{$desde}_a_{$hasta}{$suffix}";
    }
}
