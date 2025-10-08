<?php

namespace App\Http\Controllers;

use App\Models\ApprovalFlow;
use App\Models\Category;
use App\Models\CSDetails;
use App\Models\CSInfo;
use App\Models\Division;
use App\Models\Status;
use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\File;

class CSController extends Controller
{
    //
    public function __construct()
    {
        $this->middleware('auth');
    }
    public function index()
    {
        // Get logged-in user
        $Loginuser = Auth::user();

        // Default status handling
        $statusid = 1;
        $statusidList = [];

        if ($Loginuser->user_name === "MMM") {
            $statusid = 1;
        } elseif ($Loginuser->user_name === "TIS") {
            $statusid = 2;
        } elseif ($Loginuser->user_name === "MMS") {
            $statusid = 3;
        } elseif ($Loginuser->user_name === "IFA") {
            $statusid = 4;
        } elseif ($Loginuser->user_name === "ALD") {
            $statusid = 5;
        } elseif ($Loginuser->user_name === "RUH") {
            $statusidList = [1, 2, 3, 4, 5];
        }

        // Determine status filter based on user
        // if ($Loginuser->user_name === "MMM") {
        //     $statusid = 1;
        // } elseif ($Loginuser->user_name === "ALD") {
        //     // $statusid = 2;
        //     $statusidList = [1, 2, 3, 4, 5];
        // } elseif ($Loginuser->user_name === "MAI") {
        //     $statusid = 3;
        // } elseif ($Loginuser->user_name === "SMR") {
        //     $statusid = 4;
        // } elseif ($Loginuser->user_name === "RUH") {
        //     $statusidList = [1, 2, 3, 4, 5];
        // }

        // Build query
        $query = DB::table('csinfo as c')
            ->join('csdetails as c2', 'c.id', '=', 'c2.csid')
            ->join('users as u', 'c.csby', '=', 'u.id')
            ->join('category as c3', 'c2.categoryid', '=', 'c3.id')
            ->join('subcategory as s', 'c2.subcategoryid', '=', 's.id')
            ->join('vendor as v', 'c2.vendorid', '=', 'v.id')
            ->join('division as d', 'c2.divisionid', '=', 'd.divisionid')
            ->join('statuses as s2', 'c.status', '=', 's2.id')
            ->select(
                'c.id',
                'c2.id as csdid',
                'u.user_name',
                'u.name',
                'c.csdate',
                's2.status',
                'c2.divisionid',
                'd.divisionname',
                'c2.projectno',
                'c2.categoryid',
                'c3.categoryname',
                'c2.subcategoryid',
                's.subcategoryname',
                'c2.vendorid',
                'v.vendorname',
                'c2.techspecification',
                'c2.unitprice',
                'c2.quantity',
                'c2.subtotal',
                'c2.totalprice',
                'c2.filename',
                'c2.filepath',
                'c2.documenttype',
                'c2.documentid',
                'c2.uploaddate'
            )->where('vtype', 'IT');

        // Apply status filter
        if (!empty($statusidList)) {
            $query->whereIn('c.status', $statusidList);
        } else {
            $query->where('c.status', $statusid)->where('c.nextapproverid', $Loginuser->id);
        }

        // Execute query
        $csData = $query->orderBy('c.id', 'desc')->get();

        $users = User::all();
        $category = Category::whereIn('categoryid', ['CM','CP','CS','CE','CA'])->get();
        $statues = Status::all();


        return view('cs.index', compact('users', 'category', 'statues', 'csData'));
    }
    public function create()
    {
        // dd("Create");
        $category = Category::whereIn('categoryid', ['CM','CP','CS','CE','CA'])->get();
        $divisions  = Division::all();
        $vendor =  Vendor::where('vtype', 'IT') ->orderBy('vendorname', 'asc')->get();
        $users = User::all();
        $memos = DB::table('memoinfo as rf')
            ->join('memodetails as rfd', 'rf.id', '=', 'rfd.memoid')
            ->select(
                'rf.id',
                'rfd.id as memodetaulsid',
                'rf.subjectrequ',
                'rf.memodate',
                'rf.memoby',
                'rf.status',
                'rf.reqpurpose',
                'rf.totalamount',
                'rfd.categoryid',
                'rfd.subcategoryid',
                'rfd.techspecification',
                'rfd.divisionid',
                'rfd.projectno',
                'rfd.empinitial',
                'rfd.quantity',
                'rfd.rate',
                'rfd.uom',
                'rfd.price'
            )
            ->where('rf.status', 5)
            ->get();
        return view('cs.create', compact('users', 'category', 'divisions', 'vendor', 'memos'));
    }

