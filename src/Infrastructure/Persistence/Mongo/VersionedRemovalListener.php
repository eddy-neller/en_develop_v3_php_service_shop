<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Mongo;

use Doctrine\Bundle\MongoDBBundle\Attribute\AsDocumentListener;
use Doctrine\ODM\MongoDB\Event\LifecycleEventArgs;
use Doctrine\ODM\MongoDB\Events;
use Doctrine\ODM\MongoDB\LockException;

/**
 * Refuse de supprimer un document qui a change depuis sa lecture.
 *
 * L'ODM compare la version (`#[MongoDB\Version]`) quand il modifie un document, jamais quand il le
 * supprime. Une categorie lue vide partait donc avec le produit ajoute entre-temps, qui n'avait plus
 * de categorie : introuvable, et impossible a supprimer.
 *
 * `postRemove` arrive dans la transaction, apres la suppression. La lecture d'ici se fait en dehors
 * d'elle : elle voit donc encore le document, dans sa derniere version enregistree. Cette version ne
 * peut plus bouger, MongoDB refusant toute autre ecriture sur un document qu'une transaction vient de
 * supprimer. L'exception annule la transaction, et `MongoTransactional` rejoue l'operation.
 */
#[AsDocumentListener(event: Events::postRemove)]
final readonly class VersionedRemovalListener
{
    public function postRemove(LifecycleEventArgs $event): void
    {
        $document = $event->getDocument();
        $documentManager = $event->getDocumentManager();
        $class = $documentManager->getClassMetadata($document::class);

        if (!$class->isVersioned || null === $class->versionField) {
            return;
        }

        $stored = $documentManager->getDocumentCollection($class->getName())->findOne(
            ['_id' => $class->getIdentifierValue($document)],
            ['projection' => [$class->versionField => 1], 'typeMap' => ['root' => 'array']],
        );

        // Hors transaction (fixtures), le document est deja parti : il n'y a plus rien a comparer.
        if (!is_array($stored)) {
            return;
        }

        if (($stored[$class->versionField] ?? null) !== $class->getFieldValue($document, $class->versionField)) {
            throw LockException::lockFailed($document);
        }
    }
}
