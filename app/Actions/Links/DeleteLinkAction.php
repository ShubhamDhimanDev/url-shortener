<?php

namespace App\Actions\Links;

use App\Models\Link;
use App\Services\LinkService;

class DeleteLinkAction
{
    public function __construct(
        private readonly LinkService $linkService,
    ) {}

    public function execute(Link $link): void
    {
        $link->delete(); // Observer fires LinkDeleted event and clears cache

        $this->linkService->deleteImage($link);
    }
}
