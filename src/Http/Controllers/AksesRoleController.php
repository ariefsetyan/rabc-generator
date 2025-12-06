<?php

namespace Arpro\RabcGenerator\Http\Controllers;

use Arpro\RabcGenerator\Models\Menu;
// use App\Models\roles;
// use App\Models\User;
// use App\Models\users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Yajra\DataTables\DataTables;
use function Symfony\Component\String\u;
use Spatie\Permission\Models\Role;
use RealRashid\SweetAlert\Facades\Alert;


class AksesRoleController extends Controller
{
    public function index(Request $request)
    {
        if(session("success_message")){
            Alert::success('Success', 'Data Berhasil Disimpan');
        }
        if ($request->ajax()) {
            $data = Role::select('*')->orderBy('created_at', 'desc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    if(auth()->user()->can('update akses roles permission')){
                        return "<button type='button' class='btn btn-icon waves-effect waves-light btn-warning openModalBtn' data-title='".e($row->name)."' data-url='".route('aksesRole.data',$row->id)."' data-action='edit'>
                            <i class='fa fa-pencil'></i>
                        </button>";
                    }else {
                        return "-";
                    }
                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('rabc-generator::aksesRole.index');
    }

    public function get_data($id)
    {
        $role_id = $id;
        
        // Ambil semua permission yang ada di database (selalu ambil yang terbaru)
        $allPermissions = Permission::where('guard_name', 'web')->get()->keyBy('id');
        
        // Ambil permission yang sudah dimiliki role (menggunakan permission_id untuk akurasi)
        $rolePermissions = DB::table("role_has_permissions")
            ->where("role_has_permissions.role_id", $id)
            ->pluck('role_has_permissions.permission_id', 'role_has_permissions.permission_id')
            ->all();
        
        // Kelompokkan permission berdasarkan resource/modul
        $groupedByResource = [];
        
        // Daftar resource yang umum digunakan
        $resources = ['menu', 'user', 'role', 'permission', 'dashboard', 'setting', 'akses-role'];
        
        // Kelompokkan permission berdasarkan resource
        foreach ($allPermissions as $permission) {
            $permissionName = $permission->name;
            $parts = explode(' ', $permissionName);
            
            // Deteksi resource dan action
            $resource = null;
            $action = null;
            
            // Pattern: "action resource" atau "resource action"
            if (count($parts) >= 2) {
                // Cek apakah bagian pertama adalah action (create, read, update, delete, dll)
                $commonActions = ['create', 'read', 'update', 'delete', 'lihat', 'akses'];
                if (in_array(strtolower($parts[0]), $commonActions)) {
                    $action = strtolower($parts[0]);
                    $resource = strtolower(implode(' ', array_slice($parts, 1)));
                } else {
                    // Jika tidak, coba pattern lain
                    $resource = strtolower($parts[0]);
                    $action = strtolower(implode(' ', array_slice($parts, 1)));
                }
            } else {
                // Jika hanya satu kata, gunakan sebagai resource
                $resource = strtolower($permissionName);
                $action = 'general';
            }
            
            // Normalisasi resource name
            $resourceKey = $resource;
            foreach ($resources as $res) {
                if (stripos($resource, $res) !== false) {
                    $resourceKey = $res;
                    break;
                }
            }
            
            // Jika resource tidak ditemukan di daftar, gunakan "Lainnya"
            if (!in_array($resourceKey, $resources)) {
                $resourceKey = 'Lainnya';
            }
            
            // Buat struktur data
            if (!isset($groupedByResource[$resourceKey])) {
                $groupedByResource[$resourceKey] = [
                    'resource_name' => ucfirst($resourceKey),
                    'permissions' => []
                ];
            }
            
            $groupedByResource[$resourceKey]['permissions'][] = (object)[
                'permission_id' => $permission->id,
                'permission_name' => $permission->name,
                'action' => $action,
                'resource' => $resource
            ];
        }
        
        // Sort permissions dalam setiap resource berdasarkan action (create, read, update, delete)
        $actionOrder = ['create' => 1, 'read' => 2, 'update' => 3, 'edit' => 3, 'delete' => 4, 'lihat' => 2, 'akses' => 1, 'general' => 5];
        
        foreach ($groupedByResource as $key => &$group) {
            usort($group['permissions'], function($a, $b) use ($actionOrder) {
                $orderA = $actionOrder[$a->action] ?? 99;
                $orderB = $actionOrder[$b->action] ?? 99;
                return $orderA <=> $orderB;
            });
        }
        
        // Sort resource berdasarkan urutan yang diinginkan
        $resourceOrder = ['menu' => 1, 'user' => 2, 'role' => 3, 'permission' => 4, 'dashboard' => 5, 'setting' => 6, 'akses-role' => 7, 'Lainnya' => 99];
        uksort($groupedByResource, function($a, $b) use ($resourceOrder) {
            $orderA = $resourceOrder[$a] ?? 99;
            $orderB = $resourceOrder[$b] ?? 99;
            return $orderA <=> $orderB;
        });
            
        return view('rabc-generator::aksesRole.content', compact('groupedByResource', 'rolePermissions', 'role_id'));
    }

    public function update($id, Request $request)
    {
        // Blokir update untuk admin
        if (auth()->user()->hasRole('admin')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak memiliki akses untuk melakukan update.'
                ], 403);
            }
            abort(403, 'Admin tidak memiliki akses untuk melakukan update.');
        }

        try {
            $role = Role::findOrFail($id);
            $roleName = $role->name;
            
            // Ambil permission dari request
            $permissionNames = $request->input('permission', []);
            
            // Filter permission yang kosong/null
            $permissionNames = array_filter($permissionNames, function($perm) {
                return !empty($perm) && is_string($perm);
            });
            
            // Reset array keys
            $permissionNames = array_values($permissionNames);
            
            // Jika tidak ada permission yang dipilih, sync dengan array kosong
            if (empty($permissionNames)) {
                $role->syncPermissions([]);
                
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Hak akses untuk role "' . $roleName . '" berhasil diperbarui! (Semua permission dihapus)'
                    ]);
                }
                return redirect('akses-roles')->withSuccessMessage('success_message');
            }
            
            // Pastikan semua permission ada di database, jika belum ada buat otomatis
            $validPermissions = [];
            $createdPermissions = [];
            
            foreach ($permissionNames as $permissionName) {
                $permission = Permission::firstOrCreate(
                    ['name' => $permissionName, 'guard_name' => 'web'],
                    ['guard_name' => 'web']
                );
                $validPermissions[] = $permission->name;
                
                if ($permission->wasRecentlyCreated) {
                    $createdPermissions[] = $permission->name;
                }
            }
            
            // Sync permissions dengan permission names yang valid
            $role->syncPermissions($validPermissions);
            
            // Buat pesan sukses
            $message = 'Hak akses untuk role "' . $roleName . '" berhasil diperbarui!';
            if (!empty($createdPermissions)) {
                $message .= ' (Permission baru dibuat: ' . implode(', ', $createdPermissions) . ')';
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message
                ]);
            }

            return redirect('akses-roles')->withSuccessMessage('success_message');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memperbarui hak akses: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Gagal memperbarui hak akses: ' . $e->getMessage()]);
        }
    }
}
