<?php

namespace App\View\Components;

use Illuminate\View\Component;

/**
 * Colour-coded status / priority badge: <x-badge :value="$client->status" />
 */
class Badge extends Component
{
    public const COLOURS = [
        // generic statuses
        'active' => 'success', 'prospect' => 'info', 'inactive' => 'secondary', 'churned' => 'danger',
        'trial' => 'info', 'suspended' => 'danger',
        // leads
        'new' => 'primary', 'contacted' => 'info', 'qualified' => 'success', 'unqualified' => 'secondary',
        'converted' => 'success', 'lost' => 'danger',
        'hot' => 'danger', 'warm' => 'warning', 'cold' => 'info',
        // opportunities
        'prospecting' => 'secondary', 'qualification' => 'info', 'proposal' => 'primary', 'negotiation' => 'warning',
        'closed_won' => 'success', 'closed_lost' => 'danger',
        'not_required' => 'secondary', 'pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger',
        // tasks / tickets
        'in_progress' => 'primary', 'completed' => 'success', 'cancelled' => 'secondary',
        'open' => 'primary', 'waiting' => 'warning', 'resolved' => 'success', 'closed' => 'secondary',
        'low' => 'secondary', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger',
        // tiers
        'bronze' => 'secondary', 'silver' => 'info', 'gold' => 'warning', 'platinum' => 'dark',
        // documents
        'private' => 'danger', 'team' => 'warning', 'organization' => 'success',
    ];

    public function __construct(public ?string $value = null, public ?string $label = null) {}

    public function colour(): string
    {
        return self::COLOURS[$this->value] ?? 'secondary';
    }

    public function text(): string
    {
        return $this->label ?? ucwords(str_replace('_', ' ', (string) $this->value));
    }

    public function render()
    {
        return <<<'blade'
<span {{ $attributes->merge(['class' => 'badge badge-status bg-'.$colour().'-subtle text-'.$colour().'-emphasis']) }}>{{ $text() }}</span>
blade;
    }
}
