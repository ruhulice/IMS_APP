<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Mail\MailNotification;
use App\Models\ApprovalFlow;
use App\Models\Category;
use App\Models\Condition;
use App\Models\Division;
use App\Models\Employees;
use App\Models\Project;
use App\Models\SubCategory;
use App\Models\User;
use App\Models\Requisitions;
use App\Models\RequisitionsDetail;
use App\Models\Status;
use App\Models\Uploaddocuments;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use SebastianBergmann\CodeCoverage\Driver\Selector;
use Illuminate\Support\Facades\File;

class RequisitionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }


    public function index()
    {
        $initial = Auth::user()->user_name;
        // dd($initial);
        $statusid = 1;
        $statusidList = []; // for RUH

        // Determine status filter based on user
        if ($initial === "MMM") {
            $statusidList = [1];
        } elseif ($initial === "ALD") {
            // $statusid = 2;
            $statusidList = [1, 2, 3, 4, 5];
        } elseif ($initial === "MAI") {
            // $statusid = 3;
            $statusidList = [3];
        } elseif ($initial === "SMR") {
            // $statusid = 4;
            $statusidList = [4];
        } elseif ($initial === "RUH") {
            $statusidList = [1, 2, 3, 4, 5];
        }

        // Build base query
        $requisitions = DB::table('requisitions as reqi')
            ->join('requisitionsdetail as reqd', 'reqi.id', '=', 'reqd.requisitionsid')
            ->join('category as c', 'reqd.categoryid', '=', 'c.id')
            ->join('subcategory as sc', 'reqd.subcategoryid', '=', 'sc.id')
            ->join('projectinfo as p', 'reqd.projectno', '=', 'p.projectno')
            ->join('division as d', 'p.divisionid', '=', 'd.divisionid')
            ->join('statuses as s', DB::raw('CAST(reqi.status AS INTEGER)'), '=', 's.id')
            ->select(
                'reqi.id',
                'reqi.requisitionby',
                'reqi.requisitiondate',
                'reqi.requisitionsubject',
                'reqi.status as status_id',
                's.status as status',
                'reqi.requisitionpurpose',
                'reqd.divisionid',
                'd.divisionname',
                'reqd.projectno',
                'reqd.empinitial',
                'reqd.categoryid',
                'c.categoryname',
                'reqd.subcategoryid',
                'sc.subcategoryname',
                'reqd.techspecification',
                'reqd.rate',
                'reqd.quantity',
                'reqd.uom',
                'reqd.price'
            )->orderBy('reqi.id', 'desc');

        // if (!empty($statusidList)) {
        //     $requisitions->whereIn('reqi.status', $statusidList);
        // } else {
        //     $requisitions->where('reqi.status', $statusid);
        // }
        if (!empty($statusidList)) {
            $requisitions->whereIn('reqi.status', $statusidList);
        } else {
            $requisitions->where('requisitionby', $initial);
        }

        $requisitions = $requisitions->get();

        return view('requisitions.index', compact('requisitions'));
    }
    public function create()
    {
        $initial = Auth::user()->user_name;
        $employee = Employees::where('employeeinitial', $initial)->where('employmentstatusid', '=', 1)->first();
        $divisions  = Division::where('divisionid', $employee->divisionid)->first();
        $category = Category::whereIn('categoryid', ['CM','CP','CS','CE','CA'])->get();
        $projects = Project::where('divisionid', $employee->divisionid)->whereIn('projecttypeid', [2, 4])->whereRaw('LENGTH(ProjectNo) <= 6')->get();

        return view('requisitions.create', compact('category', 'divisions', 'initial', 'projects'));
    }

    public function store(Request $request)
    {
        $userid = Auth::user()->id;
        // Validation
        $request->validate([
            'requisitiondate'   => 'required|date',
            'requisitionby'     => 'required|string',
            'requisitionsubject' => 'required|string',
            'requisitionpurpose' => 'nullable|string',
            'projectno'         => 'required|array',
            'categoryid'        => 'required|array',
            'subcategoryid'     => 'required|array',
            'techspecification' => 'required|array',
            'quantity'          => 'required|array',
            'rate'              => 'required|array',
            'price'             => 'required|array',
            // 'pdffile'           => 'nullable|mimes:pdf,msg|max:20480',
        ]);
        // dd($request);
        try {
            DB::transaction(function () use ($request, $userid) {

                // Insert into master
                $requisition = Requisitions::create([
                    'requisitiondate' => $request->requisitiondate,
                    'requisitionsubject' => $request->requisitionsubject,
                    'requisitionby'   => $request->requisitionby,
                    'status'          => 1,
                    'totalamount'     => 0, // will update later
                    'requisitionpurpose'      => $request->requisitionpurpose,
                    'created_at'      => now(),
                ]);

                $totalAmount = 0;



                // Insert into child table
                foreach ($request->categoryid as $key => $value) {
                    $price = $request->price[$key] ?? 0;
                    $totalAmount += $price;
                    // $divisionid = Project::where('projectno', $request->projectno[$key])->select('divisionid')->first();
                    RequisitionsDetail::create([
                        'requisitionsid'     => $requisition->id,
                        'categoryid'        => $request->categoryid[$key],
                        'subcategoryid'     => $request->subcategoryid[$key],
                        'techspecification' => $request->techspecification[$key],
                        'divisionid'        => $request->divisionid[$key] ?? null,
                        'projectno'         => $request->projectno[$key],
                        'empinitial'        => $request->requisitionby, //$request->empinitial[$key] ?? null,
                        'quantity'          => $request->quantity[$key],
                        'uom'               => 'Nos.',
                        'rate'              => $request->rate[$key] ?? 0,
                        'price'             => $price ?? 0,
                        'created_at'        => now(),
                    ]);
                }

                // Update total amount in master
                $requisition->update(['totalamount' => $totalAmount]);

                // Create approval flow
                $appflow = ApprovalFlow::create([
                    'documenttypeid'   => 1,
                    'documentid'       => $requisition->id,
                    'projectno'        => $request->projectno[0] ?? null,
                    'submitdate'       => now()->toDateString(),
                    'statusid'         => 1,
                    'approvalpathid'   => 1,
                    'fromauthorid'     => $userid,
                    'toauthorid'       => 3,
                    'comments'         => '',
                    'iscurrentflow'    => true,
                ]);

            });

            return redirect()->route('admin.requisitions.index')
                             ->with('success', 'Requisition created successfully.');

        } catch (\Exception $e) {
            Log::error('Requisition creation failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to save requisition: ' . $e->getMessage());
        }
    }
    public function show($id)
    {

        $requisitions = DB::table('requisitions as reqi')
            ->join('requisitionsdetail as reqd', 'reqi.id', '=', 'reqd.requisitionsid')
            ->join('category as c', 'reqd.categoryid', '=', 'c.id')
            ->join('subcategory as sc', 'reqd.subcategoryid', '=', 'sc.id')
            ->join('projectinfo as p', 'reqd.projectno', '=', 'p.projectno') // ✅ fixed alias syntax
            ->join('division as d', 'p.divisionid', '=', 'd.divisionid')
            ->join('statuses as s', DB::raw('CAST(reqi.status AS INTEGER)'), '=', 's.id')
            ->select(
                'reqi.id',
                'reqi.requisitionby',
                'reqi.requisitiondate',
                'reqi.requisitionsubject',
                'reqi.status as status_id',
                's.status as status',
                'reqi.requisitionpurpose',
                'reqd.divisionid',
                'd.divisionname',
                'reqd.projectno',
                'reqd.empinitial',
                'reqd.categoryid',
                'c.categoryname',
                'reqd.subcategoryid',
                'sc.subcategoryname',
                'reqd.techspecification',
                'reqd.rate',
                'reqd.quantity',
                'reqd.uom',
                'reqd.price'
            )->where('reqi.id', $id)->get();

        $documents = DB::table('uploaddocuments')
            ->where('documenttype', 1)
            ->where('documentid', $id)
            ->orderByDesc('id')
            ->get();
        //dd($pdf);

        return view('requisitions.show', compact('requisitions', 'documents'));
    }
    public function report($id)
    {
        $items = DB::table('requisitions as reqi')
         ->join('requisitionsdetail as reqd', 'reqi.id', '=', 'reqd.requisitionsid')
         ->join('category as c', 'reqd.categoryid', '=', 'c.id')
         ->join('subcategory as sc', 'reqd.subcategoryid', '=', 'sc.id')
         ->join('projectinfo as p', 'reqd.projectno', '=', 'p.projectno') // ✅ fixed alias syntax
         ->join('division as d', 'p.divisionid', '=', 'd.divisionid')
         ->join('statuses as s', DB::raw('CAST(reqi.status AS INTEGER)'), '=', 's.id')
         ->select(
             'reqi.id',
             'reqi.requisitionby',
             'reqi.requisitiondate',
             'reqi.requisitionsubject',
             'reqi.status as status_id',
             's.status as status',
             'reqi.requisitionpurpose',
             'reqd.divisionid',
             'd.divisionname',
             'reqd.projectno',
             'reqd.empinitial',
             'reqd.categoryid',
             'c.categoryname',
             'reqd.subcategoryid',
             'sc.subcategoryname',
             'reqd.techspecification',
             'reqd.rate',
             'reqd.quantity',
             'reqd.uom',
             'reqd.price'
         )->where('reqi.id', $id)->get();

        //Approval flow
        $approvalFlows = DB::table('approvalflow as af')
            ->join('users as u', 'af.fromauthorid', '=', 'u.id')
            ->join('statuses as s', 'af.statusid', '=', 's.id')
            ->select(
                'af.id',
                'af.fromauthorid',
                'u.user_name',
                'u.name',
                'u.designation',
                'af.statusid',
                's.status',
                'af.submitdate',
                'af.approvalpathid'
            )
            ->where('af.documentid', $id)
            ->where('af.statusid', '<>', 1)
            ->orderBy('af.id', 'asc')
            ->get();


        //return view('gate_pass.gate_pass_print', compact('items'));
        return view('requisitions.report', compact('items', 'approvalFlows'));
    }
    public function edit($id)
    {
        dd($id);
        return view('requisitions.index');
    }


    //end
}
