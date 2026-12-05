<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                <div class="w-full sm:max-w-md">
                    <label for="imap-account" class="fi-fo-field-wrp-label">
                        <span class="text-sm font-medium text-gray-950 dark:text-white">Compte e-mail</span>
                    </label>
                    <select
                        id="imap-account"
                        wire:model.live="accountId"
                        class="fi-select-input block w-full rounded-lg border-gray-300 bg-white py-2 pe-8 ps-3 text-base text-gray-950 shadow-sm outline-none transition duration-75 focus:border-primary-500 focus:ring-1 focus:ring-inset focus:ring-primary-500 disabled:pointer-events-none disabled:opacity-70 dark:border-white/10 dark:bg-white/5 dark:text-white dark:focus:border-primary-500 sm:text-sm"
                    >
                        <option value="">Choisir une boîte</option>
                        @foreach ($this->accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }} — {{ $account->email }}</option>
                        @endforeach
                    </select>
                </div>
                <x-filament::button
                    wire:click="loadMessages"
                    wire:loading.attr="disabled"
                    :disabled="! $accountId"
                    icon="heroicon-o-arrow-path"
                >
                    Charger les messages
                </x-filament::button>
                <a
                    href="{{ \App\Filament\Resources\ImapAccountResource::getUrl('index') }}"
                    class="text-sm font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400"
                >
                    Gérer les comptes
                </a>
            </div>
        </x-filament::section>

        @if (count($messages))
            <x-filament::section>
                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                        <thead>
                            <tr class="text-left text-gray-500 dark:text-gray-400">
                                <th class="w-10 px-3 py-2 font-medium">
                                    <span class="sr-only">Statut</span>
                                </th>
                                <th class="px-3 py-2 font-medium">Expéditeur</th>
                                <th class="px-3 py-2 font-medium">Objet</th>
                                <th class="px-3 py-2 font-medium">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                            @foreach ($messages as $message)
                                <tr class="{{ $message['seen'] ? '' : 'font-semibold' }}">
                                    <td
                                        class="w-10 px-3 py-3"
                                        aria-label="{{ $message['seen'] ? 'Lu' : 'Non lu' }}"
                                        title="{{ $message['seen'] ? 'Lu' : 'Non lu' }}"
                                    >
                                        @if ($message['seen'])
                                            <x-heroicon-o-envelope-open class="h-5 w-5 text-gray-400 dark:text-gray-500" aria-hidden="true" />
                                            <span class="sr-only">Lu</span>
                                        @else
                                            <x-heroicon-s-envelope class="h-5 w-5 text-primary-600 dark:text-primary-400" aria-hidden="true" />
                                            <span class="sr-only">Non lu</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">{{ $message['from'] }}</td>
                                    <td class="px-3 py-3">
                                        <button
                                            type="button"
                                            wire:click="openMessage({{ $message['uid'] }})"
                                            class="text-left text-primary-600 hover:underline dark:text-primary-400"
                                        >
                                            {{ $message['subject'] }}
                                        </button>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-gray-500 dark:text-gray-400">{{ $message['date'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @elseif ($accountId)
            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">Aucun message chargé. Cliquez sur « Charger les messages » pour consulter les 30 derniers messages reçus.</p>
            </x-filament::section>
        @else
            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">Ajoutez vos comptes IMAP depuis « Gérer les comptes », puis sélectionnez une boîte pour afficher ses messages.</p>
            </x-filament::section>
        @endif

        @if ($selectedMessage)
            <x-filament::section :heading="$selectedMessage['subject']">
                <dl class="mb-4 grid gap-2 text-sm sm:grid-cols-2">
                    <div><dt class="inline font-medium">De : </dt><dd class="inline">{{ $selectedMessage['from'] }}</dd></div>
                    <div><dt class="inline font-medium">À : </dt><dd class="inline">{{ $selectedMessage['to'] }}</dd></div>
                    <div><dt class="inline font-medium">Date : </dt><dd class="inline">{{ $selectedMessage['date'] }}</dd></div>
                </dl>
                <pre class="whitespace-pre-wrap break-words border-t border-gray-200 pt-4 font-sans text-sm dark:border-white/10">{{ $selectedMessage['body'] }}</pre>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
