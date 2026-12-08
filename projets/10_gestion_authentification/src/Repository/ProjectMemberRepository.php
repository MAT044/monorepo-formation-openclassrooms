<?php

namespace App\Repository;

use App\Entity\Employee;
use App\Entity\Project;
use App\Entity\ProjectMember;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProjectMember>
 */
class ProjectMemberRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProjectMember::class);
    }

    public function checkIfUserIsMember(Project $project, Employee $member)
    {
        return $this->createQueryBuilder('pm')
            ->andWhere('pm.project = :project')
            ->andWhere('pm.member = :member')
            ->setParameter('project', $project)
            ->setParameter('member', $member)
            ->getQuery()
            ->getOneOrNullResult() !== null;
    }
}
