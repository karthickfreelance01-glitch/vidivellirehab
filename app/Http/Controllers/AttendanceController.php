<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class AttendanceController extends Controller
{
    // 1. Attendance Marking Page
    // public function index() {
    //     $staff = DB::table('staff')->get();
    //     $today = Carbon::today()->toDateString();

    //     $attendance = DB::table('staff_attendance')
    //         ->where('attendance_date', $today)
    //         ->pluck('status','staff_id'); // staff_id => status

    //     return view('attendance.mark', compact('staff','attendance','today'));
    // }
    
    public function index(Request $request) 
{
    $selectedRole = $request->role ?? '';

    // Fetch roles dynamically from staff table
    $roles = DB::table('staff')
                ->pluck('role')
                ->unique()
                ->sort()
                ->values();

    // Staff list based on selected role
    $staffQuery = DB::table('staff');

    if ($selectedRole != '') {
        $staffQuery->where('role', $selectedRole);
    }

    $staff = $staffQuery->get();

    $today = Carbon::today()->toDateString();

    $attendance = DB::table('staff_attendance')
        ->where('attendance_date', $today)
        ->pluck('status', 'staff_id');

    return view('attendance.mark', compact('staff', 'attendance', 'today', 'roles', 'selectedRole'));
}


   public function bulkStore(Request $request)
    {
        $date = $request->attendance_date ?: Carbon::today()->toDateString();
        $attendances = (array) $request->input('attendance', []);

        if (empty($attendances)) {
            return redirect()->route('attendance.today')->with('error', 'No staff selected to mark attendance.');
        }

        foreach($attendances as $staff_id => $status){
            DB::table('staff_attendance')
                ->updateOrInsert(
                    ['staff_id'=>$staff_id,'attendance_date'=>$date],
                    ['status'=>$status]
                );
        }

        return redirect()->route('attendance.today')->with('success','Attendance saved successfully');
    }
    
   public function markByDate(Request $request)
{
    $date = $request->date ?? Carbon::today()->toDateString();

    // Load Staff
    $staff = DB::table('staff')
        ->orderBy('staff_name')
        ->get();

    // Existing attendance for date
    $attendance = DB::table('staff_attendance')
        ->where('attendance_date', $date)
        ->pluck('status', 'staff_id');

    return view('attendance.mark-by-date', compact('staff', 'attendance', 'date'));
}



public function markByDateStore(Request $request)
{
    $date = $request->attendance_date;
    $attendances = $request->attendance ?? [];

    foreach ($attendances as $staff_id => $status) {

        // If not selected, store NULL
        if ($status === "" || $status === null) {
            $status = null;
        }

        DB::table('staff_attendance')->updateOrInsert(
            [
                'staff_id' => $staff_id,
                'attendance_date' => $date
            ],
            [
                'status' => $status
            ]
        );
    }

    return back()->with('success', 'Attendance saved successfully.');
}



    // 3. Today's Attendance Report
    public function todayReport() {
        $today = Carbon::today()->toDateString();
        $attendance = DB::table('staff_attendance')
            ->join('staff','staff_attendance.staff_id','=','staff.id')
            ->where('attendance_date', $today)
            ->select('staff.staff_name','staff_attendance.status','staff.role')
            ->get();

        return view('attendance.today', compact('attendance','today'));
    }

    // 4. Attendance History
   public function history(Request $request) {
    $query = DB::table('staff_attendance')
        ->join('staff','staff_attendance.staff_id','=','staff.id')
        ->select('staff.staff_name','staff_attendance.status','staff_attendance.attendance_date');

    if ($request->filled('staff_id')) {
        $query->where('staff_id', $request->staff_id);
    }

    if ($request->filled('from_date') && $request->filled('to_date')) {
        $query->whereBetween('attendance_date', [
            $request->from_date,
            $request->to_date
        ]);
    }

    $attendance = $query->orderBy('attendance_date','desc')->get();
    $staff = DB::table('staff')->get(); // for staff filter dropdown

    return view('attendance.history', compact('attendance','staff'));
}


    // 5. Edit Attendance
    public function edit($id) {
        $record = DB::table('staff_attendance')->where('id',$id)->first();
        return view('attendance.edit', compact('record'));
    }

    // 6. Update Attendance
    public function update(Request $request, $id) {
        DB::table('staff_attendance')->where('id',$id)
            ->update([
                'status'=>$request->status
            ]);

        return redirect()->back()->with('success','Attendance updated successfully');
    }

    public function patientReport(Request $request)
{
    $staff = DB::table('staff')->get();

    $attendance = DB::table('staff_attendance')
        ->join('staff', 'staff_attendance.staff_id', '=', 'staff.id')
        ->select('staff.staff_name', 'staff_attendance.status')
        ->when($request->staff_id, fn($q) => $q->where('staff.id', $request->staff_id))
        ->get();

    // Count total per status per staff
    $totals = $attendance->groupBy('staff_name')->map(function($group){
        return [
            'Present' => $group->where('status','Present')->count(),
            'Absent' => $group->where('status','Absent')->count(),
            'Leave' => $group->where('status','Leave')->count(),
            'Half Day' => $group->where('status','Half Day')->count(),
        ];
    });

    return view('attendance.patient_report', compact('staff','attendance','totals'));
}
public function dateRangeReport(Request $request)
{
    $from = $request->from_date;
    $to = $request->to_date;
    $staff_id = $request->staff_id;
    $role = $request->role; // ⬅ new role filter

    // Always fetch all staff for dropdown
    $allStaff = DB::table('staff')->orderBy('staff_name')->get();

    // Staff for table (only after filter)
    $staffQuery = DB::table('staff')->orderBy('staff_name');

    if ($staff_id) {
        $staffQuery->where('id', $staff_id);
    }

    if ($role) {
        $staffQuery->where('role', $role); // ⬅ staff_role field
    }

    $staff = collect();
    if (($from && $to) || $staff_id || $role) {
        $staff = $staffQuery->get();
    }

    // Create date list
    $dates = [];
    if ($from && $to) {
        $start = \Carbon\Carbon::parse($from);
        $end = \Carbon\Carbon::parse($to);
        for ($date = $start; $date->lte($end); $date->addDay()) {
            $dates[] = $date->format('Y-m-d');
        }
    }

    // Attendance Records
    $attendanceRecords = collect();
    if ($staff->isNotEmpty() && !empty($dates)) {
        $attendanceRecords = DB::table('staff_attendance')
            ->select('staff_id', 'attendance_date', 'status')
            ->when($from && $to, fn($q) => $q->whereBetween('attendance_date', [$from, $to]))
            ->when($staff_id, fn($q) => $q->where('staff_id', $staff_id))
            ->get()
            ->groupBy('staff_id')
            ->map(fn($att) => $att->keyBy('attendance_date'));
    }

    // Roles list
    $roles = [
        "Accountant", "Admin Staff", "Ambulance Driver", "Cleaner", "Counselor",
        "Dietician", "Doctor", "HR Manager", "Lab Technician", "Manager",
        "Nurse", "Pharmacist", "Physiotherapist", "Radiologist", "Receptionist",
        "Security", "Ward Boy"
    ];
    sort($roles);

    return view('attendance.date_report', compact(
        'allStaff',
        'staff',
        'dates',
        'attendanceRecords',
        'from',
        'to',
        'staff_id',
        'roles',
        'role'
    ));
}
public function salary(Request $request)
{
    $from = $request->from_date ?? date('Y-m-01');
    $to   = $request->to_date   ?? date('Y-m-t');
    $staff_id = $request->staff_id;
    $role = $request->role;

    // Staff dropdown
    $allStaff = DB::table('staff')->orderBy('staff_name')->get();

    // Staff list for report
    $staffQuery = DB::table('staff')->orderBy('staff_name');

    if ($staff_id) {
        $staffQuery->where('id', $staff_id);
    }

    if ($role) {
        $staffQuery->where('role', $role);
    }

    $staff = collect();
    if ($from && $to) {
        $staff = $staffQuery->get();
    }

    /* ✅ CREATE DATE RANGE (same as your working function) */
    $dates = [];
    if ($from && $to) {
        $start = \Carbon\Carbon::parse($from);
        $end   = \Carbon\Carbon::parse($to);

        for ($date = $start; $date->lte($end); $date->addDay()) {
            $dates[] = $date->format('Y-m-d');
        }
    }

    /* ✅ ATTENDANCE MAP (correct grouping) */
    $attendanceRecords = collect();

    if ($staff->isNotEmpty() && !empty($dates)) {

        $attendanceRecords = DB::table('staff_attendance')
            ->select('staff_id','attendance_date','status')
            ->whereBetween('attendance_date', [$from, $to])
            ->when($staff_id, fn($q)=>$q->where('staff_id',$staff_id))
            ->get()
            ->groupBy('staff_id')
            ->map(fn($row) => $row->keyBy('attendance_date'));
    }

    // Role list (same as before)
    $roles = [
        "Accountant","Admin Staff","Ambulance Driver","Cleaner","Counselor",
        "Dietician","Doctor","HR Manager","Lab Technician","Manager",
        "Nurse","Pharmacist","Physiotherapist","Radiologist","Receptionist",
        "Security","Ward Boy"
    ];
    sort($roles);

    /* Salary already paid for this period (Pay button on the report) */
    $salaryPaid = collect();
    $salaryPaymentsReady = Schema::hasTable('staff_salary_payments');
    if ($salaryPaymentsReady && $staff->isNotEmpty()) {
        $salaryPaid = DB::table('staff_salary_payments')
            ->where('period_from', '>=', $from)
            ->where('period_to', '<=', $to)
            ->whereIn('staff_id', $staff->pluck('id'))
            ->groupBy('staff_id')
            ->select('staff_id', DB::raw('SUM(amount) as paid'))
            ->pluck('paid', 'staff_id');
    }

    return view('attendance.salary_reports', compact(
        'salaryPaid',
        'salaryPaymentsReady',
        'allStaff',
        'staff',
        'dates',
        'attendanceRecords',
        'from',
        'to',
        'staff_id',
        'roles',
        'role'
    ));
}


/** Attendance Salary Report > Pay: save a salary payment for the report period. */
public function salaryPay(Request $request)
{
    $request->validate([
        'staff_id'     => 'required|integer',
        'period_from'  => 'required|date',
        'period_to'    => 'required|date|after_or_equal:period_from',
        'amount'       => 'required|numeric|min:0.01',
        'payment_date' => 'required|date',
        'payment_mode' => 'nullable|string|max:50',
        'notes'        => 'nullable|string|max:500',
    ]);

    if (!Schema::hasTable('staff_salary_payments')) {
        return response()->json(['message' => 'Please run "php artisan migrate" first.'], 422);
    }

    DB::table('staff_salary_payments')->insert([
        'staff_id'     => $request->staff_id,
        'period_from'  => $request->period_from,
        'period_to'    => $request->period_to,
        'amount'       => $request->amount,
        'payment_date' => $request->payment_date,
        'payment_mode' => $request->payment_mode,
        'notes'        => $request->notes,
        'created_at'   => now(),
        'updated_at'   => now(),
    ]);

    return response()->json(['success' => true, 'message' => 'Salary payment saved.']);
}

/** Payments of one staff member inside the report period (History). */
public function salaryPayments(Request $request, $staffId)
{
    if (!Schema::hasTable('staff_salary_payments')) {
        return response()->json([]);
    }

    return response()->json(
        DB::table('staff_salary_payments')
            ->where('staff_id', $staffId)
            ->when($request->from, fn ($q) => $q->where('period_from', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->where('period_to', '<=', $request->to))
            ->orderBy('payment_date')->orderBy('id')
            ->get()
    );
}

public function salaryPaymentDelete($id)
{
    DB::table('staff_salary_payments')->where('id', $id)->delete();
    return response()->json(['success' => true, 'message' => 'Payment deleted.']);
}

public function updateAttendanceStatus(Request $request)
{
    $request->validate([
        'staff_id' => 'required',
        'attendance_date' => 'required|date',
        'status' => 'required|string',
    ]);

    $updated = DB::table('staff_attendance')
        ->updateOrInsert(
            [
                'staff_id' => $request->staff_id,
                'attendance_date' => $request->attendance_date
            ],
            ['status' => $request->status]
        );

    return response()->json([
        'success' => true,
        'message' => 'Attendance updated successfully',
    ]);
}


}
