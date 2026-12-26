<?php

namespace Vereinshafen\Example\Member;

use Doctrine\ORM\EntityManagerInterface;
use Twig\Environment;
use Vereinshafen\Core\Slot\SlotContributorInterface;
use Vereinshafen\Example\Remark;
use Vereinshafen\Members\Member\MemberView;

/** The section "Bemerkung" on the page of a member. */
final readonly class RemarkSlot implements SlotContributorInterface
{
    public function __construct(private EntityManagerInterface $entities, private Environment $twig)
    {
    }

    public function slots(): array
    {
        return ['members.member.detail'];
    }

    public function render(string $slot, array $context): string
    {
        $member = $context['member'] ?? null;
        if (!$member instanceof MemberView) {
            return '';
        }
        $text = $this->entities->find(Remark::class, $member->id)?->getText() ?? '';
        if ($text === '') {
            return '';
        }

        return $this->twig->render('@Example/_remark_section.html.twig', ['text' => $text]);
    }
}