    public function store(Request $request)
    {
        //dd($request);
        $userid = Auth::user()->id;

        // Validate master & child fields
        $request->validate([
        'csdate'              => 'required|date',
        'reqpurpose'          => 'required|string',
        'categoryid'          => 'required|array',
        'subcategoryid'       => 'required|array',
        'divisionid'          => 'required|array',
        'projectno'           => 'required|array',
        'vendorid'            => 'required|array',
        'techspecification'   => 'required|array',
        'quantity'            => 'required|array',
        'rate'                => 'required|array',
        'price'               => 'required|array',
        'pdffile.*'           => 'nullable|mimes:pdf|max:20480', // 20MB per file
        ]);

        try {
            DB::transaction(function () use ($request, $userid) {

                // Insert into master table (csinfo)
                $csinfo = CSInfo::create([
                    'csdate'     => $request->csdate,
                    'csby'       => $userid,
                    'status'     => 1,
                    'reqpurpose' => $request->reqpurpose,
                ]);

                // Insert into child table (csdetails)
                foreach ($request->vendorid as $key => $value) {

                    $fileName = null;
                    $filePath = null;
                    // Handle file if exists
                    if ($request->hasFile('pdffile') && isset($request->file('pdffile')[$key])) {
                        $file = $request->file('pdffile')[$key];

                        if ($file && $file->isValid()) {
                            // Generate a unique filename
                            $fileName = time() . '_' . $file->getClientOriginalName();

                            // 1️⃣ Destination path for storage/app/public/csfiles
                            $storageDestination = storage_path('app/public/csfiles');

                            // Ensure the storage folder exists
                            if (!File::exists($storageDestination)) {
                                File::makeDirectory($storageDestination, 0755, true);
                            }

                            // Move the uploaded file to storage/app/public/csfiles
                            $file->move($storageDestination, $fileName);

                            // 2️⃣ Copy file to public/storage/csfiles (directly accessible)
                            $publicDestination = public_path('storage/csfiles');

                            // Ensure the public folder exists
                            if (!File::exists($publicDestination)) {
                                File::makeDirectory($publicDestination, 0755, true);
                            }

                            // Copy file from storage to public
                            File::copy($storageDestination . '/' . $fileName, $publicDestination . '/' . $fileName);

                            // Save relative path for DB (for generating URL later)
                            $filePath = 'csfiles/' . $fileName;
                        }
                    }


                    // // Handle file if exists
                    // if ($request->hasFile('pdffile') && isset($request->file('pdffile')[$key])) {
                    //     $file = $request->file('pdffile')[$key];

                    //     if ($file && $file->isValid()) {
                    //         // Generate a unique filename
                    //         $fileName = time() . '_' . $file->getClientOriginalName();

                    //         // Set the destination path
                    //         $destination = storage_path('app/public/csfiles');

                    //         // Make sure the folder exists
                    //         if (!file_exists($destination)) {
                    //             mkdir($destination, 0755, true);
                    //         }

                    //         // Move the uploaded file
                    //         $file->move($destination, $fileName);

                    //         // $filePath can store relative path if needed
                    //         $filePath = 'csfiles/' . $fileName;
                    //     }
                    // }

                    // Insert row
                    CSDetails::create([
                    'csid'              => $csinfo->id,
                    'vendorid'          => $request->vendorid[$key],
                    'techspecification' => $request->techspecification[$key],
                    'divisionid'        => $request->divisionid[$key],
                    'projectno'         => $request->projectno[$key],
                    'categoryid'        => $request->categoryid[$key],
                    'subcategoryid'     => $request->subcategoryid[$key],
                    'unitprice'         => $request->rate[$key],
                    'quantity'          => $request->quantity[$key],
                    'subtotal'          => $request->quantity[$key] * $request->rate[$key],
                    'totalprice'        => $request->price[$key],
                    'remarks'           => $request->remarks[$key] ?? null,
                    'filename'          => $fileName,
                    'filepath'          => $filePath,
                    'documenttype'      => 2,
                    'uploaddate'        => now(),
                    'uploadby'          => $userid,
                    'documentid'        => $csinfo->id,
                ]);

                }
                // Approval Flow insert
                $appflow = new ApprovalFlow();
                $appflow->documenttypeid = 2;
                $appflow->documentid = $csinfo->id;
                $appflow->projectno = $csinfo->projectno;
                $appflow->submitdate = Carbon::now()->toDateString();
                $appflow->statusid = 1;
                $appflow->approvalpathid = 1;
                $appflow->fromauthorid =  $userid;
                $appflow->toauthorid = 4;
                $appflow->comments = "";
                $appflow->iscurrentflow = true;

                $appflow->save();

            });


            return redirect()->route('admin.cs.index')
                             ->with('success', 'Requisition created successfully.');

        } catch (\Exception $e) {
            Log::error('Requisition creation failed: ' . $e->getMessage());

            return back()->with('error', 'Failed to save CS: ' . $e->getMessage());
        }
    }
    public function show($id)
    {
        $csdata = DB::table('csinfo as c')
        ->join('csdetails as cd', 'c.id', '=', 'cd.csid')
        ->join('category as c2', 'cd.categoryid', '=', 'c2.id')
        ->join('subcategory as s', 'cd.subcategoryid', '=', 's.id')
        ->join('division as d', 'cd.divisionid', '=', 'd.divisionid')
        ->join('users as u', 'c.csby', '=', 'u.id')
        ->join('vendor as v', 'cd.vendorid', '=', 'v.id')
        ->join('statuses as s2', 'c.status', '=', 's2.id')
        ->where('c.id', $id)
        ->select(
            'c.id',
            'u.user_name',
            'c.csdate',
            's2.status',
            'd.divisionname',
            'cd.projectno',
            'c.reqpurpose',
            'c2.categoryname',
            's.subcategoryname',
            'cd.vendorid',
            'v.vendorname',
            'cd.techspecification',
            'cd.unitprice',
            'cd.quantity',
            'cd.totalprice',
            'c.reqpurpose',
            'cd.filename',
            'cd.filepath',
            'cd.documenttype',
            'cd.documentid',
            'cd.uploadby'
        )->orderBy('cd.vendorid', 'asc')
        ->get();

        //$mincsdata = $csdata->sortBy('totalprice')->first();
        $mincsdata = DB::table('csdetails as cd')
         ->join('vendor as v', 'cd.vendorid', '=', 'v.id')
         ->select(
             'cd.csid',
             'cd.vendorid',
             'v.vendorname',
             DB::raw('SUM(cd.totalprice) as totalprice')
         )
         ->where('cd.csid', $id)
         ->groupBy('cd.csid', 'cd.vendorid', 'v.vendorname')
         ->orderBy('totalprice', 'ASC')
         ->first(); // ✅ Get the vendor with lowest total price for csid=30
        //dd($mincsdata);

        $vendordata = $csdata->where('vendorid', $mincsdata->vendorid)->values();

        return view('cs.show', compact('csdata', 'mincsdata', 'vendordata'));

    }
    public function update(Request $request, $id)
    {
        //dd($id);
        $csinfo = CSInfo::where('id', $id)->first();
        $approvalflow = ApprovalFlow::where('documentid', $id) ->where('documenttypeid', 2)
                        ->where('iscurrentflow', true)->first();
        //dd($approvalflow);
        $user = Auth::user();
        //dd($csinfo);
        // Determine the next approver and status
        $toauthorid = $user->id;
        $statusid = 1;
        $appverpathid = 1;
        $reqemail = DB::table('users as u')
            ->join('approvalflow as af', 'u.id', '=', 'af.fromauthorid')
            ->where('u.id', $approvalflow->fromauthorid)
            ->where('af.approvalpathid', 1)
            ->value('u.email');
        // dd($reqemail);
        $manageremail = DB::table('users as u')
            ->join('approvalflow as af', 'u.id', '=', 'af.toauthorid')
            ->where('u.id', $approvalflow->toauthorid)
            ->where('af.approvalpathid', 1)
            ->value('u.email');
        //dd($manageremail);
        // dd($approvalflow->toauthorid."a--u".$user->id);

        if ($csinfo->status == 1 &&  $approvalflow->iscurrentflow = true && $approvalflow->toauthorid = $user->id) {
            //  dd($approvalflow->toauthorid);
            $toauthorid = 8;
            $statusid = 2;
            $appverpathid = 2;
            // $toemail = null;
            $toemail = User::where('id', $toauthorid)->value('email');
        } elseif ($csinfo->status == 2 && $approvalflow->iscurrentflow = true && $approvalflow->toauthorid = $user->id) {
            // dump($user->user_name);
            $toemail = User::where('id', $approvalflow->toauthorid)->value('email');
            $toauthorid = 9;
            $statusid = 2;
            $appverpathid = 3;
            $toemail = User::where('id', $toauthorid)->value('email');
        } elseif ($csinfo->status == 2 && $approvalflow->iscurrentflow = true && $approvalflow->toauthorid = $user->id) {
            // dump($user->user_name);
            $toauthorid = 11;
            $statusid = 3;
            $appverpathid = 4;
            $toemail = User::where('id', $toauthorid)->value('email');
        } elseif ($csinfo->status == 3 && $approvalflow->iscurrentflow = true && $approvalflow->toauthorid = $user->id) {
            // dump($user->user_name);
            $toauthorid = 3;
            $statusid = 3;
            $appverpathid = 5;
            $toemail = User::where('id', $toauthorid)->value('email');
        } elseif ($csinfo->status == 3 && $approvalflow->iscurrentflow = true && $approvalflow->toauthorid = $user->id) {
            // dump($user->user_name);
            $toauthorid = 6;
            $statusid = 4;
            $appverpathid = 5;
            $toemail = User::where('id', $toauthorid)->value('email');
        } elseif ($csinfo->status == 4 && $approvalflow->iscurrentflow = true && $approvalflow->toauthorid = $user->id) {
            // dump($user->user_name);
            $toauthorid = 5;
            $statusid = 5;
            $appverpathid = 5;
            $toemail = User::where('id', $toauthorid)->value('email');
        }
        // Update MemoInfo
        $csinfo->status =  $statusid ;
        $csinfo->nextapproverid = $toauthorid;
        $csinfo->save();
        //Update Approval Flow
        $approvalflow->iscurrentflow = false;
        $approvalflow->save();

        $appflow = new ApprovalFlow();
        $appflow->documenttypeid = 2;
        $appflow->documentid = $csinfo->id;
        $appflow->projectno = $csinfo->projectno;
        $appflow->submitdate = Carbon::now()->toDateString();
        $appflow->statusid = $statusid;
        $appflow->approvalpathid =  $appverpathid;
        $appflow->fromauthorid = Auth::user()->id;
        $appflow->toauthorid = $toauthorid;
        $appflow->approvedate = Carbon::now();
        $appflow->comments = $request->approver_comment;
        $appflow->iscurrentflow = true;
        $appflow->save();
        // Prepare email details
        // Prepare email details
        $details = [
            'title' => 'CS approval Pending',
            //'body'  => 'Hello, your request #' . $id . ' was approved successfully.'
            'body'  => 'You have a pending request http://10.0.7.200:2021/admin/cs/'.$id . ' for approval'
        ];

        // Send plain text email
        // Mail::raw($details['body'], function ($message) use ($toemail, $reqemail, $manageremail) {
        //     $message->to($toemail)
        //             ->cc([$reqemail,$manageremail, 'ruh@iwmbd.org'])
        //             ->subject('CS Approval Notification');
        // });

        return redirect()->route('admin.cs.index')->with(['message' => 'Equipment transfer updated successfully.']);

    }
    public function report($id)
    {
        $csdata = DB::table('csinfo as c')
        ->join('csdetails as cd', 'c.id', '=', 'cd.csid')
        ->join('category as c2', 'cd.categoryid', '=', 'c2.id')
        ->join('subcategory as s', 'cd.subcategoryid', '=', 's.id')
        ->join('division as d', 'cd.divisionid', '=', 'd.divisionid')
        ->join('users as u', 'c.csby', '=', 'u.id')
        ->join('vendor as v', 'cd.vendorid', '=', 'v.id')
        ->join('statuses as s2', 'c.status', '=', 's2.id')
        ->where('c.id', $id)
        ->select(
            'c.id',
            'u.user_name',
            'u.name',
            'c.csdate',
            's2.status',
            'd.divisionname',
            'cd.projectno',
            'c.reqpurpose',
            'c2.categoryname',
            's.subcategoryname',
            'cd.vendorid',
            'v.vendorname',
            'cd.techspecification',
            'cd.unitprice',
            'cd.quantity',
            'cd.totalprice',
            'c.reqpurpose',
            'cd.filename',
            'cd.filepath',
            'cd.documenttype',
            'cd.documentid',
            'cd.uploadby'
        )->orderBy('cd.vendorid', 'asc')
        ->get();

        //$mincsdata = $csdata->sortBy('totalprice')->first();
        $mincsdata = DB::table('csdetails as cd')
         ->join('vendor as v', 'cd.vendorid', '=', 'v.id')
         ->select(
             'cd.csid',
             'cd.vendorid',
             'v.vendorname',
             DB::raw('SUM(cd.totalprice) as totalprice')
         )
         ->where('cd.csid', $id)
         ->groupBy('cd.csid', 'cd.vendorid', 'v.vendorname')
         ->orderBy('totalprice', 'ASC')
         ->first(); // ✅ Get the vendor with lowest total price for csid=30
        //dd($mincsdata);

        $vendordata = $csdata->where('vendorid', $mincsdata->vendorid)->values();

        // $items = DB::table('csinfo as c')
        // ->join('csdetails as cd', 'c.id', '=', 'cd.csid')
        // ->join('category as c2', 'cd.categoryid', '=', 'c2.id')
        // ->join('subcategory as s', 'cd.subcategoryid', '=', 's.id')
        // ->join('division as d', 'cd.divisionid', '=', 'd.divisionid')
        // ->join('users as u', 'c.csby', '=', 'u.id')
        // ->join('vendor as v', 'cd.vendorid', '=', 'v.id')
        // ->join('statuses as s2', 'c.status', '=', 's2.id')
        // ->where('c.id', $id)
        // ->select(
        //     'c.id',
        //     'u.user_name',
        //     'u.name',
        //     'c.csdate',
        //     's2.status',
        //     'd.divisionname',
        //     'cd.projectno',
        //     'c.reqpurpose',
        //     'c2.categoryname',
        //     's.subcategoryname',
        //     'v.vendorname',
        //     'cd.techspecification',
        //     'cd.unitprice',
        //     'cd.quantity',
        //     'cd.totalprice',
        //     'c.reqpurpose',
        //     'cd.filename',
        //     'cd.filepath',
        //     'cd.documenttype',
        //     'cd.documentid',
        //     'cd.uploadby'
        // )
        // ->get();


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
        return view('cs.report', compact('csdata', 'approvalFlows', 'mincsdata', 'vendordata'));

    }


    //----
}
