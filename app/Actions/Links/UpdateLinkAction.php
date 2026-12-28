<?php

namespace App\Actions\Links;

use App\Models\Link;
use App\Services\LinkService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;

class UpdateLinkAction
{
    public function __construct(
        private readonly LinkService $linkService,
    ) {}

    /**
     * Update an existing link with the provided data.
     *
     * @throws \InvalidArgumentException  when the destination or the domain is not allowed
     *
     * @param  array  $data  Validated data from UpdateLinkRequest
     */
    public function execute(Link $link, array $data): Link
    {
        if (isset($data['destination_url'])) {
            $this->linkService->validateDestinationUrl($data['destination_url']);
        }

        // Only a new choice is checked, so a link keeps a domain that was switched off later.
        if (! empty($data['domain_id']) && (int) $data['domain_id'] !== $link->domain_id) {
            $this->linkService->resolveCustomDomain((int) $data['domain_id'], $link->user, $link->team);
        }

        if (isset($data['destination_url']) && $data['destination_url'] !== $link->destination_url) {
            $this->linkService->checkDestinationIsSafe($data['destination_url']);
        }

        $updates = Arr::except($data, ['password', 'remove_password', 'tag_ids', 'og_image', 'og_image_file', 'remove_og_image']);

        // A blank password keeps the current one; removing it is a separate choice.
        if (! empty($data['password'])) {
            $updates['password']              = Hash::make($data['password']);
            $updates['is_password_protected'] = true;
        } elseif (! empty($data['remove_password'])) {
            $updates['password']              = null;
            $updates['is_password_protected'] = false;
        }

        $before = clone $link;

        if (isset($data['og_image_file'])) {
            $updates['og_image'] = $this->linkService->storeImage($data['og_image_file']);
        } elseif (! empty($data['og_image'])) {
            $updates['og_image'] = $data['og_image'];
        } elseif (! empty($data['remove_og_image']) || (array_key_exists('og_image', $data) && ! $link->hasUploadedImage())) {
            // A blank address clears an address, but an uploaded image stays until it is removed.
            $updates['og_image'] = null;
        }

        $link->update($updates);

        if ($link->og_image !== $before->og_image) {
            $this->linkService->deleteImage($before);
        }

        // Sync tags
        if (array_key_exists('tag_ids', $data)) {
            $link->tags()->sync($data['tag_ids'] ?? []);
        }

        return $link->refresh();
    }
}
