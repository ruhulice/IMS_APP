<?php

namespace App\Http\Controllers;

use App\Mail\MailNotification;
use App\Models\ApprovalFlow;
use App\Models\ApprovalRole;
use App\Models\Category;
use App\Models\Condition;
use App\Models\Division;
use App\Models\Employees;
use App\Models\Project;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\MemoInfo;
use App\Models\MemoDetails;
use App\Models\Requisitions;
use App\Models\Status;
use App\Models\Uploaddocuments;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use SebastianBergmann\CodeCoverage\Driver\Selector;
use Illuminate\Support\Facades\File;

class MemoController extends Controller
{
    //
    //
    public function __construct()
    {
        $this->middleware('auth');
    }


    public function index()
    {

        // $category = Category::whereIn('categoryid', ['CM','CP','CS','CE','CA'])->get();
        // $statues = Status::all();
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
            $statusidList = [1, 2, 3, 4, 5];
        }

        // Build base query
        $query = DB::table('memoinfo as reqi')
            ->join('memodetails as reqd', 'reqi.id', '=', 'reqd.memoid')
            ->join('category as c', 'reqd.categoryid', '=', 'c.id')
            ->join('subcategory as sc', 'reqd.subcategoryid', '=', 'sc.id')
             ->join('projectinfo as p', 'reqd.projectno', '=', 'p.projectno')
             ->join('division as d', 'p.divisionid', '=', 'd.divisionid')
            ->join('statuses as s', DB::raw('CAST(reqi.status AS INTEGER)'), '=', 's.id')
            ->select(
                'reqi.id',
                'reqi.memoby',
                'reqi.memodate',
                'reqd.empinitial',
                'reqi.status as status_id',
                's.status as status',
                'reqi.memobody',
                'reqd.divisionid',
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

        // // Apply status filter
        if (!empty($statusidList)) {
            $query->whereIn('reqi.status', $statusidList);
        } else {
            $query->where('reqi.status', $statusid);
        }

        $requisitions = $query->orderBy('reqi.id', 'desc')->get();

        return view('memo.index', compact('requisitions'));
    }


