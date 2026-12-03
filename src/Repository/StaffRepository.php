<?php

namespace App\Repository;

use App\Entity\Staff;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Staff>
 */
class StaffRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Staff::class);
    }

    // Pour ton front, pour ton Order, que les dispo :
    public function findAvailableStaffs()
    {
        return $this->createQueryBuilder('staff')
            ->where('staff.isAvailable = :isAvailable')
            ->setParameter('isAvailable', true)
            ->orderBy('staff.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    // Pour ton admin, tous les salariés :
    public function findAllStaffs()
    {
        return $this->createQueryBuilder('staff')
            ->orderBy('staff.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

//    /**
//     * @return Staff[] Returns an array of Staff objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('s.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Staff
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
