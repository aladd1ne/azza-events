<?php

namespace App\Security\Voter;

use App\Entity\AdminUser;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Administrators work with the contact list; only the super admin can erase people from it.
 *
 * @extends Voter<string, mixed>
 */
final class ContactVoter extends Voter
{
    public const string VIEW = 'CONTACT_VIEW';
    public const string EDIT = 'CONTACT_EDIT';
    public const string EXPORT = 'CONTACT_EXPORT';
    public const string DELETE = 'CONTACT_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::EDIT, self::EXPORT, self::DELETE], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $admin = $token->getUser();

        return $admin instanceof AdminUser && (self::DELETE !== $attribute || $admin->isSuperAdmin());
    }
}
