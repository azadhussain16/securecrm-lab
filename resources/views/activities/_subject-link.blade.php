@switch(true)
    @case($subject instanceof \App\Models\Client)
        <a href="{{ route('clients.show', $subject) }}" class="text-decoration-none">{{ $subject->company_name }}</a>
        @break
    @case($subject instanceof \App\Models\Lead)
        <a href="{{ route('leads.show', $subject) }}" class="text-decoration-none">{{ $subject->full_name }}</a>
        @break
    @case($subject instanceof \App\Models\Opportunity)
        <a href="{{ route('opportunities.show', $subject) }}" class="text-decoration-none">{{ $subject->name }}</a>
        @break
    @case($subject instanceof \App\Models\Task)
        <a href="{{ route('tasks.show', $subject) }}" class="text-decoration-none">{{ $subject->title }}</a>
        @break
    @case($subject instanceof \App\Models\SupportTicket)
        <a href="{{ route('tickets.show', $subject) }}" class="text-decoration-none">{{ $subject->reference }}</a>
        @break
    @default
        <span>{{ class_basename($subject) }} #{{ $subject->getKey() }}</span>
@endswitch
