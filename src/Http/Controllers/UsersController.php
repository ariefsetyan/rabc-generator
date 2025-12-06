<?php

namespace Arpro\RabcGenerator\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\Facades\DataTables;
use RealRashid\SweetAlert\Facades\Alert;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Auth\User as Authenticatable;

class UsersController extends Controller
{
    protected $userModel;

    public function __construct()
    {
        // Gunakan model User dari aplikasi utama atau config
        $userModelClass = config('rabc-generator.user_model', \App\Models\User::class);
        $this->userModel = new $userModelClass;
    }

    public function index(Request $request)
    {
        if(session("success_message")){
            Alert::success('Success', 'Data Berhasil Disimpan');
        }
        if ($request->ajax()) {
            $userModelClass = config('rabc-generator.user_model', \App\Models\User::class);
            $data = $userModelClass::select('*')->orderBy('created_at', 'desc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('roles', function($row) {
                    return $row->roles->pluck('name')->implode(', ');
                })
                ->addColumn('action', function($row) {
                    return view('rabc-generator::users.action', compact('row'))->render();
                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('rabc-generator::users.index');
    }

    public function create()
    {
        $roles = Role::pluck('name', 'name')->all();
        return view('rabc-generator::users.form', compact('roles'));
    }

    public function store(Request $request)
    {
        $userModelClass = config('rabc-generator.user_model', \App\Models\User::class);
        
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'roles' => ['nullable', 'array'],
        ]);

        $user = $userModelClass::create([
            'name' => $request->post('name'),
            'email' => $request->post('email'),
            'password' => Hash::make($request->post('password'))
        ]);

        // Assign roles jika ada
        if ($request->has('roles') && !empty($request->post('roles'))) {
            $user->assignRole($request->post('roles'));
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Data user berhasil disimpan!'
            ]);
        }

        return redirect('users')->withSuccessMessage('success_message');
    }

    public function show($id)
    {
        $userModelClass = config('rabc-generator.user_model', \App\Models\User::class);
        $users = $userModelClass::with('roles')->findOrFail($id);
        return view('rabc-generator::users.show', compact('users'));
    }

    public function edit($id)
    {
        // Blokir edit untuk admin
        if (auth()->user()->hasRole('admin')) {
            abort(403, 'Admin tidak memiliki akses untuk melakukan edit.');
        }

        $userModelClass = config('rabc-generator.user_model', \App\Models\User::class);
        $users = $userModelClass::with('roles')->findOrFail($id);
        $roles = Role::pluck('name', 'name')->all();
        $userRoles = $users->roles->pluck('name', 'name')->all();

        return view('rabc-generator::users.edit', compact('users', 'roles', 'userRoles'));
    }

    public function update(Request $request, $id)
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

        $userModelClass = config('rabc-generator.user_model', \App\Models\User::class);
        $user = $userModelClass::findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email,'.$id],
            'password' => ['nullable', 'string', 'min:8'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,name'],
        ]);

        $data = [
            'name' => $request->input('name'),
            'email' => $request->input('email'),
        ];

        // Update password hanya jika diisi
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->input('password'));
        }

        $user->update($data);

        // Sync roles - handle both 'roles' and 'roles[]' input
        $roles = $request->input('roles', []);
        if (empty($roles) && $request->has('roles[]')) {
            $roles = $request->input('roles[]', []);
        }
        
        // Filter empty values
        $roles = array_filter($roles, function($role) {
            return !empty($role);
        });
        
        $user->syncRoles($roles);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data user berhasil diperbarui!'
            ]);
        }

        return redirect('users')->withSuccessMessage('success_message');
    }

    public function destroy(Request $request, $id)
    {
        // Jangan izinkan menghapus diri sendiri
        if (auth()->id() == $id) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak dapat menghapus akun sendiri.'
                ], 403);
            }
            return back()->withErrors(['error' => 'Anda tidak dapat menghapus akun sendiri.']);
        }

        try {
            $userModelClass = config('rabc-generator.user_model', \App\Models\User::class);
            $user = $userModelClass::findOrFail($id);
            
            // Jangan izinkan menghapus user dengan role administrator
            if ($user->name == 'administrator') {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'User dengan role administrator tidak dapat dihapus.'
                    ], 403);
                }
                return back()->withErrors(['error' => 'User dengan role administrator tidak dapat dihapus.']);
            }
            
            $userName = $user->name;
            $user->delete();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'User "' . $userName . '" berhasil dihapus!'
                ]);
            }

            return back()->withSuccessMessage('success_message');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus user: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Gagal menghapus user: ' . $e->getMessage()]);
        }
    }
}

