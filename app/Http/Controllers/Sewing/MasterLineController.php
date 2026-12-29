<?php

namespace App\Http\Controllers\Sewing;

use App\Http\Controllers\Controller;
use App\Models\Hris\MasterEmployee;
use App\Models\SignalBit\EmployeeLine;
use App\Models\SignalBit\EmployeeProduction;
use App\Models\SignalBit\EmployeeLineTmp;
use App\Models\SignalBit\UserLine;
use App\Models\SignalBit\MasterPlan;
use App\Exports\Sewing\MasterLineExport;
use App\Imports\ImportMasterLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;
use Yajra\DataTables\Facades\DataTables;
use DB;
use Excel;
use Carbon\Carbon;

class MasterLineController extends Controller
{
    const EMPLOYEE_ROLES = ["chief", "leader", "ie", "leaderqc", "mechanic", "technical"];
    const EMPLOYEE_LABELS = ["chief" => "Chief", "leader" => "Leader", "ie" => "IE", "leaderqc" => "Leader QC", "mechanic" => "Mechanic", "technical" => "Technical"];

    // Jabatan yang boleh memakai nama tidak terdaftar saat import excel (untuk form : class "no-manual" di master-line.blade.php)
    const IMPORT_MANUAL_ROLES = ["leader"];

    /**
     * Rapikan input karyawan (id, nik, name) tiap jabatan.
     * Karyawan yang tidak terdaftar dikirim dengan id "manual:NAMA", disimpan hanya namanya (id & nik null).
     */
    private function normalizeEmployees(array $input, $prefix = "") {
        foreach (self::EMPLOYEE_ROLES as $role) {
            $key = $prefix.$role;

            $employee = [];
            foreach (["id", "nik", "name"] as $field) {
                $value = trim($input[$key."_".$field] ?? "");
                $employee[$field] = $value !== "" && $value !== "null" ? $value : null;
            }

            if ($employee["id"] && Str::startsWith($employee["id"], "manual:")) {
                // data lama bisa punya nik tanpa id, nik-nya tetap dipertahankan
                $employee["name"] = EmployeeLine::normalizeEmployeeName(Str::after($employee["id"], "manual:"));
                $employee["id"] = null;
            }

            foreach ($employee as $field => $value) {
                $input[$key."_".$field] = $value;
            }
        }

        return $input;
    }

    /**
     * Nama tidak terdaftar yang pernah dipakai (180 hari terakhir), supaya tinggal dipilih dan ejaannya sama.
     */
    private function getManualEmployees() {
        $manualEmployees = [];
        foreach (self::EMPLOYEE_ROLES as $role) {
            $manualEmployees[$role] = EmployeeLine::where("tanggal", ">=", Carbon::now()->subDays(180)->format("Y-m-d"))->
                whereNull($role."_id")->
                whereNull($role."_nik")->
                where($role."_name", "!=", "")->
                distinct()->
                orderBy($role."_name")->
                pluck($role."_name");
        }

        return $manualEmployees;
    }

