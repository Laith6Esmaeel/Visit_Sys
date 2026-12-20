<x-filament-panels::page>
    <x-filament::section>
        @if (empty($this->archiveFiles))
            <p class="text-sm text-gray-500">{{ __('No archive files generated yet.') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="border-b dark:border-gray-700">
                        <tr>
                            <th class="py-2 px-3 text-start">{{ __('File Name') }}</th>
                            <th class="py-2 px-3 text-start">{{ __('Size') }}</th>
                            <th class="py-2 px-3 text-start">{{ __('Created At') }}</th>
                            <th class="py-2 px-3 text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @foreach ($this->archiveFiles as $file)
                            <tr>
                                <td class="py-2 px-3 font-mono font-bold" dir="ltr">{{ $file['name'] }}</td>
                                <td class="py-2 px-3" dir="ltr">{{ $file['size'] }}</td>
                                <td class="py-2 px-3" dir="ltr">{{ $file['date'] }}</td>
                                <td class="py-2 px-3 text-end">
                                    <x-filament::button
                                        size="sm"
                                        color="success"
                                        icon="heroicon-o-arrow-down-tray"
                                        wire:click="downloadFile('{{ $file['path'] }}')"
                                    >
                                        {{ __('Download') }}
                                    </x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>