    public function create()
    {
        $initial = Auth::user()->user_name;
        $requisitions = DB::table('requisitions')
        ->where('status', 5)
        ->select('id', 'requisitionsubject')
        ->get();

        return view('memo.create', compact('requisitions', 'initial'));
    }
    public function store(Request $request)
    {
        $user = Auth::user()->user_name;
        // Validation
        $request->validate([
            'memodate' => 'required|date',
            'memoby' => 'required|string',
            'requisitions' => 'required|array',
            'requisitions.*' => 'required|array',
            'requisitions.*.*.id' => 'required',
            'requisitions.*.*.categoryid' => 'required',
            'requisitions.*.*.subcategoryid' => 'required',
            'requisitions.*.*.requisitionby' => 'required',
            'requisitions.*.*.divisionname' => 'required',
            'requisitions.*.*.projectno' => 'required',
            'requisitions.*.*.techspecification' => 'required',
            'requisitions.*.*.quantity' => 'required|numeric',
            'requisitions.*.*.rate' => 'required|numeric',
            'requisitions.*.*.price' => 'required|numeric',
        ]);
        // dd($request);
        try {
            DB::transaction(function () use ($request, $user) {

                // Insert into master table
                $requisition = MemoInfo::create([
                    'memodate' => $request->memodate,
                    'memoby' => $request->memoby,
                    'status' => 1,
                    'totalamount' => 0, // will update later
                    'memobody' => $request->memobody ?? null,
                    'created_at' => now(),
                ]);

                $totalAmount = 0;

                // Loop through requisitions array
                foreach ($request->requisitions as $group) {
                    foreach ($group as $item) {
                        $price = $item['price'] ?? 0;
                        $totalAmount += $price;

                        MemoDetails::create([
                            'memoid' => $requisition->id,
                            'requisitionsid' => $item['id'],
                            'categoryid' => $item['categoryid'],
                            'subcategoryid' => $item['subcategoryid'],
                            'techspecification' => $item['techspecification'],
                            'divisionid' => $item['divisionname'], // Adjust if you store division id instead of name
                            'projectno' => $item['projectno'],
                            'empinitial' => $item['requisitionby'] ?? null,
                            'quantity' => $item['quantity'],
                            'uom' => 'Nos.',
                            'rate' => $item['rate'],
                            'price' => $price,
                            'created_at' => now(),
                        ]);
                    }
                }

                // Update total amount in master table
                $requisition->update(['totalamount' => $totalAmount]);

                // Create approval flow
                $firstProjectNo = $request->requisitions[array_key_first($request->requisitions)][0]['projectno'] ?? null;

                ApprovalFlow::create([
                    'documenttypeid' => 2,  //for memo
                    'documentid' => $requisition->id,
                    'projectno' => $firstProjectNo,
                    'submitdate' => now()->toDateString(),
                    'statusid' => 1,
                    'approvalpathid' => 1,
                    'fromauthor' => $user,
                    'toauthor' => "MMM",
                    'comments' => '',
                    'iscurrentflow' => true,
                ]);
            });

            return redirect()->route('admin.memo.index')
                             ->with('success', 'Requisition created successfully.');

        } catch (\Exception $e) {
            Log::error('Requisition creation failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to save requisition: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user()->user_name;
        // dd($request->approver_comment);
        $memo = MemoInfo::where('id', $id)->first();
        $approvalflow = ApprovalFlow::where('documentid', $id) ->where('documenttypeid', 2)
                        ->where('iscurrentflow', true)->first();
        $requestby = $memo->requisitionby;
        //System Manager
        $systemManager = ApprovalRole::where('rolename', 'System Manager')->value('initial');
        // user Director
        // $userDirector = DB::table('employmentinfo as e')
        //     ->join('approvalrole as a', 'e.divisionid', '=', 'a.divisionid')->where('a.head', 1)
        //     ->where('e.employeeinitial', $requestby)->value('a.initial as director');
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

        if ($memo->status == 1 && $approvalflow->toauthor = $user && $approvalflow->iscurrentflow == true) {  // System Manager
            // dd($user."SYsyer");
            $toauthor = $ictDirector;
            $statusid = 2;
            $appverpathid = 2;
            $toemail = User::where('user_name', $ictDirector)->value('email');
        } elseif ($memo->status == 2 && $approvalflow->toauthor = $user && $approvalflow->iscurrentflow == true) {   // ICT Director
            // dump($user->user_name);
            $toauthor = $ded;
            $statusid = 3;
            $appverpathid = 3;
            $toemail = User::where('user_name', $ded)->value('email');
        } elseif ($memo->status == 3 && $approvalflow->toauthor = $user && $approvalflow->iscurrentflow == true) {  //DED

            if ($memo->totalamount <= 100000) {  // <=  1 lac DED Approval only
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

        } elseif ($memo->status == 4 && $approvalflow->toauthor = $user && $approvalflow->iscurrentflow == true) {  //ED
            // dump($user->user_name);
            $toauthor = "";
            $statusid = 5;
            $appverpathid = 5;
            $toemail = User::where('user_name', $requestby)->value('email');
        }
        // Update MemoInfo
        $memo->status =  $statusid ;
        $memo->save();
        //Update Approval Flow
        $approvalflow->toauthor = $user;
        $approvalflow->comments = $request->comments;
        $approvalflow->iscurrentflow = false;
        $approvalflow->save();
        // dd($user);
        //dd($toauthor."-toauthor");
        $appflow = new ApprovalFlow();
        $appflow->documenttypeid = 2;
        $appflow->documentid = $memo->id;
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
            'title' => 'Memo approval Pending',
            //'body'  => 'Hello, your request #' . $id . ' was approved successfully.'
            'body'  => 'You have a pending request http://10.0.7.200:2021/admin/memo/'.$id . ' for approval'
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
        $requisitions = DB::table('memoinfo as reqi')
            ->join('memodetails as reqd', 'reqi.id', '=', 'reqd.memoid')
            ->join('category as c', 'reqd.categoryid', '=', 'c.id')
            ->join('subcategory as sc', 'reqd.subcategoryid', '=', 'sc.id')
             ->join('projectinfo as p', 'reqd.projectno', '=', 'p.projectno')
             ->join('division as d', 'p.divisionid', '=', 'd.divisionid')
            ->join('statuses as s', DB::raw('CAST(reqi.status AS INTEGER)'), '=', 's.id')
            ->select(
                'reqi.id',
                'reqi.memoby',
                'reqi.memodate',
                'reqd.empinitial',
                'reqi.status as status_id',
                's.status as status',
                'reqi.memobody',
                'reqd.divisionid',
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

        return view('memo.show', compact('requisitions', 'documents'));
    }

    public function report($id)
    {
        $items = DB::table('memoinfo as reqi')
            ->join('memodetails as reqd', 'reqi.id', '=', 'reqd.memoid')
            ->join('category as c', 'reqd.categoryid', '=', 'c.id')
            ->join('subcategory as sc', 'reqd.subcategoryid', '=', 'sc.id')
             ->join('projectinfo as p', 'reqd.projectno', '=', 'p.projectno')
             ->join('division as d', 'p.divisionid', '=', 'd.divisionid')
            ->join('statuses as s', DB::raw('CAST(reqi.status AS INTEGER)'), '=', 's.id')
            ->select(
                'reqi.id',
                'reqi.memoby',
                'reqi.memodate',
                'reqd.empinitial',
                'reqi.status as status_id',
                's.status as status',
                'reqi.memobody',
                'reqd.divisionid',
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
        return view('memo.report', compact('items', 'approvalFlows'));
    }

    public function getRequisitionDetails($id)
    {
        $details = DB::table('requisitions as r')
          ->join('requisitionsdetail as r2', 'r.id', '=', 'r2.requisitionsid')
          ->join('subcategory as s', 'r2.subcategoryid', '=', 's.id')
          ->join('projectinfo as p', 'r2.projectno', '=', 'p.projectno')
          ->join('division as d', 'p.divisionid', '=', 'd.divisionid')
          ->select(
              'r.id',
              'r.requisitiondate',
              'r.requisitionby',
              'r.status',
              'r.requisitionsubject',
              'r.requisitionpurpose',
              'r2.projectno',
              'p.divisionid',
              'd.divisionname',
              'r2.categoryid',
              'r2.subcategoryid',
              's.subcategoryname',
              'r2.techspecification',
              'r2.quantity',
              'r2.rate',
              'r2.price'
          )
          ->where('r.status', 5)
          ->where('r.id', $id)
          ->get();


        return response()->json($details);
    }
    public function getSubCategory(Request $request)
    {

        $subcategory = SubCategory::where('categoryid', $request->categoryId)->pluck('subcategoryname', 'id');
        return response()->json($subcategory);
    }

}