    public function index(Request $request) {
        if ($request->ajax()) {
            $data = EmployeeLine::where("tanggal", ">=", $request->from)->where("tanggal", "<=", $request->to);

            config(["datatables.search.multi_term" => false]);

            return Datatables::eloquent($data)->toJson();
        }

        $employeesChief = MasterEmployee::select(
            "enroll_id",
            "employee_name",
            "status_jabatan",
            "department_name",
            "nik"
        )->
        where("status_aktif", "AKTIF")->
        whereIn("status_jabatan", ["CHIEF"])->
        where("department_name", "SEWING")->
        orderBy("enroll_id", "asc")->
        get();

        $employeesLeader = MasterEmployee::select(
            "enroll_id",
            "employee_name",
            "status_jabatan",
            "department_name",
            "nik"
        )->
        where("status_aktif", "AKTIF")->
        whereIn("status_jabatan", ["SPV", "CHIEF", "LEADER"])->
        where("department_name", "SEWING")->
        orderBy("enroll_id", "asc")->
        get();

        $employeesIe = MasterEmployee::select(
            "enroll_id",
            "employee_name",
            "status_jabatan",
            "department_name",
            "nik"
        )->
        where("status_aktif", "AKTIF")->
        whereIn("status_jabatan", ["SPV", "LEADER", "STAFF"])->
        where("department_name", "INDUSTRIAL ENGINEERING")->
        orderBy("enroll_id", "asc")->
        get();

        $employeesLeaderQc = MasterEmployee::select(
            "enroll_id",
            "employee_name",
            "status_jabatan",
            "department_name",
            "nik"
        )->
        where("status_aktif", "AKTIF")->
        whereIn("status_jabatan", ["SPV", "CHIEF", "LEADER", "STAFF"])->
        where("department_name", "QUALITY CONTROL")->
        orderBy("enroll_id", "asc")->
        get();

        $employeesMechanic = MasterEmployee::select(
            "enroll_id",
            "employee_name",
            "status_jabatan",
            "department_name",
            "nik"
        )->
        where("status_aktif", "AKTIF")->
        where("status_jabatan", "!=", "ADMINISTRASI")->
        where("department_name", "MECHANIC")->
        orderBy("enroll_id", "asc")->
        get();

        $employeesTechnical = MasterEmployee::select(
            "enroll_id",
            "employee_name",
            "status_jabatan",
            "department_name",
            "nik"
        )->
        where("status_aktif", "AKTIF")->
        where("department_name", "TECHNICAL")->
        orderBy("enroll_id", "asc")->
        get();

        $lines = UserLine::select('line_id', "username")->where('Groupp', 'SEWING')->whereRaw("(Locked != 1 || Locked IS NULL)")->orderBy('line_id', 'asc')->get();

        return view("sewing.master-line.master-line", ["lines" => $lines, "employeesChief" => $employeesChief, "employeesLeader" => $employeesLeader, "employeesIe" => $employeesIe, "employeesLeaderQc" => $employeesLeaderQc, "employeesMechanic" => $employeesMechanic, "employeesTechnical" => $employeesTechnical, "manualEmployees" => $this->getManualEmployees(), "page" => "dashboard-sewing-eff", "subPageGroup" => "sewing-master", "subPage" => "master-line"]);
    }

    public function show($id = 0) {
        //
    }

    // Unused function
    public function create() {
        $employees = MasterEmployee::select(
                "enroll_id",
                "employee_name",
                "status_jabatan",
                "department_name",
                "nik"
            )->
            where("status_aktif", "AKTIF")->
            whereIn("status_jabatan", ["LEADER", "CHIEF"])->
            where("department_name", "SEWING")->
            orderBy("enroll_id", "asc")->
            get();

        $lines = UserLine::select('line_id', "username")->where('Groupp', 'SEWING')->whereRaw("(Locked != 1 || Locked IS NULL)")->orderBy('line_id', 'asc')->get();

        return view("sewing.master-line.create-master-line", ["lines" => $lines, "employees" => $employees, "page" => "dashboard-sewing-eff", "subPageGroup" => "sewing-master", "subPage" => "master-line"]);
    }

