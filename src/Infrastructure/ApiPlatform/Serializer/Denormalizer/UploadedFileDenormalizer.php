<?php

declare(strict_types=1);

namespace App\Infrastructure\ApiPlatform\Serializer\Denormalizer;

use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/**
 * Un champ « fichier » n'accepte qu'un fichier envoyé. Laisser passer un texte ou une liste ferait
 * construire l'objet à partir de ce que dit la requête, par exemple un chemin sur le serveur.
 */
final class UploadedFileDenormalizer implements DenormalizerInterface
{
    public function denormalize($data, string $type, ?string $format = null, array $context = []): File
    {
        if (!$data instanceof File) {
            throw NotNormalizableValueException::createForUnexpectedDataType('The value must be an uploaded file.', $data, [File::class], $context['deserialization_path'] ?? null);
        }

        return $data;
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return is_a($type, File::class, true);
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            'object' => null,
            '*' => false,
            File::class => true,
        ];
    }
}
