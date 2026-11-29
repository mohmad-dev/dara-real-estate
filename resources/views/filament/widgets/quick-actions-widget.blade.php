<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            {{ __('dashboard.quick_actions.heading') }}
        </x-slot>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($this->getActions() as $action)
                <a
                    href="{{ $action['url'] }}"
                    @if ($action['external'])
                        target="_blank"
                        rel="noopener noreferrer"
                    @else
                        wire:navigate
                    @endif
                    class="group flex flex-col justify-between rounded-xl border p-4 transition duration-200 {{ match ($action['accent']) {
                        'primary' => 'border-[#142E26] bg-[#142E26] text-white hover:bg-[#0D201A]',
                        'gold' => 'border-[#BD9151]/50 bg-[#FAF6EE] text-[#142E26] hover:border-[#BD9151] dark:bg-gray-900 dark:text-amber-300',
                        default => 'border-gray-200 bg-white text-gray-900 hover:border-[#142E26]/40 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:hover:bg-gray-800',
                    } }}"
                >
                    <div class="text-sm font-semibold">
                        {{ $action['label'] }}
                    </div>
                    <div class="mt-1 text-xs opacity-80">
                        {{ $action['description'] }}
                    </div>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