    public function store(Request $request) {
        // leader wajib diisi, minimal namanya (karyawan tidak terdaftar tidak punya id & nik)
        $request->merge($this->normalizeEmployees($request->all()));

        $validatedRequest = $request->validate([
            "tanggal" => "required",
            "line_id" => "required",
            "line_name" => "required",
            "chief_id" => "nullable",
            "chief_nik" => "nullable",
            "chief_name" => "nullable",
            "leader_id" => "nullable",
            "leader_nik" => "nullable",
            "leader_name" => "required",
            "ie_id" => "nullable",
            "ie_nik" => "nullable",
            "ie_name" => "nullable",
            "leaderqc_id" => "nullable",
            "leaderqc_nik" => "nullable",
            "leaderqc_name" => "nullable",
            "mechanic_id" => "nullable",
            "mechanic_nik" => "nullable",
            "mechanic_name" => "nullable",
            "technical_id" => "nullable",
            "technical_nik" => "nullable",
            "technical_name" => "nullable",
        ], ["required" => ":attribute wajib diisi."], ["leader_name" => "Leader"]);

        // if ($validatedRequest["chief_id"] || $validatedRequest["leader_id"]) {
            $storeEmployeeLine = EmployeeLine::create([
                "tanggal" => $validatedRequest["tanggal"],
                "line_id" => $validatedRequest["line_id"],
                "line_name" => $validatedRequest["line_name"],
                "chief_id" => $validatedRequest["chief_id"] && $validatedRequest["chief_id"] != 'null' ? $validatedRequest["chief_id"] : null,
                "chief_nik" => $validatedRequest["chief_nik"] && $validatedRequest["chief_nik"] != 'null' ? $validatedRequest["chief_nik"] : null,
                "chief_name" => $validatedRequest["chief_name"] && $validatedRequest["chief_name"] != 'null' ? $validatedRequest["chief_name"] : null,
                "leader_id" => $validatedRequest["leader_id"] && $validatedRequest["leader_id"] != 'null' ? $validatedRequest["leader_id"] : null,
                "leader_nik" => $validatedRequest["leader_nik"] && $validatedRequest["leader_nik"] != 'null' ? $validatedRequest["leader_nik"] : null,
                "leader_name" => $validatedRequest["leader_name"] && $validatedRequest["leader_name"] != 'null' ? $validatedRequest["leader_name"] : null,
                "ie_id" => $validatedRequest["ie_id"] && $validatedRequest["ie_id"] != 'null' ? $validatedRequest["ie_id"] : null,
                "ie_nik" => $validatedRequest["ie_nik"] && $validatedRequest["ie_nik"] != 'null' ? $validatedRequest["ie_nik"] : null,
                "ie_name" => $validatedRequest["ie_name"] && $validatedRequest["ie_name"] != 'null' ? $validatedRequest["ie_name"] : null,
                "leaderqc_id" => $validatedRequest["leaderqc_id"] && $validatedRequest["leaderqc_id"] != 'null' ? $validatedRequest["leaderqc_id"] : null,
                "leaderqc_nik" => $validatedRequest["leaderqc_nik"] && $validatedRequest["leaderqc_nik"] != 'null' ? $validatedRequest["leaderqc_nik"] : null,
                "leaderqc_name" => $validatedRequest["leaderqc_name"] && $validatedRequest["leaderqc_name"] != 'null' ? $validatedRequest["leaderqc_name"] : null,
                "mechanic_id" => $validatedRequest["mechanic_id"] && $validatedRequest["mechanic_id"] != 'null' ? $validatedRequest["mechanic_id"] : null,
                "mechanic_nik" => $validatedRequest["mechanic_nik"] && $validatedRequest["mechanic_nik"] != 'null' ? $validatedRequest["mechanic_nik"] : null,
                "mechanic_name" => $validatedRequest["mechanic_name"] && $validatedRequest["mechanic_name"] != 'null' ? $validatedRequest["mechanic_name"] : null,
                "technical_id" => $validatedRequest["technical_id"] && $validatedRequest["technical_id"] != 'null' ? $validatedRequest["technical_id"] : null,
                "technical_nik" => $validatedRequest["technical_nik"] && $validatedRequest["technical_nik"] != 'null' ? $validatedRequest["technical_nik"] : null,
                "technical_name" => $validatedRequest["technical_name"] && $validatedRequest["technical_name"] != 'null' ? $validatedRequest["technical_name"] : null,
                "created_by" => Auth::user()->id,
                "created_by_username" => Auth::user()->username,
            ]);

            if ($storeEmployeeLine) {
                $chief = MasterEmployee::where("enroll_id", $validatedRequest["chief_id"])->first();
                $leader = MasterEmployee::where("enroll_id", $validatedRequest["leader_id"])->first();
                $ie = MasterEmployee::where("enroll_id", $validatedRequest["ie_id"])->first();
                $leaderqc = MasterEmployee::where("enroll_id", $validatedRequest["leaderqc_id"])->first();
                $mechanic = MasterEmployee::where("enroll_id", $validatedRequest["mechanic_id"])->first();
                $technical = MasterEmployee::where("enroll_id", $validatedRequest["technical_id"])->first();

                if ($chief) {
                    $storeChief = EmployeeProduction::updateOrCreate(
                        ['enroll_id' => $chief->enroll_id],
                        [
                            'name' => $chief->employee_name,
                            'role' => "chief",
                            'created_by' => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]
                    );
                }

                if ($leader) {
                    $storeLeader = EmployeeProduction::updateOrCreate(
                        ['enroll_id' => $leader->enroll_id],
                        [
                            'name' => $leader->employee_name,
                            'role' => "leader",
                            'created_by' => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]
                    );
                }

                if ($ie) {
                    $storeIe = EmployeeProduction::updateOrCreate(
                        ['enroll_id' => $ie->enroll_id],
                        [
                            'name' => $ie->employee_name,
                            'role' => "ie",
                            'created_by' => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]
                    );
                }

                if ($leaderqc) {
                    $storeLeaderqc = EmployeeProduction::updateOrCreate(
                        ['enroll_id' => $leaderqc->enroll_id],
                        [
                            'name' => $leaderqc->employee_name,
                            'role' => "leaderqc",
                            'created_by' => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]
                    );
                }

                if ($mechanic) {
                    $storeMechanic = EmployeeProduction::updateOrCreate(
                        ['enroll_id' => $mechanic->enroll_id],
                        [
                            'name' => $mechanic->employee_name,
                            'role' => "mechanic",
                            'created_by' => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]
                    );
                }

                if ($technical) {
                    $storeTechnical = EmployeeProduction::updateOrCreate(
                        ['enroll_id' => $technical->enroll_id],
                        [
                            'name' => $technical->employee_name,
                            'role' => "technical",
                            'created_by' => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]
                    );
                }

                return array(
                    "status" => 300,
                    "message" => "Leader Line berhasil disimpan.",
                    "table" => "datatable",
                    "additional" => [$storeEmployeeLine],
                );
            }
        // }

        return array(
            "status" => 400,
            "message" => "Leader Line gagal disimpan.",
            "additional" => [],
        );
    }

