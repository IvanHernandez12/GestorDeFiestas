<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @asistencia Claude (IA)
 *
 * @creado 05/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Muestra los documentos legales públicos.
 */

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class LegalController extends Controller
{
    /**
     * Indica si los documentos tienen los datos del responsable y están aprobados.
     */
    public static function isPublished(): bool
    {
        return config('legal.approved')
            && filled(config('legal.responsible'))
            && filled(config('legal.address'))
            && filled(config('legal.email'));
    }

    /**
     * Muestra un documento legal con los datos del responsable.
     */
    public function show(string $document): Response
    {
        $definition = config("legal.documents.{$document}");
        abort_if($definition === null, 404);

        $responsible = collect(['responsible', 'address', 'email'])
            ->mapWithKeys(fn (string $key): array => [":{$key}" => (string) config("legal.{$key}")]);
        $replacements = $responsible->map(fn (string $value): string => $value ?: '[por definir]')->all();
        array_walk_recursive($definition, function (string &$text) use ($replacements): void {
            $text = strtr($text, $replacements);
        });

        return Inertia::render('Public/LegalDocument', [
            'document' => $definition,
            'slug' => $document,
            'links' => collect(config('legal.documents'))
                ->map(fn (array $item, string $slug): array => ['slug' => $slug, 'title' => $item['title']])
                ->values(),
            'updatedAt' => config('legal.updated_at'),
            'isDraft' => ! self::isPublished(),
        ]);
    }
}
