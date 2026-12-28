<?php

namespace App\Actions\Links;

use App\Events\Links\LinkCreated;
use App\Models\Link;
use App\Models\Team;
use App\Models\User;
use App\Services\LinkService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;

class CreateLinkAction
{
    public function __construct(
        private readonly LinkService $linkService,
    ) {}

    /**
     * Create a new shortened link.
     *
     * @param  array{
     *     destination_url: string,
     *     short_code?: string|null,
     *     domain_id?: int|null,
     *     title?: string|null,
     *     description?: string|null,
     *     seo_title?: string|null,
     *     og_image?: string|null,
     *     og_image_file?: \Illuminate\Http\UploadedFile|null,  wins over og_image
     *     has_public_page?: bool,
     *     page_summary?: string|null,
     *     questions?: array<int, array{question: string, answer: string}>|null,
     *     password?: string|null,
     *     expires_at?: string|null,
     *     utm_source?: string|null,
     *     utm_medium?: string|null,
     *     utm_campaign?: string|null,
     *     utm_term?: string|null,
     *     utm_content?: string|null,
     *     meta_pixel_id?: string|null,
     *     google_tag_id?: string|null,
     *     is_bot_protection_enabled?: bool,
     *     tag_ids?: int[],
     * } $data
     *
     * @throws \InvalidArgumentException  on URL validation or quota breach
     * @throws \RuntimeException          if short code cannot be generated
     */
    public function execute(User $user, ?Team $team, array $data): Link
    {
        // ── 1. Validate destination URL ──────────────────────────────────────
        $this->linkService->validateDestinationUrl($data['destination_url']);

        // ── 2. Quota check ───────────────────────────────────────────────────
        $this->checkQuota($user, $team);

        // ── 3. Short code ────────────────────────────────────────────────────
        $shortCode = $this->resolveShortCode($data['short_code'] ?? null);

        // ── 4. Custom domain ─────────────────────────────────────────────────
        $domainId = null;
        if (! empty($data['domain_id'])) {
            $domain   = $this->linkService->resolveCustomDomain((int) $data['domain_id'], $user, $team);
            $domainId = $domain->id;
        }

        $this->linkService->checkDestinationIsSafe($data['destination_url']);

        // ── 5. Password ──────────────────────────────────────────────────────
        $password             = null;
        $isPasswordProtected  = false;
        if (! empty($data['password'])) {
            $password            = Hash::make($data['password']);
            $isPasswordProtected = true;
        }

        // ── 6. Preview image ─────────────────────────────────────────────────
        $ogImage = isset($data['og_image_file'])
            ? $this->linkService->storeImage($data['og_image_file'])
            : ($data['og_image'] ?? null);

        // ── 7. Persist ───────────────────────────────────────────────────────
        /** @var Link $link */
        $link = Link::create([
            'user_id'                  => $user->id,
            'team_id'                  => $team?->id,
            'domain_id'                => $domainId,
            'short_code'               => $shortCode,
            'destination_url'          => $data['destination_url'],
            'title'                    => $data['title']                    ?? null,
            'seo_title'                => $data['seo_title']                ?? null,
            'description'              => $data['description']              ?? null,
            'og_image'                 => $ogImage,
            'has_public_page'          => $data['has_public_page']          ?? false,
            'page_summary'             => $data['page_summary']             ?? null,
            'questions'                => $data['questions']                ?? null,
            'password'                 => $password,
            'is_password_protected'    => $isPasswordProtected,
            'is_active'                => true,
            'expires_at'               => $data['expires_at']               ?? null,
            'utm_source'               => $data['utm_source']               ?? null,
            'utm_medium'               => $data['utm_medium']               ?? null,
            'utm_campaign'             => $data['utm_campaign']             ?? null,
            'utm_term'                 => $data['utm_term']                 ?? null,
            'utm_content'              => $data['utm_content']              ?? null,
            'meta_pixel_id'            => $data['meta_pixel_id']            ?? null,
            'google_tag_id'            => $data['google_tag_id']            ?? null,
            'is_bot_protection_enabled'=> $data['is_bot_protection_enabled'] ?? false,
        ]);

        // ── 8. Attach tags ───────────────────────────────────────────────────
        if (! empty($data['tag_ids'])) {
            $link->tags()->sync($data['tag_ids']);
        }

        // ── 9. Fire event ────────────────────────────────────────────────────
        LinkCreated::dispatch($link);

        return $link;
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function checkQuota(User $user, ?Team $team): void
    {
        $limit = ($team ?? $user)->monthlyLinkLimit();

        if ($limit === null) {
            return;
        }

        $used = $this->linkService->monthlyLinkCount($user, $team);

        if ($used >= $limit) {
            throw new \InvalidArgumentException(
                "You have used all {$limit} links for this month. Upgrade your plan to create more."
            );
        }
    }

    private function resolveShortCode(?string $requested): string
    {
        if ($requested !== null && $requested !== '') {
            // Validate uniqueness of custom slug
            if (\Illuminate\Support\Facades\DB::table('links')->where('short_code', $requested)->exists()) {
                throw new \InvalidArgumentException("The custom slug '{$requested}' is already taken.");
            }
            return $requested;
        }

        return $this->linkService->generateShortCode();
    }
}
