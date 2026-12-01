{{-- A live character count for the field this hint sits in. Counts characters, not UTF-16 units, in the browser, so typing makes no server request. --}}
@props(['count', 'template'])

<span
    x-data="{ count: {{ (int) $count }} }"
    x-init="
        const field = $el.closest('[data-field-wrapper]')?.querySelector('input, textarea')
        if (field) {
            const update = () => { count = Array.from(field.value).length }
            update()
            field.addEventListener('input', update)
        }
    "
    x-text="@js($template).replace(':count', count)"
>{{ str_replace(':count', (string) $count, $template) }}</span>
