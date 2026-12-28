<?php

namespace App\Actions\Links;

use App\Models\Link;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;

class UpdateLinkAction
{
    /**
     * Update an existing link with the provided data.
     *
     * @param  array  $data  Validated data from UpdateLinkRequest
     */
    public function execute(Link $link, array $data): Link
    {
        $updates = Arr::except($data, ['password', 'remove_password', 'tag_ids']);

        // A blank password keeps the current one; removing it is a separate choice.
        if (! empty($data['password'])) {
            $updates['password']              = Hash::make($data['password']);
            $updates['is_password_protected'] = true;
        } elseif (! empty($data['remove_password'])) {
            $updates['password']              = null;
            $updates['is_password_protected'] = false;
        }

        $link->update($updates);

        // Sync tags
        if (array_key_exists('tag_ids', $data)) {
            $link->tags()->sync($data['tag_ids'] ?? []);
        }

        return $link->refresh();
    }
}
