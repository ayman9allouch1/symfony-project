<?php

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use App\Entity\Product;
use App\Entity\Category;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Create categories
        $electronics = new Category();
        $electronics->setName('Electronics');
        $electronics->setDescription('Electronic devices and accessories');
        $manager->persist($electronics);

        $clothing = new Category();
        $clothing->setName('Clothing');
        $clothing->setDescription('Fashion and clothing items');
        $manager->persist($clothing);

        // Create products
        $product1 = new Product();
        $product1->setName('Smartphone');
        $product1->setDescription('Latest model smartphone with advanced features');
        $product1->setPrice(499.99);
        $product1->setStock(50);
        $product1->setCategory($electronics);
        $manager->persist($product1);

        $product2 = new Product();
        $product2->setName('Laptop');
        $product2->setDescription('High-performance laptop for professionals');
        $product2->setPrice(999.99);
        $product2->setStock(30);
        $product2->setCategory($electronics);
        $manager->persist($product2);

        $product3 = new Product();
        $product3->setName('T-Shirt');
        $product3->setDescription('Comfortable cotton t-shirt');
        $product3->setPrice(29.99);
        $product3->setStock(100);
        $product3->setCategory($clothing);
        $manager->persist($product3);

        $manager->flush();
    }
}
