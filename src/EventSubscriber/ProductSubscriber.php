<?php

namespace App\EventSubscriber;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\EventSubscriber\EventSubscriberInterface;
use Doctrine\ORM\Events;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Symfony\Component\String\Slugger\SluggerInterface;

class ProductSubscriber implements EventSubscriberInterface
{
    private $slugger;

    public function __construct(SluggerInterface $slugger)
    {
        $this->slugger = $slugger;
    }

    public function getSubscribedEvents(): array
    {
        return [
            Events::prePersist,
            Events::preUpdate,
        ];
    }

    public function prePersist(LifecycleEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof Product) {
            return;
        }

        $this->generateSlug($entity);
        $this->generateSKU($entity);
        $this->setDefaultStock($entity);
        $this->setTimestamps($entity);
    }

    public function preUpdate(LifecycleEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof Product) {
            return;
        }

        $this->generateSlug($entity);
        $this->generateSKU($entity);
        $this->setDefaultStock($entity);
        $this->setTimestamps($entity, false);
    }

    private function generateSlug(Product $product): void
    {
        if (empty($product->getSlug())) {
            $slug = strtolower($this->slugger->slug($product->getName()));
            $product->setSlug($slug);
        }
    }

    private function setTimestamps(Product $product, bool $isNew = true): void
    {
        $now = new \DateTimeImmutable();
        
        if ($isNew) {
            $product->setCreatedAt($now);
        }
        
        $product->setUpdatedAt($now);
    }

    private function generateSKU(Product $product): void
    {
        if (empty($product->getSku())) {
            // Générer un SKU unique basé sur le nom et un identifiant aléatoire
            $randomPart = strtoupper(substr(md5(uniqid()), 0, 6));
            $skuPrefix = strtoupper(substr($product->getName(), 0, 3));
            $sku = $skuPrefix . '-' . $randomPart;
            $product->setSku($sku);
        }
    }

    private function setDefaultStock(Product $product): void
    {
        // Définir un stock par défaut de 0 si non spécifié
        if ($product->getStock() === null) {
            $product->setStock(0);
        }
    }
}
