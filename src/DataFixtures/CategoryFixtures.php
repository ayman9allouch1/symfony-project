<?php

namespace App\DataFixtures;

use App\Entity\Category;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker;

class CategoryFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Faker\Factory::create();

        $categories = [
            'Electronics',
            'Clothing',
            'Books',
            'Home & Garden',
            'Sports'
        ];

        foreach ($categories as $name) {
            $category = new Category();
            $category->setName($name);
            $category->setDescription($faker->paragraph);
            $category->setSlug(strtolower(str_replace(' ', '-', $name)));
            $manager->persist($category);
        }

        $manager->flush();
    }
}
