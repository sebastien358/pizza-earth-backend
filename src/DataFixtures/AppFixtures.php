<?php

namespace App\DataFixtures;

use App\Entity\Staff;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $staff1 = new Staff();
        $staff1->setName('Karim');
        $staff1->setRole('Livreur');
        $staff1->setIsAvailable(true);
        $manager->persist($staff1);

        $staff2 = new Staff();
        $staff2->setName('Léa');
        $staff2->setRole('Livreur');
        $staff2->setIsAvailable(true);
        $manager->persist($staff2);

        $staff3 = new Staff();
        $staff3->setName('Hugo');
        $staff3->setRole('Livreur');
        $staff3->setIsAvailable(true);
        $manager->persist($staff3);

        $manager->flush();
    }
}
