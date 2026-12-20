<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Nurse Intake / Psychology Intake / Counsellor Note.
 * One controller for all three; the fields of each form come from
 * config/intake_forms.php. Admin and staff can add, view, edit, delete,
 * print and download (PDF).
 */
class IntakeFormController extends Controller
{
    /* ------------------------------------------------------------------ */

    protected function schema(string $type): array
    {
        $schema = config("intake_forms.$type");
        abort_if(! $schema, 404);

        return $schema;
    }

    protected function staffList()
    {
        return DB::table('staff')->select('id', 'staff_name')->orderBy('staff_name')->get();
    }

    protected function findRecord(string $type, $id)
    {
        $record = DB::table('intake_forms')
            ->leftJoin('patients', 'intake_forms.patient_id', '=', 'patients.id')
            ->leftJoin('staff', 'intake_forms.staff_id', '=', 'staff.id')
            ->leftJoin('users', 'intake_forms.created_by', '=', 'users.id')
            ->where('intake_forms.form_type', $type)
            ->where('intake_forms.id', $id)
            ->select('intake_forms.*', 'patients.name as patient_name', 'patients.ip_number',
                'patients.age as patient_age', 'patients.gender as patient_gender',
                'patients.date_of_admission', 'staff.staff_name', 'users.name as created_by_name')
            ->first();

        abort_if(! $record, 404);
        $record->data = json_decode($record->data ?? '[]', true) ?: [];

        return $record;
    }

    /* ------------------------------------------------------------------ */

