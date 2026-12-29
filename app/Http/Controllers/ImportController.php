<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ImportedData;
use App\Support\Access;
use App\Support\ActivityLogger;
use App\Support\ExcelImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ImportController extends Controller
{
    public function index()
    {
        return view('import.index', [
            'imports' => ImportedData::query()->orderByDesc('import_date')->orderByDesc('id')->paginate(20),
            'canManage' => Access::can('imports.manage'),
        ]);
    }

    public function show(ImportedData $import)
    {
        return view('import.show', [
            'import' => $import,
            'contacts' => Contact::query()->where('import_id', $import->id)->orderBy('id')->paginate(25),
            'canManage' => Access::can('imports.manage'),
        ]);
    }

    public function sample()
    {
        return ExcelImport::sampleDownload();
    }

    public function store(Request $request)
    {
        $request->validate([
            'excelFile' => ['required', 'file', 'max:5120', 'mimes:xls,xlsx'],
        ]);

        $file = $request->file('excelFile');
        $ext = strtolower($file->getClientOriginalExtension());
        $magic = (string) file_get_contents($file->getRealPath(), false, null, 0, 8);
        $isXlsx = strncmp($magic, "PK\x03\x04", 4) === 0;
        $isXls = strncmp($magic, "\xD0\xCF\x11\xE0", 4) === 0;
        if (($ext === 'xlsx' && !$isXlsx) || ($ext === 'xls' && !$isXls)) {
            return back()->withErrors(['excelFile' => 'Uploaded file content is not a valid Excel spreadsheet.']);
        }

        $result = ExcelImport::import($file->getRealPath(), $file->getClientOriginalName());
        ActivityLogger::log('import', 'import', $result['batch']->id, [
            'file' => $result['file_name'],
            'records' => $result['imported'],
            'skipped' => $result['skipped'],
        ]);

        $message = $result['imported'].' contacts imported from '.$result['file_name'].'.';
        if ($result['skipped'] > 0) {
            $message .= ' '.$result['skipped'].' row(s) were skipped because Full Name was missing.';
        }
        if ($result['cleaned'] > 0) {
            $message .= ' '.$result['cleaned'].' invalid phone or email value(s) were cleared.';
        }

        return redirect()->route('import.show', $result['batch'])->with('success', $message);
    }

    public function destroy(ImportedData $import)
    {
        $id = $import->id;
        $name = $import->file_name;
        $count = Contact::query()->where('import_id', $id)->count();
        DB::transaction(function () use ($import, $id) {
            Contact::query()->where('import_id', $id)->delete();
            $import->delete();
        });
        ActivityLogger::log('delete', 'import', $id, ['file' => $name, 'contacts_deleted' => $count]);
        return redirect()->route('import.index')->with('success', "Import deleted with $count contact(s).");
    }
}
