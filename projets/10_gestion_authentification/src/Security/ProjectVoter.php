<?php
namespace App\Security;

use App\Entity\Employee;
use App\Entity\Project;
use App\Repository\ProjectMemberRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ProjectVoter extends Voter
{
    // these values are arbitrary strings; you can use anything
    const VIEW = 'view';
    const EDIT = 'edit';

    public function __construct(
        private AccessDecisionManagerInterface $accessDecisionManager,
        private ProjectMemberRepository $projectMemberRepository
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        // if the voter doesn't support this attribute, return false
        if (!in_array($attribute, [self::VIEW, self::EDIT])) {
            return false;
        }

        // only vote on `Project` objects
        if (!$subject instanceof Project) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof Employee) {
            // the user must be logged in; if not, deny access
            $vote?->addReason('The user is not logged in.');
            return false;
        }

        // you know $subject is a Post object, thanks to `supports()`
        /** @var Project $post */
        $project = $subject;

        return match($attribute) {
            self::VIEW => $this->canView($project, $user, $token, $vote),
            self::EDIT => $this->canEdit($token, $vote),
            default => throw new \LogicException('This code should not be reached!')
        };
    }

    private function canView(Project $project, Employee $employee, TokenInterface $token, ?Vote $vote = null): bool
    {
        // if they can edit, they can view
        if ($this->canEdit($token)) {
            return true;
        }

        // the Post object could have, for example, a method `isPrivate()`
        return $this->projectMemberRepository->checkIfUserIsMember($project, $employee);
    }

    private function canEdit(TokenInterface $token, ?Vote $vote = null): bool
    {
        // ROLE__ADMIN
        if ($this->accessDecisionManager->decide($token, ['ROLE_SUPER_ADMIN'])) {
            return true;
        }

        $vote?->addReason('L\'utilisateur n\'est pas un chef de projet');

        return false;
    }
}