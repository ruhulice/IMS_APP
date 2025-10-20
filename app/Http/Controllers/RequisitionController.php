<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Mail\MailNotification;
use App\Models\ApprovalFlow;
use App\Models\ApprovalRole;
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
        $approvalRole = ApprovalRole::where('initial', $initial)->first();

        //dd($approvalRole);
        $statusid = 1;
        $statusidList = []; // for RUH

        //dd($approvalRole->rolename."Director".$approvalRole->division);
        if ($approvalRole->rolename == "System Manager") {
            $statusidList = [1];

        } elseif ($approvalRole->rolename == "Director" && $approvalRole->division == "ICT") {
            $statusidList = [2, 7];

        } elseif ($approvalRole->rolename == "Director") {
            $statusidList = [2];

        } elseif ($approvalRole->rolename == "DED(Opn)" || $approvalRole->rolename == "DED(P&D)") {
            $statusidList = [3];

        } elseif ($approvalRole->rolename == "ED") {
            $statusidList = [4];

        } elseif ($approvalRole->rolename == "Admin") {
            //dd("OK");
            $statusidList = [1, 2, 3, 4, 5, 7];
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
        $user = Auth::user()->user_name;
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
        $divisionid = (int) Employees::where('employmentstatusid', 1)->where('employeeinitial', $request->requisitionby)->value('divisionid');
        try {
            DB::transaction(function () use ($request, $user, $divisionid) {

                // Insert into master
                $requisition = Requisitions::create([
                    'requisitiondate' => $request->requisitiondate,
                    'requisitionsubject' => $request->requisitionsubject,
                    'requisitionby'   => $request->requisitionby,
                    'status'          => 1,
                    'totalamount'     => 0, // will update later
                    'requisitionpurpose'      => $request->requisitionpurpose,
                    'divisionid' => $divisionid,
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
                    'documenttypeid'   => 1,  // for requisition
                    'documentid'       => $requisition->id,
                    'projectno'        => $request->projectno[0] ?? null,
                    'submitdate'       => now()->toDateString(),
                    'statusid'         => 1,
                    'approvalpathid'   => 1,
                    'fromauthor'     => $user,
                    'toauthor'       => 'MMM',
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
    public function update(Request $request, $id)
    {
        $user = Auth::user()->user_name;
        $requisition = Requisitions::where('id', $id)->first();
        $approvalflow = ApprovalFlow::where('documentid', $id) ->where('documenttypeid', 1)
                        ->where('iscurrentflow', true)->first();

        //dd($requisition);
        //dd($approvalflow);
        //Request by
        $requestby = $requisition->requisitionby;
        //System Manager
        $systemManager = ApprovalRole::where('rolename', 'System Manager')->value('initial');
        // user Director
        $userDirector = DB::table('employmentinfo as e')
            ->join('approvalrole as a', 'e.divisionid', '=', 'a.divisionid')->where('a.head', 1)
            ->where('e.employeeinitial', $requestby)->value('a.initial as director');
        //ICT Director
        $ictDirector = ApprovalRole::where('head', 1)->where('division', 'ICT')->value('initial');
        // DED
        $ded = ApprovalRole::where('head', 1)->where('division', 'DED(Opn)')->value('initial');
        // ED
        $ED = ApprovalRole::where('head', 1)->where('division', 'ED')->value('initial');
        // Determine the next approver and status
        $statusid = 1;
        $appverpathid = 1;
        $toauthor = "";

        //dd($systemManager);
        //dd($userDirector);
        // dd($ictDirector);

        if ($requisition->status == 1 && $approvalflow->toauthor = $user && $approvalflow->iscurrentflow == true) {  // System Manager
            //dd($user."SYsyer");
            $toauthor = $userDirector;
            $statusid = 2;
            $appverpathid = 2;
            $toemail = User::where('user_name', $userDirector)->value('email');
        } elseif ($requisition->status == 2 && $approvalflow->toauthor = $user && $approvalflow->iscurrentflow == true) { // User Director
            // dd($toemail);
            $toauthor = $ictDirector;
            $statusid = 7;
            $appverpathid = 2;
            $toemail = User::where('user_name', $ictDirector)->value('email');
        } elseif ($requisition->status == 7 && $approvalflow->toauthor = $user && $approvalflow->iscurrentflow == true) {   // ICT Director
            // dump($user->user_name);
            $toauthor = $ded;
            $statusid = 3;
            $appverpathid = 3;
            $toemail = User::where('user_name', $ded)->value('email');
        } elseif ($requisition->status == 3 && $approvalflow->toauthor = $user && $approvalflow->iscurrentflow == true) {  //DED

            if ($requisition->totalamount <= 100000) {  // <=  1 lac DED Approval only
                $statusid = 5;
                $toauthor = "";
                $appverpathid = 5;
                $toemail = User::where('user_name', $requestby)->value('email');
            } else {
                $statusid = 4;
                $toauthor = $ED;
                $appverpathid = 4;
                $toemail = User::where('user_name', $ED)->value('email');

            }

        } elseif ($requisition->status == 4 && $approvalflow->toauthor = $user && $approvalflow->iscurrentflow == true) {  //ED
            // dump($user->user_name);
            $toauthor = "";
            $statusid = 5;
            $appverpathid = 5;
            $toemail = User::where('user_name', $requestby)->value('email');
        }
        // Update MemoInfo
        $requisition->status =  $statusid ;
        $requisition->save();
        //Update Approval Flow
        $approvalflow->toauthor = $user;
        $approvalflow->comments = $request->comments;
        $approvalflow->iscurrentflow = false;
        $approvalflow->save();
        // dd($user);
        //dd($toauthor."-toauthor");
        $appflow = new ApprovalFlow();
        $appflow->documenttypeid = 1;
        $appflow->documentid = $requisition->id;
        //$appflow->projectno = $requisition->projectno;
        $appflow->submitdate = Carbon::now()->toDateString();
        $appflow->statusid = $statusid;
        $appflow->approvalpathid =  $appverpathid;
        $appflow->fromauthor = $user;
        $appflow->toauthor = $toauthor;
        $appflow->approvedate = Carbon::now();
        $appflow->comments = $request->approver_comment;
        $appflow->iscurrentflow = true;
        $appflow->save();
        // Prepare email details
        // Prepare email details
        $details = [
            'title' => 'Requisition approval Pending',
            //'body'  => 'Hello, your request #' . $id . ' was approved successfully.'
            'body'  => 'You have a pending request http://10.0.7.200:2021/admin/requisitions/'.$id . ' for approval'
        ];

        $requesbyemail = strtolower($requestby) . '@iwmbd.org';
        $sysmanageremail = strtolower($systemManager) . '@iwmbd.org';
        // Send plain text email
        Mail::raw($details['body'], function ($message) use ($toemail, $requesbyemail, $sysmanageremail) {
            $message->to($toemail)
                    ->cc([$requesbyemail,$sysmanageremail, 'ruh@iwmbd.org'])
                    ->subject('Approval Notification');
        });


        return redirect()->route('admin.requisitions.index')->with(['message' => 'Equipment transfer updated successfully.']);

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
            ->join('users as u', 'af.fromauthor', '=', 'u.user_name')
            ->join('statuses as s', 'af.statusid', '=', 's.id')
            ->select(
                'af.id',
                'af.fromauthor',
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
