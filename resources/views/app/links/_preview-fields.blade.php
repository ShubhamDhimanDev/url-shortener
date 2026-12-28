{{-- How a link looks when it is shared, and its public page. $link is null on the create page. --}}
@php
    $uploaded  = $link?->hasUploadedImage() ?? false;
    $imageUrl  = old('og_image', $uploaded ? null : $link?->og_image);
    $questions = old('questions', $link?->questions) ?: [];

    $questionErrors = collect($errors->get('questions.*'))->map(fn ($messages) => $messages[0]);
@endphp

<div class="space-y-5" x-data="{
    title: @js(old('seo_title', $link?->seo_title) ?? ''),
    description: @js(old('description', $link?->description) ?? ''),
    address: @js($imageUrl ?? ''),
    uploaded: @js($uploaded ? $link->og_image_url : ''),
    picked: '',
    removed: @js((bool) old('remove_og_image')),
    broken: false,
    get image() { return this.picked || (this.removed ? '' : this.address || this.uploaded) },
    pick(file) {
        if (this.picked) URL.revokeObjectURL(this.picked);
        this.picked = file ? URL.createObjectURL(file) : '';
        this.broken = false;
    },
}">
    <x-app.card title="Preview when shared" icon="send">
        <p class="-mt-2 mb-5 text-sm">The title, description and image that apps such as WhatsApp, Facebook, X and LinkedIn show for this link. Leave all three empty to show the preview of the page it opens.</p>

        <div class="grid gap-6 lg:grid-cols-[1fr_17rem]">
            <div class="space-y-4">
                <x-app.field label="Preview title" name="seo_title" hint="Everyone can see this. About 60 characters fit.">
                    <input type="text" name="seo_title" id="seo_title" x-model="title" value="{{ old('seo_title', $link?->seo_title) }}" maxlength="120" class="field">
                </x-app.field>
                <x-app.field label="Preview description" name="description" hint="One or two sentences. About 155 characters fit.">
                    <textarea name="description" id="description" x-model="description" maxlength="300" rows="3" class="field !min-h-24">{{ old('description', $link?->description) }}</textarea>
                </x-app.field>
                <x-app.field label="Upload an image" name="og_image_file" hint="JPG, PNG, WebP or GIF, up to 2 MB. 1200 × 630 pixels works best.">
                    {{-- Browsers empty this field after a failed save. --}}
                    @if($errors->any())<p class="mb-2 text-sm">If you had chosen an image, choose it again.</p>@endif
                    <input type="file" name="og_image_file" id="og_image_file" accept="image/jpeg,image/png,image/webp,image/gif" @change="pick($event.target.files[0])"
                           class="field file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-1 file:text-sm file:text-white">
                </x-app.field>
                <x-app.field label="Or use an image address" name="og_image">
                    <input type="url" name="og_image" id="og_image" x-model="address" @input="broken = false" value="{{ $imageUrl }}" maxlength="2048" placeholder="https://example.com/image.jpg" class="field">
                </x-app.field>
                @if($uploaded)
                    <label class="flex items-center gap-2 text-sm text-body">
                        <input type="checkbox" name="remove_og_image" value="1" x-model="removed" @checked(old('remove_og_image')) class="check"> Remove the uploaded image
                    </label>
                @endif
            </div>

            <div>
                <p class="field-label">Example</p>
                <div class="overflow-hidden rounded-xl border border-line bg-white shadow-sm">
                    <div class="grid aspect-[1.91/1] place-items-center bg-canvas text-muted">
                        <img x-cloak x-show="image && !broken" :src="image || null" @@error="broken = true" @load="broken = false" alt="" class="col-start-1 row-start-1 size-full object-cover">
                        <span x-show="!image || broken" class="col-start-1 row-start-1 px-4 text-center text-sm" x-text="broken && image ? 'This image does not load' : 'No image'">No image</span>
                    </div>
                    <div class="p-3">
                        <p class="truncate text-xs text-muted">{{ $link?->domain?->domain ?? request()->getHost() }}</p>
                        <p class="mt-0.5 line-clamp-2 text-sm font-semibold break-words text-ink" x-text="title || 'Preview title'"></p>
                        <p class="mt-0.5 line-clamp-2 text-xs break-words" x-text="description"></p>
                    </div>
                </div>
                <p class="field-hint">Each app draws its own card. Apps may keep an old preview for a while after you change it.</p>
            </div>
        </div>
    </x-app.card>

    <x-app.card title="Page for search and AI assistants" icon="search"
        x-data="{
            open: {{ Js::from((bool) old('has_public_page', $link?->has_public_page)) }},
            rows: {{ Js::from(array_values($questions)) }},
            errors: {{ Js::from($questionErrors) }},
        }">
        <div @change="open = $event.target.checked">
            <x-app.toggle name="has_public_page" label="Publish a public page about this link" :checked="$link?->has_public_page ?? false"
                hint="Search engines and AI assistants follow a short link straight past it, so they need a page to read. The short link itself still opens your long URL." />
        </div>

        <div x-cloak x-show="open" class="mt-5 space-y-4">
            <p class="text-sm">
                The page shows the preview title, description and image from above, and what you add here.
                @if($link)
                    Its address is <span class="font-medium break-all text-ink">{{ $link->public_page_url }}</span>.
                @else
                    Its address is your short link with <span class="font-medium text-ink">/info</span> at the end.
                @endif
                Links with a password do not get a page.
            </p>
            <x-app.field label="Short answer" name="page_summary" hint="Say what the link is about in two or three plain sentences that an assistant could quote.">
                <textarea name="page_summary" id="page_summary" maxlength="1000" rows="4" class="field">{{ old('page_summary', $link?->page_summary) }}</textarea>
            </x-app.field>

            <div>
                <p class="field-label">Questions and answers</p>
                @error('questions')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                {{-- The empty value lets the last question be removed: no rows send nothing. --}}
                <input type="hidden" name="questions" value="">
                <div class="space-y-3">
                    <template x-for="(row, i) in rows" :key="i">
                        <div class="space-y-2 rounded-xl border border-line bg-white/40 p-4">
                            <input type="text" :name="`questions[${i}][question]`" x-model="row.question" :aria-label="`Question ${i + 1}`" maxlength="200" placeholder="Question" class="field">
                            <p class="field-error" role="alert" x-show="errors[`questions.${i}.question`]" x-text="errors[`questions.${i}.question`]"></p>
                            <textarea :name="`questions[${i}][answer]`" x-model="row.answer" :aria-label="`Answer ${i + 1}`" maxlength="1000" rows="2" placeholder="Answer" class="field !min-h-20"></textarea>
                            <p class="field-error" role="alert" x-show="errors[`questions.${i}.answer`]" x-text="errors[`questions.${i}.answer`]"></p>
                            <button type="button" @click="rows.splice(i, 1); errors = {}" class="-mb-2 py-2 text-sm font-medium text-danger hover:underline">Remove</button>
                        </div>
                    </template>
                </div>
                <button type="button" x-show="rows.length < 10" @click="rows.push({ question: '', answer: '' })" class="btn btn-light btn-sm mt-3">
                    <x-ui.icon name="add" /> Add a question
                </button>
            </div>
        </div>
    </x-app.card>
</div>
