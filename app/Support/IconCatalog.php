<?php

namespace App\Support;

/**
 * Construye el catálogo de íconos escaneando storage/app/public/media,
 * derivando la categoría del prefijo del nombre de archivo y aplicando los
 * overrides/etiquetas de config/icons.php.
 *
 * Cada ícono lleva su `url` real (con su extensión), de modo que además de los
 * SVG del catálogo base se soporten imágenes personalizadas (PNG/JPG/SVG) subidas
 * por el usuario a la subcarpeta media/personalizados (categoría "Personalizados").
 */
class IconCatalog
{
    /**
     * Estructura rica para la paleta (acordeón/favoritas):
     *   [ ['slug' => 'switching', 'label' => 'Switching', 'favorite' => true,
     *      'icons' => [ ['key' => 'core_switch', 'name' => 'Core', 'url' => '...'], ... ] ], ... ]
     *
     * @return array<int, array<string, mixed>>
     */
    public static function build(): array
    {
        $config = config('icons', []);
        $overrides = $config['overrides'] ?? [];
        $labels = $config['categories'] ?? [];
        $favorites = $config['favorites'] ?? [];

        $dir = storage_path('app/public/media');
        $files = glob($dir . '/*.svg') ?: [];

        $byCat = []; // slug => [key => name]
        foreach ($files as $path) {
            $key = pathinfo($path, PATHINFO_FILENAME);

            if (isset($overrides[$key])) {
                [$cat, $name] = $overrides[$key];
            } else {
                $pos = strpos($key, '_');
                $cat = $pos === false ? 'otros' : substr($key, 0, $pos);
                $name = self::humanize($pos === false ? $key : substr($key, $pos + 1));
            }

            $byCat[$cat][$key] = $name;
        }

        // Ordenar categorías: primero las del config (en su orden), luego el resto alfabético
        $order = array_keys($labels);
        $cats = array_keys($byCat);
        usort($cats, function ($a, $b) use ($order) {
            $ia = array_search($a, $order, true);
            $ib = array_search($b, $order, true);
            $ia = $ia === false ? PHP_INT_MAX : $ia;
            $ib = $ib === false ? PHP_INT_MAX : $ib;

            return $ia === $ib ? strcmp($a, $b) : $ia <=> $ib;
        });

        $result = [];
        foreach ($cats as $cat) {
            $icons = $byCat[$cat];
            asort($icons); // por nombre visible
            $result[] = [
                'slug' => $cat,
                'label' => $labels[$cat] ?? self::humanize($cat),
                'favorite' => in_array($cat, $favorites, true),
                'icons' => array_map(fn ($name, $key) => [
                    'key' => $key,
                    'name' => $name,
                    'url' => asset('storage/media/' . $key . '.svg'),
                ], $icons, array_keys($icons)),
            ];
        }

        // Categoría "Personalizados": imágenes subidas por el usuario (subcarpeta propia).
        // Siempre presente (aunque esté vacía) para poder inyectar nuevas sin recargar.
        $result[] = self::customCategory($labels);

        return $result;
    }

    /**
     * Escanea media/personalizados y arma la categoría de imágenes personalizadas.
     *
     * @param array<string,string> $labels
     * @return array<string,mixed>
     */
    private static function customCategory(array $labels): array
    {
        $dir = storage_path('app/public/media/personalizados');
        $icons = [];
        if (is_dir($dir)) {
            // Sidecar de nombres visibles (renombrados desde el gestor); la clave y el
            // archivo no cambian, así que un rename sólo afecta la etiqueta.
            $names = [];
            $labelsFile = $dir . '/_labels.json';
            if (is_file($labelsFile)) {
                $decoded = json_decode((string) file_get_contents($labelsFile), true);
                if (is_array($decoded)) {
                    $names = $decoded;
                }
            }

            $files = glob($dir . '/*.{png,svg,jpg,jpeg,PNG,SVG,JPG,JPEG}', GLOB_BRACE) ?: [];
            foreach ($files as $path) {
                $fn = pathinfo($path, PATHINFO_FILENAME);
                $ext = pathinfo($path, PATHINFO_EXTENSION);
                $icons[] = [
                    'key'  => 'custom__' . $fn,
                    'name' => $names[$fn] ?? self::humanize($fn),
                    'url'  => asset('storage/media/personalizados/' . $fn . '.' . $ext),
                ];
            }
            usort($icons, fn ($a, $b) => strcmp($a['name'], $b['name']));
        }

        return [
            'slug' => 'personalizados',
            'label' => $labels['personalizados'] ?? 'Personalizados',
            'favorite' => false,
            'icons' => $icons,
        ];
    }

    /**
     * Versión compatible con la paleta actual: [ 'Etiqueta' => ['clave' => 'Nombre'] ].
     *
     * @return array<string, array<string, string>>
     */
    public static function grouped(): array
    {
        $groups = [];
        foreach (self::build() as $cat) {
            $map = [];
            foreach ($cat['icons'] as $ic) {
                $map[$ic['key']] = $ic['name'];
            }
            $groups[$cat['label']] = $map;
        }

        return $groups;
    }

    private static function humanize(string $s): string
    {
        return ucwords(str_replace(['-', '_'], ' ', $s));
    }
}
