@inject('contacts', 'App\Services\SiteContacts')

{{-- Contact details (home.md §4.12), from the admin. Empty values are left out, and so is the whole block when nothing is filled in. --}}
@if ($contacts->items() !== [] || $contacts->workingHours() || $contacts->requisites())
    <section aria-labelledby="contacts-title" {{ $attributes->class('flex flex-col gap-4') }}>
        <h2 id="contacts-title" class="tag">{{ __('lead_form.contacts.title') }}</h2>
        <dl class="flex flex-col gap-4">
            @foreach ($contacts->items() as $item)
                <div class="flex flex-col gap-0.5">
                    <dt class="tag text-red-text">{{ __('ui.footer.'.$item['key']) }}</dt>
                    <dd class="font-mono">
                        @if ($item['href'])
                            <a href="{{ $item['href'] }}" class="inline-flex min-h-12 items-center underline underline-offset-3 hover:text-red-text">{{ $item['value'] }}</a>
                        @else
                            {{ $item['value'] }}
                        @endif
                    </dd>
                </div>
            @endforeach
            @if ($contacts->workingHours())
                <div class="flex flex-col gap-0.5">
                    <dt class="tag text-red-text">{{ __('lead_form.contacts.hours') }}</dt>
                    <dd class="font-mono">{{ $contacts->workingHours() }}</dd>
                </div>
            @endif
            @if ($contacts->requisites())
                <div class="flex flex-col gap-0.5">
                    <dt class="tag text-red-text">{{ __('lead_form.contacts.requisites') }}</dt>
                    <dd class="whitespace-pre-line text-[0.92rem]">{{ $contacts->requisites() }}</dd>
                </div>
            @endif
        </dl>
    </section>
@endif