    public function index(Request $request, string $type)
    {
        $schema = $this->schema($type);

        $query = DB::table('intake_forms')
            ->leftJoin('patients', 'intake_forms.patient_id', '=', 'patients.id')
            ->leftJoin('staff', 'intake_forms.staff_id', '=', 'staff.id')
            ->leftJoin('users', 'intake_forms.created_by', '=', 'users.id')
            ->where('intake_forms.form_type', $type)
            ->select('intake_forms.id', 'intake_forms.form_date', 'intake_forms.patient_id', 'intake_forms.updated_at',
                'patients.name as patient_name', 'patients.ip_number', 'staff.staff_name', 'users.name as created_by_name');

        if ($request->filled('patient_id')) {
            $query->where('intake_forms.patient_id', $request->patient_id);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('intake_forms.form_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('intake_forms.form_date', '<=', $request->to_date);
        }

        $records  = $query->orderByDesc('intake_forms.form_date')->orderByDesc('intake_forms.id')->get();
        $patients = DB::table('patients')->select('id', 'name', 'ip_number')->orderBy('name')->get();

        return view('intake_forms.index', compact('type', 'schema', 'records', 'patients'));
    }

    public function create(Request $request, string $type)
    {
        $schema   = $this->schema($type);
        $patients = DB::table('patients')->where('discharge_status', 'Pending')
            ->select('id', 'name', 'ip_number')->orderBy('name')->get();
        $staff    = $this->staffList();
        $record   = null;
        $selectedPatient = $request->query('patient_id');

        return view('intake_forms.form', compact('type', 'schema', 'patients', 'staff', 'record', 'selectedPatient'));
    }

    public function store(Request $request, string $type)
    {
        $schema = $this->schema($type);
        $base   = $this->validateBase($request);

        $id = DB::table('intake_forms')->insertGetId($base + [
            'form_type'  => $type,
            'data'       => json_encode($this->collectData($request, $schema['fields']), JSON_UNESCAPED_UNICODE),
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('intake.show', [$type, $id])->with('success', $schema['title'] . ' saved.');
    }

    public function show(string $type, $id)
    {
        $schema = $this->schema($type);
        $record = $this->findRecord($type, $id);

        return view('intake_forms.show', compact('type', 'schema', 'record'));
    }

    public function edit(string $type, $id)
    {
        $schema   = $this->schema($type);
        $record   = $this->findRecord($type, $id);
        $patients = DB::table('patients')->select('id', 'name', 'ip_number')->orderBy('name')->get();
        $staff    = $this->staffList();
        $selectedPatient = $record->patient_id;

        return view('intake_forms.form', compact('type', 'schema', 'patients', 'staff', 'record', 'selectedPatient'));
    }

    public function update(Request $request, string $type, $id)
    {
        $schema = $this->schema($type);
        $this->findRecord($type, $id);
        $base   = $this->validateBase($request);

        DB::table('intake_forms')->where('id', $id)->where('form_type', $type)->update($base + [
            'data'       => json_encode($this->collectData($request, $schema['fields']), JSON_UNESCAPED_UNICODE),
            'updated_by' => Auth::id(),
            'updated_at' => now(),
        ]);

        return redirect()->route('intake.show', [$type, $id])->with('success', $schema['title'] . ' updated.');
    }

    public function destroy(string $type, $id)
    {
        $schema = $this->schema($type);
        DB::table('intake_forms')->where('id', $id)->where('form_type', $type)->delete();

        return redirect()->route('intake.index', $type)->with('success', $schema['title'] . ' deleted.');
    }

    public function print(string $type, $id)
    {
        $schema = $this->schema($type);
        $record = $this->findRecord($type, $id);
        $pdf    = false;

        return view('intake_forms.print', compact('type', 'schema', 'record', 'pdf'));
    }

    public function pdf(string $type, $id)
    {
        $schema = $this->schema($type);
        $record = $this->findRecord($type, $id);
        $pdf    = true;

        $file = Str::slug($schema['menu'] . ' ' . ($record->ip_number ?: $record->patient_id) . ' ' . $record->patient_name) . '.pdf';

        return Pdf::loadView('intake_forms.print', compact('type', 'schema', 'record', 'pdf'))
            ->setPaper('a4')
            ->download($file);
    }

    /** Patient details used to pre-fill the form when a patient is picked. */
    public function patient($id)
    {
        $p = DB::table('patients')->where('id', $id)->first();
        abort_if(! $p, 404);

        return response()->json([
            'ip_number'         => $p->ip_number ?? '',
            'name'              => $p->name ?? '',
            'age'               => $p->age ?? '',
            'gender'            => $p->gender ?? '',
            'date_of_birth'     => $p->date_of_birth ?? '',
            'date_of_admission' => $p->date_of_admission ?? '',
            'time_of_admission' => isset($p->time_of_admission) ? substr((string) $p->time_of_admission, 0, 5) : '',
            'marital_status'    => $p->marital_status ?? '',
            'occupation'        => $p->occupation ?? '',
            'patient_case'      => $p->patient_case ?? '',
            'referral_source'   => $p->referral_source ?? '',
        ]);
    }

    /* ------------------------------------------------------------------ */

    protected function validateBase(Request $request): array
    {
        $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'form_date'  => 'required|date',
            'staff_id'   => 'nullable|integer',
        ]);

        return [
            'patient_id' => (int) $request->patient_id,
            'staff_id'   => $request->filled('staff_id') ? (int) $request->staff_id : null,
            'form_date'  => $request->form_date,
        ];
    }

    /** Keep only the fields defined for the form, cleaned up by type. */
    protected function collectData(Request $request, array $fields): array
    {
        $in   = (array) $request->input('f', []);
        $data = [];

        foreach ($fields as $field) {
            if ($field['type'] === 'section') {
                continue;
            }
            $name = $field['name'];
            $val  = $in[$name] ?? null;

            switch ($field['type']) {
                case 'checkbox':
                    $data[$name] = array_values(array_intersect($field['options'], (array) $val));
                    break;

                case 'radio':
                    $data[$name] = in_array($val, $field['options'], true) ? $val : null;
                    break;

                case 'grid':
                    $rows = [];
                    foreach ($field['rows'] as $i => $label) {
                        foreach ($field['columns'] as $key => $col) {
                            $rows[$i][$key] = $this->clean($val[$i][$key] ?? null);
                        }
                    }
                    $data[$name] = $rows;
                    break;

                case 'repeater':
                    $rows = [];
                    foreach ((array) $val as $row) {
                        $clean = [];
                        foreach ($field['columns'] as $key => $col) {
                            $clean[$key] = $this->clean($row[$key] ?? null);
                        }
                        if (array_filter($clean, fn ($v) => $v !== null && $v !== '')) {
                            $rows[] = $clean;
                        }
                    }
                    $data[$name] = $rows;
                    break;

                default:
                    $data[$name] = $this->clean($val);
            }
        }

        return $data;
    }

    protected function clean($v): ?string
    {
        if (is_array($v)) {
            return null;
        }
        $v = trim((string) $v);

        return $v === '' ? null : Str::limit($v, 20000, '');
    }
}
