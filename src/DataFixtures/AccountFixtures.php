<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AccountFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    public function load(ObjectManager $manager): void
    {
        $user = new User();
        $user->setFirstname('Sébastien');
        $user->setLastname('Petit');
        $user->setEmail('sebastienpetit27330@gmail.com');
        $user->setPhone('0780468148');
        $user->setTerms(true);
        $user->setPassword($this->passwordHasher->hashPassword($user, 'aaaaaaaa'));

        $manager->persist($user);
        $this->addReference('user_sebastien', $user);

        $manager->flush();
    }
}
