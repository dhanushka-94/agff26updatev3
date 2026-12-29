<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contact extends Model
{
    protected $table = 'contacts';

    public $timestamps = false;

    protected $fillable = [
        'import_id',
        'title',
        'fullName',
        'designation',
        'department',
        'institute',
        'regional_sub_station',
        'unit',
        'mobileNo1',
        'mobileNo2',
        'whatsAppNo',
        'officeNo1',
        'officeNo2',
        'faxNo1',
        'faxNo2',
        'personalEmail',
        'officialEmail',
        'address',
        'description',
        'contactType',
        'contactStatus',
        'created_at',
        'title_id',
        'designation_id',
        'department_id',
        'institute_id',
        'regional_station_id',
        'unit_id',
        'contact_type_id',
        'contact_status_id',
        'display_index',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function titleRef(): BelongsTo
    {
        return $this->belongsTo(Title::class, 'title_id');
    }

    public function designationRef(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'designation_id');
    }

    public function departmentRef(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function instituteRef(): BelongsTo
    {
        return $this->belongsTo(Institute::class, 'institute_id');
    }

    public function regionalStation(): BelongsTo
    {
        return $this->belongsTo(RegionalStation::class, 'regional_station_id');
    }

    public function unitRef(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function contactTypeRef(): BelongsTo
    {
        return $this->belongsTo(ContactType::class, 'contact_type_id');
    }

    public function contactStatusRef(): BelongsTo
    {
        return $this->belongsTo(ContactStatus::class, 'contact_status_id');
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportedData::class, 'import_id');
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        $search = trim((string) $search);
        if ($search === '') {
            return $query;
        }
        $like = '%'.$search.'%';
        return $query->where(function (Builder $q) use ($like, $search) {
            $q->where('fullName', 'like', $like);
            if (ctype_digit($search)) {
                $q->orWhere('id', (int) $search)
                    ->orWhere('display_index', (int) $search);
            }
            $q
                ->orWhere('mobileNo1', 'like', $like)
                ->orWhere('mobileNo2', 'like', $like)
                ->orWhere('whatsAppNo', 'like', $like)
                ->orWhere('officeNo1', 'like', $like)
                ->orWhere('officialEmail', 'like', $like)
                ->orWhere('personalEmail', 'like', $like)
                ->orWhere('address', 'like', $like)
                ->orWhere('designation', 'like', $like)
                ->orWhere('department', 'like', $like)
                ->orWhere('institute', 'like', $like)
                ->orWhere('unit', 'like', $like)
                ->orWhereHas('titleRef', fn (Builder $r) => $r->where('name', 'like', $like))
                ->orWhereHas('designationRef', fn (Builder $r) => $r->where('name', 'like', $like))
                ->orWhereHas('departmentRef', fn (Builder $r) => $r->where('name', 'like', $like))
                ->orWhereHas('instituteRef', fn (Builder $r) => $r->where('name', 'like', $like))
                ->orWhereHas('regionalStation', fn (Builder $r) => $r->where('name', 'like', $like))
                ->orWhereHas('unitRef', fn (Builder $r) => $r->where('name', 'like', $like));
        });
    }
}
