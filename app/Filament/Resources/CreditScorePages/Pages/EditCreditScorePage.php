<?php

namespace App\Filament\Resources\CreditScorePages\Pages;

use App\Filament\Pages\CreditScorePageSettings;
use App\Filament\Resources\CreditScorePages\CreditScorePageResource;
use App\Support\Pages\CreditScoreIndexing;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCreditScorePage extends EditRecord
{
    protected static string $resource = CreditScorePageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('headingAndSeo')
                ->label('Heading & intro')
                ->color('gray')
                ->visible(fn (): bool => CreditScorePageSettings::canAccess())
                ->url(fn (): string => CreditScorePageSettings::getUrl(['bureau' => $this->getRecord()->bureau->value])),
            Action::make('view')
                ->label('View page')
                ->color('gray')
                ->url(fn (): string => route('credit-score.show', ['bureau' => $this->getRecord()->bureau->slug()]), shouldOpenInNewTab: true),
            DeleteAction::make(),
        ];
    }

    /**
     * The form's indexing switch is not a column of this record: it is saved
     * through CreditScoreIndexing, the same setting the switch on Website
     * Settings → Credit Score Page writes. Only an admin who may use that
     * page sees the switch, so only theirs is saved.
     */
    protected function afterSave(): void
    {
        if (! CreditScorePageSettings::canAccess() || ! array_key_exists('indexable', $this->data ?? [])) {
            return;
        }

        CreditScoreIndexing::setIndexable($this->getRecord()->bureau, (bool) $this->data['indexable']);
    }
}
