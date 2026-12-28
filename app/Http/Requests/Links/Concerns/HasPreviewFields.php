<?php

namespace App\Http\Requests\Links\Concerns;

/**
 * The fields that decide how a link looks when it is shared, and what its public page says.
 */
trait HasPreviewFields
{
    /** Leaves out question rows that were added but never filled in. */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('questions'))) {
            $this->merge(['questions' => array_values(array_filter(
                $this->input('questions'),
                fn ($row) => ! is_array($row) || filled($row['question'] ?? null) || filled($row['answer'] ?? null),
            ))]);
        }
    }

    protected function previewRules(): array
    {
        return [
            'seo_title'            => ['nullable', 'required_if_accepted:has_public_page', 'string', 'max:120'],
            'description'          => ['nullable', 'string', 'max:300'],
            'og_image'             => ['nullable', 'url:http,https', 'max:2048'],
            'og_image_file'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'has_public_page'      => ['boolean'],
            'page_summary'         => ['nullable', 'string', 'max:1000'],
            'questions'            => ['nullable', 'array', 'max:10'],
            'questions.*'          => ['array:question,answer'],
            'questions.*.question' => ['required', 'string', 'max:200'],
            'questions.*.answer'   => ['required', 'string', 'max:1000'],
        ];
    }

    protected function previewMessages(): array
    {
        return [
            'seo_title.required_if_accepted' => 'The public page needs a title.',
            'og_image.url'                   => 'The image address must start with http:// or https://.',
            'og_image_file.max'              => 'The image must be 2 MB or smaller.',
            'og_image_file.uploaded'         => 'The image could not be uploaded. Try one of 2 MB or smaller.',
            'questions.*.question.required'  => 'Write the question, or remove this row.',
            'questions.*.answer.required'    => 'Write the answer, or remove this row.',
        ];
    }
}
