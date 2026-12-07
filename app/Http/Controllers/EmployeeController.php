<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Employee;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EmployeeController extends Controller
{
    public function index()
    {
        $pageTitle = 'Employee List';

        // ELOQUENT
        $employees = Employee::all();

        return view('employee.index', [
            'pageTitle' => $pageTitle,
            'employees' => $employees
        ]);
    }

    public function create()
    {
        $pageTitle = 'Create Employee';

        // ELOQUENT
        $positions = Position::all();

        return view('employee.create', compact('pageTitle', 'positions'));
    }

    // Bab 8.3: simpan karyawan beserta CV
    public function store(Request $request)
    {
        $messages = [
            'required' => ':Attribute harus diisi.',
            'email' => 'Isi :attribute dengan format yang benar',
            'numeric' => 'Isi :attribute dengan angka',
            'mimes' => 'File :attribute harus berformat PDF',
            'max' => 'Ukuran file :attribute maksimal 2 MB',
            'uploaded' => 'File :attribute gagal diunggah. Maksimal 2 MB',
        ];

        $validator = Validator::make($request->all(), [
            'firstName' => 'required',
            'lastName' => 'required',
            'email' => 'required|email',
            'age' => 'required|numeric',
            'cv' => 'nullable|file|mimes:pdf|max:2048',
        ], $messages);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Get File
        $file = $request->file('cv');

        if ($file != null) {
            $originalFilename = $file->getClientOriginalName();
            $encryptedFilename = $file->hashName();

            // disk local: storage/app/private/files
            $file->store('files');
        }

        // ELOQUENT
        $employee = new Employee;
        $employee->firstname = $request->firstName;
        $employee->lastname = $request->lastName;
        $employee->email = $request->email;
        $employee->age = $request->age;
        $employee->position_id = $request->position;

        if ($file != null) {
            $employee->original_filename = $originalFilename;
            $employee->encrypted_filename = $encryptedFilename;
        }

        $employee->save();

        return redirect()->route('employees.index');
    }

    public function show(string $id)
    {
        $pageTitle = 'Employee Detail';

        // ELOQUENT
        $employee = Employee::findOrFail($id);

        return view('employee.show', compact('pageTitle', 'employee'));
    }

    public function edit(string $id)
    {
        $pageTitle = 'Edit Employee';

        // ELOQUENT
        $positions = Position::all();
        $employee = Employee::find($id);

        return view('employee.edit', compact('pageTitle', 'positions', 'employee'));
    }

    // Tugas 2: edit karyawan dan ganti CV
    public function update(Request $request, string $id)
    {
        $employee = Employee::findOrFail($id);

        $messages = [
            'required' => ':Attribute harus diisi.',
            'email' => 'Isi :attribute dengan format yang benar',
            'numeric' => 'Isi :attribute dengan angka',
            'unique' => ':Attribute sudah dipakai.',
            'mimes' => 'File :attribute harus berformat PDF',
            'max' => 'Ukuran file :attribute maksimal 2 MB',
            'uploaded' => 'File :attribute gagal diunggah. Maksimal 2 MB',
        ];

        $validator = Validator::make($request->all(), [
            'firstName' => 'required',
            'lastName' => 'required',
            'email' => 'required|email|unique:employees,email,'.$employee->id,
            'age' => 'required|numeric',
            'cv' => 'nullable|file|mimes:pdf|max:2048',
        ], $messages);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // ELOQUENT
        $employee->firstname = $request->firstName;
        $employee->lastname = $request->lastName;
        $employee->email = $request->email;
        $employee->age = $request->age;
        $employee->position_id = $request->position;

        if ($request->hasFile('cv')) {
            $file = $request->file('cv');

            // hapus CV lama
            if ($employee->encrypted_filename) {
                Storage::delete('files/'.$employee->encrypted_filename);
            }

            // simpan CV baru
            $file->store('files');
            $employee->original_filename = $file->getClientOriginalName();
            $employee->encrypted_filename = $file->hashName();
        }

        $employee->save();

        return redirect()->route('employees.index');
    }

    // Tugas 3: hapus karyawan beserta file CV
    public function destroy(string $id)
    {
        $employee = Employee::findOrFail($id);

        if ($employee->encrypted_filename) {
            Storage::delete('files/'.$employee->encrypted_filename);
        }

        // ELOQUENT
        $employee->delete();

        return redirect()->route('employees.index');
    }

    // Bab 8.4: unduh CV
    public function downloadFile($employeeId)
    {
        $employee = Employee::findOrFail($employeeId);

        if ($employee->encrypted_filename == null) {
            abort(404);
        }

        $encryptedFilename = 'files/'.$employee->encrypted_filename;
        $downloadFilename = Str::lower($employee->firstname.'_'.$employee->lastname.'_cv.pdf');

        if (Storage::exists($encryptedFilename)) {
            return Storage::download($encryptedFilename, $downloadFilename);
        }

        abort(404);
    }
}
