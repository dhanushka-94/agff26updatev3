<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ImportedData;
use App\Support\ActivityLogger;
use App\Support\ContactWriter;
use App\Support\Hierarchy;
use App\Support\ReferenceCatalog;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index(Request $request)
    {
        $query = Contact::query()
            ->with(['titleRef', 'designationRef', 'departmentRef', 'instituteRef', 'regionalStation', 'unitRef', 'contactTypeRef', 'contactStatusRef'])
            ->search($request->query('q'));

        foreach ([
            'title_id', 'designation_id', 'department_id', 'institute_id',
            'regional_station_id', 'unit_id', 'contact_type_id', 'contact_status_id', 'import_id',
        ] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, (int) $request->query($filter));
            }
        }

        $contacts = $query->orderBy('id')->paginate(25)->withQueryString();

        return view('contacts.index', [
            'contacts' => $contacts,
            'options' => ReferenceCatalog::options(),
            'imports' => ImportedData::query()->orderByDesc('import_date')->get(),
            'filters' => $request->query(),
            'total' => Contact::query()->count(),
        ]);
    }

    public function show(Contact $contact)
    {
        $contact->load(['titleRef', 'designationRef', 'departmentRef', 'instituteRef', 'regionalStation', 'unitRef', 'contactTypeRef', 'contactStatusRef']);
        return view('contacts.show', compact('contact'));
    }

    public function create()
    {
        return view('contacts.form', [
            'contact' => new Contact(),
            'options' => ReferenceCatalog::options(),
            'cascade' => Hierarchy::cascadeMaps(),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request)
    {
        $errors = ContactWriter::validate($request->all());
        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }
        $contact = ContactWriter::create($request->all());
        ActivityLogger::log('create', 'contact', $contact->id, ['name' => $contact->fullName]);
        return redirect()->route('contacts.show', $contact)->with('success', 'Contact created.');
    }

    public function edit(Contact $contact)
    {
        return view('contacts.form', [
            'contact' => $contact,
            'options' => ReferenceCatalog::options(),
            'cascade' => Hierarchy::cascadeMaps(),
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, Contact $contact)
    {
        $errors = ContactWriter::validate($request->all());
        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }
        ContactWriter::update($contact, $request->all());
        ActivityLogger::log('update', 'contact', $contact->id, ['name' => $contact->fullName]);
        return redirect()->route('contacts.show', $contact)->with('success', 'Contact updated.');
    }

    public function destroy(Contact $contact)
    {
        $id = $contact->id;
        $name = $contact->fullName;
        $contact->delete();
        ActivityLogger::log('delete', 'contact', $id, ['name' => $name]);
        return redirect()->route('contacts.index')->with('success', 'Contact deleted.');
    }
}
