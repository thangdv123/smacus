@php
    $statePath = $getStatePath();
@endphp

<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        class="fi-ckeditor"
        x-data="{
            state: $wire.$entangle(@js($statePath)),
            editor: null,
            lastHtml: null,
            init() {
                const mount = () => {
                    window.mountCkeditor(this.$refs.editor, {
                        initial: typeof this.state === 'string' ? this.state : '',
                        ownerId: $wire.$id,
                        statePath: @js($statePath),
                        placeholder: @js($getPlaceholder()),
                        onChange: (html) => {
                            this.lastHtml = html
                            this.state = html
                        },
                    }).then((editor) => {
                        this.editor = editor
                        @if ($isDisabled())
                            editor.enableReadOnlyMode('filament')
                        @endif
                    })
                }

                window.mountCkeditor ? mount() : window.addEventListener('ckeditor:ready', mount, { once: true })

                // Nội dung bị đổi từ phía server (vd: điền lại form) thì nạp lại vào editor.
                this.$watch('state', (value) => {
                    if (! this.editor || value === this.lastHtml) return
                    const html = typeof value === 'string' ? value : ''
                    if (html !== this.editor.getData()) this.editor.setData(html)
                })
            },
            destroy() {
                this.editor?.destroy()
            },
        }"
        {{ $getExtraAttributeBag() }}
    >
        <div wire:ignore>
            <div x-ref="editor"></div>
        </div>
    </div>
</x-dynamic-component>
