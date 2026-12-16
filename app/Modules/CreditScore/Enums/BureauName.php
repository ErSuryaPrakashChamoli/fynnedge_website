<?php

namespace App\Modules\CreditScore\Enums;

use Filament\Support\Contracts\HasLabel;

enum BureauName: string implements HasLabel
{
    case Cibil = 'cibil';
    case Experian = 'experian';
    case Equifax = 'equifax';
    case Crif = 'crif';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cibil => 'CIBIL',
            self::Experian => 'Experian',
            self::Equifax => 'Equifax',
            self::Crif => 'CRIF',
        };
    }

    /**
     * The bureau's name wherever visitors and customers read it: the public
     * site, the customer portal and its PDFs. Experian asked (December 2026)
     * not to be named publicly, because FynnEdge reaches it through a third
     * party rather than direct empanelment, so it is "Exp" there. getLabel()
     * keeps the real name for the admin panel.
     */
    public function publicLabel(): string
    {
        return match ($this) {
            self::Experian => 'Exp',
            default => $this->getLabel(),
        };
    }

    /**
     * The bureau's segment in public and portal URLs (/credit-score/{slug}).
     * Only Experian's differs from its stored value, for the reason given in
     * publicLabel(); the old /credit-score/experian is a redirects row.
     */
    public function slug(): string
    {
        return match ($this) {
            self::Experian => 'exp',
            default => $this->value,
        };
    }

    public static function fromSlug(string $slug): ?self
    {
        foreach (self::cases() as $bureau) {
            if ($bureau->slug() === $slug) {
                return $bureau;
            }
        }

        return null;
    }

    /**
     * Whether this page asks for the name as on PAN in separate first, middle
     * and last name boxes. Only CRIF's API takes first_name and last_name
     * apart (a middle name travels inside first_name); CIBIL's, Experian's and
     * Equifax's take one `name` (so does Experian when it stands in for CIBIL).
     */
    public function takesSplitName(): bool
    {
        return $this === self::Crif;
    }
}
