<?php

namespace Arpro\RabcGenerator\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
// use App\Models\permissions;
use Arpro\RabcGenerator\Models\Menu;
use Yajra\DataTables\Facades\DataTables;
use RealRashid\SweetAlert\Facades\Alert;
use Spatie\Permission\Models\Permission;

class PermissionsController extends Controller
{
    public function __construct()
    {
    //    $this->middleware('permission:lihat permission')->only('index');
    //    $this->middleware('permission:post-create')->only(['create', 'store']);
    //    $this->middleware('permission:post-update')->only(['edit', 'update']);
    //    $this->middleware('permission:post-delete')->only('destroy');
    }

    public function index(Request $request)
    {
        if(session("success_message")){
            Alert::success('Success', 'Data Berhasil Disimpan');
        }
        if ($request->ajax()) {
            // Gunakan Spatie Permission model untuk konsistensi
            $data = Permission::where('guard_name', 'web')
                ->select('*')
                ->orderBy('created_at', 'desc');

            return Datatables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    return view('rabc-generator::permissions.action', compact('row'))->render();
                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('rabc-generator::permissions.index');
    }

    public function create()
    {
        return view('rabc-generator::permissions.form');
    }

    public function store(Request $request)
    {
        // Validasi dengan unique rule
        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name,NULL,id,guard_name,web'],
        ]);

        try {
            DB::beginTransaction();

            // Gunakan Spatie Permission model untuk konsistensi
            $permission = Permission::create([
                'name' => $request->input('name'),
                'guard_name' => 'web',
            ]);

            // Clear cache permission
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Permission berhasil dibuat!'
                ]);
            }

            return redirect('permissions')->withSuccessMessage('success_message');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $e->errors()
                ], 422);
            }
            
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal membuat permission: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Gagal membuat permission: ' . $e->getMessage()])->withInput();
        }
    }

    public function show($id)
    {
        try {
            // Gunakan Spatie Permission model untuk konsistensi
            $permissions = Permission::findOrFail($id);

            return view('rabc-generator::permissions.show', compact('permissions'));
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Permission tidak ditemukan.'
                ], 404);
            }
            abort(404, 'Permission tidak ditemukan.');
        }
    }

    public function edit($id)
    {
        try {
            // Gunakan Spatie Permission model untuk konsistensi
            $permissions = Permission::findOrFail($id);

            return view('rabc-generator::permissions.edit', compact('permissions'));
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Permission tidak ditemukan.'
                ], 404);
            }
            abort(404, 'Permission tidak ditemukan.');
        }
    }

    public function update(Request $request, $id)
    {
        // Validasi dengan unique rule (kecuali untuk record saat ini)
        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name,' . $id . ',id,guard_name,web'],
        ]);

        try {
            DB::beginTransaction();

            // Cari permission menggunakan Spatie Permission model untuk konsistensi
            $permission = Permission::findOrFail($id);
            $oldName = $permission->name;
            $newName = $request->input('name');

            // Update permission
            $permission->name = $newName;
            $permission->save();

            // Jika nama permission berubah, update menu->permission_name yang menggunakan permission ini
            if ($oldName !== $newName) {
                // Update menu yang menggunakan permission name lama
                Menu::where('permission_name', $oldName)
                    ->update(['permission_name' => $newName]);
            }

            // Clear cache permission
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Permission berhasil diperbarui!'
                ]);
            }

            return redirect('permissions')->withSuccessMessage('success_message');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $e->errors()
                ], 422);
            }
            
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memperbarui permission: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Gagal memperbarui permission: ' . $e->getMessage()])->withInput();
        }
    }

    public function destroy(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            // Cari permission menggunakan Spatie Permission model
            $permission = Permission::findOrFail($id);
            $permissionName = $permission->name;

            // Cek apakah permission sedang digunakan oleh role
            $rolesUsingPermission = DB::table('role_has_permissions')
                ->where('permission_id', $id)
                ->count();

            if ($rolesUsingPermission > 0) {
                DB::rollBack();
                
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Permission tidak dapat dihapus karena sedang digunakan oleh ' . $rolesUsingPermission . ' role.'
                    ], 422);
                }
                
                return back()->withErrors(['error' => 'Permission tidak dapat dihapus karena sedang digunakan oleh ' . $rolesUsingPermission . ' role.']);
            }

            // Hapus relasi di menu_permissions
            DB::table('menu_permissions')
                ->where('permission_id', $id)
                ->delete();

            // Update menu yang menggunakan permission ini (set permission_name menjadi null)
            Menu::where('permission_name', $permissionName)
                ->update(['permission_name' => null]);

            // Hapus permission
            $permission->delete();

            // Clear cache permission
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Permission "' . $permissionName . '" berhasil dihapus!'
                ]);
            }

            return back()->withSuccessMessage('success_message');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Permission tidak ditemukan.'
                ], 404);
            }
            
            return back()->withErrors(['error' => 'Permission tidak ditemukan.']);
        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus permission: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Gagal menghapus permission: ' . $e->getMessage()]);
        }
    }
}
