<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Support\ApiResponse;
use App\Support\ContactApiSerializer;
use App\Support\LankaTime;
use Illuminate\Http\Request;

class ContactsApiController extends Controller
{
    public function __invoke(Request $request)
    {
        if (!$request->isMethod('GET') && !$request->isMethod('HEAD')) {
            return ApiResponse::make([
                'status' => 'error',
                'timestamp' => LankaTime::api(),
                'message' => 'Method Not Allowed',
                'error' => 'Only GET requests are supported for contacts',
            ], 405);
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 50)));
        $search = (string) $request->query('search', '');
        $sortBy = (string) $request->query('sort_by', 'id');
        $sortOrder = strtoupper((string) $request->query('sort_order', 'ASC')) === 'DESC' ? 'desc' : 'asc';

        $sortMap = [
            'id' => 'contacts.id',
            'fullName' => 'contacts.fullName',
            'title' => 'titles.name',
            'designation' => 'designations.name',
            'department' => 'departments.name',
            'institute' => 'institutes.name',
            'regional_station' => 'regional_stations.name',
            'unit' => 'units.name',
            'created_at' => 'contacts.created_at',
        ];
        if (!isset($sortMap[$sortBy])) {
            $sortBy = 'id';
        }

        $query = Contact::query()
            ->with(['titleRef', 'designationRef', 'departmentRef', 'instituteRef', 'regionalStation', 'unitRef', 'contactTypeRef', 'contactStatusRef'])
            ->leftJoin('titles', 'contacts.title_id', '=', 'titles.id')
            ->leftJoin('designations', 'contacts.designation_id', '=', 'designations.id')
            ->leftJoin('departments', 'contacts.department_id', '=', 'departments.id')
            ->leftJoin('institutes', 'contacts.institute_id', '=', 'institutes.id')
            ->leftJoin('regional_stations', 'contacts.regional_station_id', '=', 'regional_stations.id')
            ->leftJoin('units', 'contacts.unit_id', '=', 'units.id')
            ->select('contacts.*');

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('contacts.fullName', 'like', $like)
                    ->orWhere('titles.name', 'like', $like)
                    ->orWhere('designations.name', 'like', $like)
                    ->orWhere('departments.name', 'like', $like)
                    ->orWhere('institutes.name', 'like', $like)
                    ->orWhere('regional_stations.name', 'like', $like)
                    ->orWhere('units.name', 'like', $like)
                    ->orWhere('contacts.mobileNo1', 'like', $like)
                    ->orWhere('contacts.officialEmail', 'like', $like);
            });
        }

        $total = (clone $query)->count('contacts.id');
        $contacts = $query->orderBy($sortMap[$sortBy], $sortOrder)
            ->forPage($page, $perPage)
            ->get();

        return ApiResponse::make(ApiResponse::envelope(
            $contacts->map(fn (Contact $contact) => ContactApiSerializer::one($contact))->values()->all(),
            [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => (int) ceil($total / $perPage),
            ]
        ));
    }
}
