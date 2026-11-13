<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\Anatomy\OrganResource;
use App\Http\Resources\Body\OrganConditionResource;
use App\Http\Resources\Body\OrganStoryResource;
use App\Http\Resources\Explore\ExploreOrganResource;
use App\Http\Resources\Explore\ExplorePathwaysResource;
use App\Http\Resources\Explore\UpcomingOrganResource;
use App\Models\Organ;
use App\Services\Anatomy\AnatomyService;
use App\Services\Anatomy\BodyStory;
use App\Services\Anatomy\BodyStoryService;
use App\Services\Explore\OrganPathwayService;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The Explore page: the organ library, the viewer, and the structure panels.
 *
 * Read-only, so there is no FormRequest — nothing arrives from the client but
 * a slug in the path. Route model binding is deliberately not used, for the
 * same reason `Api\V1\AnatomyController` avoids it: binding would query the
 * row a second time and step around the cache that pays for this page
 * (docs/architecture.md §11).
 *
 * Both routes render the same Inertia component, which is what makes organ
 * switching a partial reload rather than a full page load. The client visits
 * `/explore/{slug}` asking for `organ` only; `organs` is not re-serialised,
 * the URL stays deep-linkable, and the viewer instance is never torn down
 * (see `Pages/Explore.vue` — the mounting pattern F06, F07, F09 and F12 copy).
 *
 * Both props are closures. Inertia evaluates a closure prop only when that
 * prop is actually being sent, so a partial reload for `organ` costs one
 * cached organ read and does not touch the library at all.
 *
 * Both props are plain arrays rather than Resource instances — see
 * `payload()` for why, and why it matters to the frozen contract
 * (docs/feature-plan.md §7.8).
 */
final class ExploreController extends Controller
{
    public function __construct(
        private readonly AnatomyService $anatomy,
        private readonly OrganPathwayService $pathways,
        private readonly BodyStoryService $stories,
    ) {}

    /**
     * `/explore` — the nav entry. Opens on the first published organ so the
     * page is never an empty canvas with a picker the student has to discover.
     */
    public function index(): Response
    {
        $locale = App::getLocale();
        $first = $this->anatomy->listPublishedOrgans($locale)->first();

        // Re-read by slug rather than rendering the list row directly. The
        // library query loads a body system and a structure count and nothing
        // else — by design, so drawing three cards does not ship every
        // structure of every organ — and `OrganResource` omits `structures`
        // entirely when the relation is not loaded. Handing that row to the
        // viewer produces an organ with no hotspots and an empty structure
        // list. Both calls are cached, so this costs nothing on a warm cache.
        return $this->page(
            $first === null ? null : $this->anatomy->findPublishedOrganBySlug($first->slug, $locale),
        );
    }

    /**
     * `/explore/{organ}` — a deep link, and the target of every organ switch.
     */
    public function show(string $organ): Response
    {
        $locale = App::getLocale();
        $found = $this->anatomy->findPublishedOrganBySlug($organ, $locale);

        if ($found !== null) {
            return $this->page($found);
        }

        // A slug that is in the taxonomy but has no model yet is not an error.
        // Handover 16 seeds the whole body as draft rows so coverage is an
        // honest roadmap rather than an implication, and handover 15 Phase 7
        // asks for that state to be "visibly inert, not clickable, not a 404".
        // A 404 here would tell a student the stomach is not part of this
        // product, which is the opposite of what the taxonomy row says.
        $upcoming = $this->anatomy->findUpcomingOrganBySlug($organ, $locale);

        if ($upcoming !== null) {
            return $this->page(null, $upcoming);
        }

        throw new NotFoundHttpException('No organ matches that slug.');
    }

    /**
     * Null organ is a real state, not a failure: a fresh database with no
     * published organs renders the page and its empty state rather than a 404
     * on a route the navigation links to.
     *
     * `comingSoon` is the second null-organ state — a taxonomy row asked for by
     * slug. It is a separate prop rather than a flag on `organ` because `organ`
     * is an `OrganDto` handed straight to the viewer, and widening it to carry
     * a row the viewer can do nothing with would break the frozen contract in
     * resources/js/anatomy/types.ts for the sake of one banner.
     *
     * It is also in the client's partial-reload list alongside `organ`
     * (`Pages/Explore.vue`), so switching from a coming-soon deep link to a
     * published organ clears it. Adding a prop here without adding it there is
     * how a stale banner survives a navigation.
     */
    private function page(?Organ $organ, ?Organ $comingSoon = null): Response
    {
        $locale = App::getLocale();
        /** @var BodyStory|null $story resolved once, shared by `story` and `conditions` */
        $story = null;
        $body = function () use ($organ, $locale, &$story): ?BodyStory {
            if ($organ === null) {
                return null;
            }

            return $story ??= $this->stories->forOrgan($organ, $locale);
        };

        return Inertia::render('Explore', [
            'organs' => fn (): array => self::payload(
                ExploreOrganResource::collection($this->anatomy->listPublishedOrgans($locale)),
            ),
            'upcoming' => fn (): array => self::payload(
                UpcomingOrganResource::collection($this->anatomy->listUpcomingOrgans($locale)),
            ),
            'organ' => fn (): ?array => $organ === null
                ? null
                : self::payload(new OrganResource($organ)),
            'comingSoon' => fn (): ?array => $comingSoon === null
                ? null
                : self::payload(new UpcomingOrganResource($comingSoon)),
            // Where the information panel's calls to action lead: the first
            // lesson and the runnable missions for the organ on stage. Also in
            // the client's partial-reload list, for the same reason as
            // `comingSoon` — it describes the organ, so it switches with it.
            'pathways' => fn (): ?array => $organ === null
                ? null
                : self::payload(new ExplorePathwaysResource($this->pathways->for($organ, $locale))),
            // Handover 19 (C4): how the organ on stage works, what it needs,
            // what harms it and how it talks to the rest of the body, and its
            // conditions for the healthy-vs-unhealthy view. Both describe the
            // organ, so both belong in the client's partial-reload list with
            // `organ`. Null / empty for an organ nobody has written one for.
            'story' => function () use ($body): ?array {
                $story = $body()?->story;

                return $story === null ? null : self::payload(new OrganStoryResource($story));
            },
            'conditions' => function () use ($body): array {
                $found = $body();

                return $found === null
                    ? []
                    : self::payload(OrganConditionResource::collection($found->conditions));
            },
        ]);
    }

    /**
     * A Resource as the plain array the client should receive.
     *
     * Inertia resolves a `JsonResource` prop by calling `toResponse()`, and it
     * recurses: `OrganResource`'s nested `StructureResource::collection` gets
     * the same treatment and arrives as `organ.structures.data`. `resolve()`
     * alone does not help — it leaves the nested collection as an object for
     * Inertia to find later.
     *
     * Serialising here settles the shape before Inertia sees it. `jsonSerialize`
     * on a Resource is `resolve()`, and nested Resources never wrap, so this is
     * exactly `OrganDto` — which is the point: the object handed to
     * `useAnatomyViewer` must be the one `types.ts` describes, with no
     * unwrapping step for four downstream lanes to remember.
     *
     * @return array<string, mixed>
     */
    private static function payload(JsonResource $resource): array
    {
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode(json_encode($resource, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
