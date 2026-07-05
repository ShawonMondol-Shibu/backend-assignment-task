<?php

namespace App\Domains\Vault\ManageContact\Api\Controllers;

use App\Http\Controllers\ApiController;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class ContactApiController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:read')->only(['index', 'show', 'favorites', 'stats']);
        $this->middleware('abilities:write')->only(['favorite', 'unfavorite', 'toggleFavorite', 'updateNote']);

        parent::__construct();
    }

    /**
     * List contacts for the authenticated user's account.
     *
     * Supports filtering by favorite status and searching by name.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $this->getUserContacts($request);

        if ($request->boolean('favorite')) {
            $query->where('is_favorite', true);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        $contacts = $query->orderBy('last_updated_at', 'desc')
            ->paginate($this->getLimitPerPage());

        return ContactResource::collection($contacts);
    }

    /**
     * Get a single contact.
     */
    public function show(Request $request, string $contactId): ContactResource
    {
        $contact = $this->getUserContacts($request)->findOrFail($contactId);

        return new ContactResource($contact);
    }

    /**
     * List favorite contacts.
     */
    public function favorites(Request $request): AnonymousResourceCollection
    {
        $contacts = $this->getUserContacts($request)
            ->where('is_favorite', true)
            ->orderBy('last_updated_at', 'desc')
            ->paginate($this->getLimitPerPage());

        return ContactResource::collection($contacts);
    }

    /**
     * Mark a contact as favorite.
     */
    public function favorite(Request $request, string $contactId): JsonResponse
    {
        $contact = $this->getUserContacts($request)->findOrFail($contactId);
        $contact->update(['is_favorite' => true]);

        return response()->json([
            'data' => [
                'id' => $contact->id,
                'is_favorite' => true,
            ],
        ]);
    }

    /**
     * Remove favorite status from a contact.
     */
    public function unfavorite(Request $request, string $contactId): JsonResponse
    {
        $contact = $this->getUserContacts($request)->findOrFail($contactId);
        $contact->update(['is_favorite' => false]);

        return response()->json([
            'data' => [
                'id' => $contact->id,
                'is_favorite' => false,
            ],
        ]);
    }

    /**
     * Toggle favorite status of a contact.
     */
    public function toggleFavorite(Request $request, string $contactId): JsonResponse
    {
        $contact = $this->getUserContacts($request)->findOrFail($contactId);
        $contact->update(['is_favorite' => ! $contact->is_favorite]);

        return response()->json([
            'data' => [
                'id' => $contact->id,
                'is_favorite' => $contact->is_favorite,
            ],
        ]);
    }

    /**
     * Update the personal note for a contact.
     */
    public function updateNote(Request $request, string $contactId): JsonResponse
    {
        $request->validate([
            'personal_note' => 'nullable|string',
        ]);

        $contact = $this->getUserContacts($request)->findOrFail($contactId);
        $contact->update(['personal_note' => $request->input('personal_note')]);

        return response()->json([
            'data' => [
                'id' => $contact->id,
                'personal_note' => $contact->personal_note,
            ],
        ]);
    }

    /**
     * Get statistics for the authenticated user's contacts.
     */
    public function stats(Request $request): JsonResponse
    {
        $contacts = $this->getUserContacts($request);

        $totalContacts = $contacts->count();
        $favoriteContacts = (clone $contacts)->where('is_favorite', true)->count();
        $contactsWithNotes = (clone $contacts)->whereNotNull('personal_note')
            ->where('personal_note', '!=', '')
            ->count();

        return response()->json([
            'total_contacts' => $totalContacts,
            'favorite_contacts' => $favoriteContacts,
            'contacts_with_notes' => $contactsWithNotes,
        ]);
    }

    /**
     * Get contacts belonging to the authenticated user's account.
     */
    private function getUserContacts(Request $request)
    {
        $vaultIds = $request->user()->account->vaults()->pluck('vaults.id');

        return Contact::whereIn('vault_id', $vaultIds)
            ->where('listed', true);
    }
}
