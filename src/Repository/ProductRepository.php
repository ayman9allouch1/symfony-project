<?php

namespace App\Repository;

use App\Entity\Category;
use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 *
 * @method Product|null find($id, $lockMode = null, $lockVersion = null)
 * @method Product|null findOneBy(array $criteria, array $orderBy = null)
 * @method Product[]    findAll()
 * @method Product[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * Find products by multiple categories
     *
     * @param array $categoryIds Array of category IDs to filter by
     * @return Product[]
     */
    public function findByCategories(array $categoryIds): array
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->where('c.id IN (:categoryIds)')
            ->setParameter('categoryIds', $categoryIds)
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
    
    /**
     * Find enabled products by multiple categories
     *
     * @param array $categoryIds Array of category IDs to filter by
     * @return Product[]
     */
    public function findEnabledByCategories(array $categoryIds): array
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->where('c.id IN (:categoryIds)')
            ->andWhere('p.enabled = :enabled')
            ->andWhere('c.enabled = :enabled')
            ->setParameter('categoryIds', $categoryIds)
            ->setParameter('enabled', true)
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les produits par catégorie
     *
     * @param Category $category La catégorie à filtrer
     * @param bool $enabledOnly Si vrai, ne retourne que les produits activés
     * @return Product[]
     */
    public function findByCategory(Category $category, bool $enabledOnly = true): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.category = :category')
            ->setParameter('category', $category);
            
        if ($enabledOnly) {
            $qb->andWhere('p.enabled = :enabled')
               ->setParameter('enabled', true);
        }
            
        return $qb->orderBy('p.name', 'ASC')
                ->getQuery()
                ->getResult();
    }
    
    /**
     * Find all enabled products
     *
     * @return Product[]
     */
    public function findEnabled(): array
    {
        return $this->findBy(['enabled' => true], ['name' => 'ASC']);
    }

    /**
     * Trouve les produits avec un stock inf�rieur ou �gal � la quantit� sp�cifi�e
     *
     * @param int $maxStock Le stock maximum pour consid�rer un produit comme �tant en faible stock
     * @param int|null $limit Nombre maximum de r�sultats � retourner
     * @return Product[]
     */
    public function findLowStock(int $maxStock = 10, ?int $limit = null): array
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->andWhere('p.stock <= :maxStock')
            ->setParameter('maxStock', $maxStock)
            ->orderBy('p.stock', 'ASC');
        
        if ($limit !== null) {
            $queryBuilder->setMaxResults($limit);
        }
        
        return $queryBuilder->getQuery()->getResult();
    }
}
