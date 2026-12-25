@props([
    'name' => 'content',
    'value' => '',
    'label' => 'Deskripsi',
    'hint' => 'Gunakan toolbar untuk menebalkan, membuat daftar, atau menambah tautan.',
    'placeholder' => 'Tulis konten di sini…',
])

<div class="field">
    <label>{{ $label }}</label>

    <div class="wysiwyg" data-wysiwyg>
        <div class="wysiwyg__bar" data-wysiwyg-bar role="toolbar" aria-label="Format teks"></div>
        <div class="wysiwyg__area prose"
             data-wysiwyg-area
             contenteditable="true"
             role="textbox"
             aria-multiline="true"
             aria-label="{{ $label }}"
             data-placeholder="{{ $placeholder }}">{!! html_clean($value) !!}</div>
        <textarea name="{{ $name }}" hidden>{{ old($name, $value) }}</textarea>
    </div>

    @if ($hint)
        <div class="field__hint">{{ $hint }}</div>
    @endif
</div>