    public function update(Request $request) {
        // leader wajib diisi, minimal namanya (karyawan tidak terdaftar tidak punya id & nik)
        $request->merge($this->normalizeEmployees($request->all(), "edit_"));

        $validatedRequest = $request->validate([
            "edit_id" => "required",
            "edit_tanggal" => "required",
            "edit_line_id" => "required",
            "edit_line_name" => "required",
            "edit_chief_id" => "nullable",
            "edit_chief_nik" => "nullable",
            "edit_chief_name" => "nullable",
            "edit_leader_id" => "nullable",
            "edit_leader_nik" => "nullable",
            "edit_leader_name" => "required",
            "edit_ie_id" => "nullable",
            "edit_ie_nik" => "nullable",
            "edit_ie_name" => "nullable",
            "edit_leaderqc_id" => "nullable",
            "edit_leaderqc_nik" => "nullable",
            "edit_leaderqc_name" => "nullable",
            "edit_mechanic_id" => "nullable",
            "edit_mechanic_nik" => "nullable",
            "edit_mechanic_name" => "nullable",
            "edit_technical_id" => "nullable",
            "edit_technical_nik" => "nullable",
            "edit_technical_name" => "nullable",
        ], ["required" => ":attribute wajib diisi."], ["edit_leader_name" => "Leader"]);
        $updateEmployeeLine = null;

        if ($validatedRequest["edit_chief_id"] || $validatedRequest["edit_chief_name"] || $validatedRequest["edit_leader_id"] || $validatedRequest["edit_leader_name"]) {
            $updateEmployeeLine = EmployeeLine::where("id", $validatedRequest["edit_id"])->update([
                "tanggal" => $validatedRequest["edit_tanggal"],
                "line_id" => $validatedRequest["edit_line_id"],
                "line_name" => $validatedRequest["edit_line_name"],
                "chief_id" => $validatedRequest["edit_chief_id"] && $validatedRequest["edit_chief_id"] != 'null' ? $validatedRequest["edit_chief_id"] : null,
                "chief_nik" => $validatedRequest["edit_chief_nik"] && $validatedRequest["edit_chief_nik"] != 'null' ? $validatedRequest["edit_chief_nik"] : null,
                "chief_name" => $validatedRequest["edit_chief_name"] && $validatedRequest["edit_chief_name"] != 'null' ? $validatedRequest["edit_chief_name"] : null,
                "leader_id" => $validatedRequest["edit_leader_id"] && $validatedRequest["edit_leader_id"] != 'null' ? $validatedRequest["edit_leader_id"] : null,
                "leader_nik" => $validatedRequest["edit_leader_nik"] && $validatedRequest["edit_leader_nik"] != 'null' ? $validatedRequest["edit_leader_nik"] : null,
                "leader_name" => $validatedRequest["edit_leader_name"] && $validatedRequest["edit_leader_name"] != 'null' ? $validatedRequest["edit_leader_name"] : null,
                "ie_id" => $validatedRequest["edit_ie_id"] && $validatedRequest["edit_ie_id"] != 'null' ? $validatedRequest["edit_ie_id"] : null,
                "ie_nik" => $validatedRequest["edit_ie_nik"] && $validatedRequest["edit_ie_nik"] != 'null' ? $validatedRequest["edit_ie_nik"] : null,
                "ie_name" => $validatedRequest["edit_ie_name"] && $validatedRequest["edit_ie_name"] != 'null' ? $validatedRequest["edit_ie_name"] : null,
                "leaderqc_id" => $validatedRequest["edit_leaderqc_id"] && $validatedRequest["edit_leaderqc_id"] != 'null' ? $validatedRequest["edit_leaderqc_id"] : null,
                "leaderqc_nik" => $validatedRequest["edit_leaderqc_nik"] && $validatedRequest["edit_leaderqc_nik"] != 'null' ? $validatedRequest["edit_leaderqc_nik"] : null,
                "leaderqc_name" => $validatedRequest["edit_leaderqc_name"] && $validatedRequest["edit_leaderqc_name"] != 'null' ? $validatedRequest["edit_leaderqc_name"] : null,
                "mechanic_id" => $validatedRequest["edit_mechanic_id"] && $validatedRequest["edit_mechanic_id"] != 'null' ? $validatedRequest["edit_mechanic_id"] : null,
                "mechanic_nik" => $validatedRequest["edit_mechanic_nik"] && $validatedRequest["edit_mechanic_nik"] != 'null' ? $validatedRequest["edit_mechanic_nik"] : null,
                "mechanic_name" => $validatedRequest["edit_mechanic_name"] && $validatedRequest["edit_mechanic_name"] != 'null' ? $validatedRequest["edit_mechanic_name"] : null,
                "technical_id" => $validatedRequest["edit_technical_id"] && $validatedRequest["edit_technical_id"] != 'null' ? $validatedRequest["edit_technical_id"] : null,
                "technical_nik" => $validatedRequest["edit_technical_nik"] && $validatedRequest["edit_technical_nik"] != 'null' ? $validatedRequest["edit_technical_nik"] : null,
                "technical_name" => $validatedRequest["edit_technical_name"] && $validatedRequest["edit_technical_name"] != 'null' ? $validatedRequest["edit_technical_name"] : null,
            ]);

            if ($updateEmployeeLine) {
                $chief = MasterEmployee::where("enroll_id", $validatedRequest["edit_chief_id"])->first();
                $leader = MasterEmployee::where("enroll_id", $validatedRequest["edit_leader_id"])->first();
                $ie = MasterEmployee::where("enroll_id", $validatedRequest["edit_ie_id"])->first();
                $leaderqc = MasterEmployee::where("enroll_id", $validatedRequest["edit_leaderqc_id"])->first();
                $mechanic = MasterEmployee::where("enroll_id", $validatedRequest["edit_mechanic_id"])->first();
                $technical = MasterEmployee::where("enroll_id", $validatedRequest["edit_technical_id"])->first();

                if ($chief) {
                    $storeIe = EmployeeProduction::updateOrCreate(
                        ['enroll_id' => $chief->enroll_id],
                        [
                            'name' => $chief->employee_name,
                            'role' => "chief",
                            'created_by' => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]
                    );
                }

                if ($leader) {
                    $storeLeader = EmployeeProduction::updateOrCreate(
                        ['enroll_id' => $leader->enroll_id],
                        [
                            'name' => $leader->employee_name,
                            'role' => "leader",
                            'created_by' => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]
                    );
                }

                if ($ie) {
                    $storeIe = EmployeeProduction::updateOrCreate(
                        ['enroll_id' => $ie->enroll_id],
                        [
                            'name' => $ie->employee_name,
                            'role' => "ie",
                            'created_by' => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]
                    );
                }

                if ($leaderqc) {
                    $storeLeaderqc = EmployeeProduction::updateOrCreate(
                        ['enroll_id' => $leaderqc->enroll_id],
                        [
                            'name' => $leaderqc->employee_name,
                            'role' => "leaderqc",
                            'created_by' => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]
                    );
                }

                if ($mechanic) {
                    $storeMechanic = EmployeeProduction::updateOrCreate(
                        ['enroll_id' => $mechanic->enroll_id],
                        [
                            'name' => $mechanic->employee_name,
                            'role' => "mechanic",
                            'created_by' => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]
                    );
                }

                if ($technical) {
                    $storeTechnical = EmployeeProduction::updateOrCreate(
                        ['enroll_id' => $technical->enroll_id],
                        [
                            'name' => $technical->employee_name,
                            'role' => "technical",
                            'created_by' => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]
                    );
                }

                return array(
                    "status" => 300,
                    "message" => "Master Line berhasil diubah.",
                    "table" => "datatable",
                    "additional" => $updateEmployeeLine,
                );
            }
        }

        return array(
            "status" => 400,
            "message" => "Master Line gagal diubah.",
            "additional" => $updateEmployeeLine,
        );
    }

