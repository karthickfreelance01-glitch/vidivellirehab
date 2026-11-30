<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Psychologist notes / progress sheet (FL-5). */
class PsychologistnotesController extends Controller
{
    protected array $fields = [
        'patient_id', 'staff_id', 'note_date', 'session_no', 'presenting_complaints',
        'behaviour_observation', 'mood_affect', 'thought_content', 'insight_judgement',
        'craving_level', 'assessment_tool', 'assessment_score', 'therapy_given',
        'progress_status', 'plan', 'next_session_date', 'remarks',
    ];

    public function index(Request $request)
    {
        $query = DB::table('psychologist_notes')
            ->leftJoin('patients', 'psychologist_notes.patient_id', '=', 'patients.id')
            ->leftJoin('staff', 'psychologist_notes.staff_id', '=', 'staff.id')
            ->select('psychologist_notes.*', 'patients.name as patient_name', 'patients.ip_number', 'staff.staff_name');

        if ($request->filled('patient_id')) {
            $query->where('psychologist_notes.patient_id', $request->patient_id);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('psychologist_notes.note_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('psychologist_notes.note_date', '<=', $request->to_date);
        }

        $notes    = $query->orderByDesc('psychologist_notes.note_date')->orderByDesc('psychologist_notes.id')->get();
        $patients = DB::table('patients')->select('id', 'name', 'ip_number')->orderBy('name')->get();

        return view('psychologistnotes.index', compact('notes', 'patients'));
    }

    public function create()
    {
        $patients = DB::table('patients')->where('discharge_status', 'Pending')->orderBy('name')->get();
        $staff    = DB::table('staff')->orderBy('staff_name')->get();
        $note     = null;

        return view('psychologistnotes.form', compact('patients', 'staff', 'note'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['document']   = $this->upload($request);
        $data['created_at'] = now();
        $data['updated_at'] = now();

        DB::table('psychologist_notes')->insert($data);

        return redirect('psychologist-notes')->with('success', 'Psychologist note saved.');
    }

    public function edit($id)
    {
        $note = DB::table('psychologist_notes')->where('id', $id)->first();
        if (! $note) {
            return redirect('psychologist-notes')->with('error', 'Note not found.');
        }
        $patients = DB::table('patients')->orderBy('name')->get();
        $staff    = DB::table('staff')->orderBy('staff_name')->get();

        return view('psychologistnotes.form', compact('patients', 'staff', 'note'));
    }

    public function update(Request $request, $id)
    {
        $data = $this->validated($request);
        if ($path = $this->upload($request)) {
            $data['document'] = $path;
        }
        $data['updated_at'] = now();

        DB::table('psychologist_notes')->where('id', $id)->update($data);

        return redirect('psychologist-notes')->with('success', 'Psychologist note updated.');
    }

    public function destroy($id)
    {
        DB::table('psychologist_notes')->where('id', $id)->delete();

        return redirect('psychologist-notes')->with('success', 'Psychologist note deleted.');
    }

    protected function validated(Request $request): array
    {
        $request->validate([
            'patient_id'        => 'required|exists:patients,id',
            'note_date'         => 'required|date',
            'staff_id'          => 'nullable|integer',
            'session_no'        => 'nullable|integer|min:1',
            'craving_level'     => 'nullable|integer|min:0|max:10',
            'next_session_date' => 'nullable|date',
            'document'          => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:4096',
        ]);

        $data = [];
        foreach ($this->fields as $f) {
            $val = $request->input($f);
            $data[$f] = ($val === '' ? null : $val);
        }

        return $data;
    }

    protected function upload(Request $request): ?string
    {
        if (! $request->hasFile('document')) {
            return null;
        }
        $dir = public_path('psychologist-notes/doc');
        if (! file_exists($dir)) {
            mkdir($dir, 0777, true);
        }
        $file = $request->file('document');
        $name = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $file->move($dir, $name);

        return 'psychologist-notes/doc/' . $name;
    }
}
