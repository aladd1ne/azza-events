<?php

namespace App\Security\Voter;

use App\Entity\AdminUser;
use App\Entity\Event;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Administrators manage events, but the one displayed on the website must be hidden before it can be deleted.
 *
 * @extends Voter<string, mixed>
 */
final class EventVoter extends Voter
{
    public const string MANAGE = 'EVENT_MANAGE';
    public const string DELETE = 'EVENT_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::MANAGE, self::DELETE], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (!$token->getUser() instanceof AdminUser) {
            return false;
        }

        return self::DELETE !== $attribute || !$subject instanceof Event || !$subject->isActive();
    }
}
