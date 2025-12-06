<?php

namespace Arpro\RabcGenerator\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Arpro\RabcGenerator\Models\Menu;
use Yajra\DataTables\Facades\DataTables;
use RealRashid\SweetAlert\Facades\Alert;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;
use Arpro\RabcGenerator\Helpers\CacheHelper;

class MenusController extends Controller
{
    public function __construct()
    {
       // Middleware sudah di-handle di method masing-masing
    }
    public function index(Request $request)
    {
        if(session("success_message")){
            Alert::success('Success', 'Data Berhasil Disimpan');
        }
        if ($request->ajax()) {
            $data = Menu::select('*')->orderBy('created_at', 'desc');

            return Datatables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                                    return  view('rabc-generator::menus.action',compact('row'))->render();
                                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('rabc-generator::menus.index');
       }

    public function create()
    {
        // Cek permission create menu (administrator bypass melalui Gate::before)
        if (!auth()->user()->can('create menu')) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk membuat menu.'
                ], 403);
            }
            abort(403, 'Anda tidak memiliki akses untuk membuat menu.');
        }
        
        $menu = Menu::pluck('title', 'id')->toArray();
        return view('rabc-generator::menus.form',compact('menu'));
    }

    public function store(Request $request)
    {
        // Cek permission create menu
        if (!auth()->user()->can('create menu')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk membuat menu.'
                ], 403);
            }
            abort(403, 'Anda tidak memiliki akses untuk membuat menu.');
        }
        
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'route' => ['required', 'string', 'max:255'],
            'permission_name' => ['required'],
        ]);
        
        DB::beginTransaction();
        try {
            // Buat menu
            $menus = Menu::create($request->all());
            
            // Pastikan permission ada di tabel permissions
            $permissionName = $request->input('permission_name');
            $permission = Permission::firstOrCreate(
                ['name' => $permissionName],
                ['guard_name' => 'web']
            );
            
            // Buat relasi di menu_permissions jika belum ada
            $existingRelation = DB::table('menu_permissions')
                ->where('menu_id', $menus->id)
                ->where('permission_id', $permission->id)
                ->first();
            
            if (!$existingRelation) {
                DB::table('menu_permissions')->insert([
                    'menu_id' => $menus->id,
                    'permission_id' => $permission->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            
            DB::commit();
            
            // Clear menu cache setelah create
            CacheHelper::clearMenuCacheAfterUpdate();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Menu berhasil dibuat!'
                ]);
            }
            
            return redirect('menus')->withSuccessMessage('success_message');
        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal membuat menu: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Gagal membuat menu: ' . $e->getMessage()]);
        }
    }

    public function show($id)
    {
        $menus = Menu::findOrFail($id);

        return view('rabc-generator::menus.show', compact('menus'));
    }

    public function edit($id)
    {
        // Cek permission update menu (administrator bypass melalui Gate::before)
        if (!auth()->user()->can('update menu')) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengedit menu.'
                ], 403);
            }
            abort(403, 'Anda tidak memiliki akses untuk mengedit menu.');
        }

        $menus = Menu::findOrFail($id);

        return view('rabc-generator::menus.edit', compact('menus'));
    }

    public function update(Request $request, $id)
    {
        // Cek permission update menu
        if (!auth()->user()->can('update menu')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengupdate menu.'
                ], 403);
            }
            abort(403, 'Anda tidak memiliki akses untuk mengupdate menu.');
        }

        $menus = Menu::findOrFail($id);
        
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'route' => ['required', 'string', 'max:255'],
            'permission_name' => ['required'],
        ]);

        DB::beginTransaction();
        try {
            // Update menu
            $menus->update($request->all());
            
            // Pastikan permission ada di tabel permissions
            $permissionName = $request->input('permission_name');
            $permission = Permission::firstOrCreate(
                ['name' => $permissionName],
                ['guard_name' => 'web']
            );
            
            // Hapus relasi lama di menu_permissions untuk menu ini
            DB::table('menu_permissions')
                ->where('menu_id', $menus->id)
                ->delete();
            
            // Buat relasi baru di menu_permissions
            DB::table('menu_permissions')->insert([
                'menu_id' => $menus->id,
                'permission_id' => $permission->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            DB::commit();
            
            // Clear menu cache setelah update
            CacheHelper::clearMenuCacheAfterUpdate();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Menu berhasil diperbarui!'
                ]);
            }
            
            return redirect('menus')->withSuccessMessage('success_message');
        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memperbarui menu: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Gagal memperbarui menu: ' . $e->getMessage()]);
        }
    }

    public function destroy(Request $request, $id)
    {
        // Cek permission delete menu (administrator bypass melalui Gate::before)
        if (!auth()->user()->can('delete menu')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menghapus menu.'
                ], 403);
            }
            abort(403, 'Anda tidak memiliki akses untuk menghapus menu.');
        }

        try {
            $menus = Menu::findOrFail($id);
            $menuTitle = $menus->title;
            $menus->delete();
            
            // Clear menu cache setelah delete
            CacheHelper::clearMenuCacheAfterUpdate();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Menu "' . $menuTitle . '" berhasil dihapus!'
                ]);
            }

            return back()->withSuccessMessage('success_message');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus menu: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Gagal menghapus menu: ' . $e->getMessage()]);
        }
    }
}
