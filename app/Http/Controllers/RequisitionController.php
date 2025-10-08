<?php

namespace App\Http\Controllers;

use App\Mail\MailNotification;
use App\Models\ApprovalFlow;
use App\Models\Category;
use App\Models\Condition;
use App\Models\Division;
use App\Models\Employees;
use App\Models\Project;
use App\Models\SubCategory;
use Illuminate\Http\Request;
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
        $users = User::all();
        $category = Category::whereIn('categoryid', ['CM','CP','CS','CE','CA'])->get();
        $statues = Status::all();
        $Loginuser = Auth::user();

        $statusid = 1;
        $statusidList = []; // for RUH

        // Determine status filter based on user
        if ($Loginuser->user_name === "MMM") {
            $statusid = 1;
        } elseif ($Loginuser->user_name === "ALD") {
            // $statusid = 2;
            $statusidList = [1, 2, 3, 4, 5];
        } elseif ($Loginuser->user_name === "MAI") {
            $statusid = 3;
        } elseif ($Loginuser->user_name === "SMR") {
            $statusid = 4;
        } elseif ($Loginuser->user_name === "RUH") {
            $statusidList = [1, 2, 3, 4, 5];
        }

        // Build base query
        $query = DB::table('requisitions as reqi')
            ->join('requisitionsdetail as reqd', 'reqi.id', '=', 'reqd.requisitionsid')
            ->join('category as c', 'reqd.categoryid', '=', 'c.id')
            ->join('subcategory as sc', 'reqd.subcategoryid', '=', 'sc.id')
            ->join('users as u', 'reqi.requisitionby', '=', 'u.id')
            ->join('division as d', 'reqd.divisionid', '=', 'd.divisionid')
            ->join('statuses as s', DB::raw('CAST(reqi.status AS INTEGER)'), '=', 's.id')
            ->select(
                'reqi.id',
                'reqi.requisitionby',
                'u.name',
                'u.user_name',
                'reqi.requisitiondate',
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
            );

        // Apply status filter
        if (!empty($statusidList)) {
            $query->whereIn('reqi.status', $statusidList);
        } else {
            $query->where('reqi.status', $statusid);
        }

        $requisitions = $query->orderBy('reqi.id', 'desc')->get();

        return view('requisitions.index', compact('users', 'category', 'requisitions', 'statues'));
    }
    public function create()
    {
        // dd("Create");
        $category = Category::whereIn('categoryid', ['CM','CP','CS','CE','CA'])->get();
        $divisions  = Division::all();
        $initial = Employees::where('employmentstatusid', '=', 1)->orderBy("employeeinitial", "asc")->get();
        $users = User::all();
        return view('requisitions.create', compact('users', 'category', 'divisions', 'initial'));
    }

    public function store(Request $request)
    {
        // dd($request);
        $userid = Auth::user()->id;

        // Validation
        $request->validate([
            'requisitiondate'   => 'required|date',
            'requisitionsubject' => 'required|string',
            'requisitionpurpose' => 'nullable|string',
            'divisionid'        => 'required|array',
            'projectno'         => 'required|array',
            'categoryid'        => 'required|array',
            'subcategoryid'     => 'required|array',
            'techspecification' => 'required|array',
            'quantity'          => 'required|array',
            'rate'              => 'required|array',
            'price'             => 'required|array',
            'empinitial'        => 'nullable|array',
            'pdffile'           => 'nullable|mimes:pdf,msg|max:20480',
        ]);

        try {
            DB::transaction(function () use ($request, $userid) {

                // Insert into master
                $requisition = Requisitions::create([
                    'requisitiondate' => $request->requisitiondate,
                    'requisitionsubject' => $request->requisitionsubject,
                    'requisitionby'   => $userid,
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

                    RequisitionsDetail::create([
                        'requisitionsid'     => $requisition->id,
                        'categoryid'        => $request->categoryid[$key],
                        'subcategoryid'     => $request->subcategoryid[$key],
                        'techspecification' => $request->techspecification[$key],
                        'divisionid'        => $request->divisionid[$key],
                        'projectno'         => $request->projectno[$key],
                        'empinitial'        => $request->empinitial[$key] ?? null,
                        'quantity'          => $request->quantity[$key],
                        'uom'               => 'Nos.',
                        'rate'              => $request->rate[$key],
                        'price'             => $price,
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

                // Handle file upload

                $fileName = null;
                $filePath = null;

                // Handle file if exists (SINGLE file upload)
                if ($request->hasFile('pdffile')) {
                    $file = $request->file('pdffile');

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

                        // Save file info in database
                        Uploaddocuments::create([
                            'name'         => $fileName,
                            'path'         => $filePath,
                            'documenttype' => 1, // 1=PDF, 2=MSG
                            'documentid'   => $requisition->id,
                            'uploadby'     => $userid,
                            'uploaddate'   => now(),
                        ]);
                    } else {
                        throw new \Exception('Uploaded file is not valid.');
                    }
                }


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
             ->join('users as u', 'reqi.requisitionby', '=', 'u.id')
             ->join('division as d', 'reqd.divisionid', '=', 'd.divisionid')
             ->join('statuses as s', DB::raw('CAST(reqi.status AS INTEGER)'), '=', 's.id')
             ->select(
                 'reqi.id',
                 'reqi.requisitionby',
                 'reqi.requisitionsubject',
                 'u.name',
                 'u.user_name',
                 'reqi.requisitiondate',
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
        //Get attached PDF (if exists)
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
            ->join('users as u', 'reqi.requisitionby', '=', 'u.id')
            ->join('division as d', 'reqd.divisionid', '=', 'd.divisionid')
            ->join('statuses as s', DB::raw('CAST(reqi.status AS INTEGER)'), '=', 's.id')
            ->select(
                'reqi.id',
                'reqi.requisitionby',
                'reqi.requisitionsubject',
                'u.name',
                'u.user_name',
                'reqi.requisitiondate',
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
