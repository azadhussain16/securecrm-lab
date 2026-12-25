<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Client;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Contacts are managed through their parent client: any user who may update
 * the client may manage its contacts.
 */
class ContactController extends Controller
{
    public function store(Request $request, Client $client)
    {
        $this->authorize('update', $client);

        $data = $this->validated($request);

        $contact = DB::transaction(function () use ($client, $data, $request) {
            $contact = new Contact($data);
            $contact->client_id = $client->id;
            $contact->organization_id = $client->organization_id;
            $contact->created_by = $request->user()->id;
            $contact->save();
            $this->ensureSinglePrimary($contact);

            return $contact;
        });

        Activity::record($client, 'system', "Contact {$contact->full_name} added.");

        return $this->respond($request, "Contact {$contact->full_name} added.");
    }

    public function update(Request $request, Contact $contact)
    {
        $client = $contact->client;
        abort_if(! $client, 404);
        $this->authorize('update', $client);

        $data = $this->validated($request);

        DB::transaction(function () use ($contact, $data) {
            $contact->update($data);
            $this->ensureSinglePrimary($contact);
        });

        return $this->respond($request, 'Contact updated.');
    }

    public function destroy(Request $request, Contact $contact)
    {
        $client = $contact->client;
        abort_if(! $client, 404);
        $this->authorize('update', $client);

        $name = $contact->full_name;
        $contact->delete();
        Activity::record($client, 'system', "Contact {$name} removed.");

        return $this->respond($request, 'Contact deleted.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'mobile' => ['nullable', 'string', 'max:50'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'is_primary' => ['sometimes', 'boolean'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['is_primary'] = $request->boolean('is_primary');

        return $data;
    }

    protected function ensureSinglePrimary(Contact $contact): void
    {
        if ($contact->is_primary) {
            Contact::where('client_id', $contact->client_id)->whereKeyNot($contact->id)->where('is_primary', true)->update(['is_primary' => false]);
        }
    }
}
