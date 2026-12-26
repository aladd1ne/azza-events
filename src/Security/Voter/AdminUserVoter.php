<?php

namespace App\Security\Voter;

use App\Entity\AdminUser;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Only the super admin manages accounts. They cannot delete or demote themselves, so one always remains.
 *
 * @extends Voter<string, mixed>
 */
final class AdminUserVoter extends Voter
{
    public const string MANAGE = 'ADMIN_USER_MANAGE';
    public const string DELETE = 'ADMIN_USER_DELETE';
    public const string CHANGE_ROLE = 'ADMIN_USER_CHANGE_ROLE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::MANAGE, self::DELETE, self::CHANGE_ROLE], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $admin = $token->getUser();
        if (!$admin instanceof AdminUser || !$admin->isSuperAdmin()) {
            return false;
        }

        return self::MANAGE === $attribute || !$subject instanceof AdminUser || $subject->getId() !== $admin->getId();
    }
}