    public function destroy($id = 0) {
        if ($id) {
            $destroyEmployeeLine = EmployeeLine::where("id", $id)->delete();

            if ($destroyEmployeeLine) {
                return array(
                    "status" => 200,
                    "message" => "Master Line berhasil dihapus.",
                    "table" => "datatable",
                    "additional" => $destroyEmployeeLine,
                );
            }

            return array(
                "status" => 400,
                "message" => "Master Line gagal dihapus.",
                "additional" => $destroyEmployeeLine,
            );
        }

        return array(
            "status" => 400,
            "message" => "Data tidak ditemukan.",
            "additional" => null,
        );
    }

    public function updateImage() {
        ini_set("max_execution_time", "3600");
        ini_set("memory_limit", "4086M");

        $employeeProduction = EmployeeProduction::get();

        $employees = MasterEmployee::whereIn("enroll_id", $employeeProduction->pluck("enroll_id"))->get();

        if ($employees->count() > 0) {
            foreach ($employees as $employee) {
                // Fetch the image content from the URL
                $employeeUrlEncode = str_replace(" ", "%20", $employee->nik." ".$employee->employee_name);

                $employeeImgUrl = 'http://10.10.5.111/hris/public/storage/app/public/images/'.$employeeUrlEncode.'.png';

                $response = Http::get($employeeImgUrl);

                // Check if the response status code is 200 (OK)
                if ($response->successful()) {
                    $employeeImgFile = file_get_contents($employeeImgUrl);

                    // Create the file name dynamically
                    $employeeImgName = $employee->nik.' '.$employee->employee_name.'.png';

                    // Create an instance of the image from the file contents
                    $employeeImgFileSize = Image::make($employeeImgFile)->filesize();
                    $employeeImgWidth = Image::make($employeeImgFile)->width();
                    $employeeImgHeight = Image::make($employeeImgFile)->height();

                    if ($employeeImgWidth >= 1500 || $employeeImgHeight >= 1500) {
                        $employeeImg = Image::make($employeeImgFile)->resize((10/100)*$employeeImgWidth, (10/100)*$employeeImgHeight);
                    } else {
                        $employeeImg = Image::make($employeeImgFile)->resize((75/100)*$employeeImgWidth, (75/100)*$employeeImgHeight);
                    }

                    // Define the path where you want to store the image
                    $filePath = $employeeImgName;  // Save in the public disk

                    // Save the image content to the storage
                    Storage::disk('public_employee_profile')->put($filePath, $employeeImg->stream());
                }
            }

            return array(
                "status" => 200,
                "message" => $employees->count()." Gambar Berhasil Disimpan.",
                "additional" => []
            );
        }

        return array(
            "status" => 400,
            "message" => "Terjadi Kesalahan.",
            "additional" => []
        );
    }

