<?php

namespace App\Services;

use App\Models\Lead;
use Illuminate\Support\Str;

/**
 * The Telegram text of a lead (parse_mode HTML). Always English, whatever the visitor's language: the queue worker
 * has no visitor locale, so every label names its locale. Every value goes through e().
 */
class TelegramLeadMessage
{
    private const LOCALE = 'en';

    private const MAX_PAGE_LENGTH = 500;

    private const NO_VALUE = '—';

    public function build(Lead $lead): string
    {
        $lead->loadMissing(['product', 'edition', 'vendor']);

        $source = $lead->utm['cta_source'] ?? null;
        $stores = $lead->stores_count === null
            ? null
            : __('enums.stores_count.'.$lead->stores_count->value, [], self::LOCALE);

        $lines = [
            '🆕 <b>'.e(__('enums.lead_type.'.$lead->type->value, [], self::LOCALE)).'</b> · soft.rsg.uz',
            $this->catalogLine($lead),
            'Name: '.e($lead->name),
            'Phone: '.e($lead->phone),
            'Company: '.$this->valueOrDash($lead->company),
            'Stores: '.$this->valueOrDash($stores),
            'Language: '.e(strtoupper($lead->locale->value)),
            'Message:',
            $this->valueOrDash($lead->message),
            $source === null ? null : 'Source: '.e($source),
            'Page: '.e(Str::limit($lead->source_url, self::MAX_PAGE_LENGTH, '')),
            'Admin: '.e(route('admin.leads.edit', $lead)),
            '🕒 '.$lead->created_at->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i'),
        ];

        return implode("\n", array_filter($lines, fn (?string $line): bool => $line !== null));
    }

    private function catalogLine(Lead $lead): ?string
    {
        if ($lead->product === null) {
            return $lead->vendor === null ? null : 'Vendor: <b>'.e($lead->vendor->name).'</b>';
        }

        $line = 'Product: <b>'.e($lead->product->name).'</b>';

        if ($lead->edition !== null) {
            $line .= ' ('.e($lead->edition->name).')';
        }

        if ($lead->vendor !== null) {
            $line .= ' — '.e($lead->vendor->name);
        }

        return $line;
    }

    private function valueOrDash(?string $value): string
    {
        return filled($value) ? e($value) : self::NO_VALUE;
    }
}
