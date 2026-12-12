<div>
    @if ($picker)
        <x-filament::modal
            :id="\App\Livewire\MediaLibrary::MODAL_ID"
            width="7xl"
            heading="Thư viện media"
            :close-by-clicking-away="false"
            sticky-footer
        >
            @include('livewire.partials.media-library-body')

            <x-slot name="footer">
                <div class="ml-footer">
                    <span class="ml-hint">
                        @if ($multiple)
                            Đã chọn {{ count($selected) }} file · bấm vào file để chọn / bỏ chọn
                        @else
                            {{ count($selected) ? 'Đã chọn 1 file' : 'Bấm vào một file để chọn' }}
                        @endif
                    </span>
                    <div class="ml-spacer"></div>
                    <x-filament::button color="gray" wire:click="close">Hủy</x-filament::button>
                    <x-filament::button wire:click="confirmSelection" wire:target="confirmSelection">
                        {{ $multiple ? 'Chọn các file đã đánh dấu' : 'Chọn file này' }}
                    </x-filament::button>
                </div>
            </x-slot>
        </x-filament::modal>
    @else
        @include('livewire.partials.media-library-body')
    @endif
</div>
