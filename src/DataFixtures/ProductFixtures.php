<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Product;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class ProductFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Tes 4 catégories, poto, comme dans ton phpMyAdmin, id 1 à 4
        $categories = [];
        foreach (['Classiques', 'Végétariennes', 'Gourmandes', 'Piquantes'] as $name) {
            $cat = $manager->getRepository(Category::class)->findOneBy(['name' => $name]);
            if (!$cat) {
                $cat = new Category();
                $cat->setName($name);
                $manager->persist($cat);
            }
            $categories[$name] = $cat;
        }
        $manager->flush();

        $pizzas = [
            // Classiques - id 1
            ['name' => 'Margherita', 'desc' => 'Tomate, mozzarella, basilic.', 'price' => 12.90, 'cat' => 'Classiques'],
            ['name' => 'Reine', 'desc' => 'Jambon, champignons, mozzarella.', 'price' => 14.50, 'cat' => 'Classiques'],
            ['name' => 'Napolitaine', 'desc' => 'Tomate, mozzarella, anchois, câpres.', 'price' => 13.90, 'cat' => 'Classiques'],
            ['name' => 'Pepperoni', 'desc' => 'Pepperoni, mozzarella.', 'price' => 14.90, 'cat' => 'Classiques'],
            // Végétariennes - id 2
            ['name' => 'Aubergine Grillée', 'desc' => 'Aubergines grillées, poivrons, pesto basilic.', 'price' => 14.90, 'cat' => 'Végétariennes'],
            ['name' => 'Jardin Végétarien', 'desc' => 'Légumes grillés, pesto.', 'price' => 14.90, 'cat' => 'Végétariennes'],
            ['name' => 'Chèvre Miel', 'desc' => 'Chèvre, miel, roquette, noix.', 'price' => 15.50, 'cat' => 'Végétariennes'],
            ['name' => 'Burrata', 'desc' => 'Burrata, tomates, basilic.', 'price' => 14.50, 'cat' => 'Végétariennes'],
            // Gourmandes - id 3
            ['name' => 'Quatre Fromages', 'desc' => 'Mozzarella, gorgonzola, chèvre, parmesan.', 'price' => 15.50, 'cat' => 'Gourmandes'],
            ['name' => 'Champignon Truffe', 'desc' => 'Champignons, truffe, crème.', 'price' => 16.30, 'cat' => 'Gourmandes'],
            ['name' => 'Campagnarde', 'desc' => 'Lardons, pommes de terre, oignons.', 'price' => 15.90, 'cat' => 'Gourmandes'],
            ['name' => 'Carbonara', 'desc' => 'Crème, lardons, oeuf.', 'price' => 16.90, 'cat' => 'Gourmandes'],
            ['name' => 'Saumon Fumé', 'desc' => 'Saumon, crème, citron.', 'price' => 17.90, 'cat' => 'Gourmandes'],
            ['name' => 'Hawaïenne', 'desc' => 'Jambon, ananas.', 'price' => 14.90, 'cat' => 'Gourmandes'],
            // Piquantes - id 4
            ['name' => 'Diavola', 'desc' => 'Salami piquant, mozzarella, piment.', 'price' => 15.50, 'cat' => 'Piquantes'],
            ['name' => 'Chorizo', 'desc' => 'Chorizo, poivrons.', 'price' => 15.90, 'cat' => 'Piquantes'],
        ];

        foreach ($pizzas as $data) {
            $product = new Product();
            $product->setName($data['name']);
            $product->setDescription($data['desc']);
            $product->setPrice($data['price']);
            $product->setCategory($categories[$data['cat']]);
            // Tu ajoutes les images après, poto, comme tu m'as dit
            $manager->persist($product);
        }

        $manager->flush();
    }
}