    public function exportExcel(Request $request) {
        $from = $request->from;
        $to = $request->to;

        return Excel::download(new MasterLineExport($from, $to), 'master-line.xlsx');
    }

    public function masterLineTmp(Request $request) {
        $user = Auth::user();

        $dataTmp = DB::connection("mysql_sb")->table("output_employee_line_tmp")->where("created_by", $user->id ?? null)->get();

        return Datatables::of($dataTmp);
    }

    public function importMasterLine(Request $request) {
        // validasi
        $this->validate($request, [
            'file' => 'required|mimes:csv,xls,xlsx'
        ]);

        $file = $request->file('file');

        $nama_file = rand().$file->getClientOriginalName();

        $file->move('file_upload',$nama_file);

        Excel::import(new ImportMasterLine, public_path('/file_upload/'.$nama_file));

        return array(
            "status" => 200,
            "message" => 'Data Berhasil Di Upload',
            "additional" => [],
        );
    }

    public function tmpMasterLine(Request $request) {
        $user = Auth::user();
        $data = EmployeeLineTmp::where("created_by", "=", Auth::user()->id);

        return Datatables::eloquent($data)->toJson();
    }

    public function destroyTmpMasterLine($id = null) {
        if ($id) {
            $destroyEmployeeLineTmp = EmployeeLineTmp::where("id", $id)->delete();

            if ($destroyEmployeeLineTmp) {
                return array(
                    "status" => 200,
                    "message" => "Data berhasil dihapus.",
                    "table" => "datatable-tmp"
                );
            }
        }

        return array(
            "status" => 400,
            "message" => "Data tidak terhapus.",
            "table" => "datatable-tmp"
        );
    }

    public function submitImportedMasterLine(Request $request) {
        $user = Auth::user();

        if ($user) {
            $tmpData = EmployeeLineTmp::where("created_by", $user->id)->get();

            if ($tmpData) {
                // Leader wajib diisi & nama tidak terdaftar hanya untuk jabatan yang diizinkan, tidak ada yang disimpan kalau masih ada yang salah
                $errors = [];
                foreach ($tmpData as $data) {
                    $rowErrors = [];

                    if (!$data->leader_name || $data->leader_name == 'null') {
                        $rowErrors[] = "Leader masih kosong";
                    }

                    foreach (self::EMPLOYEE_LABELS as $role => $label) {
                        $name = $data->{$role."_name"};

                        if (!in_array($role, self::IMPORT_MANUAL_ROLES) && $name && $name != 'null' && !$data->{$role."_id"}) {
                            $rowErrors[] = $label." ".$name." tidak terdaftar";
                        }
                    }

                    if (count($rowErrors) > 0) {
                        $errors[] = e($data->tanggal." ".$data->sewing_line." : ".implode(", ", $rowErrors));
                    }
                }

                if (count($errors) > 0) {
                    return array(
                        "status" => 400,
                        "message" => "Data belum disimpan, periksa data berikut : <br>".implode("<br>", $errors),
                    );
                }

                $masterPlanSuccess = [];
                $masterLineSuccess = [];

                foreach ($tmpData as $data) {
                    $storeMasterPlan = MasterPlan::create([
                        "id_plan" => str_replace("-", "", $data->tanggal),
                        "sewing_line" => $data->sewing_line,
                        "tgl_plan" => $data->tanggal,
                        "id_ws" => $data->id_ws,
                        "color" => $data->color,
                        "smv" => $data->smv,
                        "jam_kerja" => $data->jam_kerja,
                        "man_power" => $data->man_power,
                        "plan_target" => $data->plan_target,
                        "target_effy" => $data->target_effy,
                        "tgl_input" => Carbon::now(),
                        "create_by" => $user->username,
                        "cancel" => "N",
                    ]);

                    if ($storeMasterPlan) {
                        array_push($masterPlanSuccess, $storeMasterPlan->id);

                        $lineData = UserLine::where("username", $data->sewing_line)->first();

                        $storeEmployeeLine = EmployeeLine::updateOrCreate([
                                "tanggal" => $data->tanggal,
                                "line_id" => $lineData->line_id,
                            ],[
                                "line_name" => strtoupper(str_replace("_", " ", $lineData->username)),
                                "chief_id" => $data->chief_id && $data->chief_id != 'null' ? $data->chief_id : null,
                                "chief_nik" => $data->chief_nik && $data->chief_nik != 'null' ? $data->chief_nik : null,
                                "chief_name" => $data->chief_name && $data->chief_name != 'null' ? $data->chief_name : null,
                                "leader_id" => $data->leader_id && $data->leader_id != 'null' ? $data->leader_id : null,
                                "leader_nik" => $data->leader_nik && $data->leader_nik != 'null' ? $data->leader_nik : null,
                                "leader_name" => $data->leader_name && $data->leader_name != 'null' ? $data->leader_name : null,
                                "ie_id" => $data->ie_id && $data->ie_id != 'null' ? $data->ie_id : null,
                                "ie_nik" => $data->ie_nik && $data->ie_nik != 'null' ? $data->ie_nik : null,
                                "ie_name" => $data->ie_name && $data->ie_name != 'null' ? $data->ie_name : null,
                                "leaderqc_id" => $data->leaderqc_id && $data->leaderqc_id != 'null' ? $data->leaderqc_id : null,
                                "leaderqc_nik" => $data->leaderqc_nik && $data->leaderqc_nik != 'null' ? $data->leaderqc_nik : null,
                                "leaderqc_name" => $data->leaderqc_name && $data->leaderqc_name != 'null' ? $data->leaderqc_name : null,
                                "mechanic_id" => $data->mechanic_id && $data->mechanic_id != 'null' ? $data->mechanic_id : null,
                                "mechanic_nik" => $data->mechanic_nik && $data->mechanic_nik != 'null' ? $data->mechanic_nik : null,
                                "mechanic_name" => $data->mechanic_name && $data->mechanic_name != 'null' ? $data->mechanic_name : null,
                                "technical_id" => $data->technical_id && $data->technical_id != 'null' ? $data->technical_id : null,
                                "technical_nik" => $data->technical_nik && $data->technical_nik != 'null' ? $data->technical_nik : null,
                                "technical_name" => $data->technical_name && $data->technical_name != 'null' ? $data->technical_name : null,
                                "created_by" => Auth::user()->id,
                                "created_by_username" => Auth::user()->username,
                        ]);

                        if ($storeEmployeeLine) {
                            array_push($masterLineSuccess, $storeEmployeeLine->id);
                        }
                    }
                }

                // Delete Tmp After Uploading
                EmployeeLineTmp::where("created_by", $user->id)->delete();

                return array(
                    "status" => 200,
                    "message" => "Berhasil Import <br> ".count($masterPlanSuccess)." Master Plan <br> ".count($masterLineSuccess). " Master Line.",
                );
            }

            return array(
                "status" => 400,
                "message" => "Tmp Data not Found."
            );
        }

        return array(
            "status" => 400,
            "message" => "Unauthenticated"
        );
    }
}
